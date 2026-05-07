<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Traits\HasUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateImageController extends Controller
{
    use HasUploads;

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|max:5120',
        ]);

        try {
            $file = $request->file('image');
            $path = $this->storePublicUpload($file, 'template-images');
            $url = asset($path);

            return response()->json([
                'url' => $url, // JS expects 'url'
                'location' => $url, // TinyMCE often expects 'location'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to upload image: ' . $e->getMessage(),
            ], 500);
        }
    }
}
