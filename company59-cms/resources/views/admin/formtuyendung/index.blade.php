@extends('admin.layouts.admin')

@section('title', 'Quản Lý Hồ Sơ Ứng Tuyển')
@section('page_title', 'Quản Lý Hồ Sơ Nộp Ứng Tuyển Online')

@section('content')
<!-- SUMMARY STATS -->
<div class="adm-stat-grid">
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--sky">
            <i class="fa-solid fa-users"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tổng hồ sơ nhận</div>
            <div class="adm-stat-value">{{ $submissions->total() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--green">
            <i class="fa-solid fa-file-pdf"></i>
        </div>
        <div>
            <div class="adm-stat-label">Hồ sơ đính kèm CV</div>
            <div class="adm-stat-value adm-stat-value--green">{{ $submissions->whereNotNull('cv_file')->count() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--amber">
            <i class="fa-solid fa-briefcase"></i>
        </div>
        <div>
            <div class="adm-stat-label">Vị trí tuyển dụng</div>
            <div class="adm-stat-value adm-stat-value--amber">{{ \App\Models\Recruitment::where('status', 1)->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header flex justify-between items-center flex-wrap gap-075">
        <h3 class="card-title"><i class="fa-solid fa-file-signature"></i> Danh Sách Hồ Sơ Ứng Tuyển Nhận Được</h3>
        <div class="flex gap-05 flex-wrap items-center">
            <!-- Live In-Table Filter -->
            <div class="adm-search-field">
                <i class="fa-solid fa-magnifying-glass adm-search-icon"></i>
                <input type="text" id="candidate-live-filter" placeholder="Lọc nhanh tên, email, SĐT, vị trí..." class="form-control adm-search-input" data-live-filter data-filter-rows="#candidates-table tbody tr.candidate-row" data-filter-empty="#no-filter-results" data-filter-clear="#candidate-filter-clear">
                <button class="adm-search-clear" type="button" id="candidate-filter-clear">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'formtuyendung') }}" class="btn btn-outline-secondary adm-btn-soft" title="Xuất danh sách ứng viên ra CSV/Excel">
                <i class="fa-solid fa-file-excel text-green-600"></i> Xuất CSV
            </a>
            @endif
        </div>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'      => 'formtuyendung',
            'url'         => route('admin.formtuyendung.bulk-delete'),
            'cvZipAction' => true,
            'entityName'  => 'hồ sơ ứng tuyển'
        ])

        <div class="table-responsive">
            <table class="table" id="candidates-table">
                <thead>
                    <tr>
                        <th class="w-40 text-center">
                            <input type="checkbox" class="bulk-select-all" data-module="formtuyendung" title="Chọn tất cả trên trang này">
                        </th>
                        <th class="w-60">STT</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>Họ và tên</th>
                        <th>Email / Điện thoại</th>
                        <th>Thư giới thiệu</th>
                        <th class="text-center">File CV</th>
                        <th>Ngày nộp</th>
                        <th class="text-center w-170">Trạng thái</th>
                        <th class="text-center w-140">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $s)
                        <tr class="candidate-row" data-candidate="{{ htmlspecialchars(json_encode([
                            'id'           => $s->formtuyendung_id,
                            'name'         => $s->fullname,
                            'position'     => $s->recruitment?->description(1)?->title ?? 'Tuyển dụng chung',
                            'email'        => $s->email,
                            'phone'        => $s->phone,
                            'note'         => $s->note ?? $s->cover_letter ?? 'Không có thư giới thiệu kèm theo.',
                            'admin_note'   => $s->admin_note ?? '',
                            'status_label' => $s->statusLabel(),
                            'date'         => optional($s->created_at)->format('d/m/Y H:i') ?? 'N/A',
                            'has_cv'       => (bool)($s->cv_file),
                            'download_url' => route('admin.formtuyendung.download', $s->formtuyendung_id),
                            'delete_url'   => route('admin.formtuyendung.destroy', $s->formtuyendung_id)
                        ]), ENT_QUOTES, 'UTF-8') }}">
                            <td class="text-center">
                                <input type="checkbox" class="bulk-row-select" data-module="formtuyendung" value="{{ $s->formtuyendung_id }}">
                            </td>
                            <td><span class="text-slate-500 fw-600">#{{ $s->formtuyendung_id }}</span></td>
                            <td><span class="badge badge-info bg-sky-100 text-sky-600 fw-600"><i class="fa-solid fa-briefcase fs-07 mr-3px"></i> {{ $s->recruitment?->description(1)?->title ?? 'Chung' }}</span></td>
                            <td>
                                <strong class="adm-cell-name" data-csp-action="candidate-open">{{ $s->fullname }}</strong>
                            </td>
                            <td>
                                <div class="adm-cell-stack">
                                    <a class="adm-cell-email" href="mailto:{{ $s->email }}" title="Gửi email"><i class="fa-regular fa-envelope fs-075"></i> {{ $s->email }}</a>
                                    <a class="adm-cell-phone" href="tel:{{ $s->phone }}" title="Gọi điện thoại"><i class="fa-solid fa-phone fs-07"></i> {{ $s->phone }}</a>
                                </div>
                            </td>
                            <td class="max-w-240">
                                <span class="text-slate-600 fs-085">{{ \Illuminate\Support\Str::limit($s->note ?? $s->cover_letter, 55, '...') }}</span>
                            </td>
                            <td class="text-center">
                                @if($s->cv_file)
                                    <a href="{{ route('admin.formtuyendung.download', $s->formtuyendung_id) }}" class="btn btn-success adm-btn-download" title="Tải CV ứng viên">
                                        <i class="fa-solid fa-download"></i> Tải CV
                                    </a>
                                @else
                                    <span class="badge bg-slate-100 text-slate-400">Không có</span>
                                @endif
                            </td>
                            <td class="fs-085 text-slate-500 nowrap">{{ optional($s->created_at)->format('d/m/Y H:i') ?? 'N/A' }}</td>
                            <td class="text-center min-w-170">
                                <span class="badge bg-slate-100 text-slate-700 fw-700">
                                    {{ $s->statusLabel() }}
                                </span>
                                @if(admin_can('content.update'))
                                    <details class="adm-status-details">
                                        <summary class="adm-status-summary">Cập nhật</summary>
                                        <form class="adm-status-form" action="{{ route('admin.formtuyendung.status', $s->formtuyendung_id) }}" method="POST">
                                            @csrf
                                            <label class="adm-field-label-sm" for="candidate-status-{{ $s->formtuyendung_id }}">Trạng thái</label>
                                            <select id="candidate-status-{{ $s->formtuyendung_id }}" name="status" class="form-control adm-select-sm">
                                                @foreach($s->allowedStatuses() as $statusValue => $statusMeta)
                                                    <option value="{{ $statusValue }}" @selected((int) $s->status === $statusValue)>{{ $statusMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <label class="adm-field-label-sm" for="candidate-note-{{ $s->formtuyendung_id }}">Ghi chú nội bộ</label>
                                            <textarea id="candidate-note-{{ $s->formtuyendung_id }}" name="note" maxlength="1000" rows="2" class="form-control adm-select-sm" placeholder="Không nhập thông tin cá nhân không cần thiết">{{ $s->admin_note }}</textarea>
                                            <button type="submit" class="btn btn-primary adm-btn-xs">
                                                <i class="fa-solid fa-floppy-disk"></i> Lưu
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="adm-actions-cell">
                                    <button type="button" class="btn btn-primary adm-btn-xs" data-csp-action="candidate-open" title="Xem chi tiết hồ sơ">
                                        <i class="fa-solid fa-eye"></i> Xem
                                    </button>
                                    @if(admin_can('content.delete'))
                                    <form class="inline" action="{{ route('admin.formtuyendung.destroy', $s->formtuyendung_id) }}" method="POST" data-confirm="Xác nhận xóa hồ sơ này và tệp CV đính kèm?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger adm-btn-xs" title="Xóa hồ sơ"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="adm-empty-cell" colspan="10">
                                <i class="fa-regular fa-folder-open adm-palette-empty-icon"></i>
                                Chưa có hồ sơ ứng tuyển nào được gửi tới.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="adm-no-results" id="no-filter-results">
            <i class="fa-solid fa-filter-circle-xmark fs-18 mb-05 block text-slate-300"></i>
            Không tìm thấy hồ sơ nào khớp với từ khóa tìm kiếm.
        </div>

        <div class="mt-1">
            {{ $submissions->links() }}
        </div>
    </div>
</div>

<!-- ================= CANDIDATE DOSSIER MODAL ================= -->
<div class="adm-modal" id="candidate-dossier-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="modal-candidate-name" aria-hidden="true">
    <div class="adm-modal-dialog">
        <div class="adm-modal-head">
            <div class="adm-modal-head-group">
                <div class="adm-modal-avatar">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div>
                    <h3 class="adm-modal-title" id="modal-candidate-name">Họ và tên Ứng Viên</h3>
                    <span class="adm-modal-subtitle" id="modal-candidate-position">Vị trí ứng tuyển</span>
                </div>
            </div>
            <button class="adm-modal-close" type="button" data-csp-action="candidate-close" aria-label="Đóng hồ sơ ứng viên">&times;</button>
        </div>

        <div class="adm-modal-body">
            <!-- Contact Card -->
            <div class="adm-detail-grid">
                <div>
                    <div class="adm-detail-label">Email liên hệ</div>
                    <a class="adm-detail-link" id="modal-candidate-email" href="#"></a>
                </div>
                <div>
                    <div class="adm-detail-label">Số điện thoại</div>
                    <a class="adm-detail-link adm-detail-link--dark" id="modal-candidate-phone" href="#"></a>
                </div>
                <div>
                    <div class="adm-detail-label">Ngày nộp hồ sơ</div>
                    <span class="text-slate-600 fs-085 fw-500" id="modal-candidate-date"></span>
                </div>
                <div>
                    <div class="adm-detail-label">Trạng thái CV</div>
                    <span class="fs-085 fw-600" id="modal-candidate-cv-status"></span>
                </div>
                <div>
                    <div class="adm-detail-label">Trạng thái xử lý</div>
                    <span class="fs-085 fw-600 text-navy" id="modal-candidate-status"></span>
                </div>
            </div>

            <!-- Cover Letter / Note -->
            <div>
                <div class="adm-note-heading">
                    <i class="fa-solid fa-envelope-open-text text-sky-600"></i> Thư Giới Thiệu / Ghi Chú Ứng Tuyển
                </div>
                <div class="adm-note-box" id="modal-candidate-note"></div>
            </div>

            <!-- Internal reviewer note (B-14) -->
            <div class="d-none" id="modal-candidate-admin-note-wrap">
                <div class="adm-note-heading">
                    <i class="fa-solid fa-lock text-amber-700"></i> Ghi Chú Nội Bộ (PII)
                </div>
                <div class="adm-note-box--admin" id="modal-candidate-admin-note"></div>
            </div>
        </div>

        <div class="adm-modal-foot">
            <button type="button" data-csp-action="candidate-close" class="btn btn-outline-secondary adm-btn-plain">Đóng</button>
            <div class="flex gap-05">
                <a id="modal-candidate-download" href="#" class="btn btn-success inline-flex items-center gap-04">
                    <i class="fa-solid fa-download"></i> Tải Xuống CV
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_versioned('js/admin-candidates.js') }}"></script>
@endpush

