@extends('admin.layouts.admin')
@section('title', 'Quản Lý Tuyển Dụng')
@section('page_title', 'Quản Lý Tin Tuyển Dụng Nhân Sự')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-briefcase"></i> Danh Sách Tin Tuyển Dụng</h3>
        <a href="{{ route('admin.recruitment.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Đăng Tin Tuyển Dụng Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'recruitment',
            'url'        => route('admin.recruitment.bulk-delete'),
            'statusUrl'  => route('admin.recruitment.bulk-status'),
            'entityName' => 'vị trí tuyển dụng'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="recruitment" title="Chọn tất cả trên trang này">
                    </th>
                    <th>STT</th>
                    <th>Tiêu đề vị trí (VI)</th>
                    <th>Bộ phận</th>
                    <th>Địa điểm</th>
                    <th>Mức lương</th>
                    <th>Số lượng</th>
                    <th>Hạn nộp</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jobs as $j)
                    @php $vi = $j->descriptions->firstWhere('language_id', 1); @endphp
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="recruitment" value="{{ $j->recruitment_id }}">
                        </td>
                        <td>{{ $j->recruitment_id }}</td>
                        <td><strong>{{ $vi->title ?? '—' }}</strong></td>
                        <td>{{ $vi->department ?? '—' }}</td>
                        <td>{{ $j->work_location ?? '—' }}</td>
                        <td><span style="color: #16a34a; font-weight: 600;">{{ $j->salary_range ?? 'Thỏa thuận' }}</span></td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7;">{{ $j->quantity }} người</span></td>
                        <td>
                            @if($j->deadline)
                                @php $isExpired = \Carbon\Carbon::parse($j->deadline)->isPast(); @endphp
                                <span style="color: {{ $isExpired ? '#ef4444' : '#16a34a' }};">{{ \Carbon\Carbon::parse($j->deadline)->format('d/m/Y') }}</span>
                                @if($isExpired) <span style="font-size:0.7rem; color:#ef4444;">(Hết hạn)</span> @endif
                            @else
                                <span style="color:#94a3b8;">Không giới hạn</span>
                            @endif
                        </td>
                        <td>
                            @if($j->status)
                                <span class="badge badge-success" style="background:#dcfce7; color:#16a34a;">✅ Hiển thị</span>
                            @else
                                <span class="badge badge-danger" style="background:#fee2e2; color:#dc2626;">❌ Ẩn</span>
                            @endif
                        </td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.recruitment.edit', $j->recruitment_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.recruitment.destroy', $j->recruitment_id) }}" method="POST" data-confirm="Xóa tin tuyển dụng này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có tin tuyển dụng nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
