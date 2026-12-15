<?php

namespace App\Http\Requests\Pin;

use App\Actions\SeparateImagesByType;
use App\DTOs\ExistingPinImageDTO;
use App\DTOs\NewPinImageDTO;
use App\Models\Pin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class EditRequest extends FormRequest
{
    /** @var list<NewPinImageDTO> */
    public array $newImages = [];

    /** @var list<ExistingPinImageDTO> */
    public array $existingImages = [];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate pin fields and the syntax of each image reference before checking the order.
     *
     * @return array<string, string|list<string>>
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

    /**
     * Validate upload references and image ownership before exposing both DTO lists.
     *
     * @return list<\Closure(Validator): void>
     */
    public function after(SeparateImagesByType $separateImagesByType): array
    {
        return [
            function (Validator $validator) use ($separateImagesByType): void {
                if ($validator->errors()->isNotEmpty() || ! $this->has('image_order')) {
                    return;
                }

                $order = $this->validated('image_order');
                $uploads = array_values($this->validated('images', []));

                if (! $this->hasValidUploadOrder($order, $uploads)) {
                    $validator->errors()->add('image_order', 'Every uploaded image must appear exactly once in the order.');

                    return;
                }

                [$new, $existing] = $separateImagesByType->exec($order, $uploads);

                if (! $this->imagesBelongToPin($existing)) {
                    $validator->errors()->add('image_order', 'Every existing image must belong to this pin.');

                    return;
                }

                $this->newImages = $new;
                $this->existingImages = $existing;
            },
        ];
    }

    /**
     * Check that every uploaded file appears exactly once in the submitted order.
     *
     * @param  list<string>  $order
     * @param  list<UploadedFile>  $uploads
     */
    private function hasValidUploadOrder(array $order, array $uploads): bool
    {
        $newKeys = array_filter($order, fn (string $key) => str_starts_with($key, 'new:'));
        $expectedKeys = array_map(fn (int $index) => "new:$index", array_keys($uploads));

        return count($newKeys) === count($expectedKeys)
            && array_diff($expectedKeys, $newKeys) === [];
    }

    /**
     * Check that every retained image belongs to the pin being edited.
     *
     * @param  list<ExistingPinImageDTO>  $existing
     */
    private function imagesBelongToPin(array $existing): bool
    {
        if ($existing === []) {
            return true;
        }

        $pin = $this->route('pin');
        assert($pin instanceof Pin);

        return $pin->images()->whereKey(array_column($existing, 'id'))->count() === count($existing);
    }
}
