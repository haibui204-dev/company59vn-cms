<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImageUploadController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'image'  => 'required|file|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'module' => 'nullable|string|alpha_dash',
        ]);

        $file = $request->file('image');
        $module = $request->input('module', 'general');

        $validated = \App\Services\UploadValidator::validate($file, \App\Services\UploadValidator::IMAGE_ALLOW);
        if (!$validated) {
            return response()->json(['success' => false, 'message' => 'Tệp hình ảnh không hợp lệ.'], 422);
        }
        \App\Services\UploadValidator::reencode($file->getRealPath(), $validated['mime']);

        // Target directory under public/uploads/images/{module}/YYYY/MM
        $year = date('Y');
        $month = date('m');
        $relativeFolder = "uploads/images/{$module}/{$year}/{$month}";
        $destinationPath = public_path($relativeFolder);

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $originalName = $file->getClientOriginalName();
        $fileSize = $file->getSize() ?: 1024;
        $clientMime = $validated['mime'];
        $extension = $validated['ext'];

        $filename = Str::random(20) . '.' . $extension;

        $file->move($destinationPath, $filename);

        $relativePath = $relativeFolder . '/' . $filename;
        $fullPath = public_path($relativePath);

        $width = null;
        $height = null;
        $imageSize = @getimagesize($fullPath);
        if ($imageSize) {
            $width = $imageSize[0];
            $height = $imageSize[1];
            if (!empty($imageSize['mime'])) {
                $clientMime = $imageSize['mime'];
            }
        }

        // Auto-register into centralized media table
        DB::table('media')->insert([
            'uuid'       => (string) Str::uuid(),
            'disk'       => 'public',
            'file_path'  => $relativePath,
            'file_name'  => $originalName ?: $filename,
            'mime_type'  => $clientMime,
            'file_size'  => $fileSize,
            'width'      => $width,
            'height'     => $height,
            'alt_text'   => pathinfo($originalName, PATHINFO_FILENAME),
            'title'      => pathinfo($originalName, PATHINFO_FILENAME) ?: $filename,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'path'    => $relativePath,
            'url'     => asset($relativePath)
        ]);
    }
}
