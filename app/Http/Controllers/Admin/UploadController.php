<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Bild-Upload aus dem Rich-Text-Editor.
 */
class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['image' => ImageUpload::rules(true)], [], ['image' => 'Bild']);

        $path = ImageUpload::store($request->file('image'), 'editor');

        return response()->json(['location' => Storage::disk('public')->url($path)], 201);
    }
}
