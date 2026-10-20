/**
 * Company 59 CMS - Core Admin JavaScript Controller
 * High-performance, vanilla JavaScript for bulk actions, search command palette, and UI ergonomics.
 */

// 1. GLOBAL REUSABLE BULK ACTION CONTROLLER
window.AdminBulkActions = (function() {
    let activeModule = null;

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function initModule(module) {
        const selectAllCheckbox = document.querySelector(`.bulk-select-all[data-module="${module}"]`);
        const rowCheckboxes = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]`);
        const toolbar = document.getElementById(`bulk-toolbar-${module}`);

        if (!selectAllCheckbox || !toolbar) return;

        function updateState() {
            const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]:checked`);
            const count = checkedRows.length;
            const total = rowCheckboxes.length;

            const counterEl = toolbar.querySelector('.bulk-count');
            if (counterEl) counterEl.textContent = count;

            if (count > 0) {
                toolbar.style.display = 'block';
            } else {
                toolbar.style.display = 'none';
            }

            if (count === 0) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            } else if (count === total) {
                selectAllCheckbox.checked = true;
                selectAllCheckbox.indeterminate = false;
            } else {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = true;
            }
        }

        selectAllCheckbox.addEventListener('change', function() {
            rowCheckboxes.forEach(cb => {
                cb.checked = selectAllCheckbox.checked;
            });
            updateState();
        });

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateState);
        });

        updateState();
    }

    function clearSelection(module) {
        const selectAllCheckbox = document.querySelector(`.bulk-select-all[data-module="${module}"]`);
        const rowCheckboxes = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]`);
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
        }
        rowCheckboxes.forEach(cb => { cb.checked = false; });
        const toolbar = document.getElementById(`bulk-toolbar-${module}`);
        if (toolbar) toolbar.style.display = 'none';
    }

    function confirmDelete(module) {
        activeModule = module;
        const toolbar = document.getElementById(`bulk-toolbar-${module}`);
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]:checked`);
        const count = checkedRows.length;
        const entityName = toolbar ? toolbar.getAttribute('data-entity-name') || 'bản ghi' : 'bản ghi';

        if (count === 0) {
            alert('Vui lòng chọn ít nhất một bản ghi để xóa.');
            return;
        }

        const modal = document.getElementById('bulk-confirm-modal');
        const messageEl = document.getElementById('bulk-confirm-message');
        if (messageEl) {
            messageEl.innerHTML = `Bạn có chắc chắn muốn xóa vĩnh viễn <strong>${count}</strong> ${entityName} đã chọn trên trang này không?`;
        }
        if (modal) modal.style.display = 'flex';
    }

    function closeModal() {
        const modal = document.getElementById('bulk-confirm-modal');
        if (modal) modal.style.display = 'none';
        activeModule = null;
    }

    async function executeBulkDelete() {
        if (!activeModule) return;

        const toolbar = document.getElementById(`bulk-toolbar-${activeModule}`);
        const url = toolbar ? toolbar.getAttribute('data-url') : null;
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${activeModule}"]:checked`);
        const ids = Array.from(checkedRows).map(cb => cb.value);

        if (!url || ids.length === 0) {
            closeModal();
            return;
        }

        const confirmBtn = document.getElementById('bulk-confirm-btn');
        const btnText = document.getElementById('bulk-confirm-btn-text');

        if (confirmBtn) confirmBtn.disabled = true;
        if (btnText) btnText.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ ids: ids }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || (data.error ? data.error.message : 'Có lỗi xảy ra trong quá trình xóa hàng loạt.'));
                if (confirmBtn) confirmBtn.disabled = false;
                if (btnText) btnText.textContent = 'Xác nhận xóa';
                closeModal();
            }
        } catch (err) {
            alert('Không thể kết nối đến máy chủ. Vui lòng thử lại.');
            if (confirmBtn) confirmBtn.disabled = false;
            if (btnText) btnText.textContent = 'Xác nhận xóa';
            closeModal();
        }
    }

    async function executeBulkStatus(module, status) {
        const toolbar = document.getElementById(`bulk-toolbar-${module}`);
        const url = toolbar ? toolbar.getAttribute('data-status-url') : null;
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]:checked`);
        const ids = Array.from(checkedRows).map(cb => cb.value);
        const statusLabel = status === 1 ? 'hiển thị / bật' : 'ẩn / tắt';

        if (!url) {
            alert('Chức năng cập nhật trạng thái hàng loạt chưa được cấu hình cho mục này.');
            return;
        }

        if (ids.length === 0) {
            alert('Vui lòng chọn ít nhất một bản ghi để cập nhật.');
            return;
        }

        if (!confirm(`Bạn có chắc chắn muốn chuyển trạng thái ${ids.length} mục đã chọn sang "${statusLabel}" không?`)) {
            return;
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ ids: ids, status: status }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || (data.error ? data.error.message : 'Có lỗi xảy ra khi cập nhật trạng thái hàng loạt.'));
            }
        } catch (err) {
            alert('Không thể kết nối đến máy chủ. Vui lòng thử lại.');
        }
    }

    function openCategoryModal(module) {
        activeModule = module;
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]:checked`);
        if (checkedRows.length === 0) {
            alert('Vui lòng chọn ít nhất một bản ghi.');
            return;
        }

        const modal = document.getElementById('bulk-category-modal');
        const messageEl = document.getElementById('bulk-category-message');
        if (messageEl) {
            messageEl.innerHTML = `Đang chọn <strong>${checkedRows.length}</strong> bản ghi. Vui lòng chọn danh mục mới:`;
        }
        if (modal) modal.style.display = 'flex';
    }

    function closeCategoryModal() {
        const modal = document.getElementById('bulk-category-modal');
        if (modal) modal.style.display = 'none';
    }

    async function executeBulkCategory() {
        if (!activeModule) return;

        const toolbar = document.getElementById(`bulk-toolbar-${activeModule}`);
        const url = toolbar ? toolbar.getAttribute('data-category-url') : null;
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${activeModule}"]:checked`);
        const ids = Array.from(checkedRows).map(cb => cb.value);
        const selectEl = document.getElementById('bulk-category-select');
        const categoryId = selectEl ? selectEl.value : null;

        if (!url || ids.length === 0 || !categoryId) {
            alert('Vui lòng chọn danh mục hợp lệ.');
            return;
        }

        const submitBtn = document.getElementById('bulk-category-submit-btn');
        const btnText = document.getElementById('bulk-category-btn-text');
        if (submitBtn) submitBtn.disabled = true;
        if (btnText) btnText.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ ids: ids, category_id: categoryId }),
            });

            const data = await response.json();
            if (response.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Có lỗi xảy ra khi chuyển danh mục.');
                if (submitBtn) submitBtn.disabled = false;
                if (btnText) btnText.textContent = 'Xác nhận chuyển';
            }
        } catch (err) {
            alert('Không thể kết nối máy chủ.');
            if (submitBtn) submitBtn.disabled = false;
            if (btnText) btnText.textContent = 'Xác nhận chuyển';
        }
    }

    function executeBulkCvZip(module) {
        const checkedRows = document.querySelectorAll(`.bulk-row-select[data-module="${module}"]:checked`);
        if (checkedRows.length === 0) {
            alert('Vui lòng chọn ít nhất một hồ sơ để tải CV.');
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/cpanellogin/formtuyendung/bulk-download-zip';

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = getCsrfToken();
        form.appendChild(csrfInput);

        checkedRows.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const toolbars = document.querySelectorAll('.bulk-actions-toolbar');
        toolbars.forEach(tb => {
            const mod = tb.getAttribute('data-module');
            if (mod) initModule(mod);
        });
    });

    return {
        initModule: initModule,
        clearSelection: clearSelection,
        confirmDelete: confirmDelete,
        closeModal: closeModal,
        executeBulkDelete: executeBulkDelete,
        executeBulkStatus: executeBulkStatus,
        openCategoryModal: openCategoryModal,
        closeCategoryModal: closeCategoryModal,
        executeBulkCategory: executeBulkCategory,
        executeBulkCvZip: executeBulkCvZip
    };
})();

// 2. GLOBAL SHORTCUTS & ERGONOMICS CONTROLLER
function openShortcutsModal() {
    const modal = document.getElementById('shortcuts-helper-modal');
    if (modal) modal.style.display = 'flex';
}

function closeShortcutsModal() {
    const modal = document.getElementById('shortcuts-helper-modal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    const activeTag = (document.activeElement?.tagName || '').toLowerCase();
    const isTyping = (activeTag === 'input' || activeTag === 'textarea' || activeTag === 'select');

    // Ctrl + S Quick Save on Forms
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        const form = document.querySelector('form.admin-form') || document.querySelector('.card-body form') || document.querySelector('form');
        if (form && !form.getAttribute('action')?.includes('logout')) {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.click();
            } else {
                form.submit();
            }
        }
    }

    // ? Key for Shortcuts Modal (when not typing)
    if (e.key === '?' && !isTyping) {
        e.preventDefault();
        const modal = document.getElementById('shortcuts-helper-modal');
        if (modal) {
            modal.style.display = (modal.style.display === 'flex') ? 'none' : 'flex';
        }
    }

    // F Key for Live Table Filter (when not typing)
    if (e.key.toLowerCase() === 'f' && !isTyping && !e.ctrlKey && !e.metaKey) {
        const filterInput = document.getElementById('candidate-live-filter') ||
                            document.getElementById('project-live-filter') ||
                            document.getElementById('news-live-filter') ||
                            document.getElementById('equipment-live-filter') ||
                            document.getElementById('contact-live-filter');
        if (filterInput) {
            e.preventDefault();
            filterInput.focus();
            filterInput.select();
        }
    }

    // ESC Closes Shortcuts Modal
    if (e.key === 'Escape') {
        closeShortcutsModal();
    }
});

// 4. AUTO DISMISS FLASH ALERTS AFTER 5 SECONDS
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-success, .alert-info');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(al => {
                al.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                al.style.opacity = '0';
                al.style.transform = 'translateY(-10px)';
                setTimeout(() => al.remove(), 500);
            });
        }, 5000);
    }
});
