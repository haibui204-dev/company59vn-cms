<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\HistoryStoreRequest;
use App\Http\Requests\Admin\HistoryUpdateRequest;
use App\Models\HistoryTimeline;
use App\Models\HistoryTimelineDescription;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoryController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $events = HistoryTimeline::with('descriptions')->orderBy('year', 'asc')->get();
        return view('admin.history.index', compact('events'));
    }

    public function create()
    {
        return view('admin.history.form');
    }

    public function store(HistoryStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $h = HistoryTimeline::create([
                'year'       => $request->input('year'),
                'image'      => $request->input('image'),
                'sort_order' => $request->input('sort_order', 0),
                'status'     => $request->has('status') ? 1 : 0,
            ]);

            HistoryTimelineDescription::create([
                'timeline_id' => $h->timeline_id,
                'language_id' => 1,
                'title'       => $request->input('vi_title'),
                'summary'     => $request->input('vi_summary'),
            ]);

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enSummary = $request->input('en_summary') ?: $request->input('vi_summary');

            HistoryTimelineDescription::create([
                'timeline_id' => $h->timeline_id,
                'language_id' => 2,
                'title'       => $enTitle,
                'summary'     => $enSummary,
            ]);
        });

        return redirect()->route('admin.history.index')->with('success', 'Sự kiện lịch sử đã được thêm thành công!');
    }

    public function edit($id)
    {
        $event = HistoryTimeline::with('descriptions')->where('timeline_id', $id)->firstOrFail();
        return view('admin.history.edit', compact('event'));
    }

    public function update(HistoryUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $h = HistoryTimeline::where('timeline_id', $id)->firstOrFail();
            $h->update([
                'year'       => $request->input('year'),
                'image'      => $request->input('image', $h->image),
                'sort_order' => $request->input('sort_order', $h->sort_order),
                'status'     => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'title'   => $request->input('vi_title'),
                'summary' => $request->input('vi_summary')
            ];
            if (HistoryTimelineDescription::where('timeline_id', $id)->where('language_id', 1)->exists()) {
                HistoryTimelineDescription::where('timeline_id', $id)->where('language_id', 1)->update($viData);
            } else {
                HistoryTimelineDescription::create(array_merge(['timeline_id' => $id, 'language_id' => 1], $viData));
            }

            $enTitle = $request->input('en_title') ?: $request->input('vi_title');
            $enSummary = $request->input('en_summary') ?: $request->input('vi_summary');
            $enData = [
                'title'   => $enTitle,
                'summary' => $enSummary
            ];
            if (HistoryTimelineDescription::where('timeline_id', $id)->where('language_id', 2)->exists()) {
                HistoryTimelineDescription::where('timeline_id', $id)->where('language_id', 2)->update($enData);
            } else {
                HistoryTimelineDescription::create(array_merge(['timeline_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.history.index')->with('success', 'Mốc lịch sử đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            HistoryTimeline::where('timeline_id', $id)->delete();
            HistoryTimelineDescription::where('timeline_id', $id)->delete();
        });
        return redirect()->back()->with('success', 'Đã xóa mốc lịch sử.');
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
            HistoryTimeline::class,
            $request->input('ids'),
            'timeline_id',
            function (HistoryTimeline $h) {
                HistoryTimelineDescription::where('timeline_id', $h->timeline_id)->delete();
            },
            'mốc lịch sử'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.history.index')->with('success', $result['message']);
    }
}
