<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Ad;
use Modules\Content\Models\AdPosition;

class AdController extends Controller
{
    // 广告位管理
    public function positionIndex(): JsonResponse
    {
        $positions = AdPosition::with(['ads' => function ($query) {
            $query->active()->ordered();
        }])->get();

        return response()->json(['data' => $positions]);
    }

    public function positionStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:cms_ad_positions,slug',
            'description' => 'nullable|string',
            'width' => 'nullable|integer|min:0',
            'height' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $position = AdPosition::create($validated);

        return response()->json(['data' => $position], 201);
    }

    public function positionShow(AdPosition $position): JsonResponse
    {
        $position->load(['ads' => function ($query) {
            $query->ordered();
        }]);

        return response()->json(['data' => $position]);
    }

    public function positionUpdate(Request $request, AdPosition $position): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_ad_positions,slug,' . $position->id,
            'description' => 'nullable|string',
            'width' => 'nullable|integer|min:0',
            'height' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $position->update($validated);

        return response()->json(['data' => $position]);
    }

    public function positionDestroy(AdPosition $position): JsonResponse
    {
        $position->delete();
        return response()->json(null, 204);
    }

    // 广告管理
    public function index(Request $request): JsonResponse
    {
        $query = Ad::with('position');

        if ($request->has('position_id')) {
            $query->where('position_id', $request->input('position_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $ads = $query->ordered()->paginate($request->input('per_page', 15));

        return response()->json($ads);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'position_id' => 'required|exists:cms_ad_positions,id',
            'type' => 'nullable|string|in:image,html,code',
            'content' => 'required|string',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        $ad = Ad::create($validated);
        $ad->load('position');

        return response()->json(['data' => $ad], 201);
    }

    public function show(Ad $ad): JsonResponse
    {
        $ad->load('position');
        return response()->json(['data' => $ad]);
    }

    public function update(Request $request, Ad $ad): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'position_id' => 'sometimes|exists:cms_ad_positions,id',
            'type' => 'nullable|string|in:image,html,code',
            'content' => 'sometimes|string',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
            'sort' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        $ad->update($validated);
        $ad->load('position');

        return response()->json(['data' => $ad]);
    }

    public function destroy(Ad $ad): JsonResponse
    {
        $ad->delete();
        return response()->json(null, 204);
    }
}
