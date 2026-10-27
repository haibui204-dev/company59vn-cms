@extends('admin.layouts.admin')

@section('title', 'Quản Lý Hồ Sơ Ứng Tuyển')
@section('page_title', 'Quản Lý Hồ Sơ Nộp Ứng Tuyển Online')

@section('content')
<!-- SUMMARY STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-users"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tổng hồ sơ nhận</div>
            <div style="font-size:1.4rem; font-weight:800; color:#0b2545;">{{ $submissions->total() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#dcfce7; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-file-pdf"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Hồ sơ đính kèm CV</div>
            <div style="font-size:1.4rem; font-weight:800; color:#16a34a;">{{ $submissions->whereNotNull('cv_file')->count() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-briefcase"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Vị trí tuyển dụng</div>
            <div style="font-size:1.4rem; font-weight:800; color:#b45309;">{{ \App\Models\Recruitment::where('status', 1)->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <h3 class="card-title"><i class="fa-solid fa-file-signature"></i> Danh Sách Hồ Sơ Ứng Tuyển Nhận Được</h3>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <!-- Live In-Table Filter -->
            <div style="position:relative; min-width:260px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:0.85rem;"></i>
                <input type="text" id="candidate-live-filter" placeholder="Lọc nhanh tên, email, SĐT, vị trí..." class="form-control" style="padding-left:2rem; padding-right:1.75rem; font-size:0.85rem; height:36px;" data-live-filter data-filter-rows="#candidates-table tbody tr.candidate-row" data-filter-empty="#no-filter-results" data-filter-clear="#candidate-filter-clear">
                <button type="button" id="candidate-filter-clear" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; display:none;">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'formtuyendung') }}" class="btn btn-outline-secondary" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155; height:36px;" title="Xuất danh sách ứng viên ra CSV/Excel">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Xuất CSV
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
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="formtuyendung" title="Chọn tất cả trên trang này">
                        </th>
                        <th style="width: 60px;">STT</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>Họ và tên</th>
                        <th>Email / Điện thoại</th>
                        <th>Thư giới thiệu</th>
                        <th style="text-align: center;">File CV</th>
                        <th>Ngày nộp</th>
                        <th style="text-align:center; width:170px;">Trạng thái</th>
                        <th style="text-align: center; width: 140px;">Thao tác</th>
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
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="formtuyendung" value="{{ $s->formtuyendung_id }}">
                            </td>
                            <td><span style="color:#64748b; font-weight:600;">#{{ $s->formtuyendung_id }}</span></td>
                            <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7; font-weight:600;"><i class="fa-solid fa-briefcase" style="font-size:0.7rem; margin-right:3px;"></i> {{ $s->recruitment?->description(1)?->title ?? 'Chung' }}</span></td>
                            <td>
                                <strong style="color:#0b2545; font-size:0.95rem; cursor:pointer;" data-csp-action="candidate-open">{{ $s->fullname }}</strong>
                            </td>
                            <td>
                                <div style="display:flex; flex-direction:column; gap:2px;">
                                    <a href="mailto:{{ $s->email }}" style="color:#0284c7; text-decoration:none; font-size:0.85rem;" title="Gửi email"><i class="fa-regular fa-envelope" style="font-size:0.75rem;"></i> {{ $s->email }}</a>
                                    <a href="tel:{{ $s->phone }}" style="color:#64748b; text-decoration:none; font-size:0.8rem;" title="Gọi điện thoại"><i class="fa-solid fa-phone" style="font-size:0.7rem;"></i> {{ $s->phone }}</a>
                                </div>
                            </td>
                            <td style="max-width: 240px;">
                                <span style="color:#475569; font-size:0.85rem;">{{ \Illuminate\Support\Str::limit($s->note ?? $s->cover_letter, 55, '...') }}</span>
                            </td>
                            <td style="text-align: center;">
                                @if($s->cv_file)
                                    <a href="{{ route('admin.formtuyendung.download', $s->formtuyendung_id) }}" class="btn btn-success" style="padding: 0.3rem 0.65rem; font-size: 0.75rem; text-decoration:none; border-radius:4px;" title="Tải CV ứng viên">
                                        <i class="fa-solid fa-download"></i> Tải CV
                                    </a>
                                @else
                                    <span class="badge" style="background:#f1f5f9; color:#94a3b8;">Không có</span>
                                @endif
                            </td>
                            <td style="font-size:0.85rem; color:#64748b; white-space:nowrap;">{{ optional($s->created_at)->format('d/m/Y H:i') ?? 'N/A' }}</td>
                            <td style="text-align:center; min-width:170px;">
                                <span class="badge" style="background:#f1f5f9; color:#334155; font-weight:700;">
                                    {{ $s->statusLabel() }}
                                </span>
                                @if(admin_can('content.update'))
                                    <details style="margin-top:0.35rem; text-align:left;">
                                        <summary style="cursor:pointer; font-size:0.75rem; color:#0284c7; font-weight:600;">Cập nhật</summary>
                                        <form action="{{ route('admin.formtuyendung.status', $s->formtuyendung_id) }}" method="POST" style="margin-top:0.4rem; display:flex; flex-direction:column; gap:0.35rem;">
                                            @csrf
                                            <label for="candidate-status-{{ $s->formtuyendung_id }}" style="font-size:0.72rem; font-weight:700; color:#475569;">Trạng thái</label>
                                            <select id="candidate-status-{{ $s->formtuyendung_id }}" name="status" class="form-control" style="font-size:0.78rem; padding:0.35rem;">
                                                @foreach($s->allowedStatuses() as $statusValue => $statusMeta)
                                                    <option value="{{ $statusValue }}" @selected((int) $s->status === $statusValue)>{{ $statusMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <label for="candidate-note-{{ $s->formtuyendung_id }}" style="font-size:0.72rem; font-weight:700; color:#475569;">Ghi chú nội bộ</label>
                                            <textarea id="candidate-note-{{ $s->formtuyendung_id }}" name="note" maxlength="1000" rows="2" class="form-control" style="font-size:0.78rem; padding:0.35rem;" placeholder="Không nhập thông tin cá nhân không cần thiết">{{ $s->admin_note }}</textarea>
                                            <button type="submit" class="btn btn-primary" style="padding:0.3rem 0.6rem; font-size:0.75rem;">
                                                <i class="fa-solid fa-floppy-disk"></i> Lưu
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:0.35rem;">
                                    <button type="button" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" data-csp-action="candidate-open" title="Xem chi tiết hồ sơ">
                                        <i class="fa-solid fa-eye"></i> Xem
                                    </button>
                                    @if(admin_can('content.delete'))
                                    <form action="{{ route('admin.formtuyendung.destroy', $s->formtuyendung_id) }}" method="POST" data-confirm="Xác nhận xóa hồ sơ này và tệp CV đính kèm?" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="Xóa hồ sơ"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                                <i class="fa-regular fa-folder-open" style="font-size:2rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
                                Chưa có hồ sơ ứng tuyển nào được gửi tới.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-filter-results" style="display:none; text-align:center; padding:2rem; color:#94a3b8;">
            <i class="fa-solid fa-filter-circle-xmark" style="font-size:1.8rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
            Không tìm thấy hồ sơ nào khớp với từ khóa tìm kiếm.
        </div>

        <div style="margin-top: 1rem;">
            {{ $submissions->links() }}
        </div>
    </div>
</div>

<!-- ================= CANDIDATE DOSSIER MODAL ================= -->
<div id="candidate-dossier-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="modal-candidate-name" aria-hidden="true" style="display:none; position:fixed; inset:0; background:rgba(10,25,47,0.7); backdrop-filter:blur(3px); z-index:9999; align-items:center; justify-content:center; padding:1rem;">
    <div style="background:#ffffff; border-radius:12px; max-width:650px; width:100%; max-height:90vh; overflow-y:auto; box-shadow:0 20px 25px -5px rgba(0,0,0,0.3); border:1px solid #cbd5e1; display:flex; flex-direction:column;">
        <div style="background:#0b2545; color:#ffffff; padding:1.25rem 1.5rem; display:flex; align-items:center; justify-content:space-between; border-bottom:2px solid #e65100; border-radius:12px 12px 0 0;">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <div style="width:38px; height:38px; border-radius:50%; background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:1.1rem; color:#38bdf8;">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div>
                    <h3 id="modal-candidate-name" style="font-size:1.1rem; font-weight:700; margin:0; line-height:1.2;">Họ và tên Ứng Viên</h3>
                    <span id="modal-candidate-position" style="font-size:0.8rem; color:#94a3b8;">Vị trí ứng tuyển</span>
                </div>
            </div>
            <button type="button" data-csp-action="candidate-close" aria-label="Đóng hồ sơ ứng viên" style="background:none; border:none; color:#ffffff; font-size:1.5rem; cursor:pointer; line-height:1; padding:0.25rem;">&times;</button>
        </div>

        <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1.25rem;">
            <!-- Contact Card -->
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; background:#f8fafc; padding:1rem; border-radius:8px; border:1px solid #e2e8f0;">
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Email liên hệ</div>
                    <a id="modal-candidate-email" href="#" style="color:#0284c7; font-weight:600; font-size:0.9rem; text-decoration:none; word-break:break-all;"></a>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Số điện thoại</div>
                    <a id="modal-candidate-phone" href="#" style="color:#0b2545; font-weight:600; font-size:0.9rem; text-decoration:none;"></a>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Ngày nộp hồ sơ</div>
                    <span id="modal-candidate-date" style="color:#475569; font-size:0.85rem; font-weight:500;"></span>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Trạng thái CV</div>
                    <span id="modal-candidate-cv-status" style="font-size:0.85rem; font-weight:600;"></span>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Trạng thái xử lý</div>
                    <span id="modal-candidate-status" style="font-size:0.85rem; font-weight:600; color:#0b2545;"></span>
                </div>
            </div>

            <!-- Cover Letter / Note -->
            <div>
                <div style="font-size:0.8rem; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.4rem;">
                    <i class="fa-solid fa-envelope-open-text" style="color:#0284c7;"></i> Thư Giới Thiệu / Ghi Chú Ứng Tuyển
                </div>
                <div id="modal-candidate-note" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; padding:1rem; font-size:0.9rem; color:#334155; line-height:1.6; white-space:pre-line; max-height:220px; overflow-y:auto; border-left:4px solid #0284c7;"></div>
            </div>

            <!-- Internal reviewer note (B-14) -->
            <div id="modal-candidate-admin-note-wrap" style="display:none;">
                <div style="font-size:0.8rem; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.4rem;">
                    <i class="fa-solid fa-lock" style="color:#b45309;"></i> Ghi Chú Nội Bộ (PII)
                </div>
                <div id="modal-candidate-admin-note" style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:1rem; font-size:0.9rem; color:#78350f; line-height:1.6; white-space:pre-line; max-height:180px; overflow-y:auto;"></div>
            </div>
        </div>

        <div style="background:#f8fafc; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; border-radius:0 0 12px 12px;">
            <button type="button" data-csp-action="candidate-close" class="btn btn-outline-secondary" style="background:#ffffff; border:1px solid #cbd5e1; color:#475569;">Đóng</button>
            <div style="display:flex; gap:0.5rem;">
                <a id="modal-candidate-download" href="#" class="btn btn-success" style="display:inline-flex; align-items:center; gap:0.4rem;">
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

