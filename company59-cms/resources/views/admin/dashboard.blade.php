@extends('admin.layouts.admin')

@section('title', 'Bảng Điều Khiển Tổng Quan')
@section('page_title', 'Bảng Điều Khiển Tổng Quan')

@section('content')
<style>
    .welcome-banner {
        background: linear-gradient(135deg, #0b2545 0%, #081d37 50%, #004b93 100%);
        border-radius: 12px;
        padding: 1.75rem 2rem;
        color: #ffffff;
        margin-bottom: 1.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 10px 25px -5px rgba(11, 37, 69, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.1);
        position: relative;
        overflow: hidden;
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(230, 81, 0, 0.25) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .welcome-text h2 { font-size: 1.45rem; font-weight: 800; margin-bottom: 0.35rem; color: #ffffff; letter-spacing: -0.25px; }
    .welcome-text p { font-size: 0.9rem; color: #94a3b8; margin: 0; font-weight: 500; }
    .status-badge-group { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
    .status-pill {
        display: inline-flex; align-items: center; gap: 0.4rem;
        background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.15); padding: 0.4rem 0.85rem;
        border-radius: 9999px; font-size: 0.8rem; font-weight: 600; color: #e0f2fe;
    }
    .pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 10px #22c55e; display: inline-block; }

    .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem; margin-bottom: 1.75rem; }
    @media (max-width: 1200px) { .metrics-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 640px) { .metrics-grid { grid-template-columns: 1fr; } }

    .metric-card {
        background: #ffffff; padding: 1.35rem 1.35rem 1.15rem; border-radius: 10px;
        border: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 1rem;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); text-decoration: none; color: inherit;
        box-shadow: 0 4px 15px -3px rgba(11, 37, 69, 0.05);
    }
    .metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 25px -4px rgba(11, 37, 69, 0.12);
        border-color: #cbd5e1;
    }
    .metric-top { display: flex; align-items: center; justify-content: space-between; }
    .metric-val { font-size: 2.25rem; font-weight: 900; color: #0b2545; line-height: 1.1; font-family: 'Montserrat', sans-serif; }
    .metric-label { font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 0.2rem; }
    .metric-icon {
        width: 52px; height: 52px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.45rem; flex-shrink: 0; transition: transform 0.2s;
    }
    .metric-card:hover .metric-icon { transform: scale(1.1); }
    .metric-actions { display: flex; gap: 0.5rem; padding-top: 0.75rem; border-top: 1px solid #f1f5f9; }
    .metric-btn {
        display: inline-flex; align-items: center; gap: 0.35rem;
        padding: 0.35rem 0.75rem; border-radius: 6px; font-size: 0.78rem;
        font-weight: 700; text-decoration: none; transition: all 0.15s ease;
    }
    .metric-btn:hover { filter: brightness(0.92); transform: translateY(-1px); }

    .bg-blue { background: #e0f2fe; color: #0284c7; }
    .bg-green { background: #dcfce7; color: #16a34a; }
    .bg-amber { background: #fef3c7; color: #d97706; }
    .bg-purple { background: #f3e8ff; color: #9333ea; }
    .bg-teal { background: #ccfbf1; color: #0d9488; }
    .bg-indigo { background: #e0e7ff; color: #4f46e5; }
    .bg-orange { background: #ffedd5; color: #ea580c; }
    .bg-red { background: #fee2e2; color: #dc2626; }

    .quick-actions-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.85rem; }
    @media (max-width: 992px) { .quick-actions-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 540px) { .quick-actions-grid { grid-template-columns: 1fr; } }

    .qa-btn {
        display: flex; flex-direction: column; align-items: center; gap: 0.6rem;
        padding: 1.25rem 0.75rem; background: #ffffff; border: 1px solid #e2e8f0;
        border-radius: 10px; text-decoration: none; color: #334155;
        font-size: 0.85rem; font-weight: 700; text-align: center;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); cursor: pointer;
        box-shadow: 0 2px 6px rgba(0,0,0,0.02);
    }
    .qa-btn:hover {
        border-color: #0284c7; color: #0b2545;
        background: #f0f9ff; transform: translateY(-2px);
        box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.15);
    }
    .qa-btn i { font-size: 1.65rem; transition: transform 0.2s; }
    .qa-btn:hover i { transform: scale(1.15); }
</style>

{{-- GREETING BANNER --}}
<div class="welcome-banner">
    <div class="welcome-text">
        <h2>Xin chào, {{ Auth::user()->fullname ?? 'Quản trị viên' }}!</h2>
        <p>Hệ thống Quản trị Cổng Thông tin & Dữ liệu Tổng Công ty 59 — Bộ Quốc Phòng đang hoạt động ổn định.</p>
    </div>
    <div class="status-badge-group">
        <div class="status-pill">
            <span class="pulse-dot"></span>
            <span>Hệ Thống Trực Tuyến</span>
        </div>
        <div class="status-pill">
            <i class="fa-solid fa-server" style="color: #38bdf8;"></i>
            <span>PHP 8.2 / SQLite Live</span>
        </div>
        <div class="status-pill">
            <i class="fa-solid fa-clock" style="color: #f59e0b;"></i>
            <span>{{ now()->format('d/m/Y') }}</span>
        </div>
    </div>
</div>

{{-- ============================
     ROW 1: PRIMARY METRIC CARDS
============================== --}}
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ $stats['total_projects'] }}</div>
                <div class="metric-label">Công Trình Xây Dựng</div>
            </div>
            <div class="metric-icon bg-blue"><i class="fa-solid fa-building"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.projects.index') }}" class="metric-btn bg-blue"><i class="fa-solid fa-list"></i> Xem Danh Sách</a>
            <a href="{{ route('admin.projects.create') }}" class="metric-btn bg-green"><i class="fa-solid fa-plus"></i> Thêm Mới</a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ $stats['total_news'] }}</div>
                <div class="metric-label">Bài Viết Tin Tức</div>
            </div>
            <div class="metric-icon bg-green"><i class="fa-solid fa-newspaper"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.news.index') }}" class="metric-btn bg-green"><i class="fa-solid fa-list"></i> Xem Danh Sách</a>
            <a href="{{ route('admin.news.create') }}" class="metric-btn bg-blue"><i class="fa-solid fa-plus"></i> Viết Bài</a>
        </div>
    </div>

    @if(admin_can('pii.view'))
    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ $stats['unread_contacts'] }}</div>
                <div class="metric-label">Hộp Thư Liên Hệ</div>
            </div>
            <div class="metric-icon bg-amber"><i class="fa-solid fa-envelope-open-text"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.contact.index') }}" class="metric-btn bg-amber"><i class="fa-solid fa-inbox"></i> Xem Thư Đến</a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ $stats['unread_applications'] }}</div>
                <div class="metric-label">Hồ Sơ Tuyển Dụng</div>
            </div>
            <div class="metric-icon bg-purple"><i class="fa-solid fa-file-signature"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.formtuyendung.index') }}" class="metric-btn bg-purple"><i class="fa-solid fa-inbox"></i> CV Vault</a>
            <a href="{{ route('admin.recruitment.index') }}" class="metric-btn bg-indigo"><i class="fa-solid fa-briefcase"></i> Vị Trí</a>
        </div>
    </div>
    @endif
</div>

{{-- ============================
     ROW 2: SECONDARY METRICS
============================== --}}
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ \App\Models\Duandautu::count() }}</div>
                <div class="metric-label">Dự Án Đầu Tư</div>
            </div>
            <div class="metric-icon bg-teal"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.investments.index') }}" class="metric-btn bg-teal"><i class="fa-solid fa-list"></i> Xem</a>
            <a href="{{ route('admin.investments.create') }}" class="metric-btn bg-green"><i class="fa-solid fa-plus"></i> Thêm</a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ \App\Models\Congtythanhvien::count() }}</div>
                <div class="metric-label">Đơn Vị Thành Viên</div>
            </div>
            <div class="metric-icon bg-indigo"><i class="fa-solid fa-sitemap"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.subsidiaries.index') }}" class="metric-btn bg-indigo"><i class="fa-solid fa-list"></i> Xem</a>
            <a href="{{ route('admin.subsidiaries.create') }}" class="metric-btn bg-green"><i class="fa-solid fa-plus"></i> Thêm</a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ \App\Models\Equipment::count() }}</div>
                <div class="metric-label">Năng Lực Thiết Bị</div>
            </div>
            <div class="metric-icon bg-orange"><i class="fa-solid fa-truck-monster"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.equipment.index') }}" class="metric-btn bg-orange"><i class="fa-solid fa-list"></i> Xem</a>
            <a href="{{ route('admin.equipment.create') }}" class="metric-btn bg-green"><i class="fa-solid fa-plus"></i> Thêm</a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-top">
            <div>
                <div class="metric-val">{{ \App\Models\Leadership::count() }}</div>
                <div class="metric-label">Ban Lãnh Đạo</div>
            </div>
            <div class="metric-icon bg-red"><i class="fa-solid fa-user-tie"></i></div>
        </div>
        <div class="metric-actions">
            <a href="{{ route('admin.leadership.index') }}" class="metric-btn bg-red"><i class="fa-solid fa-list"></i> Xem</a>
            <a href="{{ route('admin.leadership.create') }}" class="metric-btn bg-green"><i class="fa-solid fa-plus"></i> Thêm</a>
        </div>
    </div>
</div>

{{-- ============================
     ROW 3: RECENT DATA
============================== --}}
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.75rem;">
    @if(admin_can('pii.view'))
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fa-solid fa-paper-plane" style="color: #0284c7;"></i> Thư Liên Hệ Mới Nhất</h3>
            <a href="{{ route('admin.contact.index') }}" class="btn btn-outline-secondary btn-sm">Xem tất cả</a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentContacts->isEmpty())
                <p style="color: #64748b; text-align:center; padding: 2rem;">Chưa có thư liên hệ nào.</p>
            @else
                <table class="table">
                    <thead><tr><th>Họ và tên</th><th>Email / SĐT</th><th>Ngày gửi</th></tr></thead>
                    <tbody>
                        @foreach($recentContacts as $c)
                            <tr>
                                <td><strong>{{ $c->fullname }}</strong></td>
                                <td>{{ $c->email }}<br><small style="color:#64748b;">{{ $c->phone }}</small></td>
                                <td style="font-size: 0.8rem; color:#64748b;">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fa-solid fa-building-flag" style="color: #16a34a;"></i> Công Trình Mới Thêm</h3>
            <a href="{{ route('admin.projects.index') }}" class="btn btn-outline-secondary btn-sm">Xem tất cả</a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentProjects->isEmpty())
                <p style="color: #64748b; text-align:center; padding: 2rem;">Chưa có công trình nào.</p>
            @else
                <table class="table">
                    <thead><tr><th>Tên công trình</th><th>Địa điểm</th><th>Quy mô</th></tr></thead>
                    <tbody>
                        @foreach($recentProjects as $p)
                            <tr>
                                <td><strong>{{ $p->description(1)->name ?? 'Chưa cập nhật' }}</strong></td>
                                <td style="color:#64748b;">{{ $p->location }}</td>
                                <td style="color:#64748b;">{{ $p->scale }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>

{{-- ============================
     ROW 4: QUICK ACTIONS
============================== --}}
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-bolt" style="color: #f59e0b;"></i> Thao Tác Nhanh Quản Trị</h3>
    </div>
    <div class="card-body">
        <div class="quick-actions-grid">
            <a href="{{ route('admin.news.create') }}" class="qa-btn">
                <i class="fa-solid fa-newspaper" style="color:#16a34a;"></i>
                <span>Viết Bài Tin Tức</span>
            </a>
            <a href="{{ route('admin.projects.create') }}" class="qa-btn">
                <i class="fa-solid fa-building" style="color:#0284c7;"></i>
                <span>Thêm Công Trình</span>
            </a>
            <a href="{{ route('admin.recruitment.create') }}" class="qa-btn">
                <i class="fa-solid fa-briefcase" style="color:#ea580c;"></i>
                <span>Đăng Tuyển Dụng</span>
            </a>
            <a href="{{ route('admin.hero-slides.create') }}" class="qa-btn">
                <i class="fa-solid fa-images" style="color:#9333ea;"></i>
                <span>Thêm Hero Banner</span>
            </a>
            <a href="{{ route('admin.investments.create') }}" class="qa-btn">
                <i class="fa-solid fa-chart-pie" style="color:#0d9488;"></i>
                <span>Thêm Dự Án Đầu Tư</span>
            </a>
            <a href="{{ route('admin.equipment.create') }}" class="qa-btn">
                <i class="fa-solid fa-truck-monster" style="color:#e65100;"></i>
                <span>Thêm Thiết Bị Máy</span>
            </a>
            <a href="{{ route('admin.banners.index') }}" class="qa-btn">
                <i class="fa-solid fa-panorama" style="color:#d97706;"></i>
                <span>Banner Trang Con</span>
            </a>
            @if(admin_can('settings.view'))
            <a href="{{ route('admin.settings.index') }}" class="qa-btn">
                <i class="fa-solid fa-sliders" style="color:#4f46e5;"></i>
                <span>Cấu Hình Hệ Thống</span>
            </a>
            @endif
        </div>
    </div>
</div>

@endsection
