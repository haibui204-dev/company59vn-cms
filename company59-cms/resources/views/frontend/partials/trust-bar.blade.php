@php
    use App\Models\Setting;
    use App\Services\LanguageService;

    $currLang = LanguageService::getLanguageCode();
    $sloganKey = $currLang === 'en' ? 'config_slogan_en' : 'config_slogan';
    $slogan = Setting::getByKey($sloganKey, 'AN TOÀN - HIỆU QUẢ - TỪNG BƯỚC PHÁT TRIỂN VỮNG CHẮC');

    $suffix = '_' . $currLang;
    $item1Title = Setting::getByKey('trust_item_1_title' . $suffix, 'ISO 9001 & ISO 45001');
    $item1Desc = Setting::getByKey('trust_item_1_desc' . $suffix, 'Chất lượng & HSE');
    $item1Icon = Setting::getByKey('trust_item_1_icon', 'fa-solid fa-certificate');

    $item2Title = Setting::getByKey('trust_item_2_title' . $suffix, 'An Toàn HSE Quân Đội');
    $item2Desc = Setting::getByKey('trust_item_2_desc' . $suffix, '0 Sự cố an toàn mọi dự án');
    $item2Icon = Setting::getByKey('trust_item_2_icon', 'fa-solid fa-shield-halved');

    $item3Title = Setting::getByKey('trust_item_3_title' . $suffix, 'Chính Sách ESG Bền Vững');
    $item3Desc = Setting::getByKey('trust_item_3_desc' . $suffix, 'Giảm 25% phát thải nhà kính');
    $item3Icon = Setting::getByKey('trust_item_3_icon', 'fa-solid fa-leaf');

    $item4Title = Setting::getByKey('trust_item_4_title' . $suffix, 'Huân Chương Lao Động');
    $item4Desc = Setting::getByKey('trust_item_4_desc' . $suffix, 'Đơn vị Thi đua Xuất sắc BQP');
    $item4Icon = Setting::getByKey('trust_item_4_icon', 'fa-solid fa-award');
@endphp

<!-- TRUST & COMPLIANCE BAR -->
<div class="trust-bar" id="trust-bar">
    <div class="container">
        <!-- Slogan -->
        <div class="trust-slogan" data-aos="fade-up">
            {{ $slogan }}
        </div>

        <!-- 4 Equal Strength Columns Grid -->
        <div class="trust-flex" data-aos="fade-up" data-aos-delay="200">
            <div class="trust-item">
                <div class="trust-icon"><i class="{{ $item1Icon }}"></i></div>
                <div class="trust-text">
                    <span class="trust-title">{{ $item1Title }}</span>
                    <span class="trust-desc">{{ $item1Desc }}</span>
                </div>
            </div>

            <div class="trust-item">
                <div class="trust-icon"><i class="{{ $item2Icon }}"></i></div>
                <div class="trust-text">
                    <span class="trust-title">{{ $item2Title }}</span>
                    <span class="trust-desc">{{ $item2Desc }}</span>
                </div>
            </div>

            <div class="trust-item">
                <div class="trust-icon"><i class="{{ $item3Icon }}"></i></div>
                <div class="trust-text">
                    <span class="trust-title">{{ $item3Title }}</span>
                    <span class="trust-desc">{{ $item3Desc }}</span>
                </div>
            </div>

            <div class="trust-item">
                <div class="trust-icon"><i class="{{ $item4Icon }}"></i></div>
                <div class="trust-text">
                    <span class="trust-title">{{ $item4Title }}</span>
                    <span class="trust-desc">{{ $item4Desc }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

