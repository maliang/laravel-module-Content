<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Page;

class PageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Page::query();

        if ($request->boolean('tree')) {
            $pages = $query->root()->ordered()->with('children')->get();
        } else {
            if ($request->has('status')) {
                $query->where('status', $request->input('status'));
            }

            $sortField = $request->input('sort_field', 'sort');
            $sortOrder = $request->input('sort_order', 'asc');
            $query->orderBy($sortField, $sortOrder);

            $perPage = $request->input('per_page', config('content.page.per_page', 15));
            return response()->json($query->paginate($perPage));
        }

        return response()->json(['data' => $pages]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:cms_pages,slug',
            'content' => 'nullable|string',
            'template' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:cms_pages,id',
            'sort' => 'nullable|integer',
            'status' => 'nullable|string|in:draft,published',
            'meta' => 'nullable|array',
        ]);

        $page = Page::create($validated);

        return response()->json(['data' => $page], 201);
    }

    public function show(Page $page): JsonResponse
    {
        $page->load('children');
        return response()->json(['data' => $page]);
    }

    public function update(Request $request, Page $page): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_pages,slug,' . $page->id,
            'content' => 'nullable|string',
            'template' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:cms_pages,id',
            'sort' => 'nullable|integer',
            'status' => 'nullable|string|in:draft,published',
            'meta' => 'nullable|array',
        ]);

        $page->update($validated);

        return response()->json(['data' => $page]);
    }

    public function destroy(Page $page): JsonResponse
    {
        $page->delete();
        return response()->json(null, 204);
    }

    public function publish(Page $page): JsonResponse
    {
        $page->update(['status' => 'published']);
        return response()->json(['data' => $page]);
    }

    public function unpublish(Page $page): JsonResponse
    {
        $page->update(['status' => 'draft']);
        return response()->json(['data' => $page]);
    }
}
