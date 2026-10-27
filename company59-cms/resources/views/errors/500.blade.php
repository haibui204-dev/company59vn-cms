@extends('errors.layout')

@section('body_class', 'error-500')
@section('code', '500')
@section('badge', 'Lỗi Hệ Thống')
@section('icon')
    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01"/><path d="M7 16.5h.01"/></svg>
@endsection
@section('title', 'Lỗi Máy Chủ Nội Bộ')
@section('message', 'Đã xảy ra lỗi không mong muốn trên máy chủ. Đội ngũ kỹ thuật đã được thông báo và đang xử lý. Vui lòng thử lại sau vài phút.')
