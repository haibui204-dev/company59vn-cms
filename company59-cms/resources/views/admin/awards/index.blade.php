@extends('admin.layouts.admin')

@section('title', 'Quản lý Giải thưởng & Huân chương')

@section('content')
<div class="card">
    <div class="card-header" style="justify-content: space-between;">
        <h3 class="card-title"><i class="fa-solid fa-medal"></i> Danh sách Huân chương & Giải thưởng</h3>
        <a href="{{ route('admin.awards.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm mới</a>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        @include('admin.components.bulk-toolbar', [
            'module'     => 'awards',
            'url'        => route('admin.awards.bulk-delete'),
            'entityName' => 'danh hiệu / huân chương'
        ])

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="bulk-select-all" data-module="awards" title="Chọn tất cả trên trang này">
                        </th>
                        <th width="80">Huy hiệu</th>
                        <th>Tên giải thưởng / Huân chương</th>
                        <th>Cơ quan trao tặng</th>
                        <th width="120">Năm trao tặng</th>
                        <th width="100">Trạng thái</th>
                        <th width="140" style="text-align: right;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($awards as $award)
                        @php $trans = $award->translation('vi') ?? $award->translations->first(); @endphp
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" class="bulk-row-select" data-module="awards" value="{{ $award->id }}">
                            </td>
                            <td>
                                @if($award->badge_image)
                                    <img src="{{ asset($award->badge_image) }}" alt="Badge" style="width: 50px; height: 50px; object-fit: contain; border-radius: 4px; border: 1px solid #e2e8f0;">
                                @else
                                    <div style="width: 50px; height: 50px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; border-radius: 4px; color: #94a3b8;">
                                        <i class="fa-solid fa-award fa-lg"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <strong style="color: var(--blue-primary); font-size: 0.95rem;">{{ $trans->title ?? 'Chưa đặt tên' }}</strong>
                                @if($award->is_featured)
                                    <span class="badge" style="background: #fef3c7; color: #b45309; margin-left: 0.5rem;"><i class="fa-solid fa-star"></i> Tiêu biểu</span>
                                @endif
                            </td>
                            <td>{{ $award->awarding_body }}</td>
                            <td><span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 700;">{{ $award->year_awarded }}</span></td>
                            <td>
                                @if($award->is_active)
                                    <span class="badge badge-success">Hiển thị</span>
                                @else
                                    <span class="badge" style="background: #f1f5f9; color: #64748b;">Ẩn</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.awards.edit', $award->id) }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.awards.destroy', $award->id) }}" method="POST" style="display: inline-block;" data-confirm="Bạn có chắc chắn muốn xóa danh hiệu này?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                <i class="fa-solid fa-award fa-3x" style="margin-bottom: 1rem; display: block;"></i>
                                Chưa có huân chương / giải thưởng nào được thêm.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($awards->hasPages())
            <div style="margin-top: 1.5rem;">
                {{ $awards->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
