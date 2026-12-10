<?php

namespace App\Http\Controllers;

use App\Actions\DeletePin;
use App\Actions\EditPin;
use App\Actions\EditPinImages;
use App\DTOs\EditPinDTO;
use App\Http\Requests\Pin\EditRequest;
use App\Http\Resources\PinResource;
use App\Http\Resources\TagResource;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PinController extends Controller
{
    public function get(Pin $pin): Response
    {
        $pin->load(['tags', 'images']);

        return response([
            'pin' => new PinResource($pin),
            'tags' => TagResource::collection(Tag::get()),
        ]);
    }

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

        return response(status: 201);
    }

    public function delete(Pin $pin, DeletePin $deletePin): Response
    {
        $deletePin->exec($pin);

        return response(status: 201);
    }
}
