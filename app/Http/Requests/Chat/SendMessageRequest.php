<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('message');

        if (is_string($raw)) {
            $this->merge(['message' => trim($raw)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxChars = (int) config('chat.max_message_chars', 1000);

        return [
            'message' => ['required', 'string', 'min:1', "max:{$maxChars}"],
        ];
    }
}
