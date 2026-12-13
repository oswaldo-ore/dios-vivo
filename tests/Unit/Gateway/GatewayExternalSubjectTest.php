<?php

declare(strict_types=1);

use App\Modules\Accounts\Domain\ValueObjects\GatewayExternalSubject;

it('parses canonical Gateway user IDs losslessly as decimal strings', function (string $userId) {
    $subject = GatewayExternalSubject::parse('dios-vivo:user:'.$userId);

    expect($subject)->toBeInstanceOf(GatewayExternalSubject::class)
        ->and($subject->userId)->toBe($userId);
})->with([
    'minimum' => '1',
    'ordinary ID' => '42',
    'nineteen digits' => '9999999999999999999',
    'unsigned maximum' => '18446744073709551615',
]);

it('rejects noncanonical or overflowing Gateway user subjects', function (string $subject) {
    expect(GatewayExternalSubject::parse($subject))->toBeNull();
})->with([
    'empty subject' => '',
    'missing prefix' => '42',
    'wrong prefix' => 'other:user:42',
    'different case' => 'Dios-vivo:user:42',
    'missing ID' => 'dios-vivo:user:',
    'zero' => 'dios-vivo:user:0',
    'leading zero' => 'dios-vivo:user:042',
    'negative' => 'dios-vivo:user:-42',
    'explicit plus' => 'dios-vivo:user:+42',
    'decimal point' => 'dios-vivo:user:42.0',
    'scientific notation' => 'dios-vivo:user:4e2',
    'leading whitespace' => ' dios-vivo:user:42',
    'internal whitespace' => 'dios-vivo:user: 42',
    'trailing newline' => "dios-vivo:user:42\n",
    'trailing NUL' => "dios-vivo:user:42\0",
    'non-ASCII digit' => "dios-vivo:user:4\u{0662}",
    'one above unsigned maximum' => 'dios-vivo:user:18446744073709551616',
    'too many digits' => 'dios-vivo:user:100000000000000000000',
]);

it('rejects raw inputs without coercing them to strings', function () {
    $stringable = new class implements Stringable
    {
        public function __toString(): string
        {
            return 'dios-vivo:user:42';
        }
    };

    foreach ([42, 42.0, true, null, ['dios-vivo:user:42'], $stringable] as $subject) {
        expect(GatewayExternalSubject::parse($subject))->toBeNull();
    }
});
