@php
    $consentId = $consentId ?? 'privacy-consent';
    $consentName = $consentName ?? 'consent';
    $consentIsEn = \App\Services\LanguageService::getLanguageCode() === 'en';
@endphp

{{-- B-14: explicit privacy consent. The hidden marker makes the server
     require this checkbox for browser form submissions only; legacy API
     clients are handled separately until OD-13. --}}
<input type="hidden" name="privacy_notice" value="1">
<div class="form-group privacy-consent" style="margin-bottom:1.25rem;">
    <label for="{{ $consentId }}" style="display:flex; align-items:flex-start; gap:0.55rem; font-size:0.85rem; color:#334155; line-height:1.55; cursor:pointer;">
        <input type="checkbox" id="{{ $consentId }}" name="{{ $consentName }}" value="1" required
               style="margin-top:0.2rem; width:18px; height:18px; flex:0 0 auto;"
               {{ old($consentName) ? 'checked' : '' }}>
        <span>
            @if($consentIsEn)
                I agree that Company 59 may process my personal data to respond to this request, in
                accordance with the <a href="{{ route('privacy') }}" target="_blank" rel="noopener" style="color:#0284c7; text-decoration:underline;">Privacy Policy</a>.
                I may withdraw consent at any time.
            @else
                Tôi đồng ý để Công ty 59 xử lý dữ liệu cá nhân của tôi cho mục đích phản hồi yêu cầu này,
                theo <a href="{{ route('privacy') }}" target="_blank" rel="noopener" style="color:#0284c7; text-decoration:underline;">Chính sách bảo mật</a>.
                Tôi có thể rút lại sự đồng ý bất cứ lúc nào.
            @endif
        </span>
    </label>
    @error($consentName)
        <div role="alert" style="color:#991b1b; font-size:0.82rem; margin-top:0.35rem;">{{ $message }}</div>
    @enderror
</div>
