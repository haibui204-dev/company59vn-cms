<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DataExchangeService;
use Illuminate\Http\Request;

class DataExchangeController extends Controller
{
    public function __construct(
        protected DataExchangeService $dataExchangeService
    ) {}

    /**
     * Export data for a given module as CSV.
     */
    public function export(Request $request, string $module)
    {
        $allowedModules = ['projects', 'congtrinhxaydung', 'investments', 'duandautu', 'news', 'equipment', 'formtuyendung', 'candidates', 'contact'];

        if (!in_array($module, $allowedModules)) {
            return redirect()->back()->with('error', 'Module không hợp lệ để xuất dữ liệu.');
        }

        return $this->dataExchangeService->exportCsv($module);
    }

    /**
     * Import equipment CSV.
     */
    public function importEquipment(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ], [
            'csv_file.required' => 'Vui lòng chọn tệp CSV để nhập dữ liệu.',
            'csv_file.mimes'    => 'Tệp phải có định dạng CSV hoặc TXT.',
            'csv_file.max'      => 'Dung lượng tệp không được vượt quá 10MB.',
        ]);

        $result = $this->dataExchangeService->importEquipmentCsv($request->file('csv_file'));

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }
}
