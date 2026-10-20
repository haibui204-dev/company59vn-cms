@extends('admin.layouts.admin')

@section('title', 'Quản Lý Tin Tức & Sự Kiện')
@section('page_title', 'Quản Lý Tin Tức, Sự Kiện & Hoạt Động Đoàn Thể')

@section('content')
<!-- SUMMARY STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-newspaper"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tổng bài viết</div>
            <div style="font-size:1.4rem; font-weight:800; color:#0b2545;">{{ $newsList->total() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-fire"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tin Hot / Tiêu biểu</div>
            <div style="font-size:1.4rem; font-weight:800; color:#b91c1c;">{{ $newsList->where('tinhot', 1)->count() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#dcfce7; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-folder-open"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Chuyên mục tin</div>
            <div style="font-size:1.4rem; font-weight:800; color:#16a34a;">{{ $categories->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <h3 class="card-title"><i class="fa-solid fa-newspaper"></i> Danh Sách Bài Viết Tin Tức</h3>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            <!-- Live In-Table Filter -->
            <div style="position:relative; min-width:240px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:0.85rem;"></i>
                <input type="text" id="news-live-filter" placeholder="Lọc nhanh tiêu đề, chuyên mục..." class="form-control" style="padding-left:2rem; padding-right:1.75rem; font-size:0.85rem; height:36px;">
                <button type="button" id="news-filter-clear" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; display:none;">&times;</button>
            </div>
            <a href="{{ route('admin.export.csv', 'news') }}" class="btn btn-outline-secondary" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155; height:36px;" title="Xuất danh sách tin tức ra file CSV/Excel">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Xuất CSV
            </a>
            <form method="GET" action="{{ route('admin.news.index') }}" style="display:flex; gap:0.5rem; margin:0;">
                <select name="category_id" class="form-control" onchange="this.form.submit()" style="height:36px; font-size:0.85rem;">
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->category_id }}" {{ $catId == $c->category_id ? 'selected' : '' }}>{{ $c->description(1)->name ?? '' }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.news.create') }}" class="btn btn-primary" style="height:36px;"><i class="fa-solid fa-plus"></i> Viết Bài Mới</a>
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
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="news" title="Chọn tất cả trên trang này">
                        </th>
                        <th style="width: 60px;">STT</th>
                        <th style="width: 90px;">Hình ảnh</th>
                        <th>Tiêu đề bài viết (VI)</th>
                        <th>Danh mục</th>
                        <th>Tin Hot</th>
                        <th>Lượt xem</th>
                        <th style="text-align: center; width: 170px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newsList as $n)
                        <tr class="news-row">
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="news" value="{{ $n->news_id }}">
                            </td>
                            <td><span style="color:#64748b; font-weight:600;">#{{ $n->news_id }}</span></td>
                            <td>
                                <img src="{{ $n->image }}" style="width: 80px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow:0 1px 2px rgba(0,0,0,0.05);" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero-defense-hq.jpg') }}';">
                            </td>
                            <td>
                                <strong style="color:#0b2545; font-size:0.95rem;">{{ $n->description(1)?->name ?? '' }}</strong>
                            </td>
                            <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7; font-weight:600;"><i class="fa-solid fa-tag" style="font-size:0.7rem; margin-right:3px;"></i> {{ $n->category?->description(1)?->name ?? 'Chưa phân loại' }}</span></td>
                            <td>
                                @if($n->tinhot)
                                    <span class="badge" style="background:#fee2e2; color:#dc2626; font-weight:700;"><i class="fa-solid fa-fire"></i> Tin Hot</span>
                                @else
                                    <span style="color:#94a3b8; font-size:0.8rem;">Bình thường</span>
                                @endif
                            </td>
                            <td><span style="color:#64748b; font-size:0.85rem;"><i class="fa-solid fa-eye" style="font-size:0.75rem; margin-right:3px;"></i> {{ number_format($n->viewed) }}</span></td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:0.35rem;">
                                    <a href="{{ url('tin-tuc/' . $n->news_id) }}" target="_blank" class="btn btn-outline-secondary" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; background:#f8fafc; border:1px solid #cbd5e1; color:#475569;" title="Xem trước bài viết"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    <a href="{{ route('admin.news.edit', $n->news_id) }}" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    <form action="{{ route('admin.news.destroy', $n->news_id) }}" method="POST" onsubmit="return confirm('Xóa bài viết này?');" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                                <i class="fa-regular fa-newspaper" style="font-size:2rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
                                Chưa có bài viết tin tức nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-news-results" style="display:none; text-align:center; padding:2rem; color:#94a3b8;">
            <i class="fa-solid fa-filter-circle-xmark" style="font-size:1.8rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
            Không tìm thấy bài viết nào khớp với từ khóa tìm kiếm.
        </div>

        <div style="margin-top: 1rem;">
            {{ $newsList->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('bulk-category-select');
    if (categorySelect) {
        categorySelect.innerHTML = `
            <option value="">-- Chọn danh mục đích --</option>
            @foreach($categories as $c)
                <option value="{{ $c->category_id }}">{{ $c->description(1)->name ?? 'Danh mục #' . $c->category_id }}</option>
            @endforeach
        `;
    }

    // Live in-table filter
    const filterInput = document.getElementById('news-live-filter');
    const clearBtn = document.getElementById('news-filter-clear');
    const tableRows = document.querySelectorAll('#news-table tbody tr.news-row');
    const noResults = document.getElementById('no-news-results');

    if (filterInput) {
        filterInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            clearBtn.style.display = query.length > 0 ? 'block' : 'none';
            let matchCount = 0;

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                    matchCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (noResults) {
                noResults.style.display = (matchCount === 0 && query.length > 0) ? 'block' : 'none';
            }
        });

        clearBtn.addEventListener('click', function() {
            filterInput.value = '';
            filterInput.dispatchEvent(new Event('input'));
            filterInput.focus();
        });
    }
});
</script>
@endpush


