<!-- ================= 6. ĐƠN VỊ THÀNH VIÊN ================= -->
<section class="section members-section" id="subsidiaries">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">Mạng Lưới Tổ Chức</span>
            <h2 class="section-title">ĐƠN VỊ <span>THÀNH VIÊN & CHI NHÁNH</span></h2>
            <div class="section-divider"></div>
        </div>

        <div class="members-grid" data-aos="fade-up">
            @foreach($subsidiaries as $sub)
                @php $subDesc = $sub->description($langId); @endphp
                @if($subDesc)
                    <div class="member-card">
                        <div class="member-icon"><i class="fa-solid fa-building-user"></i></div>
                        <h3 class="member-title"><a href="{{ url('cong-ty-thanh-vien/' . $sub->congtythanhvien_id) }}">{{ $subDesc->name }}</a></h3>
                        <p class="member-desc">{{ \Illuminate\Support\Str::limit($subDesc->short_intro, 100) }}</p>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
