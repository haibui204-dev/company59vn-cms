@php
    $challengeWidget = \App\Services\Challenge\ChallengeManager::widget();
@endphp

@if($challengeWidget)
    <div class="form-group challenge-group" style="margin-bottom:1.25rem;">
        @if($challengeWidget['driver'] === 'turnstile')
            <div class="cf-turnstile" data-sitekey="{{ $challengeWidget['site_key'] }}"></div>
        @else
            <div class="h-captcha" data-sitekey="{{ $challengeWidget['site_key'] }}"></div>
        @endif
        @once
            <script src="{{ $challengeWidget['script_url'] }}" async defer></script>
        @endonce
        <p class="form-hint" style="font-size:0.78rem; color:#64748b; margin-top:0.35rem;">
            <i class="fa-solid fa-shield-halved"></i>
            Xác minh bảo mật do nhà cung cấp bên thứ ba thực hiện. Không dùng dữ liệu biểu mẫu của bạn.
        </p>
        @error('challenge')
            <div role="alert" style="color:#991b1b; font-size:0.82rem; margin-top:0.35rem;">{{ $message }}</div>
        @enderror
    </div>
@endif
