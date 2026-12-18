<?php

use App\Services\Auth\PhoneNumber;

test('normalizes valid cambodian phone formats to E.164', function (string $input, string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected)
        ->and(PhoneNumber::tryNormalize($input))->toBe($expected);
})->with([
    'leading zero 8 digits' => ['012345678', '+85512345678'],
    'no prefix 8 digits' => ['12345678', '+85512345678'],
    'e164 8 digits' => ['+85512345678', '+85512345678'],
    'leading zero 9 digits' => ['0961234567', '+855961234567'],
    'no prefix 9 digits' => ['961234567', '+855961234567'],
    'e164 9 digits' => ['+855961234567', '+855961234567'],
    'with spaces' => ['012 345 678', '+85512345678'],
    'with hyphens' => ['+855-12-345-678', '+85512345678'],
]);

test('rejects invalid phone formats', function (string $invalid) {
    expect(PhoneNumber::tryNormalize($invalid))->toBeNull()
        ->and(fn () => PhoneNumber::normalize($invalid))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'whitespace' => ['   '],
    'foreign country code' => ['+66812345678'],
    'e164 with trunk zero' => ['+855012345678'],
    'missing plus on 855 prefix' => ['85512345678'],
    'too short' => ['0123456'],
    'too long' => ['01234567890'],
    'letters' => ['01234abcd'],
]);
