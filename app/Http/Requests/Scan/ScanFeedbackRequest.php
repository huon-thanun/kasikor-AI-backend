<?php

namespace App\Http\Requests\Scan;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ScanFeedbackRequest extends FormRequest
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
        return [
            'correct' => ['required', 'boolean'],
            'correct_label_key' => ['nullable', 'string', 'exists:diseases,label_key'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
