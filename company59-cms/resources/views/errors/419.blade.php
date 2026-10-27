@extends('errors.layout')

@section('body_class', 'error-419')
@section('code', '419')
@section('badge', 'Phiên Làm Việc')
@section('icon')
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/><path d="M7 3 3 7"/><path d="m17 3 4 4"/></svg>
@endsection
@section('title', 'Phiên Làm Việc Đã Hết Hạn')
@section('message', 'Phiên làm việc của bạn đã hết hạn hoặc mã bảo mật của biểu mẫu không còn hợp lệ. Vui lòng tải lại trang, đăng nhập lại rồi gửi lại biểu mẫu.')
@section('secondary')
    <a href="{{ url('/cpanellogin/login') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
        Đăng Nhập Lại
    </a>
@endsection
