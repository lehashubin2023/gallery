<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tag\CreateRequest;
use App\Http\Requests\Tag\EditRequest;
use App\Models\Tag;

class TagController extends Controller
{
    public function create(CreateRequest $request)
    {
        Tag::create($request->validated());

        return response(status: 201);
    }

    public function edit(EditRequest $request, Tag $tag)
    {
        $tag->update($request->validated());

        return response(status: 201);
    }

    public function delete(Tag $tag)
    {
        $tag->delete();

        return response(status: 201);
    }
}
