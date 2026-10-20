<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\AwardStoreRequest;
use App\Http\Requests\Admin\AwardUpdateRequest;
use App\Models\Award;
use App\Models\AwardTranslation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AwardController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $awards = Award::with('translations')
            ->orderBy('sort_order', 'asc')
            ->orderBy('year_awarded', 'desc')
            ->paginate(15);

        return view('admin.awards.index', compact('awards'));
    }

    public function create()
    {
        return view('admin.awards.create');
    }

    public function store(AwardStoreRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request) {
            $award = Award::create([
                'badge_image'   => $validated['badge_image'] ?? null,
                'awarding_body' => $validated['awarding_body'] ?? 'Bộ Quốc Phòng',
                'year_awarded'  => $validated['year_awarded'] ?? date('Y'),
                'sort_order'    => $validated['sort_order'] ?? 0,
                'is_featured'   => $request->has('is_featured'),
                'is_active'     => $request->has('is_active'),
            ]);

            // VI translation
            AwardTranslation::create([
                'award_id'    => $award->id,
                'locale'      => 'vi',
                'title'       => $validated['title_vi'],
                'description' => $validated['description_vi'] ?? null,
            ]);

            // EN translation
            AwardTranslation::create([
                'award_id'    => $award->id,
                'locale'      => 'en',
                'title'       => $validated['title_en'] ?: $validated['title_vi'],
                'description' => $validated['description_en'] ?? null,
            ]);

            Log::info('Award / Order created', [
                'award_id' => $award->id,
                'user_id'  => auth()->id(),
            ]);
        });

        return redirect()->route('admin.awards.index')->with('success', 'Thêm danh hiệu / huân chương thành công!');
    }

    public function edit(int $id)
    {
        $award = Award::with('translations')->findOrFail($id);
        $transVi = $award->translation('vi');
        $transEn = $award->translation('en');

        return view('admin.awards.edit', compact('award', 'transVi', 'transEn'));
    }

    public function update(AwardUpdateRequest $request, int $id)
    {
        $award = Award::findOrFail($id);
        $validated = $request->validated();

        DB::transaction(function () use ($award, $validated, $request) {
            $award->update([
                'badge_image'   => $validated['badge_image'] ?? $award->badge_image,
                'awarding_body' => $validated['awarding_body'] ?? $award->awarding_body,
                'year_awarded'  => $validated['year_awarded'] ?? $award->year_awarded,
                'sort_order'    => $validated['sort_order'] ?? $award->sort_order,
                'is_featured'   => $request->has('is_featured'),
                'is_active'     => $request->has('is_active'),
            ]);

            AwardTranslation::updateOrCreate(
                ['award_id' => $award->id, 'locale' => 'vi'],
                ['title' => $validated['title_vi'], 'description' => $validated['description_vi'] ?? null]
            );

            AwardTranslation::updateOrCreate(
                ['award_id' => $award->id, 'locale' => 'en'],
                ['title' => $validated['title_en'] ?: $validated['title_vi'], 'description' => $validated['description_en'] ?? null]
            );

            Log::info('Award / Order updated', [
                'award_id' => $award->id,
                'user_id'  => auth()->id(),
            ]);
        });

        return redirect()->route('admin.awards.index')->with('success', 'Cập nhật danh hiệu / huân chương thành công!');
    }

    public function destroy(int $id)
    {
        $award = Award::findOrFail($id);
        $award->delete();

        Log::info('Award / Order deleted', [
            'award_id' => $id,
            'user_id'  => auth()->id(),
        ]);

        return redirect()->route('admin.awards.index')->with('success', 'Đã xóa danh hiệu thành công!');
    }

    public function bulkDelete(Request $request, \App\Services\BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Award::class,
            $request->input('ids'),
            'id',
            function (Award $award) {
                AwardTranslation::where('award_id', $award->id)->delete();
            },
            'danh hiệu / huân chương'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.awards.index')->with('success', $result['message']);
    }
}
