<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\Auth\PasswordRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->user();
        $hasPassword = $user !== null && is_string($user->password) && $user->password !== '';

        return [
            'current_password' => $hasPassword ? ['required', 'string'] : ['nullable', 'string'],
            'password' => PasswordRules::confirmed(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User|null $user */
            $user = $this->user();

            if ($user === null || ! is_string($user->password) || $user->password === '') {
                return;
            }

            $currentPassword = $this->input('current_password');

            if (! is_string($currentPassword) || $currentPassword === '') {
                return;
            }

            if (! Hash::check($currentPassword, $user->password)) {
                $validator->errors()->add('current_password', 'The current password is incorrect.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return PasswordRules::messages('password');
    }
}
