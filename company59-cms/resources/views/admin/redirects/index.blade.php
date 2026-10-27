@extends('admin.layouts.admin')

@section('title', 'Quản lý SEO & Chuyển hướng 301')

@section('content')
<div class="card">
    <div class="card-header" style="justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <h3 class="card-title"><i class="fa-solid fa-arrows-split-up-and-left"></i> Danh sách Quy tắc Chuyển hướng 301 (SEO Redirects)</h3>
        <button type="button" class="btn btn-primary" data-csp-action="modal-open" data-csp-target="add-redirect-modal">
            <i class="fa-solid fa-plus"></i> Thêm quy tắc mới
        </button>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('admin.components.bulk-toolbar', [
            'module'     => 'redirects',
            'url'        => route('admin.redirects.bulk-delete'),
            'entityName' => 'quy tắc chuyển hướng SEO'
        ])

        <!-- SEARCH -->
        <form method="GET" action="{{ route('admin.redirects.index') }}" style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
            <input type="text" name="q" class="form-control" style="max-width: 400px;" placeholder="Tìm theo đường dẫn nguồn hoặc đích..." value="{{ request('q') }}">
            <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Tìm kiếm</button>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="redirects" title="Chọn tất cả trên trang này">
                        </th>
                        <th>Đường dẫn Nguồn (Cũ)</th>
                        <th>Đích đến Chuẩn hóa (Mới)</th>
                        <th width="120">Mã HTTP</th>
                        <th width="140">Lượt chuyển hướng</th>
                        <th width="100" style="text-align: right;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($redirects as $r)
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="redirects" value="{{ $r->id }}">
                            </td>
                            <td><code style="background: #fef2f2; color: #dc2626; padding: 0.2rem 0.4rem; border-radius: 4px; font-weight: 600;">{{ $r->source_path }}</code></td>
                            <td><code style="background: #f0fdf4; color: #16a34a; padding: 0.2rem 0.4rem; border-radius: 4px; font-weight: 600;">{{ $r->target_path }}</code></td>
                            <td><span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 700;">{{ $r->status_code }}</span></td>
                            <td><strong>{{ number_format($r->hit_count) }}</strong> lượt</td>
                            <td style="text-align: right;">
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.redirects.destroy', $r->id) }}" method="POST" data-confirm="Bạn có chắc chắn muốn xóa quy tắc này?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                Không có quy tắc chuyển hướng nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($redirects->hasPages())
            <div style="margin-top: 1.5rem;">
                {{ $redirects->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ADD REDIRECT MODAL -->
<div id="add-redirect-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="add-redirect-title" aria-hidden="true" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #fff; border-radius: 8px; max-width: 550px; width: 90%; padding: 1.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h4 id="add-redirect-title" style="font-weight: 700; color: var(--blue-primary); margin: 0;"><i class="fa-solid fa-plus"></i> Thêm Quy tắc Chuyển hướng 301</h4>
            <button type="button" data-csp-action="modal-close" data-csp-target="add-redirect-modal" aria-label="Đóng hộp thoại thêm chuyển hướng" style="border: none; background: none; font-size: 1.25rem; cursor: pointer;">&times;</button>
        </div>
        <form action="{{ route('admin.redirects.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Đường dẫn Nguồn (Source Path) <span style="color: red;">*</span></label>
                <input type="text" name="source_path" class="form-control" required placeholder="/gioi-thieu-cu.html">
                <small style="color: #64748b;">Đường dẫn cũ cần chuyển tiếp (bắt đầu bằng dấu /).</small>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Đường dẫn Đích (Target Path) <span style="color: red;">*</span></label>
                <input type="text" name="target_path" class="form-control" required placeholder="/gioi-thieu">
                <small style="color: #64748b;">URL đích chuẩn hóa trên hệ thống mới.</small>
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Mã Trạng Thái HTTP</label>
                <select name="status_code" class="form-control">
                    <option value="301" selected>301 - Chuyển hướng vĩnh viễn (Khuyên dùng cho SEO)</option>
                    <option value="302">302 - Chuyển hướng tạm thời</option>
                </select>
            </div>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" data-csp-action="modal-close" data-csp-target="add-redirect-modal">Hủy</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Tạo quy tắc</button>
            </div>
        </form>
    </div>
</div>
@endsection
