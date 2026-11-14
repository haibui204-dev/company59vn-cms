@extends('admin.layouts.admin')

@section('title', 'Quản Lý Tin Nhắn Liên Hệ')
@section('page_title', 'Quản Lý Thư Liên Hệ Gửi Từ Website')

@section('content')
<!-- SUMMARY STATS -->
<div class="adm-stat-grid adm-stat-grid--wide">
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--sky">
            <i class="fa-solid fa-inbox"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tổng thư tiếp nhận</div>
            <div class="adm-stat-value">{{ $messages->total() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--amber">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <div>
            <div class="adm-stat-label">Thư mới tuần này</div>
            <div class="adm-stat-value adm-stat-value--amber">{{ $messages->where('created_at', '>=', now()->subDays(7))->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header flex justify-between items-center flex-wrap gap-075">
        <h3 class="card-title"><i class="fa-solid fa-envelope-open-text"></i> Danh Sách Thư Liên Hệ Khách Hàng</h3>
        <div class="flex gap-05 flex-wrap items-center">
            <!-- Live In-Table Filter -->
            <div class="adm-search-field">
                <i class="fa-solid fa-magnifying-glass adm-search-icon"></i>
                <input type="text" id="contact-live-filter" placeholder="Lọc nhanh người gửi, tiêu đề, email..." class="form-control adm-search-input">
                <button class="adm-search-clear" type="button" id="contact-filter-clear">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'contact') }}" class="btn btn-outline-secondary adm-btn-soft" title="Xuất danh sách liên hệ ra CSV/Excel">
                <i class="fa-solid fa-file-excel text-green-600"></i> Xuất CSV
            </a>
            @endif
        </div>
    </div>

    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'contact',
            'url'        => route('admin.contact.bulk-delete'),
            'entityName' => 'thư liên hệ'
        ])

        <div class="table-responsive">
            <table class="table" id="contact-table">
                <thead>
                    <tr>
                        <th class="w-40 text-center">
                            <input type="checkbox" class="bulk-select-all" data-module="contact" title="Chọn tất cả trên trang này">
                        </th>
                        <th class="w-60">STT</th>
                        <th>Người gửi</th>
                        <th>Email / Điện thoại</th>
                        <th>Tiêu đề thư</th>
                        <th>Nội dung tóm tắt</th>
                        <th class="text-center w-170">Trạng thái</th>
                        <th>Ngày gửi</th>
                        <th class="text-center w-140">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $m)
                        <tr class="contact-row" data-message="{{ htmlspecialchars(json_encode([
                            'id'       => $m->contact_id,
                            'name'     => $m->fullname,
                            'email'    => $m->email,
                            'phone'    => $m->phone,
                            'subject'  => $m->subject ?? 'Không có tiêu đề',
                            'message'  => $m->message,
                            'date'     => optional($m->created_at)->format('d/m/Y H:i') ?? 'N/A',
                            'ip'       => $m->ip_address ?? 'N/A'
                        ]), ENT_QUOTES, 'UTF-8') }}">
                            <td class="text-center">
                                <input type="checkbox" class="bulk-row-select" data-module="contact" value="{{ $m->contact_id }}">
                            </td>
                            <td><span class="text-slate-500 fw-600">#{{ $m->contact_id }}</span></td>
                            <td>
                                <strong class="adm-cell-name" data-csp-action="contact-open">{{ $m->fullname }}</strong>
                            </td>
                            <td>
                                <div class="adm-cell-stack">
                                    <a class="adm-cell-email" href="mailto:{{ $m->email }}" title="Gửi email"><i class="fa-regular fa-envelope fs-075"></i> {{ $m->email }}</a>
                                    @if($m->phone)
                                        <a class="adm-cell-phone" href="tel:{{ $m->phone }}" title="Gọi điện thoại"><i class="fa-solid fa-phone fs-07"></i> {{ $m->phone }}</a>
                                    @endif
                                </div>
                            </td>
                            <td><strong>{{ $m->subject }}</strong></td>
                            <td class="max-w-260">
                                <span class="text-slate-600 fs-085">{{ \Illuminate\Support\Str::limit($m->message, 70) }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-slate-100 text-slate-700 fw-700">
                                    {{ $m->statusLabel() }}
                                </span>
                                @if(admin_can('content.update'))
                                    <details class="adm-status-details">
                                        <summary class="adm-status-summary">Cập nhật</summary>
                                        <form class="adm-status-form" action="{{ route('admin.contact.status', $m->contact_id) }}" method="POST">
                                            @csrf
                                            <label class="adm-field-label-sm" for="contact-status-{{ $m->contact_id }}">Trạng thái</label>
                                            <select id="contact-status-{{ $m->contact_id }}" name="status" class="form-control adm-select-sm">
                                                @foreach($m->allowedStatuses() as $statusValue => $statusMeta)
                                                    <option value="{{ $statusValue }}" @selected((int) $m->status === $statusValue)>{{ $statusMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <label class="adm-field-label-sm" for="contact-note-{{ $m->contact_id }}">Ghi chú nội bộ</label>
                                            <textarea id="contact-note-{{ $m->contact_id }}" name="note" maxlength="1000" rows="2" class="form-control adm-select-sm" placeholder="Không nhập thông tin cá nhân không cần thiết">{{ $m->status_note }}</textarea>
                                            <button type="submit" class="btn btn-primary adm-btn-xs">
                                                <i class="fa-solid fa-floppy-disk"></i> Lưu
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                            <td class="fs-085 text-slate-500 nowrap">{{ optional($m->created_at)->format('d/m/Y H:i') ?? 'N/A' }}</td>
                            <td class="text-center">
                                <div class="adm-actions-cell">
                                    <button type="button" class="btn btn-primary adm-btn-xs" data-csp-action="contact-open" title="Xem toàn bộ thư">
                                        <i class="fa-solid fa-eye"></i> Xem
                                    </button>
                                    @if(admin_can('content.delete'))
                                    <form class="inline" action="{{ route('admin.contact.destroy', $m->contact_id) }}" method="POST" data-confirm="Xóa thư liên hệ này?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger adm-btn-xs" title="Xóa thư"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="adm-empty-cell" colspan="9">
                                <i class="fa-regular fa-envelope-open adm-palette-empty-icon"></i>
                                Chưa có thư liên hệ nào từ khách hàng.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="adm-no-results" id="no-contact-results">
            <i class="fa-solid fa-filter-circle-xmark fs-18 mb-05 block text-slate-300"></i>
            Không tìm thấy thư liên hệ nào khớp với từ khóa.
        </div>

        <div class="mt-1">
            {{ $messages->links() }}
        </div>
    </div>
</div>

<!-- ================= CONTACT MESSAGE MODAL ================= -->
<div class="adm-modal" id="contact-message-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="modal-contact-name" aria-hidden="true">
    <div class="adm-modal-dialog">
        <div class="adm-modal-head">
            <div class="adm-modal-head-group">
                <div class="adm-modal-avatar">
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <div>
                    <h3 class="adm-modal-title" id="modal-contact-name">Người gửi</h3>
                    <span class="adm-modal-subtitle adm-modal-subtitle--light" id="modal-contact-subject">Tiêu đề thư</span>
                </div>
            </div>
            <button class="adm-modal-close" type="button" data-csp-action="contact-close" aria-label="Đóng thư liên hệ">&times;</button>
        </div>

        <div class="adm-modal-body">
            <!-- Sender Info Card -->
            <div class="adm-detail-grid">
                <div>
                    <div class="adm-detail-label">Email</div>
                    <a class="adm-detail-link" id="modal-contact-email" href="#"></a>
                </div>
                <div>
                    <div class="adm-detail-label">Số điện thoại</div>
                    <a class="adm-detail-link adm-detail-link--dark" id="modal-contact-phone" href="#"></a>
                </div>
                <div>
                    <div class="adm-detail-label">Ngày gửi thư</div>
                    <span class="text-slate-600 fs-085 fw-500" id="modal-contact-date"></span>
                </div>
                <div>
                    <div class="adm-detail-label">Địa chỉ IP</div>
                    <code class="adm-inline-badge" id="modal-contact-ip"></code>
                </div>
            </div>

            <!-- Message Body -->
            <div>
                <div class="adm-note-heading">
                    <i class="fa-solid fa-align-left text-sky-600"></i> Nội Dung Tin Nhắn
                </div>
                <div class="adm-note-box adm-note-box--contact" id="modal-contact-body"></div>
            </div>
        </div>

        <div class="adm-modal-foot">
            <button type="button" data-csp-action="contact-close" class="btn btn-outline-secondary adm-btn-plain">Đóng</button>
            <a id="modal-contact-reply" href="#" class="btn btn-primary inline-flex items-center gap-04">
                <i class="fa-solid fa-reply"></i> Trả Lời Qua Email
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_versioned('js/admin-contact.js') }}"></script>
@endpush

