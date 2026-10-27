@extends('errors.layout')

@section('body_class', 'error-503')
@section('code', '503')
@section('badge', 'Bảo Trì Hệ Thống')
@section('icon')
    <svg viewBox="0 0 24 24"><path d="M14.5 6.5a4.5 4.5 0 0 0-6 6L4 17l3 3 4.5-4.5a4.5 4.5 0 0 0 6-6"/><path d="m16 8 4-4"/><path d="m18 4 2 2"/></svg>
@endsection
@section('title', 'Tạm Thời Không Khả Dụng')
@section('message', 'Hệ thống đang được bảo trì hoặc tạm thời quá tải. Chúng tôi sẽ đưa dịch vụ trở lại trong thời gian sớm nhất. Vui lòng thử lại sau ít phút.')
