<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tag\CreateRequest;
use App\Http\Requests\Tag\EditRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;
use Illuminate\Http\Response;

#[Prefix('tags')]
class TagController extends Controller
{
    #[Post('/', name: 'tags.create')]
    public function create(CreateRequest $request): Response
    {
        $tag = Tag::create($request->validated());

        return response((new TagResource($tag))->resolve(), 201);
    }

    #[Put('/{tag}', name: 'tags.edit')]
    public function edit(EditRequest $request, Tag $tag): Response
    {
        $tag->update($request->validated());

        return response((new TagResource($tag))->resolve());
    }

    #[Delete('/{tag}', name: 'tags.delete')]
    public function delete(Tag $tag): Response
    {
        $tag->delete();

        return response([], status: 204);
    }
}
