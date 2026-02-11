<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Link;

class LinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Link::query();

        if ($request->has('group')) {
            $query->group($request->input('group'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $links = $query->ordered()->paginate($request->input('per_page', 15));

        return response()->json($links);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|string|max:500',
            'logo' => 'nullable|string',
            'description' => 'nullable|string',
            'group' => 'nullable|string|max:50',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $link = Link::create($validated);

        return response()->json(['data' => $link], 201);
    }

    public function show(Link $link): JsonResponse
    {
        return response()->json(['data' => $link]);
    }

    public function update(Request $request, Link $link): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'url' => 'sometimes|string|max:500',
            'logo' => 'nullable|string',
            'description' => 'nullable|string',
            'group' => 'nullable|string|max:50',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $link->update($validated);

        return response()->json(['data' => $link]);
    }

    public function destroy(Link $link): JsonResponse
    {
        $link->delete();
        return response()->json(null, 204);
    }
}
