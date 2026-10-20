<div id="bulk-toolbar-{{ $module }}" class="bulk-actions-toolbar" style="display: none;" data-module="{{ $module }}" data-url="{{ $url }}" data-status-url="{{ $statusUrl ?? '' }}" data-category-url="{{ $categoryUrl ?? '' }}" data-entity-name="{{ $entityName ?? 'mục' }}">
    <div class="bulk-actions-content">
        <div class="bulk-counter-badge">
            <i class="fa-solid fa-check-double"></i>
            <span>Đã chọn <strong class="bulk-count">0</strong> {{ $entityName ?? 'mục' }} trên trang này</span>
        </div>
        <div class="bulk-btn-group" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if(!empty($categoryUrl))
                <button type="button" class="btn btn-primary btn-sm bulk-action-category" style="background:#0284c7; border-color:#0284c7;" onclick="window.AdminBulkActions.openCategoryModal('{{ $module }}')">
                    <i class="fa-solid fa-folder-tree"></i> Đổi danh mục
                </button>
            @endif
            @if(!empty($cvZipAction))
                <button type="button" class="btn btn-info btn-sm bulk-action-cvzip" style="background:#0d9488; color:#fff; border-color:#0d9488;" onclick="window.AdminBulkActions.executeBulkCvZip('{{ $module }}')">
                    <i class="fa-solid fa-file-zipper"></i> Tải gói CV (.zip)
                </button>
            @endif
            @if(!empty($statusUrl))
                <button type="button" class="btn btn-success btn-sm bulk-action-publish" onclick="window.AdminBulkActions.executeBulkStatus('{{ $module }}', 1)">
                    <i class="fa-solid fa-eye"></i> Hiện / Bật
                </button>
                <button type="button" class="btn btn-warning btn-sm bulk-action-hide" style="color: #fff; background-color: #f59e0b; border-color: #f59e0b;" onclick="window.AdminBulkActions.executeBulkStatus('{{ $module }}', 0)">
                    <i class="fa-solid fa-eye-slash"></i> Ẩn / Tắt
                </button>
            @endif
            <button type="button" class="btn btn-danger btn-sm bulk-action-delete" onclick="window.AdminBulkActions.confirmDelete('{{ $module }}')">
                <i class="fa-solid fa-trash-can"></i> Xóa các mục đã chọn
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm bulk-action-clear" onclick="window.AdminBulkActions.clearSelection('{{ $module }}')">
                <i class="fa-solid fa-xmark"></i> Bỏ chọn
            </button>
        </div>
    </div>
</div>

