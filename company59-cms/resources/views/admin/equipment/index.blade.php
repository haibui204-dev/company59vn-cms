@extends('admin.layouts.admin')

@section('title', 'Quản Lý Năng Lực Thiết Bị')
@section('page_title', 'Quản Lý Năng Lực Cơ Giới & Thiết Bị Thi Công')

@section('content')
<!-- SUMMARY STATS -->
<div class="adm-stat-grid">
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--sky">
            <i class="fa-solid fa-truck-monster"></i>
        </div>
        <div>
            <div class="adm-stat-label">Chủng loại thiết bị</div>
            <div class="adm-stat-value">{{ $equipmentList->count() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--green">
            <i class="fa-solid fa-calculator"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tổng số lượng máy</div>
            <div class="adm-stat-value adm-stat-value--green">{{ $equipmentList->sum('quantity') }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--amber">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <div class="adm-stat-label">Hoạt động tốt</div>
            <div class="adm-stat-value adm-stat-value--amber">{{ $equipmentList->where('status', 1)->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header flex justify-between items-center flex-wrap gap-075">
        <h3 class="card-title"><i class="fa-solid fa-truck-monster"></i> Danh Sách Xe Máy & Thiết Bị Thi Công</h3>
        <div class="flex gap-05 flex-wrap items-center">
            <!-- Live In-Table Filter -->
            <div class="adm-search-field adm-search-field--240">
                <i class="fa-solid fa-magnifying-glass adm-search-icon"></i>
                <input type="text" id="equipment-live-filter" placeholder="Lọc nhanh tên thiết bị, chủng loại..." class="form-control adm-search-input" data-live-filter data-filter-rows="#equipment-table tbody tr.equipment-row" data-filter-empty="#no-equipment-results" data-filter-clear="#equipment-filter-clear">
                <button type="button" id="equipment-filter-clear" class="adm-search-clear">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'equipment') }}" class="btn btn-outline-secondary adm-btn-soft" title="Xuất danh sách thiết bị ra CSV/Excel">
                <i class="fa-solid fa-file-excel text-green-600"></i> Xuất CSV
            </a>
            @endif
            @if(admin_can('content.import'))
            <button type="button" class="btn btn-outline-primary adm-btn-sky" data-csp-action="modal-open" data-csp-target="import-equipment-modal">
                <i class="fa-solid fa-file-import"></i> Nhập CSV
            </button>
            @endif
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary h-36"><i class="fa-solid fa-plus"></i> Thêm Thiết Bị Mới</a>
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
                        <th class="w-40 text-center">
                            <input type="checkbox" class="bulk-select-all" data-module="equipment" title="Chọn tất cả trên trang này">
                        </th>
                        <th class="w-60">ID</th>
                        <th>Tên thiết bị (VI)</th>
                        <th>Chủng loại</th>
                        <th>Số lượng</th>
                        <th>Xuất xứ</th>
                        <th>Tình trạng</th>
                        <th>Trạng thái</th>
                        <th class="text-center w-140">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($equipmentList as $eq)
                        <tr class="equipment-row">
                            <td class="text-center">
                                <input type="checkbox" class="bulk-row-select" data-module="equipment" value="{{ $eq->equipment_id }}">
                            </td>
                            <td><span class="text-slate-500 fw-600">#{{ $eq->equipment_id }}</span></td>
                            <td><strong class="text-navy fs-095">{{ $eq->description(1)->name ?? '' }}</strong></td>
                            <td><span class="badge badge-info fw-600"><i class="fa-solid fa-gear fs-07 mr-3px"></i> {{ $eq->category }}</span></td>
                            <td><strong class="text-navy">{{ $eq->quantity }}</strong> máy</td>
                            <td><span class="text-slate-600 fs-085">{{ $eq->origin ?? '—' }}</span></td>
                            <td><span class="badge badge-success fw-600">{{ $eq->operational_status ?? 'Sẵn sàng' }}</span></td>
                            <td>
                                @if($eq->status)
                                    <span class="badge badge-success"><i class="fa-solid fa-check"></i> Hoạt động</span>
                                @else
                                    <span class="badge badge-danger text-red-600"><i class="fa-solid fa-eye-slash"></i> Tạm ẩn</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="adm-actions-cell">
                                    <a href="{{ route('admin.equipment.edit', $eq->equipment_id) }}" class="btn btn-primary adm-btn-xs"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    @if(admin_can('content.delete'))
                                    <form action="{{ route('admin.equipment.destroy', $eq->equipment_id) }}" method="POST" data-confirm="Xóa thiết bị này?" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger adm-btn-xs" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="adm-empty-cell">
                                <i class="fa-solid fa-truck-pickup adm-palette-empty-icon"></i>
                                Chưa có thiết bị nào trong danh mục.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-equipment-results" class="adm-no-results">
            <i class="fa-solid fa-filter-circle-xmark fs-18 mb-05 block text-slate-300"></i>
            Không tìm thấy thiết bị nào khớp với từ khóa.
        </div>
    </div>
</div>

<!-- IMPORT EQUIPMENT CSV MODAL -->
@if(admin_can('content.import'))
<div id="import-equipment-modal" class="modal-backdrop adm-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="import-equipment-title" aria-hidden="true">
    <div class="modal-dialog adm-import-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.equipment.import-csv') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header adm-import-head">
                    <h4 id="import-equipment-title" class="modal-title adm-import-title">
                        <i class="fa-solid fa-file-import text-sky-400"></i> Nhập Danh Sách Thiết Bị (CSV)
                    </h4>
                    <button type="button" class="close-btn adm-import-close" data-csp-action="modal-close" data-csp-target="import-equipment-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="fs-085 text-slate-600 mb-1 leading-15">
                        Chọn tệp CSV chứa danh sách thiết bị cần nhập. Định dạng các cột mẫu: <br>
                        <code class="adm-code">Tên thiết bị (VI), Tên tiếng Anh (EN), Hãng SX/Model, Số lượng, Thông số KT, Năm SX</code>
                    </p>
                    <div class="form-group mb-1">
                        <label class="form-label fw-700 fs-085">Chọn Tệp CSV (*.csv):</label>
                        <input type="file" name="csv_file" class="form-control p-04" accept=".csv,text/csv" required>
                    </div>
                </div>
                <div class="modal-footer flex justify-end gap-05">
                    <button type="button" class="btn btn-outline-secondary" data-csp-action="modal-close" data-csp-target="import-equipment-modal">Hủy</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Bắt Đầu Nhập</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')

@endpush

