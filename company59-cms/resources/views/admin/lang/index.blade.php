@extends('admin.layouts.admin')

@section('title', 'Quản Lý Nhãn Giao Diện (Lang)')
@section('page_title', 'Trình Dịch & Quản Lý Nhãn Giao Diện (Lang System)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-language"></i> Danh Sách Từ Khóa Nhãn Giao Diện</h3>
        <form method="GET" action="{{ route('admin.lang.index') }}" style="display: flex; gap: 0.5rem;">
            <select name="module" class="form-control" onchange="this.form.submit()">
                <option value="">-- Tất cả Modules --</option>
                @foreach($modules as $mod)
                    <option value="{{ $mod }}" {{ $module == $mod ? 'selected' : '' }}>Module: {{ $mod }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Key Nhãn</th>
                    <th>Module</th>
                    <th>Tiếng Việt (VI)</th>
                    <th>English (EN)</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($langs as $l)
                    <tr>
                        <td><code>{{ $l->key }}</code></td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0369a1;">{{ $l->module }}</span></td>
                        <td>
                            <form action="{{ route('admin.lang.update', $l->lang_id) }}" method="POST" style="display:flex; gap:0.5rem;">
                                @csrf
                                <input type="text" name="vi_name" class="form-control" value="{{ $l->description(1)->name ?? '' }}" style="width: 220px;">
                        </td>
                        <td>
                                <input type="text" name="en_name" class="form-control" value="{{ $l->description(2)->name ?? '' }}" style="width: 220px;">
                        </td>
                        <td>
                                <button type="submit" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 1rem;">
            {{ $langs->links() }}
        </div>
    </div>
</div>
@endsection
