@extends('admin.layouts.admin')

@section('title', 'Nhật Ký Hệ Thống & An Toàn Thông Tin (Audit Logs)')
@section('page_title', 'Nhật Ký Hệ Thống & Bảo Mật')

@section('content')
<style>
    .audit-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }
    @media (max-width: 900px) { .audit-stats-grid { grid-template-columns: 1fr; } }

    .audit-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        box-shadow: 0 2px 8px -2px rgba(11, 37, 69, 0.05);
    }
    .audit-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .audit-stat-val { font-size: 1.5rem; font-weight: 800; color: #0b2545; line-height: 1.2; font-family: 'Montserrat', sans-serif; }
    .audit-stat-label { font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }

    .modal-radio-label {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 0.6rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    .modal-radio-label:hover {
        background: #f0f9ff;
        border-color: #0284c7;
    }
    .modal-radio-label input[type="radio"] {
        accent-color: #0284c7;
        width: 18px;
        height: 18px;
    }
</style>

{{-- PAGE HEADER & ACTION CONTROLS --}}
<div class="admin-page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2 style="font-size: 1.35rem; font-weight: 800; color: #0b2545; margin: 0; display: flex; align-items: center; gap: 0.6rem;">
            <i class="fa-solid fa-shield-halved" style="color: #0284c7;"></i>
            NHẬT KÝ HỆ THỐNG & AN TOÀN THÔNG TIN
        </h2>
        <p style="margin: 0.25rem 0 0 0; color: #64748b; font-size: 0.85rem;">
            Lưu vết đầy đủ các thao tác quản trị, đăng nhập và thay đổi dữ liệu theo tiêu chuẩn an toàn thông tin.
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <a href="{{ route('admin.audit-logs.export', request()->query()) }}" class="btn btn-outline-secondary" title="Xuất dữ liệu ra file Excel / CSV">
            <i class="fa-solid fa-file-excel" style="color: #16a34a;"></i> Xuất CSV Lưu Trữ
        </a>
        @if(admin_can('audit.prune'))
        <button type="button" class="btn btn-danger" data-csp-action="modal-open" data-csp-target="pruneModal" title="Dọn dẹp nhật ký cũ để giải phóng dung lượng">
            <i class="fa-solid fa-broom"></i> Dọn Dẹp / Xóa Nhật Ký
        </button>
        @endif
    </div>
</div>

{{-- CAPACITY & STORAGE KPI CARDS --}}
<div class="audit-stats-grid">
    <div class="audit-stat-card">
        <div class="audit-stat-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="fa-solid fa-database"></i>
        </div>
        <div>
            <div class="audit-stat-val">{{ number_format($totalLogsCount) }}</div>
            <div class="audit-stat-label">Tổng Bản Ghi (~{{ $estimatedSizeKb }} KB)</div>
        </div>
    </div>

    <div class="audit-stat-card">
        <div class="audit-stat-icon" style="background: #fef3c7; color: #d97706;">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <div>
            <div class="audit-stat-val" style="font-size: 1.15rem;">
                {{ $oldestLog ? $oldestLog->created_at->format('d/m/Y H:i') : 'Chưa có dữ liệu' }}
            </div>
            <div class="audit-stat-label">Bản Ghi Cũ Nhất Trong CSDL</div>
        </div>
    </div>

    <div class="audit-stat-card">
        <div class="audit-stat-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="fa-solid fa-hard-drive"></i>
        </div>
        <div>
            <div class="audit-stat-val" style="color: #16a34a; font-size: 1.15rem;">
                <i class="fa-solid fa-circle-check"></i> Bộ Nhớ Tối Ưu
            </div>
            <div class="audit-stat-label">Hosting Storage Health</div>
        </div>
    </div>
</div>

{{-- SEARCH & FILTER BAR --}}
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body" style="padding: 1.1rem 1.5rem;">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" style="display: flex; gap: 0.85rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 220px;">
                <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm theo tài khoản, IP, ID, hành động, module..." class="form-control" style="font-size: 0.875rem;">
            </div>
            <div>
                <select name="module" class="form-control" style="font-size: 0.875rem; min-width: 170px;">
                    <option value="">-- Tất cả Module --</option>
                    @foreach($modules as $m)
                        <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ strtoupper($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="action" class="form-control" style="font-size: 0.875rem; min-width: 170px;">
                    <option value="">-- Tất cả Hành động --</option>
                    @foreach($actions as $a)
                        <option value="{{ $a }}" {{ $action === $a ? 'selected' : '' }}>{{ strtoupper($a) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-filter"></i> Lọc Nhật Ký
            </button>
            @if($keyword || $module || $action)
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-rotate-left"></i> Xóa lọc
                </a>
            @endif
        </form>
    </div>
</div>

{{-- LOGS DATA TABLE --}}
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Thời Gian</th>
                    <th>Tài Khoản</th>
                    <th>Hành Động</th>
                    <th>Module</th>
                    <th>Địa Chỉ IP</th>
                    <th>Chi Tiết Dữ Liệu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td style="color: #94a3b8; font-weight: 700;">#{{ $log->id }}</td>
                        <td style="color: #334155; font-size: 0.8rem; white-space: nowrap;">
                            <i class="fa-regular fa-clock" style="color: #94a3b8;"></i> {{ $log->created_at?->format('H:i:s d/m/Y') }}
                        </td>
                        <td style="font-weight: 700; color: #0b2545;">
                            <i class="fa-solid fa-user-shield" style="color: #0284c7; margin-right: 0.25rem;"></i> {{ $log->username }}
                        </td>
                        <td>
                            @if($log->action === 'create')
                                <span class="badge badge-success">CREATE</span>
                            @elseif($log->action === 'update')
                                <span class="badge badge-info">UPDATE</span>
                            @elseif(in_array($log->action, ['delete', 'bulk_delete', 'prune', 'prune_all']))
                                <span class="badge badge-danger">{{ strtoupper($log->action) }}</span>
                            @elseif(str_starts_with($log->action, 'bulk_'))
                                <span class="badge badge-warning">{{ strtoupper($log->action) }}</span>
                            @else
                                <span class="badge" style="background: #f1f5f9; color: #475569;">{{ strtoupper($log->action) }}</span>
                            @endif
                        </td>
                        <td>
                            <code style="background: #f1f5f9; color: #0f172a; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                {{ $log->module }}
                            </code>
                        </td>
                        <td style="color: #64748b; font-size: 0.8rem; font-family: monospace;">
                            {{ $log->ip_address }}
                        </td>
                        <td>
                            @if(!empty($log->details))
                                <details style="cursor: pointer;">
                                    <summary style="color: #0284c7; font-size: 0.8rem; font-weight: 700;">Xem chi tiết</summary>
                                    <pre style="margin-top: 0.5rem; background: #0f172a; color: #38bdf8; padding: 0.6rem; border-radius: 6px; font-size: 0.725rem; max-width: 420px; overflow-x: auto; box-shadow: inset 0 2px 4px rgba(0,0,0,0.3);">{{ json_encode($log->details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @else
                                <span style="color: #cbd5e1; font-size: 0.75rem;">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 3rem; text-align: center; color: #94a3b8;">
                            <i class="fa-solid fa-shield-halved" style="font-size: 2.5rem; margin-bottom: 0.75rem; display: block; color: #cbd5e1;"></i>
                            Chưa có bản ghi nhật ký hệ thống nào phù hợp với bộ lọc.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div style="padding: 1.25rem; border-top: 1px solid #e2e8f0;">
            {{ $logs->links() }}
        </div>
    @endif
</div>

{{-- MODAL PRUNE / CLEAR AUDIT LOGS --}}
<div id="pruneModal" class="modal-backdrop" data-modal role="dialog" aria-modal="true" aria-labelledby="prune-modal-title" aria-hidden="true" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-header">
            <h4 id="prune-modal-title" style="margin: 0; color: #991b1b; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> Dọn Dẹp & Giải Phóng Bộ Nhớ Nhật Ký
            </h4>
            <button type="button" class="close-btn" data-csp-action="modal-close" data-csp-target="pruneModal" aria-label="Đóng hộp thoại dọn dẹp nhật ký">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.audit-logs.prune') }}" data-confirm="Bạn có chắc chắn muốn thực hiện dọn dẹp các bản ghi nhật ký này? Thao tác không thể hoàn tác.">
            @csrf
            <div class="modal-body">
                <p style="font-size: 0.875rem; color: #475569; margin-bottom: 1.25rem; line-height: 1.5;">
                    Chọn thời hạn lưu trữ nhật ký an toàn. Các bản ghi trước mốc thời gian đã chọn sẽ được xóa vĩnh viễn khỏi cơ sở dữ liệu để tiết kiệm dung lượng hosting:
                </p>

                <label class="modal-radio-label">
                    <input type="radio" name="retention" value="60" checked>
                    <div>
                        <strong style="color: #0b2545; font-size: 0.9rem;">Giữ lại 60 ngày gần nhất (Khuyến nghị)</strong>
                        <div style="color: #64748b; font-size: 0.78rem;">Xóa tất cả nhật ký cũ hơn 60 ngày trước</div>
                    </div>
                </label>

                <label class="modal-radio-label">
                    <input type="radio" name="retention" value="30">
                    <div>
                        <strong style="color: #0b2545; font-size: 0.9rem;">Giữ lại 30 ngày gần nhất</strong>
                        <div style="color: #64748b; font-size: 0.78rem;">Dọn dẹp triệt để cho hosting có dung lượng hạn chế</div>
                    </div>
                </label>

                <label class="modal-radio-label">
                    <input type="radio" name="retention" value="90">
                    <div>
                        <strong style="color: #0b2545; font-size: 0.9rem;">Giữ lại 90 ngày gần nhất (Quý)</strong>
                        <div style="color: #64748b; font-size: 0.78rem;">Phù hợp với chu kỳ báo cáo an ninh mạng hàng quý</div>
                    </div>
                </label>

                <label class="modal-radio-label" style="border-color: #fecaca; background: #fff5f5;">
                    <input type="radio" name="retention" value="all">
                    <div>
                        <strong style="color: #dc2626; font-size: 0.9rem;">Xóa toàn bộ tất cả nhật ký (Truncate)</strong>
                        <div style="color: #991b1b; font-size: 0.78rem;">Xóa sạch toàn bộ lịch sử (Khuyến nghị xuất file CSV lưu trữ trước khi thực hiện)</div>
                    </div>
                </label>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="modal-close" data-csp-target="pruneModal">Hủy Bỏ</button>
                <button type="submit" class="btn btn-danger" >
                    <i class="fa-solid fa-trash-can"></i> Xác Nhận Dọn Dẹp
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
