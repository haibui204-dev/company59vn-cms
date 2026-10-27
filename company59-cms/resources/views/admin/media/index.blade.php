@extends('admin.layouts.admin')

@section('title', 'Thư viện Tệp tin & Media')

@section('content')
<div class="card">
    <div class="card-header" style="justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <h3 class="card-title"><i class="fa-solid fa-photo-film"></i> Thư viện Media & Tệp tin Tải lên</h3>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; cursor: pointer; margin: 0; background: #f1f5f9; padding: 0.4rem 0.75rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                <input type="checkbox" class="bulk-select-all" data-module="media" title="Chọn tất cả trên trang này">
                <span style="font-weight: 600; color: #475569;">Chọn tất cả</span>
            </label>
            <form action="{{ route('admin.media.sync') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="btn btn-secondary" title="Tự động quét và đồng bộ toàn bộ ảnh/tệp đã tải lên vào Thư viện" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <i class="fa-solid fa-arrows-rotate"></i> Quét & Đồng bộ
                </button>
            </form>
            <button type="button" class="btn btn-primary" data-csp-action="modal-open" data-csp-target="upload-modal">
                <i class="fa-solid fa-cloud-arrow-up"></i> Tải tệp lên
            </button>
        </div>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        @include('admin.components.bulk-toolbar', [
            'module'     => 'media',
            'url'        => route('admin.media.bulk-delete'),
            'entityName' => 'tệp media'
        ])

        <!-- SEARCH & FILTER BAR -->
        <form method="GET" action="{{ route('admin.media.index') }}" style="display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
            <input type="text" name="q" class="form-control" style="max-width: 350px;" placeholder="Tìm kiếm theo tên tệp..." value="{{ request('q') }}">
            <select name="type" class="form-control" style="max-width: 200px;">
                <option value="">-- Tất cả định dạng --</option>
                <option value="image" {{ request('type') === 'image' ? 'selected' : '' }}>Hình ảnh (Image)</option>
                <option value="application/pdf" {{ request('type') === 'application/pdf' ? 'selected' : '' }}>Tài liệu PDF</option>
            </select>
            <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Lọc</button>
            @if(request('q') || request('type'))
                <a href="{{ route('admin.media.index') }}" class="btn btn-secondary" style="background: #e2e8f0; color: #475569;"><i class="fa-solid fa-xmark"></i> Xóa lọc</a>
            @endif
        </form>

        <!-- MEDIA GRID -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1.25rem;">
            @forelse($mediaList as $item)
                <div class="card" style="margin-bottom: 0; padding: 0.5rem; text-align: center; border: 1px solid #e2e8f0; position: relative;">
                    <input type="checkbox" class="bulk-row-select" data-module="media" value="{{ $item->id }}" style="position: absolute; top: 8px; left: 8px; z-index: 10; width: 18px; height: 18px; cursor: pointer; accent-color: #ef4444;">
                    <div style="height: 130px; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 4px;">
                        @if(str_starts_with($item->mime_type, 'image/'))
                            <img src="{{ asset($item->file_path) }}" alt="{{ $item->alt_text }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        @else
                            <a href="{{ $item->uuid ? route('media.download', $item->uuid) : asset($item->file_path) }}" title="Tải tài liệu PDF" style="display: inline-flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: #ef4444;">
                                <i class="fa-solid fa-file-pdf fa-3x"></i>
                            </a>
                        @endif
                    </div>
                    <div style="padding: 0.5rem 0.25rem; font-size: 0.8rem; text-align: left;">
                        <p style="font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 0.2rem;" title="{{ $item->file_name }}">
                            {{ $item->file_name }}
                        </p>
                        <p style="color: #64748b; font-size: 0.75rem; margin-bottom: 0.5rem;">
                            {{ round($item->file_size / 1024) }} KB • {{ $item->width ? $item->width . 'x' . $item->height : 'Document' }}
                        </p>
                        <div style="display: flex; gap: 0.5rem; justify-content: space-between;">
                            <button type="button" class="btn btn-secondary btn-sm" data-csp-action="copy-path" data-path="{{ $item->file_path }}" title="Sao chép đường dẫn">
                                <i class="fa-solid fa-copy"></i>
                            </button>
                            @if(admin_can('content.delete'))
                            <form action="{{ route('admin.media.destroy', $item->id) }}" method="POST" data-confirm="Bạn có chắc chắn muốn xóa tệp tin này?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #94a3b8;">
                    <i class="fa-solid fa-folder-open fa-3x" style="margin-bottom: 1rem; display: block;"></i>
                    Không tìm thấy tệp tin media nào.
                </div>
            @endforelse
        </div>

        @if($mediaList->hasPages())
            <div style="margin-top: 1.5rem;">
                {{ $mediaList->links() }}
            </div>
        @endif
    </div>
</div>

<!-- UPLOAD MODAL -->
<div id="upload-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="upload-modal-title" aria-hidden="true" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #fff; border-radius: 8px; max-width: 500px; width: 90%; padding: 1.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h4 id="upload-modal-title" style="font-weight: 700; color: var(--blue-primary); margin: 0;"><i class="fa-solid fa-cloud-arrow-up"></i> Tải tệp tin lên</h4>
            <button type="button" data-csp-action="modal-close" data-csp-target="upload-modal" aria-label="Đóng hộp thoại tải tệp" style="border: none; background: none; font-size: 1.25rem; cursor: pointer;">&times;</button>
        </div>
        <form action="{{ route('admin.media.upload') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Chọn tệp tin (JPEG, PNG, WebP, PDF)</label>
                <input type="file" name="file" class="form-control" required accept="image/*,.pdf">
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Tiêu đề tệp tin (Tùy chọn)</label>
                <input type="text" name="title" class="form-control" placeholder="Tên chú thích tệp...">
            </div>
            <div class="form-group">
                <label class="form-label" style="font-weight: 700;">Văn bản thay thế (Alt text SEO)</label>
                <input type="text" name="alt_text" class="form-control" placeholder="Mô tả hình ảnh cho SEO...">
            </div>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" data-csp-action="modal-close" data-csp-target="upload-modal">Hủy</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Tải lên</button>
            </div>
        </form>
    </div>
</div>


@endsection
