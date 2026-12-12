<?php

namespace App\Http\Requests\Book;

use App\Enums\BookSortField;
use App\Enums\SortDirection;
use App\Enums\TableName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListBookRequest extends FormRequest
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'author_id' => ['nullable', 'integer', 'exists:'.TableName::AUTHORS->value.',id'],
            'publisher_id' => ['nullable', 'integer', 'exists:'.TableName::PUBLISHERS->value.',id'],
            'sort_by' => ['nullable', Rule::enum(BookSortField::class)],
            'sort_order' => ['nullable', Rule::enum(SortDirection::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Page number must be an integer.',
            'page.min' => 'Page number must be at least 1.',
            'per_page.integer' => 'Items per page must be an integer.',
            'per_page.min' => 'Items per page must be at least 1.',
            'per_page.max' => 'Items per page may not exceed 100.',
            'search.string' => 'Search keyword must be a valid string.',
            'search.max' => 'Search keyword may not exceed 100 characters.',
            'author_id.integer' => 'Author filter must be a valid integer ID.',
            'author_id.exists' => 'The selected author does not exist.',
            'publisher_id.integer' => 'Publisher filter must be a valid integer ID.',
            'publisher_id.exists' => 'The selected publisher does not exist.',
            'sort_by.Illuminate\Validation\Rules\Enum' => 'Sort field must be one of: title, published_year, created_at.',
            'sort_order.Illuminate\Validation\Rules\Enum' => 'Sort order must be either asc or desc.',
        ];
    }
}
