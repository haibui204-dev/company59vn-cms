@php
    $fieldName = $fieldName ?? 'image';
    $label = $label ?? 'Hình ảnh';
    $currentValue = old($fieldName, $currentImage ?? '');
    $required = $required ?? false;
    $module = $module ?? 'general';
    $maxWidth = $maxWidth ?? 1920;
    $quality = $quality ?? 0.82;
    $isGallery = $isGallery ?? false;
    $helpText = $helpText ?? null;
@endphp

@if(!$isGallery)
<div class="form-group cms-image-uploader-wrapper" 
     data-upload-url="{{ route('admin.image.upload') }}"
     data-csrf-token="{{ csrf_token() }}"
     data-module="{{ $module }}"
     data-max-width="{{ $maxWidth }}"
     data-quality="{{ $quality }}">

    <label class="form-label">
        <i class="fa-solid fa-image"></i> {{ $label }}
        @if($required)<span style="color: #ef4444;">*</span>@endif
    </label>

    <!-- Hidden Input sent in form -->
    <input type="hidden" name="{{ $fieldName }}" class="target-path-input" value="{{ $currentValue }}" @if($required) required @endif>

    <!-- Dropzone Area -->
    <div class="dropzone cms-dropzone-frame"
         style="border: 2px dashed #cbd5e1; background: #f8fafc; border-radius: 8px;
                padding: 1.25rem; text-align: center; cursor: pointer;
                transition: border-color 0.2s ease, background 0.2s ease;
                position: relative;
                overflow: hidden;
                min-height: 90px;
                max-height: 280px;">
        
        <input type="file" class="file-input" accept="image/*" style="display: none;">

        <div class="dropzone-content"
             style="{{ $currentValue ? 'display: none;' : 'display: flex;' }}
                    flex-direction: column; align-items: center; justify-content: center;
                    gap: 0.5rem; color: #64748b;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: #e2e8f0;
                        display: flex; align-items: center; justify-content: center;
                        color: #0b2545; font-size: 1.25rem;">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </div>
            <div>
                <strong style="color: #0b2545;">Kéo thả hình ảnh vào đây</strong>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center; justify-content: center; font-size: 0.85rem;">
                <span class="btn-select-computer" style="color: #2563eb; font-weight: 600; text-decoration: underline; cursor: pointer;">
                    <i class="fa-solid fa-desktop"></i> Chọn từ máy tính
                </span>
                <span style="color: #cbd5e1;">|</span>
                <span class="btn-trigger-media-library" style="color: #0284c7; font-weight: 600; text-decoration: underline; cursor: pointer;">
                    <i class="fa-solid fa-photo-film"></i> Chọn từ Thư Viện Media
                </span>
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8;">
                Hệ thống sẽ tự động tối ưu chuẩn WebP (Max width: {{ $maxWidth }}px)
            </span>
        </div>

        <!-- Preview Container: overflow-hidden so large images never burst the dropzone frame -->
        <div class="preview-container"
             style="{{ $currentValue ? 'display: flex;' : 'display: none;' }}
                    flex-direction: column; align-items: center; justify-content: center;
                    overflow: hidden;
                    max-height: 240px;">
            <img src="{{ $currentValue ? (str_starts_with($currentValue, 'http') ? $currentValue : asset($currentValue)) : '' }}"
                 class="preview-image"
                 alt="Preview"
                 style="display: block;
                        max-width: 100%;
                        max-height: 200px;
                        width: auto;
                        height: auto;
                        border-radius: 6px;
                        object-fit: contain;
                        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                        border: 1px solid #e2e8f0;">
            <div style="margin-top: 0.5rem; display: flex; justify-content: center; gap: 0.5rem; flex-shrink: 0;">
                <button type="button" class="btn btn-sm btn-outline-primary btn-change-via-media"
                        style="padding: 0.25rem 0.75rem; font-size: 0.8rem; border-radius: 4px;">
                    <i class="fa-solid fa-photo-film"></i> Đổi từ Thư Viện
                </button>
                <button type="button" class="btn btn-sm btn-danger btn-remove-image"
                        style="padding: 0.25rem 0.75rem; font-size: 0.8rem; border-radius: 4px;">
                    <i class="fa-solid fa-trash"></i> Xóa / Chọn lại
                </button>
            </div>
        </div>

        <div class="upload-status" style="margin-top: 0.5rem; font-size: 0.85rem; font-weight: 500;"></div>
    </div>

    @if($helpText)
        <small style="color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $helpText }}</small>
    @endif

    <div style="margin-top: 0.4rem; display: flex; justify-content: space-between; align-items: center;">
        <button type="button" class="btn btn-sm btn-outline-secondary btn-open-media-library" style="font-size: 0.78rem; padding: 0.25rem 0.65rem; border-radius: 4px;">
            <i class="fa-solid fa-photo-film" style="color: #0284c7;"></i> Chọn từ Thư Viện Media
        </button>
        <button type="button" class="btn-toggle-manual" style="background: none; border: none; color: #64748b; font-size: 0.75rem; cursor: pointer; text-decoration: underline;">
            <i class="fa-solid fa-link"></i> Nhập URL / đường dẫn ảnh thủ công
        </button>
    </div>

    <!-- Manual fallback field -->
    <div class="manual-url-group" style="display: none; margin-top: 0.5rem;">
        <input type="text" 
               class="form-control" 
               placeholder="images/hero_military_hq.png" 
               value="{{ $currentValue }}"
               onchange="this.closest('.cms-image-uploader-wrapper').querySelector('.target-path-input').value = this.value; if(this.value){ this.closest('.cms-image-uploader-wrapper').querySelector('.preview-image').src = this.value.startsWith('http')?this.value:'/'+this.value; this.closest('.cms-image-uploader-wrapper').querySelector('.preview-container').style.display='flex'; this.closest('.cms-image-uploader-wrapper').querySelector('.dropzone-content').style.display='none'; }">
    </div>
</div>

@else

@php
    // Compute initial paths for gallery mode
    $galleryInitialPaths = '';
    if ($isGallery) {
        if (is_array($currentImage ?? null)) {
            $galleryInitialPaths = implode(',', array_filter($currentImage));
        } elseif (is_string($currentImage ?? null)) {
            $galleryInitialPaths = $currentImage;
        }
    }
@endphp

<!-- GALLERY MODE (Multiple Images) -->
<div class="form-group cms-gallery-uploader-wrapper" 
     data-upload-url="{{ route('admin.image.upload') }}"
     data-csrf-token="{{ csrf_token() }}"
     data-module="{{ $module }}"
     data-field-name="{{ $fieldName }}"
     data-max-width="{{ $maxWidth }}"
     data-quality="{{ $quality }}"
     data-initial-paths="{{ $galleryInitialPaths }}">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
        <label class="form-label" style="margin: 0;">
            <i class="fa-solid fa-images"></i> {{ $label }}
        </label>
        <button type="button" class="btn btn-sm btn-outline-primary btn-open-media-library-gallery" style="font-size: 0.78rem; padding: 0.2rem 0.6rem; border-radius: 4px;">
            <i class="fa-solid fa-photo-film"></i> Chọn từ Thư Viện Media
        </button>
    </div>

    {{-- Container for dynamically-created gallery_images[] hidden inputs --}}
    <div class="gallery-hidden-inputs"></div>

    <div class="dropzone cms-dropzone-frame"
         style="border: 2px dashed #cbd5e1; background: #f8fafc; border-radius: 8px;
                padding: 1.25rem; text-align: center; cursor: pointer;
                transition: border-color 0.2s ease, background 0.2s ease;
                overflow: hidden;
                min-height: 90px;">
        <input type="file" class="gallery-file-input" accept="image/*" multiple style="display: none;">
        
        <div class="dropzone-content"
             style="display: flex; flex-direction: column; align-items: center;
                    justify-content: center; gap: 0.5rem; color: #64748b;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: #e2e8f0;
                        display: flex; align-items: center; justify-content: center;
                        color: #0b2545; font-size: 1.25rem;">
                <i class="fa-solid fa-photo-film"></i>
            </div>
            <div>
                <strong style="color: #0b2545;">Kéo thả nhiều ảnh bộ sưu tập vào đây</strong>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center; justify-content: center; font-size: 0.85rem;">
                <span class="btn-select-computer-gallery" style="color: #2563eb; font-weight: 600; text-decoration: underline; cursor: pointer;">
                    <i class="fa-solid fa-desktop"></i> Chọn từ thiết bị
                </span>
                <span style="color: #cbd5e1;">|</span>
                <span class="btn-trigger-media-library-gallery" style="color: #0284c7; font-weight: 600; text-decoration: underline; cursor: pointer;">
                    <i class="fa-solid fa-photo-film"></i> Chọn từ Thư Viện Media
                </span>
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8;">
                Có thể chọn/tải nhiều ảnh cùng lúc (Tự động nén WebP, max {{ $maxWidth }}px)
            </span>
        </div>

        <div class="upload-status" style="margin-top: 0.5rem; font-size: 0.85rem; font-weight: 500;"></div>
    </div>

    @if($helpText)
        <small style="color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $helpText }}</small>
    @endif

    <!-- Gallery Item Thumbnails Grid: max-height + scroll prevents overflow when many images added -->
    <div class="gallery-items-container"
         style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem;
                max-height: 320px; overflow-y: auto; overflow-x: hidden;
                padding-right: 4px;">
        <!-- Javascript renders item previews dynamically here -->
    </div>
</div>

<style>
.gallery-item {
    position: relative;
    width: 100px;
    height: 90px;
    border-radius: 6px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    box-shadow: 0 1px 4px rgba(0,0,0,0.1);
    background: #ffffff;
}
.gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.btn-remove-gallery-item {
    position: absolute;
    top: 2px;
    right: 2px;
    background: rgba(220, 38, 38, 0.9);
    color: #fff;
    border: none;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.btn-remove-gallery-item:hover {
    background: #b91c1c;
}
/* Dragover highlight for both single and gallery dropzones */
.dropzone.dragover,
.cms-dropzone-frame.dragover {
    border-color: #2563eb !important;
    background: #eff6ff !important;
}
/*
 * Overflow prevention: ensures no image — raw or compressed — can burst
 * the dropzone frame regardless of source dimensions.
 */
.cms-dropzone-frame {
    overflow: hidden !important;
    /* Prevent the browser from briefly reflowing a giant image before
       the JS preview constrains it */
    contain: layout paint;
}
/* All img elements inside a dropzone frame are hard-constrained */
.cms-dropzone-frame img,
.cms-image-uploader-wrapper img,
.cms-gallery-uploader-wrapper img {
    max-width: 100% !important;
    max-height: 200px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain;
    display: block;
}
/* Gallery thumbnails always stay fixed — override the above for them */
.gallery-item img {
    max-width: none !important;
    max-height: none !important;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}
/* Gallery items container scrolls vertically when many images are added */
.gallery-items-container {
    box-sizing: border-box;
    max-height: 320px;
    overflow-y: auto;
    overflow-x: hidden;
}
</style>
@endif
