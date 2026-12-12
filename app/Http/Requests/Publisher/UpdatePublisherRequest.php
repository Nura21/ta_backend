<?php

namespace App\Http\Requests\Publisher;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublisherRequest extends FormRequest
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
            'address' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'url', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Publisher name is required.',
            'name.string' => 'Publisher name must be a valid string.',
            'name.max' => 'Publisher name may not exceed 150 characters.',
            'address.string' => 'Publisher address must be a valid string.',
            'address.max' => 'Publisher address may not exceed 1000 characters.',
            'website.url' => 'Publisher website must be a valid URL (e.g. https://example.com).',
            'website.max' => 'Publisher website may not exceed 255 characters.',
        ];
    }
}
