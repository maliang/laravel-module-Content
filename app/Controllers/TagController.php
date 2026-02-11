<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Tag;

class TagController extends Controller
{
    public function index(): JsonResponse
    {
        $tags = Tag::ordered()->get();
        return response()->json(['data' => $tags]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:cms_tags,slug',
            'color' => 'nullable|string|max:50',
            'sort' => 'nullable|integer',
        ]);

        $tag = Tag::create($validated);

        return response()->json(['data' => $tag], 201);
    }

    public function show(Tag $tag): JsonResponse
    {
        return response()->json(['data' => $tag]);
    }

    public function update(Request $request, Tag $tag): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_tags,slug,' . $tag->id,
            'color' => 'nullable|string|max:50',
            'sort' => 'nullable|integer',
        ]);

        $tag->update($validated);

        return response()->json(['data' => $tag]);
    }

    public function destroy(Tag $tag): JsonResponse
    {
        $tag->delete();
        return response()->json(null, 204);
    }
}
