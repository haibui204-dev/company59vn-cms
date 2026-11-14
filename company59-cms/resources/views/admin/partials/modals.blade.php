<!-- GLOBAL BULK ACTION CONFIRMATION MODAL -->
<div id="bulk-confirm-modal" class="modal-backdrop d-none" data-modal role="dialog" aria-modal="true" aria-labelledby="bulk-confirm-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="bulk-confirm-title" class="modal-title text-red-600 flex items-center gap-05 fs-11 fw-700 m-0">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Xác nhận xóa hàng loạt
                </h4>
                <button type="button" class="close-btn" data-csp-action="bulk-close-modal" aria-label="Đóng hộp thoại">&times;</button>
            </div>
            <div class="modal-body">
                <p class="fs-095 text-slate-700 mb-075" id="bulk-confirm-message"></p>
                <div class="alert alert-danger fs-085 mb-0">
                    <i class="fa-solid fa-circle-exclamation"></i> <strong>Cảnh báo:</strong> Thao tác này sẽ xóa vĩnh viễn các bản ghi được chọn cùng các tệp đính kèm liên quan khỏi hệ thống và không thể hoàn tác.
                </div>
            </div>
            <div class="modal-footer flex justify-end gap-075">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="bulk-close-modal">Hủy bỏ</button>
                <button type="button" id="bulk-confirm-btn" class="btn btn-danger" data-csp-action="bulk-execute-delete">
                    <i class="fa-solid fa-trash-can"></i> <span id="bulk-confirm-btn-text">Xác nhận xóa</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- GLOBAL BULK CATEGORY TRANSFER MODAL -->
<div id="bulk-category-modal" class="modal-backdrop d-none" data-modal role="dialog" aria-modal="true" aria-labelledby="bulk-category-title" aria-hidden="true">
    <div class="modal-dialog adm-modal-narrow">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="bulk-category-title" class="modal-title text-blue flex items-center gap-05 fs-11 fw-700 m-0">
                    <i class="fa-solid fa-folder-tree text-sky-600" aria-hidden="true"></i> Chuyển danh mục hàng loạt
                </h4>
                <button type="button" class="close-btn" data-csp-action="bulk-close-category" aria-label="Đóng hộp thoại">&times;</button>
            </div>
            <div class="modal-body">
                <p class="fs-095 text-slate-700 mb-1" id="bulk-category-message"></p>
                <div class="form-group">
                    <label class="form-label">Chọn danh mục đích mới:</label>
                    <select id="bulk-category-select" class="form-control fs-095 p-06">
                        <!-- Populated dynamically -->
                    </select>
                </div>
            </div>
            <div class="modal-footer flex justify-end gap-075">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="bulk-close-category">Hủy bỏ</button>
                <button type="button" id="bulk-category-submit-btn" class="btn btn-primary" data-csp-action="bulk-execute-category">
                    <i class="fa-solid fa-check"></i> <span id="bulk-category-btn-text">Xác nhận chuyển</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- GLOBAL COMMAND PALETTE MODAL (Ctrl + K) -->
<div class="adm-palette" id="command-palette-modal" data-modal role="dialog" aria-modal="true" aria-label="Tìm kiếm nhanh toàn hệ thống" aria-hidden="true">
    <div class="adm-palette-dialog">
        <!-- Header Search Bar -->
        <div class="adm-palette-head">
            <i class="fa-solid fa-magnifying-glass adm-palette-icon"></i>
            <input class="adm-palette-input" type="text" id="command-palette-input" placeholder="Tìm kiếm công trình, bài viết, thiết bị, ứng viên, hoặc lệnh CMS..." autocomplete="off">
            <button class="adm-palette-close" type="button" data-csp-action="palette-close" aria-label="Đóng tìm kiếm nhanh">&times;</button>
        </div>
        <!-- Results Container -->
        <div class="adm-palette-results" id="command-palette-results">
            <div class="adm-palette-empty">
                <i class="fa-solid fa-keyboard adm-palette-empty-icon"></i>
                Nhập từ khóa để tìm kiếm nhanh các bản ghi hoặc trang chức năng...
            </div>
        </div>
        <!-- Footer Hints -->
        <div class="adm-palette-foot">
            <div>
                <span><kbd class="adm-kbd">↑</kbd> <kbd class="adm-kbd">↓</kbd> để di chuyển</span>
                <span class="ml-075"><kbd class="adm-kbd">Enter</kbd> để chọn</span>
                <span class="ml-075"><kbd class="adm-kbd">ESC</kbd> để đóng</span>
            </div>
            <span class="adm-palette-brand">CMS Tổng Công ty 59</span>
        </div>
    </div>
</div>

<!-- KEYBOARD SHORTCUTS HELPER MODAL (?) -->
<div class="adm-shortcuts" id="shortcuts-helper-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="shortcuts-title" aria-hidden="true">
    <div class="adm-shortcuts-dialog">
        <div class="adm-shortcuts-head">
            <h4 class="adm-shortcuts-title" id="shortcuts-title">
                <i class="fa-solid fa-keyboard text-sky-400" aria-hidden="true"></i> Bảng Phím Tắt Tiện Ích CMS
            </h4>
            <button class="adm-shortcuts-close" type="button" data-csp-action="shortcuts-close" aria-label="Đóng bảng phím tắt">&times;</button>
        </div>
        <div class="adm-shortcuts-body">
            <div class="adm-shortcut-row">
                <span class="adm-shortcut-label">Tìm kiếm nhanh toàn hệ thống</span>
                <div class="flex gap-035">
                    <kbd class="adm-kbd-lg">Ctrl + K</kbd>
                </div>
            </div>
            <div class="adm-shortcut-row">
                <span class="adm-shortcut-label">Lưu nhanh biểu mẫu (Trang thêm / sửa)</span>
                <kbd class="adm-kbd-lg">Ctrl + S</kbd>
            </div>
            <div class="adm-shortcut-row">
                <span class="adm-shortcut-label">Tập trung vào ô lọc nhanh trên bảng dữ liệu</span>
                <kbd class="adm-kbd-lg">F</kbd>
            </div>
            <div class="adm-shortcut-row">
                <span class="adm-shortcut-label">Bật / tắt bảng trợ giúp phím tắt</span>
                <kbd class="adm-kbd-lg">?</kbd>
            </div>
            <div class="flex items-center justify-between">
                <span class="adm-shortcut-label">Đóng mọi cửa sổ popup / modal</span>
                <kbd class="adm-kbd-lg">ESC</kbd>
            </div>
        </div>
        <div class="adm-shortcuts-foot">
            <button type="button" data-csp-action="shortcuts-close" class="btn btn-primary adm-btn-compact">Đã Hiểu</button>
        </div>
    </div>
</div>

<!-- GLOBAL MEDIA PICKER MODAL -->
<div id="global-media-picker-modal" class="modal-backdrop adm-media" data-modal role="dialog" aria-modal="true" aria-labelledby="media-picker-title" aria-hidden="true">
    <div class="adm-media-dialog">
        
        <!-- Header -->
        <div class="adm-media-head">
            <div class="adm-modal-head-group">
                <div class="adm-media-head-icon">
                    <i class="fa-solid fa-photo-film"></i>
                </div>
                <div>
                    <h4 class="adm-media-title" id="media-picker-title">Thư Viện Media Hệ Thống</h4>
                    <span class="adm-media-sub">Chọn hình ảnh có sẵn từ máy chủ hoặc tải ảnh mới trực tiếp</span>
                </div>
            </div>
            <div class="adm-modal-head-group">
                <label for="media-picker-direct-upload" class="btn btn-sm btn-success adm-media-upload">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Tải ảnh mới lên
                </label>
                <input class="d-none" type="file" id="media-picker-direct-upload" accept="image/*">
                <button class="adm-media-close" type="button" data-csp-action="media-picker-close" aria-label="Đóng thư viện media">&times;</button>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="adm-media-toolbar">
            <!-- Live Search -->
            <div class="adm-media-search">
                <i class="fa-solid fa-magnifying-glass adm-media-search-icon"></i>
                <input class="adm-media-search-input" type="text" id="media-picker-search-input" placeholder="Tìm tên ảnh, đường dẫn...">
                <button class="adm-media-search-clear" type="button" id="media-picker-clear-search">&times;</button>
            </div>

            <!-- Folder Tabs -->
            <div class="adm-folder-tabs" id="media-picker-folder-tabs">
                <button type="button" class="btn btn-sm folder-tab active adm-folder-tab" data-folder="all">Tất cả</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="projects">Dự án / Công trình</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="news">Tin tức</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="hero">Hero / Banner</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="leadership">Lãnh đạo</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="subsidiaries">Đơn vị TV</button>
                <button type="button" class="btn btn-sm folder-tab adm-folder-tab" data-folder="uploads">Uploads chung</button>
            </div>
        </div>

        <!-- Media Grid Container -->
        <div class="adm-media-content" id="media-picker-grid-wrapper">
            <!-- Loading Indicator -->
            <div class="adm-media-loading" id="media-picker-loading">
                <i class="fa-solid fa-spinner fa-spin adm-media-loading-icon"></i>
                <span class="adm-media-loading-label">Đang tải danh sách hình ảnh từ Media Library...</span>
            </div>

            <!-- Grid Items -->
            <div class="adm-media-grid" id="media-picker-grid">
                <!-- Populated via Javascript -->
            </div>

            <!-- Empty State -->
            <div class="adm-media-empty" id="media-picker-empty">
                <i class="fa-solid fa-images adm-media-empty-icon"></i>
                <h5 class="adm-media-empty-title">Không tìm thấy hình ảnh phù hợp</h5>
                <p class="adm-media-empty-text">Thử tìm kiếm với từ khóa khác hoặc bấm nút "Tải ảnh mới lên".</p>
            </div>
        </div>

        <!-- Footer Info & Action Bar -->
        <div class="adm-media-foot">
            <!-- Selection Telemetry -->
            <div class="adm-media-selection" id="media-picker-selection-info">
                <div class="adm-thumb-box" id="media-picker-selected-thumb-box">
                    <img class="adm-thumb-img" id="media-picker-selected-thumb" alt="Selected">
                </div>
                <div class="min-w-0">
                    <div class="adm-selection-name" id="media-picker-selected-name">
                        Chưa chọn ảnh nào
                    </div>
                    <div class="adm-selection-meta" id="media-picker-selected-meta">
                        Nhấp đúp vào ảnh hoặc chọn và bấm "Sử Dụng Ảnh Này"
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="adm-media-actions">
                <button type="button" class="btn btn-outline-secondary adm-media-btn" data-csp-action="media-picker-close">
                    Hủy bỏ
                </button>
                <button type="button" id="media-picker-confirm-btn" class="btn btn-primary adm-media-btn adm-media-btn--confirm" data-csp-action="media-picker-confirm" disabled>
                    <i class="fa-solid fa-check"></i> <span id="media-picker-confirm-btn-text">Sử Dụng Ảnh Này</span>
                </button>
            </div>
        </div>
    </div>
</div>
