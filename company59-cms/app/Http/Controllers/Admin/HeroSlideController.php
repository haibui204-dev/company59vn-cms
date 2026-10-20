<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\HeroSlide;
use App\Models\HeroSlideDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HeroSlideController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $slides = HeroSlide::with('descriptions')->orderBy('sort_order', 'asc')->get();
        return view('admin.hero-slides.index', compact('slides'));
    }

    public function create()
    {
        return view('admin.hero-slides.form');
    }

    public function store(Request $request)
    {
        $request->validate([
            'background_image' => 'required|string',
            'vi_title'         => 'required|string|max:255',
            'en_title'         => 'required|string|max:255',
        ], [
            'background_image.required' => 'Vui lòng chọn ảnh nền Hero Banner.',
            'vi_title.required'         => 'Vui lòng nhập tiêu đề slide (Tiếng Việt).',
            'en_title.required'         => 'Vui lòng nhập tiêu đề slide tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ]);

        DB::transaction(function () use ($request) {
            $slide = HeroSlide::create([
                'background_image' => $request->input('background_image'),
                'sort_order'       => $request->input('sort_order', 0),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            HeroSlideDescription::create([
                'hero_slide_id'      => $slide->hero_slide_id,
                'language_id'        => 1,
                'badge_text_1'       => $request->input('vi_b1'),
                'badge_icon_1'       => $request->input('b1_icon'),
                'badge_text_2'       => $request->input('vi_b2'),
                'badge_icon_2'       => $request->input('b2_icon'),
                'title'              => $request->input('vi_title'),
                'description'        => $request->input('vi_desc'),
                'cta_primary_text'   => $request->input('vi_btn1'),
                'cta_primary_link'   => $request->input('btn1_link'),
                'cta_primary_icon'   => $request->input('btn1_icon'),
                'cta_secondary_text' => $request->input('vi_btn2'),
                'cta_secondary_link' => $request->input('btn2_link')
            ]);

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            HeroSlideDescription::create([
                'hero_slide_id'      => $slide->hero_slide_id,
                'language_id'        => 2,
                'badge_text_1'       => $request->input('en_b1'),
                'badge_icon_1'       => $request->input('b1_icon'),
                'badge_text_2'       => $request->input('en_b2'),
                'badge_icon_2'       => $request->input('b2_icon'),
                'title'              => $enTitle,
                'description'        => $request->input('en_desc'),
                'cta_primary_text'   => $request->input('en_btn1'),
                'cta_primary_link'   => $request->input('btn1_link'),
                'cta_primary_icon'   => $request->input('btn1_icon'),
                'cta_secondary_text' => $request->input('en_btn2'),
                'cta_secondary_link' => $request->input('btn2_link')
            ]);
        });

        return redirect()->route('admin.hero-slides.index')->with('success', 'Slide Hero đã được thêm thành công!');
    }

    public function edit($id)
    {
        $slide = HeroSlide::with('descriptions')->where('hero_slide_id', $id)->firstOrFail();
        return view('admin.hero-slides.edit', compact('slide'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'vi_title' => 'required|string|max:255',
            'en_title' => 'required|string|max:255',
        ], [
            'vi_title.required' => 'Vui lòng nhập tiêu đề slide (Tiếng Việt).',
            'en_title.required' => 'Vui lòng nhập tiêu đề slide tiếng Anh (English Title) để đảm bảo tính song ngữ.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $slide = HeroSlide::where('hero_slide_id', $id)->firstOrFail();
            $slide->update([
                'background_image' => $request->input('background_image', $slide->background_image),
                'sort_order'       => $request->input('sort_order', $slide->sort_order),
                'status'           => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'badge_text_1'       => $request->input('vi_b1'),
                'badge_icon_1'       => $request->input('b1_icon'),
                'badge_text_2'       => $request->input('vi_b2'),
                'badge_icon_2'       => $request->input('b2_icon'),
                'title'              => $request->input('vi_title'),
                'description'        => $request->input('vi_desc'),
                'cta_primary_text'   => $request->input('vi_btn1'),
                'cta_primary_link'   => $request->input('btn1_link'),
                'cta_primary_icon'   => $request->input('btn1_icon'),
                'cta_secondary_text' => $request->input('vi_btn2'),
                'cta_secondary_link' => $request->input('btn2_link')
            ];
            if (HeroSlideDescription::where('hero_slide_id', $id)->where('language_id', 1)->exists()) {
                HeroSlideDescription::where('hero_slide_id', $id)->where('language_id', 1)->update($viData);
            } else {
                HeroSlideDescription::create(array_merge(['hero_slide_id' => $id, 'language_id' => 1], $viData));
            }

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enData = [
                'badge_text_1'       => $request->input('en_b1'),
                'badge_icon_1'       => $request->input('b1_icon'),
                'badge_text_2'       => $request->input('en_b2'),
                'badge_icon_2'       => $request->input('b2_icon'),
                'title'              => $enTitle,
                'description'        => $request->input('en_desc'),
                'cta_primary_text'   => $request->input('en_btn1'),
                'cta_primary_link'   => $request->input('btn1_link'),
                'cta_primary_icon'   => $request->input('btn1_icon'),
                'cta_secondary_text' => $request->input('en_btn2'),
                'cta_secondary_link' => $request->input('btn2_link')
            ];
            if (HeroSlideDescription::where('hero_slide_id', $id)->where('language_id', 2)->exists()) {
                HeroSlideDescription::where('hero_slide_id', $id)->where('language_id', 2)->update($enData);
            } else {
                HeroSlideDescription::create(array_merge(['hero_slide_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.hero-slides.index')->with('success', 'Slide Hero đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            HeroSlide::where('hero_slide_id', $id)->delete();
            HeroSlideDescription::where('hero_slide_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa slide.');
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
            HeroSlide::class,
            $request->input('ids'),
            'hero_slide_id',
            function (HeroSlide $slide) {
                HeroSlideDescription::where('hero_slide_id', $slide->hero_slide_id)->delete();
            },
            'slide hero'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.hero-slides.index')->with('success', $result['message']);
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
            HeroSlide::class,
            $request->input('ids'),
            (int) $request->input('status'),
            'status',
            'hero_slide_id',
            'slide hero'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.hero-slides.index')->with('success', $result['message']);
    }
}
