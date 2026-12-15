<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate gallery filters and the pagination cursor.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'tags' => 'nullable|array|max:100',
            'tags.*' => 'int',
            'search_query' => 'nullable|string|max:255',
            'sort_by' => 'nullable|in:asc,desc',
            'last' => 'nullable|int',
        ];
    }
}
