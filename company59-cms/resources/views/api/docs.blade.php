<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Company 59 - REST API Documentation (OpenAPI 3.0)</title>
    <link rel="icon" href="/pictures/logo/logo-vi.png" type="image/png">
    {{-- Swagger UI is pinned to swagger-ui-dist 5.11.0 and protected with SRI;
         this page is gated to local/testing or admins with api.docs.view. --}}
    <link rel="stylesheet"
          href="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui.css"
          integrity="sha384-+yyzNgM3K92sROwsXxYCxaiLWxWJ0G+v/9A+qIZ2rgefKgkdcmJI+L601cqPD/Ut"
          crossorigin="anonymous" />
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #fafafa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
        .topbar-header {
            background: #0b2545;
            color: #ffffff;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .topbar-header h1 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .topbar-header a {
            color: #38bdf8;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .topbar-header a:hover {
            color: #ffffff;
        }
        .swagger-ui .topbar { display: none; }
        .swagger-ui .info { margin: 2rem 0; }
        .swagger-ui .info .title { color: #0b2545; }
    </style>
</head>
<body>
    <div class="topbar-header">
        <h1 style="display: flex; align-items: center; gap: 0.6rem; margin: 0; font-size: 1.15rem;">
            <img src="{{ asset_versioned('images/logo-vi-m.png') }}" alt="Company 59" style="height: 32px; width: 32px; background: #fff; border-radius: 50%; padding: 2px; box-shadow: 0 0 6px rgba(0,0,0,0.3);">
            Company 59 Corporate REST API v1
        </h1>
        <div>
            <a href="/" target="_blank">🌐 Website Trang Chủ</a>
            <span style="color: #64748b; margin: 0 0.5rem;">|</span>
            <a href="/cpanellogin/login" target="_blank">🛡️ Admin CMS</a>
        </div>
    </div>

    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-bundle.js"
            integrity="sha384-qn5tagrAjZi8cSmvZ+k3zk4+eDEEUcP9myuR2J6V+/H6rne++v6ChO7EeHAEzqxQ"
            crossorigin="anonymous"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-standalone-preset.js"
            integrity="sha384-SiLF+uYBf9lVQW98s/XUYP14enXJN31bn0zu3BS1WFqr5hvnMF+w132WkE/v0uJw"
            crossorigin="anonymous"></script>
    <script src="{{ asset_versioned('js/api-docs.js') }}"></script>
</body>
</html>
