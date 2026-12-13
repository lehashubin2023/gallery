<?php

namespace App\Http\Controllers;

use App\Actions\DeletePin;
use App\Actions\EditPin;
use App\Actions\EditPinImages;
use App\Actions\CreatePin;
use App\DTOs\CreatePinDTO;
use App\DTOs\EditPinDTO;
use App\Http\Requests\Pin\EditRequest;
use App\Http\Requests\Pin\CreateRequest;
use App\Http\Resources\PinResource;
use App\Http\Resources\TagResource;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

#[Prefix('pins')]
class PinController extends Controller
{
    #[Post('/', name: 'pins.create')]
    public function create(CreateRequest $request, CreatePin $createPin): Response 
    {
        $createPin->exec(
            CreatePinDTO::fromArray($request->toArray()), 
            $request->file('images')
        );

        return response([], status: 201);
    }

    #[Get('/{pin}', name: 'pins.get')]
    public function get(Pin $pin): Response
    {
        $pin->load(['tags', 'images']);

        return response([
            'pin' => new PinResource($pin)->resolve(),
            'tags' => TagResource::collection(Tag::get())->resolve(),
        ]);
    }

    #[Put('/{pin}', name: 'pins.edit')]
    public function edit(EditRequest $request, Pin $pin, EditPin $editPin, EditPinImages $editPinImages): Response
    {
        // TODO: Review — metadata, additions, deletions and order are saved atomically.
        DB::transaction(function () use ($request, $pin, $editPin, $editPinImages) {
            $pin = Pin::whereKey($pin->id)->lockForUpdate()->firstOrFail();
            if ($request->has('image_order')) {
                $editPinImages->exec($pin, $request->validated('image_order'), array_values($request->file('images', [])));
            }
            $editPin->exec($pin, EditPinDTO::fromArray($request->validated()));
        });

        return response([], status: 204); // TODO: check status
    }

    #[Delete('/{pin}', name: 'pins.delete')]
    public function delete(Pin $pin, DeletePin $deletePin): Response
    {
        $deletePin->exec($pin);

        return response([], status: 204);
    }
}
