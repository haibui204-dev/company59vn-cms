@extends('admin.layouts.admin')

@section('title', 'Quản Lý Menu Navigation')
@section('page_title', 'Quản Lý Cấu Trúc Menu Navigation')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-list-check"></i> Danh Sách Menu Topbar & Drawer</h3>
        <a href="{{ route('admin.menu.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Menu Mới</a>
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên Menu (VI)</th>
                    <th>Tên Menu (EN)</th>
                    <th>Đường dẫn (Link)</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($menus as $m)
                    <tr>
                        <td>{{ $m->menu_id }}</td>
                        <td><strong>{{ $m->description(1)->name ?? '' }}</strong></td>
                        <td>{{ $m->description(2)->name ?? '' }}</td>
                        <td><code>{{ $m->link }}</code></td>
                        <td>{{ $m->sort_order }}</td>
                        <td><span class="badge badge-success">Hiển thị</span></td>
                        <td style="display: flex; gap: 0.35rem;">
                            <a href="{{ route('admin.menu.edit', $m->menu_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                            @if(admin_can('content.delete'))
                            <form action="{{ route('admin.menu.destroy', $m->menu_id) }}" method="POST" data-confirm="Bạn chắc chắn muốn xóa menu này?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @foreach($m->children as $child)
                        <tr style="background: #f8fafc;">
                            <td>{{ $child->menu_id }}</td>
                            <td style="padding-left: 2.5rem;">↳ {{ $child->description(1)->name ?? '' }}</td>
                            <td>{{ $child->description(2)->name ?? '' }}</td>
                            <td><code>{{ $child->link }}</code></td>
                            <td>{{ $child->sort_order }}</td>
                            <td><span class="badge badge-success">Hiển thị</span></td>
                            <td style="display: flex; gap: 0.35rem;">
                                <a href="{{ route('admin.menu.edit', $child->menu_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.menu.destroy', $child->menu_id) }}" method="POST" data-confirm="Xóa menu con này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
