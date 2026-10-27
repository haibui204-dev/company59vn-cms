@extends('errors.layout')

@section('body_class', 'error-404')
@section('code', '404')
@section('badge', 'Lỗi Trang')
@section('icon')
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/><path d="M8 11h6"/></svg>
@endsection
@section('title', 'Không Tìm Thấy Trang')
@section('message', 'Trang bạn đang tìm kiếm không tồn tại hoặc đã được di chuyển. Vui lòng kiểm tra lại đường dẫn hoặc quay về trang chủ.')
