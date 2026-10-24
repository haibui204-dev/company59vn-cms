<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập CMS | CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG</title>
    <link rel="shortcut icon" href="{{ asset('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Roboto', sans-serif; }
        body {
            background: linear-gradient(135deg, #0a192f 0%, #0b2545 100%);
            height: 100vh; display: flex; align-items: center; justify-content: center;
        }
        .login-card {
            background: #ffffff; width: 420px; padding: 2.5rem; border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3); border-top: 4px solid #e65100;
        }
        .login-logo { text-align: center; margin-bottom: 1.5rem; }
        .login-logo img { height: 50px; }
        .login-title { text-align: center; font-size: 1.1rem; font-weight: 700; color: #0b2545; margin-bottom: 0.25rem; }
        .login-sub { text-align: center; font-size: 0.8rem; color: #64748b; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 0.4rem; }
        .form-control {
            width: 100%; padding: 0.75rem 1rem; font-size: 0.95rem; border: 1px solid #cbd5e1;
            border-radius: 6px; outline: none; transition: border-color 0.2s;
        }
        .form-control:focus { border-color: #0b2545; box-shadow: 0 0 0 3px rgba(11,37,69,0.1); }
        .btn-submit {
            width: 100%; padding: 0.85rem; background: #0b2545; color: #ffffff; border: none;
            border-radius: 6px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: background 0.2s;
        }
        .btn-submit:hover { background: #134074; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo">
            <img src="{{ asset('uploads/migration_company59/0073_logo-vi.png') }}" alt="Company 59 Logo">
        </div>
        <h2 class="login-title">HỆ THỐNG QUẢN TRỊ CMS 59</h2>
        <p class="login-sub">Đăng nhập tài khoản quản trị viên</p>

        @if($errors->any())
            <div class="alert-error">
                <i class="fa-solid fa-triangle-exclamation"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-user"></i> Tên đăng nhập</label>
                <input type="text" name="username" class="form-control" placeholder="Nhập tên đăng nhập (ví dụ: admin)" value="{{ old('username') }}" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-lock"></i> Mật khẩu</label>
                <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
            </div>
            <button type="submit" class="btn-submit">Đăng Nhập CMS <i class="fa-solid fa-right-to-bracket"></i></button>
        </form>
        <p style="text-align:center; margin-top:1rem; font-size:.85rem;">
            <a href="{{ route('admin.password.request') }}" style="color:#0b2545; text-decoration:none;">Quên mật khẩu?</a>
        </p>
    </div>
</body>
</html>
