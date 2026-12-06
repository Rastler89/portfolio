<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Subida de imágenes desde el panel (portadas, fotos, imágenes del editor).
 * Se guardan en el disco "public" (storage/app/public, volumen persistente).
 */
class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            // Sin SVG: puede llevar scripts.
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:10240'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $path = $file->store('media/'.now()->format('Y/m'), 'public');
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [null, null];

        $media = Media::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $request->input('alt'),
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $media->id,
            'url' => $media->url(),
            'width' => $media->width,
            'height' => $media->height,
        ], 201);
    }
}
