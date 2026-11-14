@php
    $challengeWidget = \App\Services\Challenge\ChallengeManager::widget();
@endphp

@if($challengeWidget)
    <div class="form-group challenge-group mb-125">
        @if($challengeWidget['driver'] === 'turnstile')
            <div class="cf-turnstile" data-sitekey="{{ $challengeWidget['site_key'] }}"></div>
        @else
            <div class="h-captcha" data-sitekey="{{ $challengeWidget['site_key'] }}"></div>
        @endif
        @once
            <script src="{{ $challengeWidget['script_url'] }}" async defer></script>
        @endonce
        <p class="form-hint fs-078 text-slate-500 mt-035">
            <i class="fa-solid fa-shield-halved"></i>
            Xác minh bảo mật do nhà cung cấp bên thứ ba thực hiện. Không dùng dữ liệu biểu mẫu của bạn.
        </p>
        @error('challenge')
            <div class="text-red-700 fs-082 mt-035" role="alert">{{ $message }}</div>
        @enderror
    </div>
@endif
