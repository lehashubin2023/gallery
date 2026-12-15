<?php

namespace App\Http\Requests\Tag;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class EditRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Allow the current title while rejecting titles used by other tags.
     *
     * @return array{title: list<string|Unique>}
     */
    public function rules(): array
    {
        assert($this->route('tag') instanceof Tag);

        return [
            'title' => [
                'required',
                'string',
                Rule::unique('tags')->ignoreModel($this->route('tag')), 
            ],
        ];
    }
}
