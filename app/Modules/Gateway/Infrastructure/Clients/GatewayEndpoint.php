<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Clients;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Config\Repository;
use Psr\Http\Message\RequestInterface;
use SensitiveParameter;

final class GatewayEndpoint
{
    private const MAX_HEADER_BYTES = 32_768;

    public function __construct(private readonly Repository $config) {}

    /** @return array{string, array<int, mixed>} */
    public function target(string $correlation): array
    {
        $origin = $this->config->get('gateway.origin');
        if (!is_string($origin) || !extension_loaded('curl')) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }

        if ($this->config->get('app.env') === 'local'
            && preg_match('/\Ahttp:\/\/127\.0\.0\.1(?::([1-9][0-9]{0,4}))?\z/', $origin, $local)
            && (int) ($local[1] ?? 80) <= 65_535) {
            // The literal loopback destination needs no DNS or address override.
            return [$origin, self::curlOptions('http')];
        }

        $hosts = self::stringList($this->config->get('gateway.allowed_hosts'));
        $ips = self::stringList($this->config->get('gateway.allowed_ips'));

        if (strlen($origin) > 267
            || !preg_match('/\Ahttps:\/\/([a-z0-9.-]+)(?::([1-9][0-9]{0,4}))?\z/', $origin, $parts)
            || !self::isDnsName($parts[1])
            || $hosts === []
            || array_filter($hosts, self::isDnsName(...)) !== $hosts
            || !in_array($parts[1], $hosts, true)
            || $ips === []) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }

        [$host, $port] = [$parts[1], (int) ($parts[2] ?? 443)];
        $curl_version = curl_version()['version_number'];
        if ($port > 65_535 || (count($ips) > 1 && $curl_version < 0x073B00)) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }

        $pins = [];
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
            }

            $canonical = inet_ntop(inet_pton($ip));
            $ipv6 = str_contains($canonical, ':');
            if ($ipv6 && $curl_version < 0x073900) {
                throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
            }

            $pins[] = $ipv6 ? '['.$canonical.']' : $canonical;
        }

        // Resolve exclusively from operator-verified pins. There is no DNS,
        // proxy, redirect or reused connection that can bypass this allowlist.
        return [$origin, [
            CURLOPT_RESOLVE => [$host.':'.$port.':'.implode(',', $pins)],
        ] + self::curlOptions('https')];
    }

    /** @return array<int, mixed> */
    private static function curlOptions(string $scheme): array
    {
        return [
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT_MS => 2_000,
            CURLOPT_TIMEOUT_MS => 6_000,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTP_CONTENT_DECODING => false,
            defined('CURLOPT_PROTOCOLS_STR') ? CURLOPT_PROTOCOLS_STR : CURLOPT_PROTOCOLS =>
                defined('CURLOPT_PROTOCOLS_STR') ? $scheme : ($scheme === 'http' ? CURLPROTO_HTTP : CURLPROTO_HTTPS),
        ];
    }

    /**
     * Terminal Laravel HTTP handler, underneath its fake/stray-request guards.
     * Use one fresh synchronous cURL transfer (no Guzzle rewind/retry fallback).
     */
    public function transfer(
        #[SensitiveParameter] RequestInterface $request,
        string $url,
        array $curl_options,
        string $correlation,
        bool &$timedOut = false,
    ): FulfilledPromise {
        $body = '';
        $headers = [];
        $header_bytes = 0;
        $rejected = false;
        $response_header = static function ($handle, string $line) use (&$headers, &$header_bytes, &$rejected): int {
            $header_bytes += strlen($line);
            if ($header_bytes > self::MAX_HEADER_BYTES) {
                $rejected = true;

                return 0;
            }

            if (str_starts_with($line, 'HTTP/')) {
                $headers = [];
            } elseif (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $name = strtolower($name);
                if (in_array($name, ['cache-control', 'content-length', 'content-type', 'content-encoding', 'etag'], true)) {
                    $headers[$name][] = trim($value, " \t\r\n");
                }
            }

            return strlen($line);
        };
        $response_body = GatewayAssistantResponse::boundedWriter($body, $rejected);

        $request_headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            if (strtolower($name) !== 'host') {
                foreach ($values as $value) {
                    $request_headers[] = $name.': '.$value;
                }
            }
        }

        $curl = curl_init();
        if ($curl === false) {
            throw new Failure(Failure::UNAVAILABLE, $correlation);
        }

        $curl_options += [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $request->getMethod(),
            CURLOPT_HEADERFUNCTION => $response_header,
            CURLOPT_WRITEFUNCTION => $response_body,
        ];

        if (in_array($request->getMethod(), ['POST', 'PUT'], true)) {
            $curl_options[CURLOPT_POSTFIELDS] = (string) $request->getBody();
            if (!$request->hasHeader('Content-Type')) {
                $request_headers[] = 'Content-Type:'; // No default form Content-Type on bodyless POST.
            }
        }
        $curl_options[CURLOPT_HTTPHEADER] = $request_headers;

        if (!curl_setopt_array($curl, $curl_options)) {
            throw new Failure(Failure::UNAVAILABLE, $correlation);
        }
        if (curl_exec($curl) === false) {
            $timedOut = !$rejected && curl_errno($curl) === CURLE_OPERATION_TIMEDOUT;
            throw new Failure($rejected ? Failure::INVALID_RESPONSE : Failure::UNAVAILABLE, $correlation);
        }

        return new FulfilledPromise(new Response(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $headers, $body));
    }

    private static function isDnsName(string $host): bool
    {
        return strlen($host) <= 253
            && !str_ends_with($host, '.localhost')
            && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?\z/', $host) === 1;
    }

    /** @return list<string> */
    private static function stringList(mixed $input): array
    {
        if (!is_array($input) || !array_is_list($input) || count($input) > 16) {
            return [];
        }

        $list = [];
        foreach ($input as $value) {
            if (!is_string($value) || $value === '' || trim($value) !== $value) {
                return [];
            }

            $list[] = $value;
        }

        return $list;
    }
}
