@extends('admin.layouts.admin')

@section('title', 'Quản Lý Năng Lực Thiết Bị')
@section('page_title', 'Quản Lý Năng Lực Cơ Giới & Thiết Bị Thi Công')

@section('content')
<!-- SUMMARY STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-truck-monster"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Chủng loại thiết bị</div>
            <div style="font-size:1.4rem; font-weight:800; color:#0b2545;">{{ $equipmentList->count() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#dcfce7; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-calculator"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tổng số lượng máy</div>
            <div style="font-size:1.4rem; font-weight:800; color:#16a34a;">{{ $equipmentList->sum('quantity') }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Hoạt động tốt</div>
            <div style="font-size:1.4rem; font-weight:800; color:#b45309;">{{ $equipmentList->where('status', 1)->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <h3 class="card-title"><i class="fa-solid fa-truck-monster"></i> Danh Sách Xe Máy & Thiết Bị Thi Công</h3>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <!-- Live In-Table Filter -->
            <div style="position:relative; min-width:240px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:0.85rem;"></i>
                <input type="text" id="equipment-live-filter" placeholder="Lọc nhanh tên thiết bị, chủng loại..." class="form-control" style="padding-left:2rem; padding-right:1.75rem; font-size:0.85rem; height:36px;">
                <button type="button" id="equipment-filter-clear" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; display:none;">&times;</button>
            </div>
            <a href="{{ route('admin.export.csv', 'equipment') }}" class="btn btn-outline-secondary" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155; height:36px;" title="Xuất danh sách thiết bị ra CSV/Excel">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Xuất CSV
            </a>
            <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('import-equipment-modal').style.display='flex'" style="background:#f0f9ff; border:1px solid #bae6fd; color:#0284c7; height:36px;">
                <i class="fa-solid fa-file-import"></i> Nhập CSV
            </button>
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary" style="height:36px;"><i class="fa-solid fa-plus"></i> Thêm Thiết Bị Mới</a>
        </div>
    </div>

    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'equipment',
            'url'        => route('admin.equipment.bulk-delete'),
            'entityName' => 'thiết bị thi công'
        ])

        <div class="table-responsive">
            <table class="table" id="equipment-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="equipment" title="Chọn tất cả trên trang này">
                        </th>
                        <th style="width: 60px;">ID</th>
                        <th>Tên thiết bị (VI)</th>
                        <th>Chủng loại</th>
                        <th>Số lượng</th>
                        <th>Xuất xứ</th>
                        <th>Tình trạng</th>
                        <th>Trạng thái</th>
                        <th style="text-align: center; width: 140px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($equipmentList as $eq)
                        <tr class="equipment-row">
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="equipment" value="{{ $eq->equipment_id }}">
                            </td>
                            <td><span style="color:#64748b; font-weight:600;">#{{ $eq->equipment_id }}</span></td>
                            <td><strong style="color:#0b2545; font-size:0.95rem;">{{ $eq->description(1)->name ?? '' }}</strong></td>
                            <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7; font-weight:600;"><i class="fa-solid fa-gear" style="font-size:0.7rem; margin-right:3px;"></i> {{ $eq->category }}</span></td>
                            <td><strong style="color:#0b2545;">{{ $eq->quantity }}</strong> máy</td>
                            <td><span style="color:#475569; font-size:0.85rem;">{{ $eq->origin ?? '—' }}</span></td>
                            <td><span class="badge" style="background:#dcfce7; color:#15803d; font-weight:600;">{{ $eq->operational_status ?? 'Sẵn sàng' }}</span></td>
                            <td>
                                @if($eq->status)
                                    <span class="badge badge-success"><i class="fa-solid fa-check"></i> Hoạt động</span>
                                @else
                                    <span class="badge badge-danger" style="background:#fee2e2; color:#dc2626;"><i class="fa-solid fa-eye-slash"></i> Tạm ẩn</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:0.35rem;">
                                    <a href="{{ route('admin.equipment.edit', $eq->equipment_id) }}" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    <form action="{{ route('admin.equipment.destroy', $eq->equipment_id) }}" method="POST" onsubmit="return confirm('Xóa thiết bị này?');" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                                <i class="fa-solid fa-truck-pickup" style="font-size:2rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
                                Chưa có thiết bị nào trong danh mục.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-equipment-results" style="display:none; text-align:center; padding:2rem; color:#94a3b8;">
            <i class="fa-solid fa-filter-circle-xmark" style="font-size:1.8rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
            Không tìm thấy thiết bị nào khớp với từ khóa.
        </div>
    </div>
</div>

<!-- IMPORT EQUIPMENT CSV MODAL -->
<div id="import-equipment-modal" class="modal-backdrop" style="display: none; position:fixed; inset:0; background:rgba(10,25,47,0.7); backdrop-filter:blur(3px); z-index:9999; align-items:center; justify-content:center; padding:1rem;">
    <div class="modal-dialog" style="max-width: 520px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 20px 25px -5px rgba(0,0,0,0.3); border:1px solid #cbd5e1;">
        <div class="modal-content">
            <form action="{{ route('admin.equipment.import-csv') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header" style="background:#0b2545; color:#ffffff; padding:1.25rem 1.5rem; display:flex; align-items:center; justify-content:space-between; border-bottom:2px solid #e65100;">
                    <h4 class="modal-title" style="color: #ffffff; display: flex; align-items: center; gap: 0.5rem; font-size: 1.1rem; font-weight: 700; margin: 0;">
                        <i class="fa-solid fa-file-import" style="color: #38bdf8;"></i> Nhập Danh Sách Thiết Bị (CSV)
                    </h4>
                    <button type="button" class="close-btn" onclick="document.getElementById('import-equipment-modal').style.display='none'" style="background:none; border:none; color:#ffffff; font-size:1.5rem; cursor:pointer;">&times;</button>
                </div>
                <div class="modal-body" style="padding:1.5rem;">
                    <p style="font-size: 0.85rem; color: #475569; margin-bottom: 1rem; line-height:1.5;">
                        Chọn tệp CSV chứa danh sách thiết bị cần nhập. Định dạng các cột mẫu: <br>
                        <code style="background:#f1f5f9; padding:4px 8px; border-radius:4px; display:inline-block; margin-top:4px; font-size:0.8rem;">Tên thiết bị (VI), Tên tiếng Anh (EN), Hãng SX/Model, Số lượng, Thông số KT, Năm SX</code>
                    </p>
                    <div class="form-group" style="margin-bottom:1rem;">
                        <label class="form-label" style="font-weight:700; font-size:0.85rem;">Chọn Tệp CSV (*.csv):</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required style="padding:0.4rem;">
                    </div>
                </div>
                <div class="modal-footer" style="background:#f8fafc; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:0.5rem;">
                    <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('import-equipment-modal').style.display='none'" style="background:#ffffff; border:1px solid #cbd5e1; color:#475569;">Hủy</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Bắt Đầu Nhập</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterInput = document.getElementById('equipment-live-filter');
    const clearBtn = document.getElementById('equipment-filter-clear');
    const tableRows = document.querySelectorAll('#equipment-table tbody tr.equipment-row');
    const noResults = document.getElementById('no-equipment-results');

    if (filterInput) {
        filterInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            clearBtn.style.display = query.length > 0 ? 'block' : 'none';
            let matchCount = 0;

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                    matchCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (noResults) {
                noResults.style.display = (matchCount === 0 && query.length > 0) ? 'block' : 'none';
            }
        });

        clearBtn.addEventListener('click', function() {
            filterInput.value = '';
            filterInput.dispatchEvent(new Event('input'));
            filterInput.focus();
        });
    }
});
</script>
@endpush

