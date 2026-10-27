<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Http\Requests\Admin\EquipmentStoreRequest;
use App\Http\Requests\Admin\EquipmentUpdateRequest;
use App\Models\Equipment;
use App\Models\EquipmentDescription;
use App\Services\AuditLogService;
use App\Services\BulkActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $equipment = Equipment::with('descriptions')->orderBy('sort_order', 'asc')->get();
        $equipmentList = $equipment;
        return view('admin.equipment.index', compact('equipment', 'equipmentList'));
    }

    public function create()
    {
        return view('admin.equipment.form');
    }

    public function store(EquipmentStoreRequest $request)
    {
        DB::transaction(function () use ($request) {
            $e = Equipment::create([
                'image'              => $request->input('image'),
                'category'           => $request->input('category'),
                'quantity'           => $request->input('quantity', 1),
                'origin'             => $request->input('origin'),
                'operational_status' => $request->input('operational_status', 'Hoạt động tốt 100%'),
                'sort_order'         => $request->input('sort_order', 0),
                'status'             => $request->has('status') ? 1 : 0,
            ]);

            EquipmentDescription::create([
                'equipment_id' => $e->equipment_id,
                'language_id'  => 1,
                'name'         => $request->input('vi_name'),
                'specs'        => $request->input('vi_specs'),
                'description'  => $request->input('vi_description')
            ]);

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            EquipmentDescription::create([
                'equipment_id' => $e->equipment_id,
                'language_id'  => 2,
                'name'         => $enName,
                'specs'        => $request->input('en_specs'),
                'description'  => $request->input('en_description')
            ]);
        });

        return redirect()->route('admin.equipment.index')->with('success', 'Thiết bị & Cơ giới đã được thêm thành công!');
    }

    public function edit($id)
    {
        $equipment = Equipment::with('descriptions')->where('equipment_id', $id)->firstOrFail();
        return view('admin.equipment.edit', compact('equipment'));
    }

    public function update(EquipmentUpdateRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $e = Equipment::where('equipment_id', $id)->firstOrFail();
            $e->update([
                'image'              => $request->input('image', $e->image),
                'category'           => $request->input('category'),
                'quantity'           => $request->input('quantity', $e->quantity),
                'origin'             => $request->input('origin'),
                'operational_status' => $request->input('operational_status', $e->operational_status),
                'sort_order'         => $request->input('sort_order', $e->sort_order),
                'status'             => $request->has('status') ? 1 : 0,
            ]);

            $viData = [
                'name'        => $request->input('vi_name'),
                'specs'       => $request->input('vi_specs'),
                'description' => $request->input('vi_description')
            ];
            if (EquipmentDescription::where('equipment_id', $id)->where('language_id', 1)->exists()) {
                EquipmentDescription::where('equipment_id', $id)->where('language_id', 1)->update($viData);
            } else {
                EquipmentDescription::create(array_merge(['equipment_id' => $id, 'language_id' => 1], $viData));
            }

            $enName = $request->input('en_name') ?: $request->input('vi_name');
            $enData = [
                'name'        => $enName,
                'specs'       => $request->input('en_specs'),
                'description' => $request->input('en_description')
            ];
            if (EquipmentDescription::where('equipment_id', $id)->where('language_id', 2)->exists()) {
                EquipmentDescription::where('equipment_id', $id)->where('language_id', 2)->update($enData);
            } else {
                EquipmentDescription::create(array_merge(['equipment_id' => $id, 'language_id' => 2], $enData));
            }
        });

        return redirect()->route('admin.equipment.index')->with('success', 'Thiết bị đã được cập nhật!');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Equipment::where('equipment_id', $id)->delete();
            EquipmentDescription::where('equipment_id', $id)->delete();
        });

        AuditLogService::log('delete', 'equipment', (string) $id, ['scope' => 'single']);

        return redirect()->back()->with('success', 'Đã xóa thiết bị.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Equipment::class,
            $request->input('ids'),
            'equipment_id',
            function (Equipment $e) {
                EquipmentDescription::where('equipment_id', $e->equipment_id)->delete();
            },
            'thiết bị & cơ giới'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.equipment.index')->with('success', $result['message']);
    }
}
