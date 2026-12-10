<?php

namespace App\Http\Requests\Pin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|nullable|string|max:5000',
            'date' => 'sometimes|required|date_format:Y-m-d',
            'tags' => 'sometimes|array|max:100',
            'tags.*' => 'integer|distinct|exists:tags,id',
            // TODO: Review — optional full image order also defines removals and the cover.
            'image_order' => 'required_with:images|array|min:1|max:'.config('gallery.max_images_per_pin'),
            'image_order.*' => ['required', 'string', 'distinct', 'regex:/^(?:[1-9][0-9]*|new:(?:0|[1-9][0-9]*))$/'],
            'images' => 'sometimes|array|min:1|max:'.config('gallery.max_images_per_pin'),
            'images.*' => 'image|max:'.config('gallery.max_image_size_kb'),
        ];
    }
}
