<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use GdImage;
use SensitiveParameter;
use Throwable;

final class GatewayQrImageEncoder implements GatewayQrEncoder
{
    private const PNG = "\x89PNG\r\n\x1a\n";
    private const MAX_RASTER_BYTES = 131_072;
    private const MAX_BASE64_BYTES = 174_764;
    private const MAX_INPUT_BYTES = self::MAX_BASE64_BYTES + 32;
    private const MAX_DIMENSION = 1024;
    private const MAX_OUTPUT_BYTES = 524_288;
    private const MAX_RAW_BYTES = 2048;
    private const QR_SIZE = 512;

    public function toImage(#[SensitiveParameter] string $qr): string
    {
        if ($qr === '' || strlen($qr) > self::MAX_INPUT_BYTES) {
            throw new Failure(Failure::INVALID_RESPONSE);
        }

        $buffer_level = ob_get_level();
        set_error_handler(static function (): never {
            throw new Failure(Failure::INVALID_RESPONSE);
        }, E_WARNING | E_NOTICE);

        try {
            [$raster, $mime] = self::rasterInput($qr);
            if ($raster !== null) {
                $png = self::pngBytes(self::decodeRaster($raster, $mime));
            } else {
                if (strlen($qr) > self::MAX_RAW_BYTES
                    || trim($qr) === ''
                    || preg_match('//u', $qr) !== 1
                    || preg_match('/[\x00-\x1f\x7f]/', $qr)) {
                    throw new Failure(Failure::INVALID_RESPONSE);
                }

                $writer = new Writer(new GDLibRenderer(self::QR_SIZE, margin: 4));
                $png = $writer->writeString($qr, 'UTF-8', ErrorCorrectionLevel::M());
            }

            if (!str_starts_with($png, self::PNG) || strlen($png) > self::MAX_OUTPUT_BYTES) {
                throw new Failure(Failure::INVALID_RESPONSE);
            }

            return 'data:image/png;base64,'.base64_encode($png);
        } catch (Throwable) {
            // GD/Bacon warnings or exceptions can contain data from the input.
            throw new Failure(Failure::INVALID_RESPONSE);
        } finally {
            restore_error_handler();
            while (ob_get_level() > $buffer_level) {
                ob_end_clean();
            }
        }
    }

    /** @return array{null, null}|array{string, string} */
    private static function rasterInput(#[SensitiveParameter] string $qr): array
    {
        if (strncasecmp($qr, 'data:', 5) === 0) {
            [$declaration, $base64] = array_pad(explode(',', $qr, 2), 2, '');
            $mime = match (strtolower($declaration)) {
                'data:image/png;base64' => 'image/png',
                'data:image/jpeg;base64' => 'image/jpeg',
                'data:image/gif;base64' => 'image/gif',
                'data:image/webp;base64' => 'image/webp',
                default => throw new Failure(Failure::INVALID_RESPONSE),
            };
            $bytes = self::decodeBase64($base64);
            if ($bytes === null || self::rasterMime($bytes) !== $mime) {
                throw new Failure(Failure::INVALID_RESPONSE);
            }

            return [$bytes, $mime];
        }

        // Never use a supplied URI as a source; reject markup as well.
        if (preg_match('/\A(?:[a-z][a-z0-9+.-]*:|\/\/|<)/i', ltrim($qr))) {
            throw new Failure(Failure::INVALID_RESPONSE);
        }

        $bytes = self::decodeBase64($qr);
        $mime = $bytes === null ? null : self::rasterMime($bytes);

        return $mime === null ? [null, null] : [$bytes, $mime];
    }

    private static function decodeBase64(#[SensitiveParameter] string $base64): ?string
    {
        if ($base64 === '' || strlen($base64) > self::MAX_BASE64_BYTES) {
            return null;
        }

        $bytes = base64_decode($base64, true);
        if ($bytes === false || strlen($bytes) > self::MAX_RASTER_BYTES) {
            return null;
        }

        $canonical = base64_encode($bytes);

        return $canonical === $base64 || rtrim($canonical, '=') === $base64 ? $bytes : null;
    }

    private static function rasterMime(#[SensitiveParameter] string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, self::PNG) => 'image/png',
            str_starts_with($bytes, "\xff\xd8\xff") => 'image/jpeg',
            str_starts_with($bytes, 'GIF87a'), str_starts_with($bytes, 'GIF89a') => 'image/gif',
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => 'image/webp',
            default => null,
        };
    }

    private static function decodeRaster(#[SensitiveParameter] string $bytes, string $mime): GdImage
    {
        $has_ending = match ($mime) {
            'image/png' => self::validPngChunks($bytes),
            'image/jpeg' => str_ends_with($bytes, "\xff\xd9"),
            'image/gif' => str_ends_with($bytes, "\x3b"),
            'image/webp' => unpack('V', substr($bytes, 4, 4))[1] === strlen($bytes) - 8,
        };
        if (!$has_ending) {
            throw new Failure(Failure::INVALID_RESPONSE);
        }

        $info = getimagesizefromstring($bytes);
        if ($info === false || $info['mime'] !== $mime
            || $info[0] < 1 || $info[0] > self::MAX_DIMENSION
            || $info[1] < 1 || $info[1] > self::MAX_DIMENSION) {
            throw new Failure(Failure::INVALID_RESPONSE);
        }

        $image = imagecreatefromstring($bytes);
        if ($image === false || imagesx($image) !== $info[0] || imagesy($image) !== $info[1]) {
            throw new Failure(Failure::INVALID_RESPONSE);
        }

        return $image;
    }

    private static function validPngChunks(#[SensitiveParameter] string $bytes): bool
    {
        // Libpng may stop after IEND without checking trailing bytes.
        $size = strlen($bytes);
        for ($offset = strlen(self::PNG); $size - $offset >= 12; $offset += 12 + $length) {
            $length = unpack('N', substr($bytes, $offset, 4))[1];
            if ($length < 0 || $length > $size - $offset - 12) {
                return false;
            }

            $chunk = substr($bytes, $offset + 4, $length + 4);
            if (hash('crc32b', $chunk, true) !== substr($bytes, $offset + $length + 8, 4)) {
                return false;
            }
            if (str_starts_with($chunk, 'IEND')) {
                return $length === 0 && $offset + 12 === $size;
            }
        }

        return false;
    }

    private static function pngBytes(#[SensitiveParameter] GdImage $image): string
    {
        // Rebuild the image from pixels, never pass through upstream bytes.
        imagesavealpha($image, true);
        ob_start();
        try {
            if (!imagepng($image, null, 6)) {
                throw new Failure(Failure::INVALID_RESPONSE);
            }

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
