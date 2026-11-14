{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('tin_tuc') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('tin_tuc', $langId, $langId == 2 ? 'COMPANY 59 NEWS & ACTIVITIES' : 'TIN TỨC & SỰ KIỆN CÔNG TY 59') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'News & Events' : 'Tin tức & sự kiện' }}</span>
        </p>
    </div>
</div>

<section class="section news-section">
    <div class="container">
        <div class="news-layout">
            <div>
                <div class="news-grid">
                    @foreach($newsList as $n)
                        @php $nDesc = $n->description($langId); @endphp
                        @if($nDesc)
                            @php $newsImg = image_display_url($n->image, 'images/hero/hero_banner_infrastructure.jpg'); @endphp
                            <div class="news-card">
                                <div class="news-thumb-box">
                                    <x-responsive-image
                                        :src="$newsImg"
                                        :alt="$nDesc->name"
                                        sizes="(max-width: 767px) 100vw, (max-width: 1200px) 50vw, 30vw"
                                        loading="lazy"
                                        fallback="images/hero/hero_banner_infrastructure.jpg"
                                        data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" />
                                    <span class="news-date"><i class="fa-regular fa-calendar"></i> {{ $n->created_at->format('d/m/Y') }}</span>
                                </div>
                                <div class="news-body">
                                    <h2 class="news-title"><a href="{{ detail_url($n, 'news.show') }}">{{ $nDesc->name }}</a></h2>
                                    <p class="news-excerpt">{{ \Illuminate\Support\Str::limit($nDesc->intro, 110) }}</p>
                                    <a href="{{ detail_url($n, 'news.show') }}" class="news-link" aria-label="{{ ($langId == 2 ? 'Read more: ' : 'Xem chi tiết: ').$nDesc->name }}">
                                        {{ $langId == 2 ? 'Read more' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div style="margin-top: 2rem;">
                    {{ $newsList->links() }}
                </div>
            </div>

            <div>
                <div style="background: #ffffff; padding: 1.5rem; border-radius: var(--radius-sm); border: 1px solid var(--border-blue); box-shadow: var(--shadow-sm);">
                    <h2 style="color: var(--blue-primary); font-size: 1.1rem; font-weight: 800; font-family: var(--font-heading); border-bottom: 2px solid var(--orange-accent); padding-bottom: 0.5rem; margin-bottom: 1rem;">
                        🔥 {{ $langId == 2 ? 'FEATURED NEWS' : 'TIN NỔI BẬT' }}
                    </h2>
                    @foreach($hotNews as $hn)
                        @php $hnDesc = $hn->description($langId); @endphp
                        @if($hnDesc)
                            <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-light);">
                                <h3 style="font-size: 0.9rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.25rem;">
                                    <a href="{{ detail_url($hn, 'news.show') }}">{{ $hnDesc->name }}</a>
                                </h3>
                                <span style="font-size: 0.75rem; color: var(--text-muted);"><i class="fa-regular fa-calendar"></i> {{ $hn->created_at->format('d/m/Y') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
