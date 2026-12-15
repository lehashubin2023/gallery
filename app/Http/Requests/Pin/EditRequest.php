<?php

namespace App\Http\Requests\Pin;

use App\Actions\SeparateImagesByType;
use App\Models\Pin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class EditRequest extends FormRequest
{
    /** @var list<array{id: int, position: int}> */
    public array $newImages = [];

    /** @var list<array{id: int, position: int}> */
    public array $existingImages = [];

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
            'images' => 'sometimes|array|min:1|max:'.config('gallery.max_images_per_pin'),
            'images.*' => 'image|max:'.config('gallery.max_image_size_kb'),
            'image_order' => 'required_with:images|array|list|min:1|max:'.config('gallery.max_images_per_pin'),
            'image_order.*' => ['required', 'string', 'distinct', 'regex:/^(?:[1-9][0-9]*|new:(?:0|[1-9][0-9]*))$/'],
        ];
    }

    /** @return list<\Closure> */
    public function after(SeparateImagesByType $separateImagesByType): array
    {
        return [
            function (Validator $validator) use ($separateImagesByType): void {
                if ($validator->errors()->isNotEmpty() || ! $this->has('image_order')) {
                    return;
                }

                [$new, $existing] = $separateImagesByType->exec($this->validated('image_order'));

                if (collect($new)->pluck('id')->sort()->values()->all() !== array_keys($this->uploads())) {
                    $validator->errors()->add('image_order', 'Every uploaded image must appear exactly once in the order.');

                    return;
                }

                /** @var Pin $pin */
                $pin = $this->route('pin');
                if ($existing && $pin->images()->whereKey(array_column($existing, 'id'))->count() !== count($existing)) {
                    $validator->errors()->add('image_order', 'Every existing image must belong to this pin.');

                    return;
                }

                $this->newImages = $new;
                $this->existingImages = $existing;
            },
        ];
    }

    /** @return list<UploadedFile> */
    public function uploads(): array
    {
        return array_values($this->file('images', []));
    }
}
