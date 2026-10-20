<?php

namespace App\Services;

use App\Models\Congtrinhxaydung;
use App\Models\Contact;
use App\Models\Duandautu;
use App\Models\Equipment;
use App\Models\EquipmentDescription;
use App\Models\Formtuyendung;
use App\Models\News;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExchangeService
{
    /**
     * Export module dataset as an Excel-ready UTF-8 BOM CSV Stream.
     */
    public function exportCsv(string $module): StreamedResponse
    {
        $filename = 'export_' . $module . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($module) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Microsoft Excel Vietnamese character compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            switch ($module) {
                case 'projects':
                case 'congtrinhxaydung':
                    $this->streamProjects($handle);
                    break;
                case 'investments':
                case 'duandautu':
                    $this->streamInvestments($handle);
                    break;
                case 'news':
                    $this->streamNews($handle);
                    break;
                case 'equipment':
                    $this->streamEquipment($handle);
                    break;
                case 'formtuyendung':
                case 'candidates':
                    $this->streamCandidates($handle);
                    break;
                case 'contact':
                    $this->streamContacts($handle);
                    break;
                default:
                    fputcsv($handle, ['Lỗi: Module không hỗ trợ xuất dữ liệu']);
                    break;
            }

            fclose($handle);
        }, 200, $headers);
    }

    protected function streamProjects($handle): void
    {
        fputcsv($handle, ['Mã ID', 'Tên công trình (VI)', 'Tên tiếng Anh (EN)', 'Danh mục', 'Địa điểm', 'Quy mô', 'Năm hoàn thành', 'Thứ tự', 'Trạng thái']);
        
        Congtrinhxaydung::with(['descriptions', 'category.descriptions'])
            ->chunk(100, function ($projects) use ($handle) {
                foreach ($projects as $p) {
                    $viDesc = $p->descriptions->firstWhere('language_id', 1);
                    $enDesc = $p->descriptions->firstWhere('language_id', 2);
                    $catName = $p->category?->descriptions->firstWhere('language_id', 1)?->name ?? 'Không phân loại';

                    fputcsv($handle, [
                        $p->congtrinhxaydung_id,
                        $viDesc?->name ?? '',
                        $enDesc?->name ?? '',
                        $catName,
                        $p->location ?? '',
                        $p->scale ?? '',
                        $p->completion_year ?? '',
                        $p->sort_order ?? 0,
                        $p->status == 1 ? 'Hiển thị' : 'Ẩn',
                    ]);
                }
            });
    }

    protected function streamInvestments($handle): void
    {
        fputcsv($handle, ['Mã ID', 'Tên dự án đầu tư (VI)', 'Tên tiếng Anh (EN)', 'Địa điểm', 'Diện tích đất', 'Tổng mức đầu tư', 'Tiến độ thực hiện', 'Thứ tự', 'Trạng thái']);

        Duandautu::with('descriptions')
            ->chunk(100, function ($investments) use ($handle) {
                foreach ($investments as $inv) {
                    $viDesc = $inv->descriptions->firstWhere('language_id', 1);
                    $enDesc = $inv->descriptions->firstWhere('language_id', 2);

                    fputcsv($handle, [
                        $inv->duandautu_id,
                        $viDesc?->name ?? '',
                        $enDesc?->name ?? '',
                        $inv->location ?? '',
                        $inv->land_area ?? '',
                        $inv->total_capital ?? '',
                        $inv->project_status ?? '',
                        $inv->sort_order ?? 0,
                        $inv->status == 1 ? 'Hiển thị' : 'Ẩn',
                    ]);
                }
            });
    }

    protected function streamNews($handle): void
    {
        fputcsv($handle, ['Mã ID', 'Tiêu đề bài viết (VI)', 'Tiêu đề tiếng Anh (EN)', 'Danh mục', 'Lượt xem', 'Ngày đăng', 'Thứ tự', 'Trạng thái']);

        News::with(['descriptions', 'category.descriptions'])
            ->chunk(100, function ($articles) use ($handle) {
                foreach ($articles as $art) {
                    $viDesc = $art->descriptions->firstWhere('language_id', 1);
                    $enDesc = $art->descriptions->firstWhere('language_id', 2);
                    $catName = $art->category?->descriptions->firstWhere('language_id', 1)?->name ?? 'Tin chung';

                    fputcsv($handle, [
                        $art->news_id,
                        $viDesc?->name ?? '',
                        $enDesc?->name ?? '',
                        $catName,
                        $art->viewed ?? 0,
                        $art->date_added ?? '',
                        $art->sort_order ?? 0,
                        $art->status == 1 ? 'Hiển thị' : 'Ẩn',
                    ]);
                }
            });
    }

    protected function streamEquipment($handle): void
    {
        fputcsv($handle, ['Mã ID', 'Tên thiết bị (VI)', 'Tên tiếng Anh (EN)', 'Hãng SX / Model', 'Số lượng', 'Thông số kỹ thuật', 'Năm sản xuất', 'Trạng thái']);

        Equipment::with('descriptions')
            ->chunk(100, function ($items) use ($handle) {
                foreach ($items as $eq) {
                    $viDesc = $eq->descriptions->firstWhere('language_id', 1);
                    $enDesc = $eq->descriptions->firstWhere('language_id', 2);

                    fputcsv($handle, [
                        $eq->equipment_id,
                        $viDesc?->name ?? '',
                        $enDesc?->name ?? '',
                        $eq->manufacturer ?? '',
                        $eq->quantity ?? 1,
                        $eq->capacity ?? '',
                        $eq->year_made ?? '',
                        $eq->status == 1 ? 'Hoạt động' : 'Tạm dừng',
                    ]);
                }
            });
    }

    protected function streamCandidates($handle): void
    {
        fputcsv($handle, ['Mã HS', 'Họ và tên ứng viên', 'Email', 'Số điện thoại', 'Vị trí ứng tuyển', 'Tệp CV', 'Ghi chú / Thư xin việc', 'Ngày nộp']);

        Formtuyendung::with('recruitment.descriptions')
            ->chunk(100, function ($submissions) use ($handle) {
                foreach ($submissions as $sub) {
                    $jobTitle = $sub->recruitment?->descriptions->firstWhere('language_id', 1)?->title ?? 'Vị trí chung';

                    fputcsv($handle, [
                        $sub->formtuyendung_id,
                        $this->csvCell($sub->fullname ?? ''),
                        $this->csvCell($sub->email ?? ''),
                        $this->csvCell($sub->phone ?? ''),
                        $this->csvCell($jobTitle),
                        $this->csvCell($sub->cv_file ?? 'Không có tệp'),
                        $this->csvCell($sub->note ?? ''),
                        $sub->created_at ? $sub->created_at->format('d/m/Y H:i') : '',
                    ]);
                }
            });
    }

    protected function streamContacts($handle): void
    {
        fputcsv($handle, ['Mã ID', 'Họ và tên người gửi', 'Email', 'Số điện thoại', 'Tiêu đề liên hệ', 'Nội dung thông điệp', 'Địa chỉ', 'Ngày gửi']);

        Contact::chunk(100, function ($contacts) use ($handle) {
            foreach ($contacts as $c) {
                fputcsv($handle, [
                    $c->contact_id ?? '',
                    $this->csvCell($c->fullname ?? ''),
                    $this->csvCell($c->email ?? ''),
                    $this->csvCell($c->phone ?? ''),
                    $this->csvCell($c->subject ?? ''),
                    $this->csvCell($c->message ?? ''),
                    $this->csvCell($c->ip_address ?? ''),
                    $c->created_at ? $c->created_at->format('d/m/Y H:i') : '',
                ]);
            }
        });
    }

    /**
     * Neutralize CSV formula injection by prefixing dangerous leading chars.
     */
    protected function csvCell($value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Bulk import equipment from CSV file.
     */
    public function importEquipmentCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Không thể đọc tệp CSV đã tải lên.'];
        }

        // Read BOM if present
        $bom = fread($handle, 3);
        if ($bom !== chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            rewind($handle);
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header || count($header) < 2) {
            fclose($handle);
            return ['success' => false, 'message' => 'Định dạng tệp CSV không hợp lệ hoặc thiếu tiêu đề cột.'];
        }

        $imported = 0;
        $skipped = 0;
        $rowNumber = 0;
        $maxRows = 2000;

        // Count rows first to enforce the cap without partial commits.
        $allRows = [];
        while (($r = fgetcsv($handle)) !== false) {
            $allRows[] = $r;
            if (count($allRows) > $maxRows) {
                fclose($handle);
                return ['success' => false, 'message' => 'Tệp CSV vượt quá 2.000 dòng. Vui lòng chia nhỏ tệp để nhập.'];
            }
        }
        // Rewind not needed; iterate $allRows.

        DB::beginTransaction();
        try {
            foreach ($allRows as $row) {
                $rowNumber++;
                if (empty($row) || empty(trim($row[0] ?? '')) && empty(trim($row[1] ?? ''))) {
                    $skipped++;
                    continue;
                }

                // Format: [Tên VI, Tên EN, Hãng SX, Số lượng, Thông số, Năm SX] OR [ID, Tên VI, Tên EN, ...]
                $offset = (is_numeric($row[0]) && count($row) >= 7) ? 1 : 0;

                $viName = trim($row[$offset] ?? '');
                $enName = trim($row[$offset + 1] ?? '') ?: $viName;
                $manufacturer = trim($row[$offset + 2] ?? '');
                $quantity = (int) ($row[$offset + 3] ?? 1);
                $capacity = trim($row[$offset + 4] ?? '');
                $yearMade = trim($row[$offset + 5] ?? '');

                if (empty($viName)) {
                    $skipped++;
                    continue;
                }

                $eq = Equipment::create([
                    'manufacturer' => Str::limit($manufacturer, 100),
                    'quantity'     => $quantity > 0 ? $quantity : 1,
                    'capacity'     => Str::limit($capacity, 255),
                    'year_made'    => Str::limit($yearMade, 50),
                    'status'       => 1,
                    'sort_order'   => 0,
                ]);

                EquipmentDescription::create([
                    'equipment_id' => $eq->equipment_id,
                    'language_id'  => 1,
                    'name'         => Str::limit($viName, 255),
                    'description'  => Str::limit($capacity, 255),
                ]);

                EquipmentDescription::create([
                    'equipment_id' => $eq->equipment_id,
                    'language_id'  => 2,
                    'name'         => Str::limit($enName, 255),
                    'description'  => Str::limit($capacity, 255),
                ]);

                $imported++;

                if ($imported % 200 === 0) {
                    DB::commit();
                    DB::beginTransaction();
                }
            }

            DB::commit();
            fclose($handle);

            AuditLogService::log('bulk_import', 'equipment', null, [
                'imported_count' => $imported,
                'skipped_count'  => $skipped,
            ]);

            return [
                'success' => true,
                'imported' => $imported,
                'skipped'  => $skipped,
                'message'  => "Đã nhập thành công {$imported} thiết bị vào hệ thống (bỏ qua {$skipped} dòng không hợp lệ).",
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            \Illuminate\Support\Facades\Log::error('Equipment CSV import failed', ['error' => $e->getMessage(), 'row' => $rowNumber]);
            return [
                'success' => false,
                'message' => 'Nhập thất bại ở dòng ' . $rowNumber . '. Vui lòng kiểm tra lại tệp CSV.',
            ];
        }
    }
}
