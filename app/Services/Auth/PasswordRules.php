<?php

namespace App\Services\Auth;

class PasswordRules
{
    /**
     * Validation rules matching the mobile app password checklist:
     * min 8 chars, >=1 uppercase letter, >=1 number, >=1 special character, confirmed.
     *
     * @return array<int, string>
     */
    public static function confirmed(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
            'regex:/[^A-Za-z0-9]/',
            'confirmed',
        ];
    }

    /**
     * Custom validation messages for password rules.
     *
     * @return array<string, string>
     */
    public static function messages(string $field = 'password'): array
    {
        return [
            "{$field}.min" => 'The password must be at least 8 characters.',
            "{$field}.regex" => 'The password must contain at least one uppercase letter, one number, and one special character.',
            "{$field}.confirmed" => 'The password confirmation does not match.',
        ];
    }
}
