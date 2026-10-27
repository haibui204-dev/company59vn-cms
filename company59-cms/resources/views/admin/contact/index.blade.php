@extends('admin.layouts.admin')

@section('title', 'Quản Lý Tin Nhắn Liên Hệ')
@section('page_title', 'Quản Lý Thư Liên Hệ Gửi Từ Website')

@section('content')
<!-- SUMMARY STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-inbox"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tổng thư tiếp nhận</div>
            <div style="font-size:1.4rem; font-weight:800; color:#0b2545;">{{ $messages->total() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Thư mới tuần này</div>
            <div style="font-size:1.4rem; font-weight:800; color:#b45309;">{{ $messages->where('created_at', '>=', now()->subDays(7))->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <h3 class="card-title"><i class="fa-solid fa-envelope-open-text"></i> Danh Sách Thư Liên Hệ Khách Hàng</h3>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <!-- Live In-Table Filter -->
            <div style="position:relative; min-width:260px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:0.85rem;"></i>
                <input type="text" id="contact-live-filter" placeholder="Lọc nhanh người gửi, tiêu đề, email..." class="form-control" style="padding-left:2rem; padding-right:1.75rem; font-size:0.85rem; height:36px;">
                <button type="button" id="contact-filter-clear" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; display:none;">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'contact') }}" class="btn btn-outline-secondary" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155; height:36px;" title="Xuất danh sách liên hệ ra CSV/Excel">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Xuất CSV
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
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="contact" title="Chọn tất cả trên trang này">
                        </th>
                        <th style="width: 60px;">STT</th>
                        <th>Người gửi</th>
                        <th>Email / Điện thoại</th>
                        <th>Tiêu đề thư</th>
                        <th>Nội dung tóm tắt</th>
                        <th style="text-align:center; width:170px;">Trạng thái</th>
                        <th>Ngày gửi</th>
                        <th style="text-align: center; width: 140px;">Thao tác</th>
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
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="contact" value="{{ $m->contact_id }}">
                            </td>
                            <td><span style="color:#64748b; font-weight:600;">#{{ $m->contact_id }}</span></td>
                            <td>
                                <strong style="color:#0b2545; font-size:0.95rem; cursor:pointer;" data-csp-action="contact-open">{{ $m->fullname }}</strong>
                            </td>
                            <td>
                                <div style="display:flex; flex-direction:column; gap:2px;">
                                    <a href="mailto:{{ $m->email }}" style="color:#0284c7; text-decoration:none; font-size:0.85rem;" title="Gửi email"><i class="fa-regular fa-envelope" style="font-size:0.75rem;"></i> {{ $m->email }}</a>
                                    @if($m->phone)
                                        <a href="tel:{{ $m->phone }}" style="color:#64748b; text-decoration:none; font-size:0.8rem;" title="Gọi điện thoại"><i class="fa-solid fa-phone" style="font-size:0.7rem;"></i> {{ $m->phone }}</a>
                                    @endif
                                </div>
                            </td>
                            <td><strong>{{ $m->subject }}</strong></td>
                            <td style="max-width: 260px;">
                                <span style="color:#475569; font-size:0.85rem;">{{ \Illuminate\Support\Str::limit($m->message, 70) }}</span>
                            </td>
                            <td style="text-align:center;">
                                <span class="badge" style="background:#f1f5f9; color:#334155; font-weight:700;">
                                    {{ $m->statusLabel() }}
                                </span>
                                @if(admin_can('content.update'))
                                    <details style="margin-top:0.35rem; text-align:left;">
                                        <summary style="cursor:pointer; font-size:0.75rem; color:#0284c7; font-weight:600;">Cập nhật</summary>
                                        <form action="{{ route('admin.contact.status', $m->contact_id) }}" method="POST" style="margin-top:0.4rem; display:flex; flex-direction:column; gap:0.35rem;">
                                            @csrf
                                            <label for="contact-status-{{ $m->contact_id }}" style="font-size:0.72rem; font-weight:700; color:#475569;">Trạng thái</label>
                                            <select id="contact-status-{{ $m->contact_id }}" name="status" class="form-control" style="font-size:0.78rem; padding:0.35rem;">
                                                @foreach($m->allowedStatuses() as $statusValue => $statusMeta)
                                                    <option value="{{ $statusValue }}" @selected((int) $m->status === $statusValue)>{{ $statusMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <label for="contact-note-{{ $m->contact_id }}" style="font-size:0.72rem; font-weight:700; color:#475569;">Ghi chú nội bộ</label>
                                            <textarea id="contact-note-{{ $m->contact_id }}" name="note" maxlength="1000" rows="2" class="form-control" style="font-size:0.78rem; padding:0.35rem;" placeholder="Không nhập thông tin cá nhân không cần thiết">{{ $m->status_note }}</textarea>
                                            <button type="submit" class="btn btn-primary" style="padding:0.3rem 0.6rem; font-size:0.75rem;">
                                                <i class="fa-solid fa-floppy-disk"></i> Lưu
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                            <td style="font-size:0.85rem; color:#64748b; white-space:nowrap;">{{ optional($m->created_at)->format('d/m/Y H:i') ?? 'N/A' }}</td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:0.35rem;">
                                    <button type="button" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" data-csp-action="contact-open" title="Xem toàn bộ thư">
                                        <i class="fa-solid fa-eye"></i> Xem
                                    </button>
                                    @if(admin_can('content.delete'))
                                    <form action="{{ route('admin.contact.destroy', $m->contact_id) }}" method="POST" data-confirm="Xóa thư liên hệ này?" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="Xóa thư"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                                <i class="fa-regular fa-envelope-open" style="font-size:2rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
                                Chưa có thư liên hệ nào từ khách hàng.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-contact-results" style="display:none; text-align:center; padding:2rem; color:#94a3b8;">
            <i class="fa-solid fa-filter-circle-xmark" style="font-size:1.8rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
            Không tìm thấy thư liên hệ nào khớp với từ khóa.
        </div>

        <div style="margin-top: 1rem;">
            {{ $messages->links() }}
        </div>
    </div>
</div>

<!-- ================= CONTACT MESSAGE MODAL ================= -->
<div id="contact-message-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="modal-contact-name" aria-hidden="true" style="display:none; position:fixed; inset:0; background:rgba(10,25,47,0.7); backdrop-filter:blur(3px); z-index:9999; align-items:center; justify-content:center; padding:1rem;">
    <div style="background:#ffffff; border-radius:12px; max-width:650px; width:100%; max-height:90vh; overflow-y:auto; box-shadow:0 20px 25px -5px rgba(0,0,0,0.3); border:1px solid #cbd5e1; display:flex; flex-direction:column;">
        <div style="background:#0b2545; color:#ffffff; padding:1.25rem 1.5rem; display:flex; align-items:center; justify-content:space-between; border-bottom:2px solid #e65100; border-radius:12px 12px 0 0;">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <div style="width:38px; height:38px; border-radius:50%; background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:1.1rem; color:#38bdf8;">
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <div>
                    <h3 id="modal-contact-name" style="font-size:1.1rem; font-weight:700; margin:0; line-height:1.2;">Người gửi</h3>
                    <span id="modal-contact-subject" style="font-size:0.85rem; color:#cbd5e1; font-weight:500;">Tiêu đề thư</span>
                </div>
            </div>
            <button type="button" data-csp-action="contact-close" aria-label="Đóng thư liên hệ" style="background:none; border:none; color:#ffffff; font-size:1.5rem; cursor:pointer; line-height:1; padding:0.25rem;">&times;</button>
        </div>

        <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1.25rem;">
            <!-- Sender Info Card -->
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; background:#f8fafc; padding:1rem; border-radius:8px; border:1px solid #e2e8f0;">
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Email</div>
                    <a id="modal-contact-email" href="#" style="color:#0284c7; font-weight:600; font-size:0.9rem; text-decoration:none; word-break:break-all;"></a>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Số điện thoại</div>
                    <a id="modal-contact-phone" href="#" style="color:#0b2545; font-weight:600; font-size:0.9rem; text-decoration:none;"></a>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Ngày gửi thư</div>
                    <span id="modal-contact-date" style="color:#475569; font-size:0.85rem; font-weight:500;"></span>
                </div>
                <div>
                    <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:2px;">Địa chỉ IP</div>
                    <code id="modal-contact-ip" style="background:#e2e8f0; padding:2px 6px; border-radius:4px; font-size:0.8rem;"></code>
                </div>
            </div>

            <!-- Message Body -->
            <div>
                <div style="font-size:0.8rem; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.4rem;">
                    <i class="fa-solid fa-align-left" style="color:#0284c7;"></i> Nội Dung Tin Nhắn
                </div>
                <div id="modal-contact-body" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; padding:1.25rem; font-size:0.95rem; color:#1e293b; line-height:1.6; white-space:pre-line; max-height:260px; overflow-y:auto; border-left:4px solid #e65100;"></div>
            </div>
        </div>

        <div style="background:#f8fafc; padding:1rem 1.5rem; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; border-radius:0 0 12px 12px;">
            <button type="button" data-csp-action="contact-close" class="btn btn-outline-secondary" style="background:#ffffff; border:1px solid #cbd5e1; color:#475569;">Đóng</button>
            <a id="modal-contact-reply" href="#" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:0.4rem;">
                <i class="fa-solid fa-reply"></i> Trả Lời Qua Email
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_versioned('js/admin-contact.js') }}"></script>
@endpush

