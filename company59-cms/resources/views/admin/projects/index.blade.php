@extends('admin.layouts.admin')

@section('title', 'Quản Lý Công Trình Xây Dựng')
@section('page_title', 'Quản Lý Danh Sách Công Trình Xây Dựng')

@section('content')
<!-- SUMMARY STATS -->
<div class="adm-stat-grid">
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--sky">
            <i class="fa-solid fa-building"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tổng công trình</div>
            <div class="adm-stat-value">{{ $projects->total() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--amber">
            <i class="fa-solid fa-star"></i>
        </div>
        <div>
            <div class="adm-stat-label">Dự án nổi bật</div>
            <div class="adm-stat-value adm-stat-value--amber">{{ $projects->where('noibat', 1)->count() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--green">
            <i class="fa-solid fa-folder-tree"></i>
        </div>
        <div>
            <div class="adm-stat-label">Danh mục dự án</div>
            <div class="adm-stat-value adm-stat-value--green">{{ $categories->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header flex justify-between items-center flex-wrap gap-075">
        <h3 class="card-title"><i class="fa-solid fa-building"></i> Danh Sách Công Trình Xây Dựng</h3>
        <div class="flex gap-05 flex-wrap items-center">
            <!-- Live In-Table Filter -->
            <div class="adm-search-field adm-search-field--240">
                <i class="fa-solid fa-magnifying-glass adm-search-icon"></i>
                <input type="text" id="project-live-filter" placeholder="Lọc nhanh tên, địa điểm, quy mô..." class="form-control adm-search-input" data-live-filter data-filter-rows="#projects-table tbody tr.project-row" data-filter-empty="#no-project-results" data-filter-clear="#project-filter-clear">
                <button type="button" id="project-filter-clear" class="adm-search-clear">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'projects') }}" class="btn btn-outline-secondary adm-btn-soft" title="Xuất toàn bộ danh sách công trình ra file CSV/Excel">
                <i class="fa-solid fa-file-excel text-green-600"></i> Xuất CSV
            </a>
            @endif
            <form method="GET" action="{{ route('admin.projects.index') }}" class="flex gap-05 m-0">
                <select name="category_id" class="form-control h-36 fs-085" data-auto-submit>
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->category_id }}" {{ $catId == $c->category_id ? 'selected' : '' }}>{{ $c->description(1)->name ?? '' }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.projects.create') }}" class="btn btn-primary h-36"><i class="fa-solid fa-plus"></i> Thêm Mới</a>
        </div>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'      => 'projects',
            'url'         => route('admin.projects.bulk-delete'),
            'statusUrl'   => route('admin.projects.bulk-status'),
            'categoryUrl' => route('admin.projects.bulk-category'),
            'entityName'  => 'công trình xây dựng'
        ])

        <div class="table-responsive">
            <table class="table" id="projects-table">
                <thead>
                    <tr>
                        <th class="w-40 text-center">
                            <input type="checkbox" class="bulk-select-all" data-module="projects" title="Chọn tất cả trên trang này">
                        </th>
                        <th class="w-60">STT</th>
                        <th class="w-90">Hình ảnh</th>
                        <th>Tên Công trình (VI)</th>
                        <th>Danh mục</th>
                        <th>Địa điểm</th>
                        <th>Quy mô</th>
                        <th>Trạng thái</th>
                        <th>Nổi bật</th>
                        <th class="text-center w-170">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $p)
                        <tr class="project-row">
                            <td class="text-center">
                                <input type="checkbox" class="bulk-row-select" data-module="projects" value="{{ $p->congtrinhxaydung_id }}">
                            </td>
                            <td><span class="text-slate-500 fw-600">#{{ $p->congtrinhxaydung_id }}</span></td>
                            <td>
                                <img src="{{ $p->image }}" class="adm-table-thumb" data-fallback-src="{{ asset('images/hero/hero-civil-landmark.jpg') }}">
                            </td>
                            <td>
                                <strong class="text-navy fs-095">{{ $p->description(1)?->name ?? '' }}</strong>
                            </td>
                            <td><span class="badge badge-info fw-600"><i class="fa-solid fa-tag fs-07 mr-3px"></i> {{ $p->category?->description(1)?->name ?? 'Chưa phân loại' }}</span></td>
                            <td><span class="text-slate-600 fs-085"><i class="fa-solid fa-location-dot text-slate-400 fs-075"></i> {{ $p->location ?? '—' }}</span></td>
                            <td><span class="text-slate-600 fs-085">{{ $p->scale ?? '—' }}</span></td>
                            <td>
                                @include('admin.components.publish-state', ['status' => $p->status, 'compact' => true])
                            </td>
                            <td>
                                @if($p->noibat)
                                    <span class="badge badge-warning"><i class="fa-solid fa-star text-amber"></i> Nổi bật</span>
                                @else
                                    <span class="text-slate-400 fs-08">Bình thường</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="adm-actions-cell">
                                    @if((int) $p->status === 1 && $p->slug)
                                        <a href="{{ url('/cong-trinh/'.rawurlencode($p->slug)) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary adm-btn-view" title="Xem trên website"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @else
                                        <a href="{{ route('admin.previews.projects', $p->congtrinhxaydung_id) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary adm-btn-view" title="Xem trước bản nháp (noindex)"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    <a href="{{ route('admin.projects.edit', $p->congtrinhxaydung_id) }}" class="btn btn-primary adm-btn-xs"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    @if(admin_can('content.delete'))
                                    <form action="{{ route('admin.projects.destroy', $p->congtrinhxaydung_id) }}" method="POST" data-confirm="Xóa công trình này?" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger adm-btn-xs" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="adm-empty-cell">
                                <i class="fa-regular fa-building adm-palette-empty-icon"></i>
                                Chưa có công trình nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-project-results" class="adm-no-results">
            <i class="fa-solid fa-filter-circle-xmark fs-18 mb-05 block text-slate-300"></i>
            Không tìm thấy công trình nào khớp với từ khóa tìm kiếm.
        </div>

        <div class="mt-1">
            {{ $projects->links() }}
        </div>
    </div>
</div>
<template id="bulk-category-options">
            <option value="">-- Chọn danh mục đích --</option>
            @foreach($categories as $c)
                <option value="{{ $c->category_id }}">{{ $c->description(1)->name ?? 'Danh mục #' . $c->category_id }}</option>
            @endforeach
</template>
@endsection


