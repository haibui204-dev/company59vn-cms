@extends('errors.layout')
@section('body_class', 'error-410')
@section('code', '410')
@section('badge', 'Hồ Sơ Tuyển Dụng')
@section('icon')
    <svg viewBox="0 0 24 24"><path d="M3 6h18v12H3z"/><path d="m3 8 9 6 9-6"/></svg>
@endsection
@section('title', 'Đã Ngừng Nhận Hồ Sơ Online')
@section('message')
    Nộp hồ sơ online đã ngừng — Vui lòng gửi CV về <a href="mailto:tuyendung@company59.vn">tuyendung@company59.vn</a>
    <br>
    Online applications closed — Please send CV to <a href="mailto:tuyendung@company59.vn">tuyendung@company59.vn</a>
@endsection
@section('secondary')
    <a href="{{ url('/tuyen-dung') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v13H3z"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        Về Trang Tuyển Dụng
    </a>
@endsection
