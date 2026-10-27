@extends('admin.layouts.admin')

@section('title', 'Quản Lý Danh Mục')
@section('page_title', 'Quản Lý Danh Mục Nội Dung (Categories)')

@section('content')
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h3 class="card-title"><i class="fa-solid fa-layer-group"></i> Danh Sách Danh Mục Phân Loại</h3>
        
        <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
            <!-- Filter by Module Type -->
            <form method="GET" action="{{ route('admin.categories.index') }}" style="display: flex; gap: 0.5rem; align-items: center;">
                <select name="module" class="form-control" data-auto-submit style="width: auto; min-width: 180px;">
                    <option value="">-- Tất cả loại Module --</option>
                    @foreach($moduleTypes as $mKey => $mLabel)
                        <option value="{{ $mKey }}" {{ ($selectedModule === $mKey) ? 'selected' : '' }}>{{ $mLabel }}</option>
                    @endforeach
                </select>
                @if($keyword)
                    <input type="hidden" name="q" value="{{ $keyword }}">
                @endif
            </form>

            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Thêm Danh Mục Mới
            </a>
        </div>
    </div>
    
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'categories',
            'url'        => route('admin.categories.bulk-delete'),
            'entityName' => 'danh mục'
        ])

        <table class="table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <th style="width: 40px; text-align: center; padding: 0.75rem 0.5rem;">
                        <input type="checkbox" class="bulk-select-all" data-module="categories" title="Chọn tất cả trên trang này">
                    </th>
                    <th style="width: 60px; text-align: center;">STT</th>
                    <th>Tên Danh Mục (Tiếng Việt)</th>
                    <th>Tên Tiếng Anh (English)</th>
                    <th>Loại Module</th>
                    <th>Đường dẫn (Slug)</th>
                    <th style="text-align: center;">Số lượng mục</th>
                    <th style="text-align: center;">Trạng thái</th>
                    <th style="text-align: center; width: 140px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $c)
                    @php
                        $viName = $c->description(1)->name ?? '';
                        $enName = $c->description(2)->name ?? '';
                        $moduleBadgeStyle = match($c->module_type) {
                            'congtrinhxaydung' => 'background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd;',
                            'news'             => 'background: #fef3c7; color: #d97706; border: 1px solid #fde68a;',
                            'duandautu'        => 'background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0;',
                            default            => 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;',
                        };
                        $moduleLabel = $moduleTypes[$c->module_type] ?? $c->module_type;
                    @endphp
                    <tr style="border-bottom: 1px solid #f1f5f9; vertical-align: middle;">
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="categories" value="{{ $c->category_id }}">
                        </td>
                        <td style="text-align: center; color: #64748b; font-size: 0.85rem;">{{ $c->sort_order }}</td>
                        <td>
                            <strong style="color: var(--blue-primary); font-size: 0.95rem;">{{ $viName }}</strong>
                        </td>
                        <td>
                            <span style="color: #475569; font-size: 0.9rem;">{{ $enName ?: '—' }}</span>
                        </td>
                        <td>
                            <span class="badge" style="{{ $moduleBadgeStyle }} padding: 0.25rem 0.6rem; border-radius: 4px; font-weight: 600; font-size: 0.8rem; display: inline-block;">
                                {{ $moduleLabel }}
                            </span>
                        </td>
                        <td>
                            <code style="background: #f8fafc; padding: 0.2rem 0.4rem; border-radius: 4px; border: 1px solid #e2e8f0; color: #0f172a; font-size: 0.85rem;">
                                {{ $c->slug }}
                            </code>
                        </td>
                        <td style="text-align: center;">
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.2rem 0.5rem; border-radius: 9999px; background: #f1f5f9; color: #334155; font-size: 0.8rem; font-weight: 700;">
                                <i class="fa-solid fa-list-check" style="font-size: 0.75rem; color: #64748b;"></i> {{ $c->items_count ?? 0 }}
                            </span>
                        </td>
                        <td style="text-align: center;">
                            @if($c->status)
                                <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #16a34a; font-size: 0.85rem; font-weight: 600;">
                                    <i class="fa-solid fa-circle-check"></i> Hiển thị
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #94a3b8; font-size: 0.85rem; font-weight: 600;">
                                    <i class="fa-solid fa-circle-minus"></i> Ẩn
                                </span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <div style="display: flex; gap: 0.4rem; justify-content: center;">
                                <a href="{{ route('admin.categories.edit', $c->category_id) }}" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;" title="Chỉnh sửa">
                                    <i class="fa-solid fa-pencil"></i> Sửa
                                </a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.categories.destroy', $c->category_id) }}" method="POST" data-confirm="Bạn có chắc chắn muốn xóa danh mục này?" style="display: inline;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;" title="Xóa danh mục">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94a3b8; padding: 3rem;">
                            <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; margin-bottom: 0.5rem; color: #cbd5e1; display: block;"></i>
                            Chưa có danh mục nào trong hệ thống.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
