<!-- ================= 7. TIN TỨC & SỰ KIỆN ================= -->
<section class="section news-section" id="news">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">Cập Nhật Hoạt Động</span>
            <h2 class="section-title">TIN TỨC & <span>SỰ KIỆN NỔI BẬT</span></h2>
            <div class="section-divider"></div>
        </div>

        <div class="news-grid" data-aos="fade-up">
            @foreach($featuredNews as $n)
                @php $nDesc = $n->description($langId); @endphp
                @if($nDesc)
                    <div class="news-card">
                        <div class="news-thumb-box">
                            @php 
                                $newsImg = image_display_url($n->image, 'images/hero/hero-defense-hq.jpg');
                            @endphp
                            <x-responsive-image
                                :src="$newsImg"
                                :alt="$nDesc->name"
                                sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                loading="lazy"
                                fallback="images/hero/hero-defense-hq.jpg"
                                data-fallback-src="{{ asset('images/hero/hero-defense-hq.jpg') }}" />
                            <span class="news-date"><i class="fa-regular fa-calendar"></i> {{ $n->created_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="news-body">
                            <h3 class="news-title"><a href="{{ detail_url($n, 'news.show') }}">{{ $nDesc->name }}</a></h3>
                            <p class="news-excerpt">{{ \Illuminate\Support\Str::limit($nDesc->intro, 110) }}</p>
                            <a href="{{ detail_url($n, 'news.show') }}" class="news-link" aria-label="Xem chi tiết: {{ $nDesc->name }}">Xem thêm: {{ \Illuminate\Support\Str::limit($nDesc->name, 50) }} <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="{{ route('news.index') }}" class="btn-primary">
                Xem Tất Cả Tin Tức <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
