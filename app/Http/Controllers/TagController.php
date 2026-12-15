<?php

namespace App\Http\Controllers;

use App\DTOs\TagDTO;
use App\Http\Requests\Tag\CreateRequest;
use App\Http\Requests\Tag\EditRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Http\Response;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

#[Prefix('tags')]
class TagController extends Controller
{
    /**
     * Create a tag and return its ID and title.
     */
    #[Post('/', name: 'tags.create')]
    public function create(CreateRequest $request): Response
    {
        $dto = new TagDTO($request->validated('title'));
        $tag = Tag::create($dto->toArray());

        return response((new TagResource($tag))->resolve(), 201);
    }

    /**
     * Rename the tag and return its updated representation.
     */
    #[Put('/{tag}', name: 'tags.edit')]
    public function edit(EditRequest $request, Tag $tag): Response
    {
        $dto = new TagDTO($request->validated('title'));
        $tag->update($dto->toArray());

        return response((new TagResource($tag))->resolve());
    }

    /**
     * Remove the tag and its assignments while keeping the associated pins.
     */
    #[Delete('/{tag}', name: 'tags.delete')]
    public function delete(Tag $tag): Response
    {
        $tag->delete();

        return response([], status: 204);
    }
}
