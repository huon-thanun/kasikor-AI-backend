<?php

namespace App\Http\Requests\Auth;

use App\Services\Auth\PasswordRules;
use App\Services\Auth\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawPhone = $this->input('phone_number');

        if (is_string($rawPhone)) {
            $normalized = PhoneNumber::tryNormalize($rawPhone);

            if ($normalized !== null) {
                $this->merge(['phone_number' => $normalized]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || PhoneNumber::tryNormalize($value) === null) {
                        $fail('Please provide a valid Cambodian phone number.');
                    }
                },
                'unique:users,phone_number',
            ],
            'password' => PasswordRules::confirmed(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(
            [
                'phone_number.unique' => 'An account with this phone number already exists.',
            ],
            PasswordRules::messages('password')
        );
    }
}
