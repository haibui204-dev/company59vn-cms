@extends('admin.layouts.admin')

@section('title', 'Thêm Menu Mới')
@section('page_title', 'Thêm Menu Navigation Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Thêm Mục Menu Mới</h3>
        <a href="{{ route('admin.menu.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.menu.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Menu cha (Parent)</label>
                <select name="parent_id" class="form-control">
                    <option value="0">-- Menu Cấp Dưới (Gốc) --</option>
                    @foreach($parents as $p)
                        <option value="{{ $p->menu_id }}">{{ $p->description(1)->name ?? '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Tên Menu (Tiếng Việt)</label>
                <input type="text" name="vi_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tên Menu (English)</label>
                <input type="text" name="en_name" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Đường dẫn Link / URL</label>
                <input type="text" name="link" class="form-control" placeholder="ví dụ: cong-trinh-xay-dung.html">
            </div>
            <div class="form-group">
                <label class="form-label">FontAwesome Icon Class (nếu có)</label>
                <input type="text" name="icon_class" class="form-control" placeholder="fa-solid fa-chevron-down">
            </div>
            <div class="form-group">
                <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị menu này</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Menu</button>
        </form>
    </div>
</div>
@endsection
