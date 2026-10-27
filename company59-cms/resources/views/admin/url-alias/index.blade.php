@extends('admin.layouts.admin')

@section('title', 'Quản Lý Đường Dẫn SEO Slug')
@section('page_title', 'Quản Lý Đường Dẫn Thân Thiện SEO (Url Alias Router)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-link"></i> Danh Sách Đường Dẫn SEO Slug</h3>
        <form method="GET" action="{{ route('admin.url-alias.index') }}" style="display:flex; gap:0.5rem;">
            <input type="text" name="search" class="form-control" placeholder="Tìm slug..." value="{{ $search }}">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i> Tìm</button>
        </form>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'url-alias',
            'url'        => route('admin.url-alias.bulk-delete'),
            'entityName' => 'đường dẫn SEO Slug'
        ])

        <form action="{{ route('admin.url-alias.store') }}" method="POST" style="display:flex; gap:0.75rem; margin-bottom: 1.5rem; background:#f8fafc; padding:1rem; border-radius:6px; border:1px solid #e2e8f0;">
            @csrf
            <input type="text" name="query" class="form-control" placeholder="Query (ví dụ: congtrinhxaydung_id=15)" required style="width: 250px;">
            <input type="text" name="link_than_thien" class="form-control" placeholder="Slug thân thiện (ví dụ: nha-quoc-hoi)" required style="flex-grow:1;">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Thêm Slug SEO</button>
        </form>

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="url-alias" title="Chọn tất cả trên trang này">
                    </th>
                    <th>ID</th>
                    <th>Query Nội Bộ (Module Target)</th>
                    <th>Đường Dẫn Thân Thiện (Friendly SEO Slug)</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($aliases as $a)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="url-alias" value="{{ $a->url_alias_id }}">
                        </td>
                        <td>{{ $a->url_alias_id }}</td>
                        <td><code>{{ $a->query }}</code></td>
                        <td><strong style="color:#0284c7;">/{{ $a->link_than_thien }}</strong></td>
                        <td>
                            @if(admin_can('content.delete'))
                            <form action="{{ route('admin.url-alias.destroy', $a->url_alias_id) }}" method="POST" data-confirm="Xóa SEO slug này?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có SEO slug nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top: 1rem;">
            {{ $aliases->links() }}
        </div>
    </div>
</div>
@endsection
