<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Content\Models\Attachment;

class AttachmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Attachment::query();

        if ($request->has('attachable_type') && $request->has('attachable_id')) {
            $query->where('attachable_type', $request->input('attachable_type'))
                ->where('attachable_id', $request->input('attachable_id'));
        }

        $attachments = $query->latest()->paginate($request->input('per_page', 20));

        return response()->json($attachments);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:' . config('content.upload.max_size', 10240),
            'attachable_type' => 'nullable|string',
            'attachable_id' => 'nullable|integer',
        ]);

        $file = $request->file('file');
        $disk = config('content.upload.disk', 'public');
        $path = config('content.upload.path', 'content');

        $storedPath = $file->store($path . '/' . date('Y/m'), $disk);

        $attachment = Attachment::create([
            'name' => $file->getClientOriginalName(),
            'path' => $storedPath,
            'disk' => $disk,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'attachable_type' => $request->input('attachable_type'),
            'attachable_id' => $request->input('attachable_id'),
            'uploaded_by' => auth()->id(),
        ]);

        return response()->json(['data' => $attachment], 201);
    }

    public function destroy(Attachment $attachment): JsonResponse
    {
        $attachment->delete();
        return response()->json(null, 204);
    }
}
