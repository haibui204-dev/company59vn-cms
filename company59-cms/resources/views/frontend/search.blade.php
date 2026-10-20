@extends('frontend.layouts.main')

@section('title', ($langId == 2 ? 'Search Results: ' : 'Kết Quả Tìm Kiếm: ') . '"' . $query . '" | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('tim_kiem') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $langId == 2 ? 'SEARCH RESULTS: ' : 'KẾT QUẢ TÌM KIẾM: ' }} "{{ $query }}"</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Search' : 'Tìm kiếm' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        @if($projects->count() > 0)
            <h2 style="color: var(--blue-primary); font-size: 1.5rem; font-weight: 800; font-family: var(--font-heading); margin-bottom: 1.5rem;">
                {{ $langId == 2 ? 'CONSTRUCTION PROJECTS' : 'CÔNG TRÌNH XÂY DỰNG' }} ({{ $projects->count() }})
            </h2>
            <div class="projects-grid" style="margin-bottom: 3rem;">
                @foreach($projects as $p)
                    @php 
                        $pDesc = $p->description($langId); 
                        $pImg = ($p->image && file_exists(public_path($p->image))) 
                            ? asset($p->image) 
                            : (str_starts_with($p->image ?? '', 'http') ? $p->image : asset('images/hero/hero_banner_infrastructure.jpg'));
                    @endphp
                    @if($pDesc)
                        <div class="project-card">
                            <div class="project-thumb-box">
                                <img src="{{ $pImg }}" alt="{{ $pDesc->name }}" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero_banner_infrastructure.jpg') }}';">
                            </div>
                            <div class="project-details">
                                <h3 class="project-name"><a href="{{ route('projects.show', $p->congtrinhxaydung_id) }}">{{ $pDesc->name }}</a></h3>
                                <p class="project-snippet"><i class="fa-solid fa-location-dot" style="color: var(--accent-gold);"></i> {{ $p->location }}</p>
                                <a href="{{ route('projects.show', $p->congtrinhxaydung_id) }}" class="btn-detail-link">
                                    {{ $langId == 2 ? 'View Details' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if($newsList->count() > 0)
            <h2 style="color: var(--blue-primary); font-size: 1.5rem; font-weight: 800; font-family: var(--font-heading); margin-bottom: 1.5rem;">
                {{ $langId == 2 ? 'NEWS & ARTICLES' : 'TIN TỨC & BÀI VIẾT' }} ({{ $newsList->count() }})
            </h2>
            <div class="news-grid">
                @foreach($newsList as $n)
                    @php 
                        $nDesc = $n->description($langId); 
                        $nImg = ($n->image && file_exists(public_path($n->image))) 
                            ? asset($n->image) 
                            : (str_starts_with($n->image ?? '', 'http') ? $n->image : asset('images/hero/hero_banner_infrastructure.jpg'));
                    @endphp
                    @if($nDesc)
                        <div class="news-card">
                            <div class="news-thumb-box">
                                <img src="{{ $nImg }}" alt="{{ $nDesc->name }}" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero_banner_infrastructure.jpg') }}';">
                                <span class="news-date"><i class="fa-regular fa-calendar"></i> {{ $n->created_at->format('d/m/Y') }}</span>
                            </div>
                            <div class="news-body">
                                <h3 class="news-title"><a href="{{ url('tin-tuc/' . $n->news_id) }}">{{ $nDesc->name }}</a></h3>
                                <p class="news-excerpt">{{ \Illuminate\Support\Str::limit($nDesc->intro, 110) }}</p>
                                <a href="{{ url('tin-tuc/' . $n->news_id) }}" class="news-link">
                                    {{ $langId == 2 ? 'Read More' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if($projects->count() == 0 && $newsList->count() == 0)
            <div style="text-align: center; padding: 4rem 1rem; background: #fff; border-radius: var(--radius-md); border: 1px dashed var(--border-light);">
                <i class="fa-solid fa-magnifying-glass" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                <h3 style="color: #64748b; font-size: 1.25rem;">
                    {{ $langId == 2 ? 'No results found matching keyword' : 'Không tìm thấy kết quả nào phù hợp với từ khóa' }} "{{ $query }}".
                </h3>
            </div>
        @endif
    </div>
</section>
@endsection
