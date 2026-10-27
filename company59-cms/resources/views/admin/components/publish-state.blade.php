@php
    // B-16: one visible publish state for the list and edit screens.
    $isPublished = (int) ($status ?? 0) === 1;
    $compact = $compact ?? false;
    $previewUrl = $previewUrl ?? null;
@endphp

<span class="badge" @if(! $compact) role="status" @endif
      style="display:inline-flex; align-items:center; gap:0.35rem; font-weight:700; padding:0.3rem 0.55rem;
             background:{{ $isPublished ? '#dcfce7' : '#fef3c7' }};
             color:{{ $isPublished ? '#166534' : '#92400e' }};
             border:1px solid {{ $isPublished ? '#86efac' : '#fcd34d' }};"
      title="{{ $isPublished ? 'Nội dung đang hiển thị công khai' : 'Nội dung chỉ lưu trong CMS, chưa công khai' }}">
    <i class="fa-solid {{ $isPublished ? 'fa-circle-check' : 'fa-file-pen' }}" aria-hidden="true"></i>
    {{ $isPublished ? 'Đã xuất bản' : 'Bản nháp' }}
</span>

@if(! $compact && $previewUrl)
    <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
       class="btn btn-outline-secondary"
       style="display:inline-flex; align-items:center; gap:0.35rem; padding:0.35rem 0.7rem;
              background:#f8fafc; border:1px solid #cbd5e1; color:#334155;"
       title="Xem trước nội dung trong một tab mới (noindex)">
        <i class="fa-solid fa-eye" aria-hidden="true"></i> Xem trước
    </a>
@endif
