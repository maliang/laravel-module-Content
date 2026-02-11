<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Nav;
use Modules\Content\Models\NavItem;

class NavController extends Controller
{
    // 导航管理
    public function index(): JsonResponse
    {
        $navs = Nav::all();
        return response()->json(['data' => $navs]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:cms_navs,slug',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $nav = Nav::create($validated);

        return response()->json(['data' => $nav], 201);
    }

    public function show(Nav $nav): JsonResponse
    {
        $nav->load(['rootItems.children.children']);
        return response()->json(['data' => $nav]);
    }

    public function update(Request $request, Nav $nav): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_navs,slug,' . $nav->id,
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $nav->update($validated);

        return response()->json(['data' => $nav]);
    }

    public function destroy(Nav $nav): JsonResponse
    {
        $nav->delete();
        return response()->json(null, 204);
    }

    // 导航项管理
    public function itemIndex(Nav $nav): JsonResponse
    {
        $items = $nav->rootItems()->with('children.children')->get();
        return response()->json(['data' => $items]);
    }

    public function itemStore(Request $request, Nav $nav): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:cms_nav_items,id',
            'title' => 'required|string|max:255',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
            'icon' => 'nullable|string|max:100',
            'type' => 'nullable|string|in:custom,article,page,category',
            'linkable_id' => 'nullable|integer',
            'linkable_type' => 'nullable|string',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['nav_id'] = $nav->id;
        $item = NavItem::create($validated);

        return response()->json(['data' => $item], 201);
    }

    public function itemShow(NavItem $item): JsonResponse
    {
        $item->load('children');
        return response()->json(['data' => $item]);
    }

    public function itemUpdate(Request $request, NavItem $item): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:cms_nav_items,id',
            'title' => 'sometimes|string|max:255',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
            'icon' => 'nullable|string|max:100',
            'type' => 'nullable|string|in:custom,article,page,category',
            'linkable_id' => 'nullable|integer',
            'linkable_type' => 'nullable|string',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $item->update($validated);

        return response()->json(['data' => $item]);
    }

    public function itemDestroy(NavItem $item): JsonResponse
    {
        $item->delete();
        return response()->json(null, 204);
    }

    public function itemSort(Request $request, Nav $nav): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:cms_nav_items,id',
            'items.*.sort' => 'required|integer',
            'items.*.parent_id' => 'nullable|exists:cms_nav_items,id',
        ]);

        foreach ($validated['items'] as $itemData) {
            NavItem::where('id', $itemData['id'])
                ->where('nav_id', $nav->id)
                ->update([
                    'sort' => $itemData['sort'],
                    'parent_id' => $itemData['parent_id'] ?? null,
                ]);
        }

        return response()->json(['message' => 'success']);
    }
}
