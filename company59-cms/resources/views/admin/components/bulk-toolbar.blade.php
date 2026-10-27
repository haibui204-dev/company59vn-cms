<div id="bulk-toolbar-{{ $module }}" class="bulk-actions-toolbar" style="display: none;" data-module="{{ $module }}" data-url="{{ admin_can('content.delete') ? $url : '' }}" data-status-url="{{ admin_can('content.delete') ? ($statusUrl ?? '') : '' }}" data-category-url="{{ admin_can('content.delete') ? ($categoryUrl ?? '') : '' }}" data-entity-name="{{ $entityName ?? 'mục' }}">
    <div class="bulk-actions-content">
        <div class="bulk-counter-badge">
            <i class="fa-solid fa-check-double"></i>
            <span>Đã chọn <strong class="bulk-count">0</strong> {{ $entityName ?? 'mục' }} trên trang này</span>
        </div>
        <div class="bulk-btn-group" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if(!empty($categoryUrl) && admin_can('content.delete'))
                <button type="button" class="btn btn-primary btn-sm bulk-action-category" style="background:#0284c7; border-color:#0284c7;" data-csp-action="bulk-open-category" data-module="{{ $module }}">
                    <i class="fa-solid fa-folder-tree"></i> Đổi danh mục
                </button>
            @endif
            @if(!empty($cvZipAction) && admin_can('pii.export'))
                <button type="button" class="btn btn-info btn-sm bulk-action-cvzip" style="background:#0d9488; color:#fff; border-color:#0d9488;" data-csp-action="bulk-cv-zip" data-module="{{ $module }}">
                    <i class="fa-solid fa-file-zipper"></i> Tải gói CV (.zip)
                </button>
            @endif
            @if(!empty($statusUrl) && admin_can('content.delete'))
                <button type="button" class="btn btn-success btn-sm bulk-action-publish" data-csp-action="bulk-status" data-module="{{ $module }}" data-status="1">
                    <i class="fa-solid fa-eye"></i> Hiện / Bật
                </button>
                <button type="button" class="btn btn-warning btn-sm bulk-action-hide" style="color: #fff; background-color: #f59e0b; border-color: #f59e0b;" data-csp-action="bulk-status" data-module="{{ $module }}" data-status="0">
                    <i class="fa-solid fa-eye-slash"></i> Ẩn / Tắt
                </button>
            @endif
            @if(admin_can('content.delete'))
            <button type="button" class="btn btn-danger btn-sm bulk-action-delete" data-csp-action="bulk-confirm-delete" data-module="{{ $module }}">
                <i class="fa-solid fa-trash-can"></i> Xóa các mục đã chọn
            </button>
            @endif
            <button type="button" class="btn btn-outline-secondary btn-sm bulk-action-clear" data-csp-action="bulk-clear" data-module="{{ $module }}">
                <i class="fa-solid fa-xmark"></i> Bỏ chọn
            </button>
        </div>
    </div>
</div>

