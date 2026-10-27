<!-- GLOBAL BULK ACTION CONFIRMATION MODAL -->
<div id="bulk-confirm-modal" class="modal-backdrop" data-modal role="dialog" aria-modal="true" aria-labelledby="bulk-confirm-title" aria-hidden="true" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="bulk-confirm-title" class="modal-title" style="color: #dc2626; display: flex; align-items: center; gap: 0.5rem; font-size: 1.1rem; font-weight: 700; margin: 0;">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Xác nhận xóa hàng loạt
                </h4>
                <button type="button" class="close-btn" data-csp-action="bulk-close-modal" aria-label="Đóng hộp thoại">&times;</button>
            </div>
            <div class="modal-body">
                <p id="bulk-confirm-message" style="font-size: 0.95rem; color: #334155; margin-bottom: 0.75rem;"></p>
                <div class="alert alert-danger" style="font-size: 0.85rem; margin-bottom: 0;">
                    <i class="fa-solid fa-circle-exclamation"></i> <strong>Cảnh báo:</strong> Thao tác này sẽ xóa vĩnh viễn các bản ghi được chọn cùng các tệp đính kèm liên quan khỏi hệ thống và không thể hoàn tác.
                </div>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="bulk-close-modal">Hủy bỏ</button>
                <button type="button" id="bulk-confirm-btn" class="btn btn-danger" data-csp-action="bulk-execute-delete">
                    <i class="fa-solid fa-trash-can"></i> <span id="bulk-confirm-btn-text">Xác nhận xóa</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- GLOBAL BULK CATEGORY TRANSFER MODAL -->
<div id="bulk-category-modal" class="modal-backdrop" data-modal role="dialog" aria-modal="true" aria-labelledby="bulk-category-title" aria-hidden="true" style="display: none;">
    <div class="modal-dialog" style="max-width: 480px;">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="bulk-category-title" class="modal-title" style="color: var(--blue-primary); display: flex; align-items: center; gap: 0.5rem; font-size: 1.1rem; font-weight: 700; margin: 0;">
                    <i class="fa-solid fa-folder-tree" style="color: #0284c7;" aria-hidden="true"></i> Chuyển danh mục hàng loạt
                </h4>
                <button type="button" class="close-btn" data-csp-action="bulk-close-category" aria-label="Đóng hộp thoại">&times;</button>
            </div>
            <div class="modal-body">
                <p id="bulk-category-message" style="font-size: 0.95rem; color: #334155; margin-bottom: 1rem;"></p>
                <div class="form-group">
                    <label class="form-label">Chọn danh mục đích mới:</label>
                    <select id="bulk-category-select" class="form-control" style="font-size: 0.95rem; padding: 0.6rem;">
                        <!-- Populated dynamically -->
                    </select>
                </div>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="bulk-close-category">Hủy bỏ</button>
                <button type="button" id="bulk-category-submit-btn" class="btn btn-primary" data-csp-action="bulk-execute-category">
                    <i class="fa-solid fa-check"></i> <span id="bulk-category-btn-text">Xác nhận chuyển</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- GLOBAL COMMAND PALETTE MODAL (Ctrl + K) -->
<div id="command-palette-modal" data-modal role="dialog" aria-modal="true" aria-label="Tìm kiếm nhanh toàn hệ thống" aria-hidden="true" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(10, 25, 47, 0.75); backdrop-filter: blur(4px); z-index: 99999; align-items: flex-start; justify-content: center; padding-top: 10vh;">
    <div style="background: #ffffff; width: 100%; max-width: 650px; border-radius: 10px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); border: 1px solid #cbd5e1; overflow: hidden; display: flex; flex-direction: column; max-height: 75vh;">
        <!-- Header Search Bar -->
        <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
            <i class="fa-solid fa-magnifying-glass" style="font-size: 1.15rem; color: #0284c7;"></i>
            <input type="text" id="command-palette-input" placeholder="Tìm kiếm công trình, bài viết, thiết bị, ứng viên, hoặc lệnh CMS..." style="flex-grow: 1; border: none; outline: none; background: transparent; font-size: 1.05rem; font-weight: 500; color: #1e293b;" autocomplete="off">
            <button type="button" data-csp-action="palette-close" aria-label="Đóng tìm kiếm nhanh" style="background: none; border: none; font-size: 1.25rem; color: #94a3b8; cursor: pointer;">&times;</button>
        </div>
        <!-- Results Container -->
        <div id="command-palette-results" style="overflow-y: auto; padding: 0.75rem; max-height: calc(75vh - 110px); min-height: 120px;">
            <div style="text-align: center; padding: 2rem 1rem; color: #94a3b8; font-size: 0.9rem;">
                <i class="fa-solid fa-keyboard" style="font-size: 2rem; margin-bottom: 0.5rem; display: block; color: #cbd5e1;"></i>
                Nhập từ khóa để tìm kiếm nhanh các bản ghi hoặc trang chức năng...
            </div>
        </div>
        <!-- Footer Hints -->
        <div style="padding: 0.6rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 0.75rem; color: #64748b; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span><kbd style="background: #fff; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px; font-family: monospace;">↑</kbd> <kbd style="background: #fff; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px; font-family: monospace;">↓</kbd> để di chuyển</span>
                <span style="margin-left: 0.75rem;"><kbd style="background: #fff; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px; font-family: monospace;">Enter</kbd> để chọn</span>
                <span style="margin-left: 0.75rem;"><kbd style="background: #fff; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px; font-family: monospace;">ESC</kbd> để đóng</span>
            </div>
            <span style="font-weight: 700; color: var(--blue-primary);">CMS Tổng Công ty 59</span>
        </div>
    </div>
</div>

<!-- KEYBOARD SHORTCUTS HELPER MODAL (?) -->
<div id="shortcuts-helper-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="shortcuts-title" aria-hidden="true" style="display: none; position: fixed; inset: 0; background: rgba(10, 25, 47, 0.75); backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; max-width: 540px; width: 100%; border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); border: 1px solid #cbd5e1;">
        <div style="background: #0b2545; color: #ffffff; padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #e65100;">
            <h4 id="shortcuts-title" style="margin: 0; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-keyboard" style="color: #38bdf8;" aria-hidden="true"></i> Bảng Phím Tắt Tiện Ích CMS
            </h4>
            <button type="button" data-csp-action="shortcuts-close" aria-label="Đóng bảng phím tắt" style="background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9;">
                <span style="font-size: 0.9rem; color: #334155; font-weight: 500;">Tìm kiếm nhanh toàn hệ thống</span>
                <div style="display: flex; gap: 0.35rem;">
                    <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #0b2545;">Ctrl + K</kbd>
                </div>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9;">
                <span style="font-size: 0.9rem; color: #334155; font-weight: 500;">Lưu nhanh biểu mẫu (Trang thêm / sửa)</span>
                <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #0b2545;">Ctrl + S</kbd>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9;">
                <span style="font-size: 0.9rem; color: #334155; font-weight: 500;">Tập trung vào ô lọc nhanh trên bảng dữ liệu</span>
                <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #0b2545;">F</kbd>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9;">
                <span style="font-size: 0.9rem; color: #334155; font-weight: 500;">Bật / tắt bảng trợ giúp phím tắt</span>
                <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #0b2545;">?</kbd>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 0.9rem; color: #334155; font-weight: 500;">Đóng mọi cửa sổ popup / modal</span>
                <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 0.85rem; font-weight: 700; color: #0b2545;">ESC</kbd>
            </div>
        </div>
        <div style="background: #f8fafc; padding: 1rem 1.5rem; border-top: 1px solid #e2e8f0; text-align: right;">
            <button type="button" data-csp-action="shortcuts-close" class="btn btn-primary" style="padding: 0.4rem 1.25rem;">Đã Hiểu</button>
        </div>
    </div>
</div>

<!-- GLOBAL MEDIA PICKER MODAL -->
<div id="global-media-picker-modal" class="modal-backdrop" data-modal role="dialog" aria-modal="true" aria-labelledby="media-picker-title" aria-hidden="true" style="display: none; position: fixed; inset: 0; background: rgba(10, 25, 47, 0.75); backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div style="background: #ffffff; width: 100%; max-width: 980px; height: 85vh; border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); border: 1px solid #cbd5e1; display: flex; flex-direction: column;">
        
        <!-- Header -->
        <div style="background: linear-gradient(135deg, #0b2545 0%, #134074 100%); color: #ffffff; padding: 1rem 1.5rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #f37021; flex-shrink: 0;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #38bdf8;">
                    <i class="fa-solid fa-photo-film"></i>
                </div>
                <div>
                    <h4 id="media-picker-title" style="margin: 0; font-size: 1.1rem; font-weight: 700; color: #ffffff;">Thư Viện Media Hệ Thống</h4>
                    <span style="font-size: 0.75rem; color: #94a3b8;">Chọn hình ảnh có sẵn từ máy chủ hoặc tải ảnh mới trực tiếp</span>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <label for="media-picker-direct-upload" class="btn btn-sm btn-success" style="cursor: pointer; margin: 0; font-size: 0.8rem; padding: 0.35rem 0.85rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Tải ảnh mới lên
                </label>
                <input type="file" id="media-picker-direct-upload" accept="image/*" style="display: none;">
                <button type="button" data-csp-action="media-picker-close" aria-label="Đóng thư viện media" style="background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div style="background: #f8fafc; padding: 0.75rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; justify-content: space-between; flex-shrink: 0;">
            <!-- Live Search -->
            <div style="position: relative; flex: 1; min-width: 240px; max-width: 360px;">
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.85rem;"></i>
                <input type="text" id="media-picker-search-input" placeholder="Tìm tên ảnh, đường dẫn..." style="width: 100%; padding: 0.45rem 2rem 0.45rem 2.2rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem; outline: none;">
                <button type="button" id="media-picker-clear-search" style="display: none; position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 0.85rem;">&times;</button>
            </div>

            <!-- Folder Tabs -->
            <div id="media-picker-folder-tabs" style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                <button type="button" class="btn btn-sm folder-tab active" data-folder="all" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Tất cả</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="projects" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Dự án / Công trình</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="news" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Tin tức</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="hero" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Hero / Banner</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="leadership" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Lãnh đạo</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="subsidiaries" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Đơn vị TV</button>
                <button type="button" class="btn btn-sm folder-tab" data-folder="uploads" style="padding: 0.3rem 0.65rem; font-size: 0.78rem; border-radius: 20px;">Uploads chung</button>
            </div>
        </div>

        <!-- Media Grid Container -->
        <div id="media-picker-grid-wrapper" style="flex: 1; overflow-y: auto; padding: 1.25rem; background: #f1f5f9;">
            <!-- Loading Indicator -->
            <div id="media-picker-loading" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #64748b; gap: 0.75rem;">
                <i class="fa-solid fa-spinner fa-spin" style="font-size: 2rem; color: #0284c7;"></i>
                <span style="font-size: 0.9rem; font-weight: 500;">Đang tải danh sách hình ảnh từ Media Library...</span>
            </div>

            <!-- Grid Items -->
            <div id="media-picker-grid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 1rem;">
                <!-- Populated via Javascript -->
            </div>

            <!-- Empty State -->
            <div id="media-picker-empty" style="display: none; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #94a3b8; gap: 0.5rem; text-align: center;">
                <i class="fa-solid fa-images" style="font-size: 3rem; color: #cbd5e1;"></i>
                <h5 style="margin: 0; color: #64748b;">Không tìm thấy hình ảnh phù hợp</h5>
                <p style="font-size: 0.85rem; margin: 0;">Thử tìm kiếm với từ khóa khác hoặc bấm nút "Tải ảnh mới lên".</p>
            </div>
        </div>

        <!-- Footer Info & Action Bar -->
        <div style="background: #ffffff; padding: 0.75rem 1.5rem; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
            <!-- Selection Telemetry -->
            <div id="media-picker-selection-info" style="display: flex; align-items: center; gap: 0.75rem; min-width: 0; flex: 1;">
                <div id="media-picker-selected-thumb-box" style="width: 42px; height: 42px; border-radius: 6px; border: 1px solid #cbd5e1; overflow: hidden; background: #f8fafc; flex-shrink: 0; display: none; align-items: center; justify-content: center;">
                    <img id="media-picker-selected-thumb" src="" alt="Selected" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <div style="min-width: 0;">
                    <div id="media-picker-selected-name" style="font-size: 0.85rem; font-weight: 700; color: #0b2545; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        Chưa chọn ảnh nào
                    </div>
                    <div id="media-picker-selected-meta" style="font-size: 0.75rem; color: #64748b;">
                        Nhấp đúp vào ảnh hoặc chọn và bấm "Sử Dụng Ảnh Này"
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 0.5rem; flex-shrink: 0;">
                <button type="button" class="btn btn-outline-secondary" data-csp-action="media-picker-close" style="font-size: 0.85rem; padding: 0.45rem 1rem;">
                    Hủy bỏ
                </button>
                <button type="button" id="media-picker-confirm-btn" class="btn btn-primary" data-csp-action="media-picker-confirm" disabled style="font-size: 0.85rem; padding: 0.45rem 1.25rem; font-weight: 700;">
                    <i class="fa-solid fa-check"></i> <span id="media-picker-confirm-btn-text">Sử Dụng Ảnh Này</span>
                </button>
            </div>
        </div>
    </div>
</div>
