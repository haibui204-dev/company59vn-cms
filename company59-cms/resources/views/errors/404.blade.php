<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Không Tìm Thấy Trang | Công Ty 59</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0b2545 0%, #1a3a5c 40%, #0d1f33 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
        }
        .bg-pattern {
            position: fixed; inset: 0; z-index: 0;
            background-image: repeating-linear-gradient(45deg, rgba(255,255,255,0.02) 0px, rgba(255,255,255,0.02) 1px, transparent 1px, transparent 40px);
        }
        .error-container {
            position: relative; z-index: 1;
            text-align: center;
            padding: 3rem 2rem;
            max-width: 600px;
        }
        .error-badge {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: rgba(215,164,35,0.15); border: 1px solid rgba(215,164,35,0.4);
            color: #d7a423; padding: 0.5rem 1.2rem;
            border-radius: 999px; font-size: 0.8rem; font-weight: 600;
            letter-spacing: 0.05em; text-transform: uppercase; margin-bottom: 2rem;
        }
        .error-code {
            font-size: clamp(6rem, 20vw, 10rem);
            font-weight: 700; line-height: 1;
            background: linear-gradient(135deg, #d7a423, #f0c94a, #a07010);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text; margin-bottom: 1.5rem;
        }
        h1 { font-size: 1.8rem; font-weight: 600; margin-bottom: 1rem; }
        p { color: rgba(255,255,255,0.7); font-size: 1rem; line-height: 1.6; margin-bottom: 2.5rem; }
        .btn-group { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.85rem 1.8rem; border-radius: 8px;
            font-weight: 600; font-size: 0.95rem; text-decoration: none;
            transition: all 0.2s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #d7a423, #f0c94a);
            color: #0b2545;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(215,164,35,0.4); }
        .btn-secondary {
            background: rgba(255,255,255,0.1); color: white;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.15); }
        .divider { width: 60px; height: 2px; background: #d7a423; margin: 0 auto 2rem; }
    </style>
</head>
<body>
    <div class="bg-pattern"></div>
    <div class="error-container">
        <div class="error-badge"><i class="fa-solid fa-triangle-exclamation"></i> Lỗi Trang</div>
        <div class="error-code">404</div>
        <div class="divider"></div>
        <h1>Không Tìm Thấy Trang</h1>
        <p>Trang bạn đang tìm kiếm không tồn tại hoặc đã được di chuyển.<br>Vui lòng kiểm tra lại đường dẫn hoặc quay về trang chủ.</p>
        <div class="btn-group">
            <a href="/" class="btn btn-primary"><i class="fa-solid fa-house"></i> Về Trang Chủ</a>
            <a href="javascript:history.back()" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Quay Lại</a>
        </div>
    </div>
</body>
</html>
