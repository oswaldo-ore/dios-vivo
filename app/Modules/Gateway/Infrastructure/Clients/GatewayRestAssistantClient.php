<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Clients;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackClientInterface;
use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;
use App\Modules\Gateway\Application\Login\Enums\GatewayLoginOutcome;
use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Enums\WhatsAppProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Str;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use stdClass;
use Throwable;

final class GatewayRestAssistantClient implements GatewayAssistantClient, GatewayLoginCallbackClientInterface, GatewayProjectSettingsClientInterface
{
    private const SETTINGS_PATHS = [
        'login' => '/authentication/config',
        'mcp' => '/mcp/connections',
        'catalog' => '/mcp/tools',
        'agent' => '/agent',
    ];

    public function __construct(
        private readonly Factory $http,
        private readonly GatewayEndpoint $endpoint,
        private readonly LoggerInterface $logger,
        private readonly Repository $config,
    ) {}

    public function deliver(PendingGatewayLoginDTO $delivery): GatewayLoginOutcome
    {
        $correlation = (string) Str::uuid();
        try {
            $token = $this->config->get('gateway.project_token');
            $integration_id = $this->config->get('gateway.integration_id');
            if (! is_string($token)
                || strlen($token) < 32
                || strlen($token) > 4096
                || ! preg_match('/\A[A-Za-z0-9._~+\/-]+=*\z/', $token)
                || ! is_string($integration_id)
                || ! hash_equals($integration_id, $delivery->integration_id)
                || ! GatewayAssistantResponse::isUuid($integration_id)) {
                return GatewayLoginOutcome::Rejected;
            }

            [$origin, $curl] = $this->endpoint->target($correlation);
            $url = $origin.'/api/v1/auth/callbacks/'.$integration_id;
            $pending = $this->http->createPendingRequest()
                ->withToken($token)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Accept-Encoding' => 'identity',
                ])
                ->withBody($delivery->request_body, 'application/json')
                ->withoutRedirecting()
                ->setHandler(function (#[SensitiveParameter] RequestInterface $request) use ($url, $curl, $correlation) {
                    return $this->endpoint->transfer($request, $url, $curl, $correlation);
                });

            $response = $pending->send('POST', $url);
            if ($response->status() === 204) {
                return GatewayLoginOutcome::Delivered;
            }
            if ($response->status() === 503) {
                return GatewayLoginOutcome::Transient;
            }
            if ($response->status() === 410) {
                return GatewayLoginOutcome::Expired;
            }

            return GatewayLoginOutcome::Rejected;
        } catch (Failure $failure) {
            return $failure->reason === Failure::UNAVAILABLE
                ? GatewayLoginOutcome::Transient
                : GatewayLoginOutcome::Rejected;
        } catch (Throwable) {
            return GatewayLoginOutcome::Transient;
        }
    }

    public function create(
        GatewayAssistantConfiguration $configuration,
        #[SensitiveParameter] string $phone_e164,
        string $idempotency_key,
    ): array {
        return $this->send($configuration, 'create', $phone_e164, $idempotency_key);
    }

    public function requestQr(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'qr');
    }

    public function renewQr(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'qr/renew');
    }

    public function status(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'status');
    }

    public function disconnect(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'disconnect');
    }

    public function reconnect(GatewayAssistantConfiguration $configuration): array
    {
        return $this->send($configuration, 'reconnect');
    }

    public function readLogin(): array
    {
        return $this->sendSettings('login');
    }

    public function readMcp(): array
    {
        return $this->sendSettings('mcp');
    }

    public function readCatalog(): array
    {
        return $this->sendSettings('catalog');
    }

    public function readAgent(): array
    {
        return $this->sendSettings('agent');
    }

    public function updateSettings(#[SensitiveParameter] UpdateGatewayProjectSettingsDTO $update): void
    {
        $body = match ($update->section) {
            'login' => ['loginUrl' => $update->login_url],
            'mcp' => ['url' => $update->url, 'technicalCredential' => $update->technical_credential],
            'agent' => ['name' => $update->name, 'prompt' => $update->prompt],
            default => throw new Failure(Failure::INVALID_REQUEST),
        };
        $body = array_filter($body, static fn (?string $value): bool => $value !== null);
        if ($body === []) {
            throw new Failure(Failure::INVALID_REQUEST);
        }

        $this->sendSettings($update->section, $update->etag, $body);
    }

    private function sendSettings(
        string $section,
        ?string $etag = null,
        #[SensitiveParameter] array $body = [],
    ): array {
        $correlation = (string) Str::uuid();
        $startedAt = hrtime(true);
        $outcome = Failure::UNAVAILABLE;
        $timedOut = false;
        $method = $etag === null ? 'GET' : 'PUT';

        try {
            if ($etag !== null && !$this->validSettingsEtag($section, $etag)) {
                throw new Failure(Failure::INVALID_REQUEST, $correlation);
            }

            $token = $this->projectToken($correlation);
            [$origin, $curl] = $this->endpoint->target($correlation);
            $url = $origin.'/api/v1'.self::SETTINGS_PATHS[$section];
            $pending = $this->http->createPendingRequest()
                ->acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Correlation-ID' => $correlation, 'Accept-Encoding' => 'identity'])
                ->withoutRedirecting()
                ->setHandler(function (#[SensitiveParameter] RequestInterface $request) use ($url, $curl, $correlation, &$timedOut) {
                    return $this->endpoint->transfer($request, $url, $curl, $correlation, $timedOut);
                });
            if ($etag !== null) {
                $pending->withHeader('If-Match', $etag);
            }

            $response = $pending->send($method, $url, $etag === null ? [] : ['json' => $body]);
            $result = $this->parseSettings($section, $response->toPsrResponse(), $correlation);
            $outcome = 'success';

            return $result;
        } catch (Failure $failure) {
            $outcome = $timedOut ? 'timeout' : $failure->reason;

            throw new Failure($failure->reason, $correlation);
        } catch (Throwable) {
            throw new Failure(Failure::UNAVAILABLE, $correlation);
        } finally {
            $this->recordAttempt('settings.'.$section.'.'.strtolower($method), $outcome, $correlation, $startedAt);
        }
    }

    private function parseSettings(
        string $section,
        #[SensitiveParameter] ResponseInterface $response,
        string $correlation,
    ): array {
        $status = $response->getStatusCode();
        if ($status !== 200) {
            throw new Failure(match ($status) {
                400, 422, 428 => Failure::REJECTED,
                401, 403 => Failure::UNAUTHORIZED,
                412 => Failure::CONFLICT,
                429 => Failure::RATE_LIMITED,
                default => $status >= 500 ? Failure::UNAVAILABLE : Failure::INVALID_RESPONSE,
            }, $correlation);
        }

        $invalid = new Failure(Failure::INVALID_RESPONSE, $correlation);
        $contentType = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]));
        if ($contentType !== 'application/json'
            || !in_array(strtolower($response->getHeaderLine('Content-Encoding')), ['', 'identity'], true)) {
            throw $invalid;
        }
        $stream = $response->getBody();
        $limit = 262_144; // The pinned transport also caps the transfer at 256 KiB.
        $json = $stream->read($limit + 1);
        if (strlen($json) > $limit || !$stream->eof()) {
            throw $invalid;
        }
        $data = json_decode($json, depth: 64);
        if (!$data instanceof stdClass) {
            throw $invalid;
        }

        if ($section === 'catalog') {
            return $this->parseCatalog($data, $invalid);
        }

        $etags = $response->getHeader('ETag');
        if (count($etags) !== 1 || !$this->validSettingsEtag($section, $etags[0])) {
            throw $invalid;
        }
        $result = ['etag' => $etags[0]];
        $fields = match ($section) {
            'login' => ['loginUrl' => 'login_url'],
            'mcp' => ['url' => 'url'],
            'agent' => ['name' => 'name', 'prompt' => 'prompt'],
        };
        foreach ($fields as $remote => $local) {
            if (!property_exists($data, $remote) || ($data->{$remote} !== null && !is_string($data->{$remote}))) {
                throw $invalid;
            }
            $result[$local] = $data->{$remote};
        }
        if ($section === 'mcp') {
            if (!is_bool($data->credentialConfigured ?? null)) {
                throw $invalid;
            }
            $result['credential_configured'] = $data->credentialConfigured;
        }

        return $result;
    }

    private function parseCatalog(#[SensitiveParameter] stdClass $data, Failure $invalid): array
    {
        if (!in_array($data->status ?? null, ['ready', 'not_discovered'], true)
            || !is_array($data->tools ?? null)
            || ($data->status === 'not_discovered' && $data->tools !== [])) {
            throw $invalid;
        }
        $tools = [];
        foreach ($data->tools as $tool) {
            if (!$tool instanceof stdClass
                || !is_string($tool->name ?? null)
                || !preg_match('/\A[A-Za-z0-9_.-]{1,128}\z/', $tool->name)
                || !property_exists($tool, 'description')
                || ($tool->description !== null && !is_string($tool->description))
                || !($tool->inputSchema ?? null) instanceof stdClass) {
                throw $invalid;
            }
            $tools[] = ['name' => $tool->name, 'description' => $tool->description, 'input_schema' => $tool->inputSchema];
        }

        return ['status' => $data->status, 'tools' => $tools];
    }

    private function validSettingsEtag(string $section, string $etag): bool
    {
        return preg_match('/\A"'.$section.'-([1-9][0-9]{0,9})"\z/', $etag, $parts) === 1
            && (int) $parts[1] <= 2_147_483_647;
    }

    private function send(
        GatewayAssistantConfiguration $configuration,
        string $operation,
        #[SensitiveParameter] ?string $phone = null,
        ?string $idempotency_key = null,
    ): array {
        $correlation = (string) Str::uuid();
        $startedAt = hrtime(true);
        $outcome = Failure::UNAVAILABLE;
        $timedOut = false;

        try {
            $create = $operation === 'create';
            $projectToken = $this->projectToken($correlation);
            $this->validateScope($configuration, $create, $correlation);

            if ($create && ($phone === null
                || !preg_match('/\A\+[1-9][0-9]{7,14}\z/', $phone)
                || $idempotency_key === null
                || !GatewayAssistantResponse::isUuid($idempotency_key))) {
                throw new Failure(Failure::INVALID_REQUEST, $correlation);
            }

            [$origin, $curl] = $this->endpoint->target($correlation);
            $url = $origin.'/api/v1/channels/accounts';
            $options = [];

            if ($create) {
                $options['json'] = ['provider' => $configuration->provider, 'phoneE164' => $phone];
            } else {
                $url .= '/'.$configuration->gateway_account_id.'/'.$operation;
            }

            try {
                $pending = $this->http->createPendingRequest()
                    ->acceptJson()
                    ->withToken($projectToken)
                    ->withHeaders([
                        'X-Correlation-ID' => $correlation,
                        'Accept-Encoding' => 'identity',
                    ])
                    ->withoutRedirecting()
                    ->setHandler(function (#[SensitiveParameter] RequestInterface $request) use ($url, $curl, $correlation, &$timedOut) {
                        return $this->endpoint->transfer($request, $url, $curl, $correlation, $timedOut);
                    });

                if ($create) {
                    $pending->withHeader('Idempotency-Key', $idempotency_key);
                }

                $response = $pending->send($operation === 'status' ? 'GET' : 'POST', $url, $options);
                $result = GatewayAssistantResponse::parse($response->toPsrResponse(), $configuration, $operation, $correlation);
            } catch (Failure $failure) {
                // Rebuild at this boundary rather than propagating transport stack arguments.
                throw new Failure($failure->reason, $correlation);
            } catch (Throwable) {
                throw new Failure(Failure::UNAVAILABLE, $correlation);
            }

            $outcome = 'success';

            return $result;
        } catch (Failure $failure) {
            $outcome = match ($failure->reason) {
                Failure::INVALID_CONFIGURATION, Failure::INVALID_REQUEST, Failure::INVALID_RESPONSE,
                Failure::UNAUTHORIZED, Failure::NOT_FOUND, Failure::CONFLICT, Failure::RATE_LIMITED,
                Failure::REJECTED => $failure->reason,
                default => $timedOut ? 'timeout' : Failure::UNAVAILABLE,
            };

            throw $failure;
        } finally {
            $this->recordAttempt($operation, $outcome, $correlation, $startedAt);
        }
    }

    private function recordAttempt(string $operation, string $outcome, string $correlation, int|float|false $startedAt): void
    {
        try {
            $finishedAt = hrtime(true);
            $durationMs = $startedAt === false || $finishedAt === false
                ? 0
                : (int) min(60_000, max(0, ($finishedAt - $startedAt) / 1_000_000));

            $this->logger->info('gateway.rest.attempt', [
                'operation' => $operation,
                'outcome' => $outcome,
                'duration_ms' => $durationMs,
                'correlation_id' => $correlation,
            ]);
        } catch (Throwable) {
            // Telemetry must not mask outcomes or replay a request.
        }
    }

    private function validateScope(GatewayAssistantConfiguration $configuration, bool $create, string $correlation): void
    {
        $project = $configuration->gateway_project_id;
        $account = $configuration->gateway_account_id;

        if (WhatsAppProvider::tryFrom($configuration->provider) === null
            || ($project !== null && !GatewayAssistantResponse::isProjectId($project))
            || ($account !== null && ($project === null || !GatewayAssistantResponse::isAccountId($account)))
            || (!$create && $account === null)) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }
    }

    private function projectToken(string $correlation): string
    {
        $token = $this->config->get('gateway.project_token');
        if (!is_string($token) || strlen($token) < 32 || strlen($token) > 4096
            || !preg_match('/\A[A-Za-z0-9._~+\/-]+=*\z/', $token)) {
            throw new Failure(Failure::INVALID_CONFIGURATION, $correlation);
        }

        return $token;
    }
}
