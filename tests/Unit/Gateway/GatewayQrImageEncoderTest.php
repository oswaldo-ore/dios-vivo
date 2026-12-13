<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Infrastructure\Adapters\GatewayQrImageEncoder;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

function qrImageFixture(int $width = 33, int $height = 33): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, 0xffffff);
    imagefilledrectangle($image, 1, 1, $width - 2, $height - 2, 0);

    ob_start();
    try {
        imagepng($image);

        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

function qrDisplayPng(string $uri): GdImage
{
    $prefix = 'data:image/png;base64,';
    expect($uri)->toStartWith($prefix);
    $png = base64_decode(substr($uri, strlen($prefix)), true);
    expect($png)->toStartWith("\x89PNG\r\n\x1a\n");
    $image = imagecreatefromstring($png);
    expect($image)->toBeInstanceOf(GdImage::class);

    return $image;
}

function expectInvalidQrImage(#[SensitiveParameter] string $input): Failure
{
    try {
        (new GatewayQrImageEncoder())->toImage($input);
    } catch (Failure $failure) {
        expect($failure->reason)->toBe(Failure::INVALID_RESPONSE)
            ->and($failure->getMessage())->toBe('Gateway assistant request failed.')
            ->and($failure->getPrevious())->toBeNull();

        return $failure;
    }

    throw new LogicException('Expected the QR image to be rejected.');
}

it('locally validates and normalizes an existing PNG', function (string $prefix, bool $padded) {
    $base64 = base64_encode(qrImageFixture());
    $uri = (new GatewayQrImageEncoder())->toImage($prefix.($padded ? $base64 : rtrim($base64, '=')));
    $image = qrDisplayPng($uri);

    expect(imagesx($image))->toBe(33)->and(imagesy($image))->toBe(33)
        ->and(imagecolorat($image, 0, 0) & 0xffffff)->toBe(0xffffff)
        ->and(imagecolorat($image, 2, 2) & 0xffffff)->toBe(0);
})->with([
    'bare base64' => ['', true],
    'unpadded bare base64' => ['', false],
    'data URI' => ['data:image/png;base64,', true],
]);

it('normalizes other supported raster formats to PNG when the GD codec is available', function (string $mime, string $write) {
    if (!function_exists($write)) {
        $this->markTestSkipped('Optional GD raster codec unavailable.');
    }

    $source = imagecreatefromstring(qrImageFixture());
    ob_start();
    try {
        $write($source);
        $base64 = base64_encode(ob_get_contents());
    } finally {
        ob_end_clean();
    }

    $image = qrDisplayPng((new GatewayQrImageEncoder())->toImage('data:'.$mime.';base64,'.$base64));
    expect(imagesx($image))->toBe(33)->and(imagesy($image))->toBe(33);
})->with([
    'JPEG' => ['image/jpeg', 'imagejpeg'],
    'GIF' => ['image/gif', 'imagegif'],
    'WebP' => ['image/webp', 'imagewebp'],
]);

it('renders the QR matrix for the opaque raw payload into a local PNG', function (string $payload) {
    $uri = (new GatewayQrImageEncoder())->toImage($payload);
    $image = qrDisplayPng($uri);
    $matrix = Encoder::encode($payload, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
    $dimension = $matrix->getWidth();
    $module = 512 / ($dimension + 8);
    $mismatches = 0;

    for ($y = 0; $y < $dimension; ++$y) {
        for ($x = 0; $x < $dimension; ++$x) {
            $sample_x = (int) floor(($x + 4.5) * $module);
            $sample_y = (int) floor(($y + 4.5) * $module);
            $expected = $matrix->get($x, $y) === 1 ? 0 : 0xffffff;
            if ((imagecolorat($image, $sample_x, $sample_y) & 0xffffff) !== $expected) {
                ++$mismatches;
            }
        }
    }

    expect(imagesx($image))->toBe(512)->and(imagesy($image))->toBe(512)
        ->and(imagecolorat($image, (int) (3 * $module), (int) (4 * $module)) & 0xffffff)->toBe(0xffffff)
        ->and($mismatches)->toBe(0);
})->with([
    'opaque pairing payload' => ['2@syntheticPairingPayload,key/part+=,identity'],
    'UTF-8 is not transliterated' => ['2@synthetic,é🌱,key/part+='],
]);

it('rejects unsupported sources and invalid or oversized raw payloads', function (string $input) {
    expectInvalidQrImage($input);
})->with([
    'absolute remote URI' => ['https://not-contacted.example.test/qr'],
    'protocol-relative URI' => ['//not-contacted.example.test/qr.png'],
    'file URI' => ['file:///not-read.png'],
    'script URI' => ['javascript:synthetic-payload'],
    'literal SVG' => ['<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
    'SVG data URI' => ['data:image/svg+xml;base64,PHN2Zy8+'],
    'untyped data URI' => ['data:application/octet-stream;base64,UE5H'],
    'invalid binary payload' => ["2@\xff"],
    'control character' => ["2@synthetic\0test"],
    'empty payload' => [''],
    'whitespace only' => ['  '],
    'oversized raw payload' => [str_repeat('x', 2049)],
    'oversized input' => [str_repeat('x', 174_797)],
]);

it('rejects malformed explicit raster data rather than rendering it as a raw payload', function () {
    $png = qrImageFixture();
    $png_without_image_data = substr($png, 0, 33).substr($png, -12);
    foreach ([
        'data:image/png;base64,not-valid-@-base64',
        'data:image/png;base64,'.base64_encode('not an image'),
        'data:image/jpeg;base64,'.base64_encode($png),
        'data:image/png;base64,'.base64_encode($png_without_image_data),
        base64_encode($png_without_image_data),
        'data:image/png;base64,'.base64_encode($png.'<svg/>'),
        'data:image/png;base64,'.base64_encode($png.substr($png, -12)),
        'data:image/png;base64,'.base64_encode($png.str_repeat('x', 131_073 - strlen($png))),
    ] as $invalid) {
        expectInvalidQrImage($invalid);
    }
});

it('rejects images whose decoded dimensions exceed the pixel work limit', function (int $width, int $height) {
    expectInvalidQrImage('data:image/png;base64,'.base64_encode(qrImageFixture($width, $height)));
})->with([
    'excess width' => [1025, 3],
    'excess height' => [3, 1025],
]);

it('redacts the input from traces even with exception arguments enabled', function () {
    $secret = 'test-qr-secret';
    $input = 'data:image/png;base64,'.$secret;
    $previous = ini_set('zend.exception_ignore_args', '0');
    try {
        expect($previous)->not->toBeFalse();
        $failure = expectInvalidQrImage($input);
        expect($failure->getTraceAsString())->toContain(SensitiveParameterValue::class)->not->toContain($secret)
            ->and((string) $failure)->not->toContain($input)
            ->and($failure->getTrace()[0]['args'][0])->toBeInstanceOf(SensitiveParameterValue::class);
    } finally {
        if ($previous !== false) {
            ini_set('zend.exception_ignore_args', $previous);
        }
    }
});
