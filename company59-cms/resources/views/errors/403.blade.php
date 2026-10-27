@extends('errors.layout')

@section('body_class', 'error-403')
@section('code', '403')
@section('badge', 'Truy Cập Bị Từ Chối')
@section('icon')
    <svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
@endsection
@section('title', 'Không Có Quyền Truy Cập')
@section('message', 'Bạn không có quyền truy cập trang hoặc tài nguyên này. Nếu bạn cho rằng đây là nhầm lẫn, vui lòng đăng nhập bằng tài khoản phù hợp hoặc liên hệ bộ phận quản trị.')
@section('secondary')
    <a href="{{ url('/cpanellogin/login') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
        Đăng Nhập
    </a>
@endsection
