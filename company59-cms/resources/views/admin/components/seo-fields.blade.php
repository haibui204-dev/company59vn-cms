@php
    $viMeta = $viMeta ?? null;
    $enMeta = $enMeta ?? null;
    $fallbackTitle = $fallbackTitle ?? '';
    $fallbackDescription = $fallbackDescription ?? '';
    $imageOg = old('image_og', $imageOg ?? '');

    $viTitle = old('vi_meta_title', $viMeta->meta_title ?? '');
    $viDescription = old('vi_meta_description', $viMeta->meta_description ?? '');
    $viTitleOg = old('vi_meta_title_og', $viMeta->meta_title_og ?? '');
    $viDescriptionOg = old('vi_meta_description_og', $viMeta->meta_description_og ?? '');
    $enTitle = old('en_meta_title', $enMeta->meta_title ?? '');
    $enDescription = old('en_meta_description', $enMeta->meta_description ?? '');
    $enTitleOg = old('en_meta_title_og', $enMeta->meta_title_og ?? '');
    $enDescriptionOg = old('en_meta_description_og', $enMeta->meta_description_og ?? '');
@endphp

<div class="card" style="margin-top: 1.25rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-magnifying-glass"></i> SEO &amp; Chia Sẻ Mạng Xã Hội</h3>
    </div>
    <div class="card-body">
        <p style="color:#64748b; font-size:0.875rem; margin-top:0;">
            B-13: tiêu đề tối đa 60 ký tự, mô tả tối đa 160 ký tự. Để trống để hệ thống tự tạo từ tên/nội dung.
            Ảnh OG chỉ được dùng khi đúng 1200×630 px; nếu không, thẻ chia sẻ mặc định của Công ty 59 được dùng.
        </p>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div>
                <h4 style="color:#0b2545; margin-bottom:0.75rem;">Tiếng Việt</h4>
                <div class="form-group">
                    <label class="form-label" for="vi_meta_title">Meta title (≤ 60)</label>
                    <input id="vi_meta_title" type="text" name="vi_meta_title" class="form-control" maxlength="60"
                           value="{{ $viTitle }}" data-seo-title-input data-seo-fallback-input="vi_name">
                </div>
                <div class="form-group">
                    <label class="form-label" for="vi_meta_description">Meta description (≤ 160)</label>
                    <textarea id="vi_meta_description" name="vi_meta_description" class="form-control" rows="3" maxlength="200"
                              data-seo-description-input data-seo-fallback-input="vi_intro">{{ $viDescription }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="vi_meta_title_og">OG title (tuỳ chọn)</label>
                    <input id="vi_meta_title_og" type="text" name="vi_meta_title_og" class="form-control" maxlength="255" value="{{ $viTitleOg }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="vi_meta_description_og">OG description (tuỳ chọn)</label>
                    <textarea id="vi_meta_description_og" name="vi_meta_description_og" class="form-control" rows="2" maxlength="500">{{ $viDescriptionOg }}</textarea>
                </div>
            </div>

            <div>
                <h4 style="color:#0b2545; margin-bottom:0.75rem;">English</h4>
                <div class="form-group">
                    <label class="form-label" for="en_meta_title">Meta title (≤ 60)</label>
                    <input id="en_meta_title" type="text" name="en_meta_title" class="form-control" maxlength="60"
                           value="{{ $enTitle }}" data-seo-title-input data-seo-fallback-input="en_name">
                </div>
                <div class="form-group">
                    <label class="form-label" for="en_meta_description">Meta description (≤ 160)</label>
                    <textarea id="en_meta_description" name="en_meta_description" class="form-control" rows="3" maxlength="200"
                              data-seo-description-input data-seo-fallback-input="en_intro">{{ $enDescription }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="en_meta_title_og">OG title (optional)</label>
                    <input id="en_meta_title_og" type="text" name="en_meta_title_og" class="form-control" maxlength="255" value="{{ $enTitleOg }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="en_meta_description_og">OG description (optional)</label>
                    <textarea id="en_meta_description_og" name="en_meta_description_og" class="form-control" rows="2" maxlength="500">{{ $enDescriptionOg }}</textarea>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="image_og">Ảnh OG (1200×630, đường dẫn trong public/)</label>
            <input id="image_og" type="text" name="image_og" class="form-control" maxlength="255"
                   value="{{ $imageOg }}" placeholder="images/og/company59-og-1200x630.jpg">
        </div>

        <div data-seo-preview data-title-limit="60" data-description-limit="160"
             data-fallback-title="{{ $fallbackTitle }}" data-fallback-description="{{ $fallbackDescription }}"
             style="border:1px solid #e2e8f0; border-radius:8px; padding:1rem; background:#f8fafc;">
            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; color:#64748b; margin-bottom:0.5rem;">
                Xem trước kết quả tìm kiếm (Tiếng Việt)
            </div>
            <div data-seo-preview-title style="color:#1a0dab; font-size:1.05rem; line-height:1.35; overflow-wrap:anywhere;"></div>
            <div style="color:#006621; font-size:0.8rem; margin:0.15rem 0;">{{ url('/') }}/…</div>
            <div data-seo-preview-description style="color:#4d5156; font-size:0.85rem; line-height:1.5; overflow-wrap:anywhere;"></div>
            <div data-seo-preview-count style="color:#64748b; font-size:0.75rem; margin-top:0.5rem;"></div>
        </div>
    </div>
</div>
