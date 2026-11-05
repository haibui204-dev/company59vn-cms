<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Services\BulkActionService;
use App\Services\PathContainment;
use App\Services\Uploads\VirusScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index(Request $request)
    {
        $query = DB::table('media')->orderBy('created_at', 'desc');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $q = is_string($q) ? trim($q) : '';
            $search = '%' . $q . '%';
            $query->where(function ($w) use ($search) {
                $w->where('file_name', 'like', $search)
                  ->orWhere('title', 'like', $search)
                  ->orWhere('alt_text', 'like', $search)
                  ->orWhere('file_path', 'like', $search);
            });
        }

        if ($request->filled('type')) {
            $query->where('mime_type', 'like', $request->type . '%');
        }

        $mediaList = $query->paginate(24);

        return view('admin.media.index', compact('mediaList'));
    }

    public function api(Request $request)
    {
        $query = DB::table('media')->orderBy('created_at', 'desc');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $q = is_string($q) ? trim($q) : '';
            $search = '%' . $q . '%';
            $query->where(function ($w) use ($search) {
                $w->where('file_name', 'like', $search)
                  ->orWhere('title', 'like', $search)
                  ->orWhere('alt_text', 'like', $search)
                  ->orWhere('file_path', 'like', $search);
            });
        }

        if ($request->filled('folder') && $request->folder !== 'all') {
            $folder = $request->input('folder');
            $folder = is_string($folder) ? trim($folder) : '';
            $query->where('file_path', 'like', '%' . $folder . '%');
        }

        if ($request->filled('type') && $request->type === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        }

        $limit = min((int) $request->input('limit', 60), 120);
        $items = $query->limit($limit)->get()->map(function ($item) {
            $item->url = asset($item->file_path);
            $item->formatted_size = $item->file_size ? round($item->file_size / 1024, 1) . ' KB' : '';
            return $item;
        });

        return response()->json([
            'success' => true,
            'data'    => $items,
            'count'   => $items->count(),
        ]);
    }

    public function upload(Request $request, VirusScanner $virusScanner)
    {
        $request->validate([
            'file'     => 'required|file|mimes:jpeg,jpg,png,gif,webp,pdf|max:10240',
            'alt_text' => 'nullable|string|max:255',
            'title'    => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');
        $validated = \App\Services\UploadValidator::normalize($file, \App\Services\UploadValidator::MEDIA_ALLOW);
        if (!$validated) {
            return redirect()->back()->withErrors(['file' => 'Tệp không hợp lệ hoặc không được hỗ trợ.'])->withInput();
        }

        // B-12: malware scan hook for PDFs (disabled by default; fail closed).
        $virusScanner->assertClean($file, 'file');

        $uuid = (string) Str::uuid();
        $ext = $validated['ext'];
        $originalName = $file->getClientOriginalName();
        $serverMime = $validated['mime'];

        $fileName = $uuid . '.' . $ext;
        $destPath = 'uploads/' . date('Y/m');
        $targetDir = public_path($destPath);

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $fileName);
        $fullRelativePath = $destPath . '/' . $fileName;

        $fileSize = filesize(public_path($fullRelativePath)) ?: 1024;

        $width = null;
        $height = null;
        if (str_starts_with($serverMime, 'image/')) {
            $imageSize = @getimagesize(public_path($fullRelativePath));
            if ($imageSize) {
                $width = $imageSize[0];
                $height = $imageSize[1];
            }
        }

        $mediaId = DB::table('media')->insertGetId([
            'uuid'       => $uuid,
            'disk'       => 'public',
            'file_path'  => $fullRelativePath,
            'file_name'  => $originalName,
            'mime_type'  => $serverMime,
            'file_size'  => $fileSize,
            'width'      => $width,
            'height'     => $height,
            'alt_text'   => $request->input('alt_text'),
            'title'      => $request->input('title') ?: $originalName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Media asset uploaded', [
            'media_id'  => $mediaId,
            'file_path' => $fullRelativePath,
            'user_id'   => auth()->id(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'media'   => [
                    'id'        => $mediaId,
                    'file_path' => $fullRelativePath,
                    'file_name' => $originalName,
                    'url'       => asset($fullRelativePath),
                ]
            ], 201);
        }

        return redirect()->route('admin.media.index')->with('success', 'Tải tệp tin lên thành công!');
    }

    public function sync()
    {
        $existingPaths = DB::table('media')->pluck('file_path')->flip()->toArray();
        $targetFolders = [public_path('uploads'), public_path('images')];
        $syncedCount = 0;

        $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

        foreach ($targetFolders as $folder) {
            if (!is_dir($folder)) continue;

            $dirIterator = new \RecursiveDirectoryIterator($folder, \RecursiveDirectoryIterator::SKIP_DOTS);
            $iterator = new \RecursiveIteratorIterator($dirIterator);

            foreach ($iterator as $file) {
                if (!$file->isFile()) continue;

                $filename = $file->getFilename();
                if (str_starts_with($filename, '.')) continue; // skip .gitkeep, .htaccess

                $ext = strtolower($file->getExtension());
                if (!in_array($ext, $validExtensions)) continue;

                $relPath = str_replace(public_path() . DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relPath = str_replace('\\', '/', $relPath);

                if (isset($existingPaths[$relPath])) continue;

                $fileSize = $file->getSize() ?: 1024;
                $width = null;
                $height = null;
                $mimeType = match($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',

                    'pdf' => 'application/pdf',
                    default => 'application/octet-stream',
                };

                if (str_starts_with($mimeType, 'image/') && $ext !== 'svg') {
                    $sizeInfo = @getimagesize($file->getPathname());
                    if ($sizeInfo) {
                        $width = $sizeInfo[0];
                        $height = $sizeInfo[1];
                        if (!empty($sizeInfo['mime'])) {
                            $mimeType = $sizeInfo['mime'];
                        }
                    }
                }

                DB::table('media')->insert([
                    'uuid'       => (string) Str::uuid(),
                    'disk'       => 'public',
                    'file_path'  => $relPath,
                    'file_name'  => $filename,
                    'mime_type'  => $mimeType,
                    'file_size'  => $fileSize,
                    'width'      => $width,
                    'height'     => $height,
                    'alt_text'   => pathinfo($filename, PATHINFO_FILENAME),
                    'title'      => pathinfo($filename, PATHINFO_FILENAME),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $existingPaths[$relPath] = true;
                $syncedCount++;
            }
        }

        return redirect()->route('admin.media.index')->with('success', "Đã đồng bộ thành công {$syncedCount} tệp tin media mới vào Thư viện!");
    }

    public function destroy(int $id)
    {
        $media = DB::table('media')->where('id', $id)->first();
        if (!$media) {
            return redirect()->back()->withErrors(['error' => 'Tệp tin không tồn tại.']);
        }

        $filePath = $media->file_path;
        $candidate = $filePath ? PathContainment::publicPath($filePath, ['uploads', 'images']) : null;
        if ($candidate && is_file($candidate)) {
            @unlink($candidate);
        }

        DB::table('media')->where('id', $id)->delete();

        Log::info('Media asset deleted', [
            'media_id'  => $id,
            'file_path' => $media->file_path,
            'user_id'   => auth()->id(),
        ]);

        return redirect()->route('admin.media.index')->with('success', 'Đã xóa tệp tin thành công!');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            'media',
            $request->input('ids'),
            'id',
            function ($record) {
                $filePath = is_object($record) ? ($record->file_path ?? null) : null;
                $candidate = $filePath ? PathContainment::publicPath($filePath, ['uploads', 'images']) : null;
                if ($candidate && is_file($candidate)) {
                    @unlink($candidate);
                }
            },
            'tệp tin media'
        );

        if ($request->wantsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()->route('admin.media.index')->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }
}
