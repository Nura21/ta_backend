<?php

namespace App\Http\Requests\Author;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'birth_date' => ['nullable', 'date', 'before:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Author name is required.',
            'name.string' => 'Author name must be a valid string.',
            'name.max' => 'Author name may not exceed 150 characters.',
            'bio.string' => 'Author biography must be a valid string.',
            'bio.max' => 'Author biography may not exceed 2000 characters.',
            'birth_date.date' => 'Birth date must be a valid date (YYYY-MM-DD).',
            'birth_date.before' => 'Birth date must be a date before today.',
        ];
    }
}
