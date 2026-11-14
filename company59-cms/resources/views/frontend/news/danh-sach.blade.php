@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('tin_tuc') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('tin_tuc', $langId, lang_is('en', $langId) ? 'COMPANY 59 NEWS & ACTIVITIES' : 'TIN TỨC & SỰ KIỆN CÔNG TY 59') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'News & Events' : 'Tin tức & sự kiện' }}</span>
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
                                    <a href="{{ detail_url($n, 'news.show') }}" class="news-link" aria-label="{{ (lang_is('en', $langId) ? 'Read more: ' : 'Xem chi tiết: ').$nDesc->name }}">
                                        {{ lang_is('en', $langId) ? 'Read more' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="mt-2">
                    {{ $newsList->links() }}
                </div>
            </div>

            <div>
                <div class="bg-white p-15 rounded-sm border-blue shadow-sm">
                    <h2 style="color: var(--blue-primary); font-size: 1.1rem; font-weight: 800; font-family: var(--font-heading); border-bottom: 2px solid var(--orange-accent); padding-bottom: 0.5rem; margin-bottom: 1rem;">
                        🔥 {{ lang_is('en', $langId) ? 'FEATURED NEWS' : 'TIN NỔI BẬT' }}
                    </h2>
                    @foreach($hotNews as $hn)
                        @php $hnDesc = $hn->description($langId); @endphp
                        @if($hnDesc)
                            <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-light);">
                                <h3 class="fs-09 fw-700 text-main mb-025">
                                    <a href="{{ detail_url($hn, 'news.show') }}">{{ $hnDesc->name }}</a>
                                </h3>
                                <span class="fs-075 text-muted"><i class="fa-regular fa-calendar"></i> {{ $hn->created_at->format('d/m/Y') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
