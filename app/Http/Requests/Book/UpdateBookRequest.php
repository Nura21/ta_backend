<?php

namespace App\Http\Requests\Book;

use App\Enums\TableName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
        $currentYear = (int) date('Y');
        $bookId = $this->route('id');

        return [
            'title' => ['required', 'string', 'max:200'],
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique(TableName::BOOKS->value, 'isbn')->ignore($bookId)],
            'published_year' => ['required', 'integer', 'digits:4', 'min:1450', 'max:'.$currentYear],
            'description' => ['nullable', 'string', 'max:5000'],
            'author_id' => ['required', 'integer', 'exists:'.TableName::AUTHORS->value.',id'],
            'publisher_id' => ['required', 'integer', 'exists:'.TableName::PUBLISHERS->value.',id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $currentYear = date('Y');

        return [
            'title.required' => 'Book title is required.',
            'title.string' => 'Book title must be a valid string.',
            'title.max' => 'Book title may not exceed 200 characters.',
            'isbn.string' => 'ISBN must be a valid string.',
            'isbn.max' => 'ISBN may not exceed 20 characters.',
            'isbn.unique' => 'A book with this ISBN already exists.',
            'published_year.required' => 'Published year is required.',
            'published_year.integer' => 'Published year must be a valid integer.',
            'published_year.digits' => 'Published year must be a 4-digit year.',
            'published_year.min' => 'Published year must be at least 1450.',
            'published_year.max' => "Published year may not be greater than {$currentYear}.",
            'description.string' => 'Description must be a valid string.',
            'description.max' => 'Description may not exceed 5000 characters.',
            'author_id.required' => 'An author must be selected for this book.',
            'author_id.integer' => 'Author ID must be a valid integer.',
            'author_id.exists' => 'The selected author does not exist.',
            'publisher_id.required' => 'A publisher must be selected for this book.',
            'publisher_id.integer' => 'Publisher ID must be a valid integer.',
            'publisher_id.exists' => 'The selected publisher does not exist.',
        ];
    }
}
