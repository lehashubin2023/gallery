<?php

namespace App\Http\Controllers;

use App\Actions\CreatePin;
use App\Actions\DeletePin;
use App\Actions\EditPin;
use App\Actions\EditPinImages;
use App\DTOs\CreatePinDTO;
use App\DTOs\EditPinDTO;
use App\Http\Requests\Pin\CreateRequest;
use App\Http\Requests\Pin\EditRequest;
use App\Http\Resources\PinResource;
use App\Http\Resources\TagResource;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Http\Response;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

#[Prefix('pins')]
class PinController extends Controller
{
    /**
     * Create a pin from the validated metadata, tags and uploads.
     */
    #[Post('/', name: 'pins.create')]
    public function create(CreateRequest $request, CreatePin $createPin): Response
    {
        $createPin->exec(CreatePinDTO::fromArray($request->validated()));

        return response([], status: 201);
    }

    /**
     * Return the pin with ordered images, assigned tags and all available tags.
     */
    #[Get('/{pin}', name: 'pins.get')]
    public function get(Pin $pin): Response
    {
        $pin->load(['tags', 'images']);

        return response([
            'pin' => new PinResource($pin)->resolve(),
            'tags' => TagResource::collection(Tag::get())->resolve(),
        ]);
    }

    /**
     * Save the pin and apply image changes only when the request includes an image order.
     */
    #[Put('/{pin}', name: 'pins.edit')]
    public function edit(EditRequest $request, Pin $pin, EditPin $editPin, EditPinImages $editPinImages): Response
    {
        $editPin->exec($pin, EditPinDTO::fromArray($request->validated()));

        if ($request->has('image_order')) {
            $editPinImages->exec(
                $pin,
                $request->newImages,
                $request->existingImages,
            );
        }

        return response([], status: 204);
    }

    /**
     * Remove the pin and its images.
     */
    #[Delete('/{pin}', name: 'pins.delete')]
    public function delete(Pin $pin, DeletePin $deletePin): Response
    {
        $deletePin->exec($pin);

        return response([], status: 204);
    }
}
