<!-- FLASH MESSAGES & VALIDATION ERRORS -->
@if(session('success'))
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}</div>
@endif
@if(session('warning'))
    <div class="alert alert-warning"><i class="fa-solid fa-circle-exclamation"></i> {{ session('warning') }}</div>
@endif
@if(session('info'))
    <div class="alert alert-info"><i class="fa-solid fa-info-circle"></i> {{ session('info') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom: 1.25rem; border-left: 4px solid #b91c1c; background: #fee2e2;">
        <div style="font-weight: 700; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; color: #991b1b;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>Vui lòng kiểm tra và bổ sung đầy đủ thông tin bắt buộc (Tiếng Việt & Tiếng Anh):</span>
        </div>
        <ul style="margin-left: 1.5rem; margin-top: 0.25rem; font-size: 0.875rem; color: #7f1d1d;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
