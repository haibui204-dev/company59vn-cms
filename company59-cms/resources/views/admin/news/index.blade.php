@extends('admin.layouts.admin')

@section('title', 'Quản Lý Tin Tức & Sự Kiện')
@section('page_title', 'Quản Lý Tin Tức, Sự Kiện & Hoạt Động Đoàn Thể')

@section('content')
<!-- SUMMARY STATS -->
<div class="adm-stat-grid">
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--sky">
            <i class="fa-solid fa-newspaper"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tổng bài viết</div>
            <div class="adm-stat-value">{{ $newsList->total() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--red">
            <i class="fa-solid fa-fire"></i>
        </div>
        <div>
            <div class="adm-stat-label">Tin Hot / Tiêu biểu</div>
            <div class="adm-stat-value adm-stat-value--red">{{ $newsList->where('tinhot', 1)->count() }}</div>
        </div>
    </div>
    <div class="adm-stat-card">
        <div class="adm-stat-icon adm-stat-icon--green">
            <i class="fa-solid fa-folder-open"></i>
        </div>
        <div>
            <div class="adm-stat-label">Chuyên mục tin</div>
            <div class="adm-stat-value adm-stat-value--green">{{ $categories->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header flex justify-between items-center flex-wrap gap-075">
        <h3 class="card-title"><i class="fa-solid fa-newspaper"></i> Danh Sách Bài Viết Tin Tức</h3>
        <div class="flex gap-05 flex-wrap items-center">
            <!-- Live In-Table Filter -->
            <div class="adm-search-field adm-search-field--240">
                <i class="fa-solid fa-magnifying-glass adm-search-icon"></i>
                <input type="text" id="news-live-filter" placeholder="Lọc nhanh tiêu đề, chuyên mục..." class="form-control adm-search-input" data-live-filter data-filter-rows="#news-table tbody tr.news-row" data-filter-empty="#no-news-results" data-filter-clear="#news-filter-clear">
                <button type="button" id="news-filter-clear" class="adm-search-clear">&times;</button>
            </div>
            @if(admin_can('exports.run'))
            <a href="{{ route('admin.export.csv', 'news') }}" class="btn btn-outline-secondary adm-btn-soft" title="Xuất danh sách tin tức ra file CSV/Excel">
                <i class="fa-solid fa-file-excel text-green-600"></i> Xuất CSV
            </a>
            @endif
            <form method="GET" action="{{ route('admin.news.index') }}" class="flex gap-05 m-0">
                <select name="category_id" class="form-control h-36 fs-085" data-auto-submit>
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->category_id }}" {{ $catId == $c->category_id ? 'selected' : '' }}>{{ $c->description(1)->name ?? '' }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.news.create') }}" class="btn btn-primary h-36"><i class="fa-solid fa-plus"></i> Viết Bài Mới</a>
        </div>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'      => 'news',
            'url'         => route('admin.news.bulk-delete'),
            'statusUrl'   => route('admin.news.bulk-status'),
            'categoryUrl' => route('admin.news.bulk-category'),
            'entityName'  => 'bài viết tin tức'
        ])

        <div class="table-responsive">
            <table class="table" id="news-table">
                <thead>
                    <tr>
                        <th class="w-40 text-center">
                            <input type="checkbox" class="bulk-select-all" data-module="news" title="Chọn tất cả trên trang này">
                        </th>
                        <th class="w-60">STT</th>
                        <th class="w-90">Hình ảnh</th>
                        <th>Tiêu đề bài viết (VI)</th>
                        <th>Danh mục</th>
                        <th>Trạng thái</th>
                        <th>Tin Hot</th>
                        <th>Lượt xem</th>
                        <th class="text-center w-170">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newsList as $n)
                        <tr class="news-row">
                            <td class="text-center">
                                <input type="checkbox" class="bulk-row-select" data-module="news" value="{{ $n->news_id }}">
                            </td>
                            <td><span class="text-slate-500 fw-600">#{{ $n->news_id }}</span></td>
                            <td>
                                <img src="{{ $n->image }}" class="adm-table-thumb" data-fallback-src="{{ asset('images/hero/hero-defense-hq.jpg') }}">
                            </td>
                            <td>
                                <strong class="text-navy fs-095">{{ $n->description(1)?->name ?? '' }}</strong>
                            </td>
                            <td><span class="badge badge-info fw-600"><i class="fa-solid fa-tag fs-07 mr-3px"></i> {{ $n->category?->description(1)?->name ?? 'Chưa phân loại' }}</span></td>
                            <td>
                                @include('admin.components.publish-state', ['status' => $n->status, 'compact' => true])
                            </td>
                            <td>
                                @if($n->tinhot)
                                    <span class="badge badge-danger text-red-600"><i class="fa-solid fa-fire"></i> Tin Hot</span>
                                @else
                                    <span class="text-slate-400 fs-08">Bình thường</span>
                                @endif
                            </td>
                            <td><span class="text-slate-500 fs-085"><i class="fa-solid fa-eye fs-075 mr-3px"></i> {{ number_format($n->viewed) }}</span></td>
                            <td class="text-center">
                                <div class="adm-actions-cell">
                                    @if((int) $n->status === 1 && $n->slug)
                                        <a href="{{ url('/tin-tuc/'.rawurlencode($n->slug)) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary adm-btn-view" title="Xem trên website"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @else
                                        <a href="{{ route('admin.previews.news', $n->news_id) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary adm-btn-view" title="Xem trước bản nháp (noindex)"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    <a href="{{ route('admin.news.edit', $n->news_id) }}" class="btn btn-primary adm-btn-xs"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    @if(admin_can('content.delete'))
                                    <form action="{{ route('admin.news.destroy', $n->news_id) }}" method="POST" data-confirm="Xóa bài viết này?" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger adm-btn-xs" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="adm-empty-cell">
                                <i class="fa-regular fa-newspaper adm-palette-empty-icon"></i>
                                Chưa có bài viết tin tức nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-news-results" class="adm-no-results">
            <i class="fa-solid fa-filter-circle-xmark fs-18 mb-05 block text-slate-300"></i>
            Không tìm thấy bài viết nào khớp với từ khóa tìm kiếm.
        </div>

        <div class="mt-1">
            {{ $newsList->links() }}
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


