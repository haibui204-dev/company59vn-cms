@extends('admin.layouts.admin')

@section('title', 'Quản Lý Công Trình Xây Dựng')
@section('page_title', 'Quản Lý Danh Sách Công Trình Xây Dựng')

@section('content')
<!-- SUMMARY STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-building"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Tổng công trình</div>
            <div style="font-size:1.4rem; font-weight:800; color:#0b2545;">{{ $projects->total() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-star"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Dự án nổi bật</div>
            <div style="font-size:1.4rem; font-weight:800; color:#b45309;">{{ $projects->where('noibat', 1)->count() }}</div>
        </div>
    </div>
    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="width:44px; height:44px; border-radius:8px; background:#dcfce7; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">
            <i class="fa-solid fa-folder-tree"></i>
        </div>
        <div>
            <div style="font-size:0.75rem; color:#64748b; font-weight:700; text-transform:uppercase;">Danh mục dự án</div>
            <div style="font-size:1.4rem; font-weight:800; color:#16a34a;">{{ $categories->count() }}</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <h3 class="card-title"><i class="fa-solid fa-building"></i> Danh Sách Công Trình Xây Dựng</h3>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            <!-- Live In-Table Filter -->
            <div style="position:relative; min-width:240px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:0.85rem;"></i>
                <input type="text" id="project-live-filter" placeholder="Lọc nhanh tên, địa điểm, quy mô..." class="form-control" style="padding-left:2rem; padding-right:1.75rem; font-size:0.85rem; height:36px;">
                <button type="button" id="project-filter-clear" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; display:none;">&times;</button>
            </div>
            <a href="{{ route('admin.export.csv', 'projects') }}" class="btn btn-outline-secondary" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155; height:36px;" title="Xuất toàn bộ danh sách công trình ra file CSV/Excel">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Xuất CSV
            </a>
            <form method="GET" action="{{ route('admin.projects.index') }}" style="display:flex; gap:0.5rem; margin:0;">
                <select name="category_id" class="form-control" onchange="this.form.submit()" style="height:36px; font-size:0.85rem;">
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->category_id }}" {{ $catId == $c->category_id ? 'selected' : '' }}>{{ $c->description(1)->name ?? '' }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.projects.create') }}" class="btn btn-primary" style="height:36px;"><i class="fa-solid fa-plus"></i> Thêm Mới</a>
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
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="projects" title="Chọn tất cả trên trang này">
                        </th>
                        <th style="width: 60px;">STT</th>
                        <th style="width: 90px;">Hình ảnh</th>
                        <th>Tên Công trình (VI)</th>
                        <th>Danh mục</th>
                        <th>Địa điểm</th>
                        <th>Quy mô</th>
                        <th>Nổi bật</th>
                        <th style="text-align: center; width: 170px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $p)
                        <tr class="project-row">
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="projects" value="{{ $p->congtrinhxaydung_id }}">
                            </td>
                            <td><span style="color:#64748b; font-weight:600;">#{{ $p->congtrinhxaydung_id }}</span></td>
                            <td>
                                <img src="{{ $p->image }}" style="width: 80px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow:0 1px 2px rgba(0,0,0,0.05);" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero-civil-landmark.jpg') }}';">
                            </td>
                            <td>
                                <strong style="color:#0b2545; font-size:0.95rem;">{{ $p->description(1)?->name ?? '' }}</strong>
                            </td>
                            <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7; font-weight:600;"><i class="fa-solid fa-tag" style="font-size:0.7rem; margin-right:3px;"></i> {{ $p->category?->description(1)?->name ?? 'Chưa phân loại' }}</span></td>
                            <td><span style="color:#475569; font-size:0.85rem;"><i class="fa-solid fa-location-dot" style="color:#94a3b8; font-size:0.75rem;"></i> {{ $p->location ?? '—' }}</span></td>
                            <td><span style="color:#475569; font-size:0.85rem;">{{ $p->scale ?? '—' }}</span></td>
                            <td>
                                @if($p->noibat)
                                    <span class="badge" style="background:#fef3c7; color:#b45309; font-weight:700;"><i class="fa-solid fa-star" style="color:#f59e0b;"></i> Nổi bật</span>
                                @else
                                    <span style="color:#94a3b8; font-size:0.8rem;">Bình thường</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:0.35rem;">
                                    <a href="{{ url('cong-trinh/' . $p->congtrinhxaydung_id) }}" target="_blank" class="btn btn-outline-secondary" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; background:#f8fafc; border:1px solid #cbd5e1; color:#475569;" title="Xem trước trên website"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    <a href="{{ route('admin.projects.edit', $p->congtrinhxaydung_id) }}" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                    <form action="{{ route('admin.projects.destroy', $p->congtrinhxaydung_id) }}" method="POST" onsubmit="return confirm('Xóa công trình này?');" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                                <i class="fa-regular fa-building" style="font-size:2rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
                                Chưa có công trình nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="no-project-results" style="display:none; text-align:center; padding:2rem; color:#94a3b8;">
            <i class="fa-solid fa-filter-circle-xmark" style="font-size:1.8rem; margin-bottom:0.5rem; display:block; color:#cbd5e1;"></i>
            Không tìm thấy công trình nào khớp với từ khóa tìm kiếm.
        </div>

        <div style="margin-top: 1rem;">
            {{ $projects->links() }}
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
    const filterInput = document.getElementById('project-live-filter');
    const clearBtn = document.getElementById('project-filter-clear');
    const tableRows = document.querySelectorAll('#projects-table tbody tr.project-row');
    const noResults = document.getElementById('no-project-results');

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


