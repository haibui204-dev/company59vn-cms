<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\Video;
use App\Models\VideoDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VideoController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $videos = Video::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.videos.index', compact('videos'));
    }

    public function create()
    {
        return view('admin.videos.form');
    }

    public function store(Request $request)
    {
        $request->validate([
            'vi_name'    => 'required|string|max:255',
            'en_name'    => 'required|string|max:255',
            'video_type' => 'required|in:youtube,mp4,webm',
        ], [
            'vi_name.required'    => 'Vui lòng nhập tên video (Tiếng Việt).',
            'en_name.required'    => 'Vui lòng nhập tên video tiếng Anh (English Title) để đảm bảo tính song ngữ.',
            'video_type.required' => 'Vui lòng chọn loại video.',
        ]);

        DB::transaction(function () use ($request) {
            $v = Video::create([
                'image_poster'   => $request->input('image_poster'),
                'video_type'     => $request->input('video_type'),
                'youtube_script' => $this->validatedYoutubeUrl($request->input('youtube_script')),
                'filename_mp4'   => $request->input('filename_mp4'),
                'filename_webm'  => $request->input('filename_webm'),
                'isftp'          => $request->has('isftp') ? 1 : 0,
                'ishome'         => $request->has('ishome') ? 1 : 0,
                'sort_order'     => $request->input('sort_order', 0),
                'status'         => $request->has('status') ? 1 : 0,
            ]);

            VideoDescription::create([
                'video_id'    => $v->video_id,
                'language_id' => 1,
                'name'        => $request->input('vi_name'),
                'description' => $request->input('vi_desc')
            ]);

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            VideoDescription::create([
                'video_id'    => $v->video_id,
                'language_id' => 2,
                'name'        => $enName,
                'description' => $request->input('en_desc')
            ]);
        });

        return redirect()->route('admin.videos.index')->with('success', 'Video đã được thêm!');
    }

    public function edit($id)
    {
        $video = Video::with('descriptions')->where('video_id', $id)->firstOrFail();
        return view('admin.videos.edit', compact('video'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'vi_name'    => 'required|string|max:255',
            'en_name'    => 'required|string|max:255',
            'video_type' => 'sometimes|in:youtube,mp4,webm',
            'youtube_script' => 'nullable|string|max:500',
        ], [
            'vi_name.required' => 'Vui lòng nhập tên video (Tiếng Việt).',
            'en_name.required' => 'Vui lòng nhập tên video tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $v = Video::where('video_id', $id)->firstOrFail();
            $v->update([
                'image_poster'   => $request->input('image_poster', $v->image_poster),
                'video_type'     => $request->input('video_type', $v->video_type),
                'youtube_script' => $request->has('youtube_script')
                    ? $this->validatedYoutubeUrl($request->input('youtube_script'))
                    : $v->youtube_script,
                'filename_mp4'   => $request->input('filename_mp4'),
                'filename_webm'  => $request->input('filename_webm'),
                'ishome'         => $request->has('ishome') ? 1 : 0,
                'sort_order'     => $request->input('sort_order', $v->sort_order),
                'status'         => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'name'        => $request->input('vi_name'),
                'description' => $request->input('vi_desc')
            ];
            if (VideoDescription::where('video_id', $id)->where('language_id', 1)->exists()) {
                VideoDescription::where('video_id', $id)->where('language_id', 1)->update($viData);
            } else {
                VideoDescription::create(array_merge(['video_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enData = [
                'name'        => $enName,
                'description' => $request->input('en_desc')
            ];
            if (VideoDescription::where('video_id', $id)->where('language_id', 2)->exists()) {
                VideoDescription::where('video_id', $id)->where('language_id', 2)->update($enData);
            } else {
                VideoDescription::create(array_merge(['video_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.videos.index')->with('success', 'Video đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Video::where('video_id', $id)->delete();
            VideoDescription::where('video_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa video.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Video::class,
            $request->input('ids'),
            'video_id',
            function (Video $v) {
                VideoDescription::where('video_id', $v->video_id)->delete();
            },
            'video'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.videos.index')->with('success', $result['message']);
    }

    public function bulkStatus(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $result = $bulkService->executeBulkStatusToggle(
            Video::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'video_id',
            'video'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.videos.index')->with('success', $result['message']);
    }

    /**
     * Validate and sanitize a YouTube embed URL. Returns null for anything
     * that is not a youtube.com / youtube-nocookie.com embed URL.
     */
    protected function validatedYoutubeUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 500) {
            return null;
        }
        $parts = parse_url($value);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || !empty($parts['user']) || !empty($parts['pass'])) {
            return null;
        }
        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }
        $host = strtolower($parts['host']);
        if (!in_array($host, ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
            return null;
        }
        if (!str_starts_with($parts['path'] ?? '', '/embed/')) {
            return null;
        }
        return $value;
    }
}
