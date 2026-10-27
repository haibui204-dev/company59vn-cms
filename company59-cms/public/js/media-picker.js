/**
 * Company 59 CMS - Global Media Picker Controller
 * High-performance standalone media explorer modal
 */
window.AdminMediaPicker = (function() {
    let currentOptions = null;
    let selectedItems = [];
    let mediaData = [];
    let activeFolder = 'all';
    let searchQuery = '';
    let debounceTimer = null;

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function safeMediaUrl(value) {
        if (typeof value !== 'string') return null;

        const trimmed = value.trim();
        if (!trimmed) return null;

        try {
            const parsed = new URL(trimmed, window.location.origin);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') return null;
            if (parsed.origin !== window.location.origin && parsed.protocol !== 'https:') return null;
            return parsed.href;
        } catch (error) {
            return null;
        }
    }

    function safeExtension(filePath) {
        const raw = typeof filePath === 'string' ? filePath.split('.').pop() : '';
        const ext = String(raw || '').replace(/[^A-Za-z0-9]/g, '').slice(0, 8).toUpperCase();
        return ext || 'IMG';
    }

    function safeDimension(item) {
        const width = parseInt(item.width, 10);
        const height = parseInt(item.height, 10);

        if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) {
            return '';
        }

        return `${width}x${height}`;
    }

    function init() {
        const modal = document.getElementById('global-media-picker-modal');
        if (!modal) return;

        const searchInput = document.getElementById('media-picker-search-input');
        const clearBtn = document.getElementById('media-picker-clear-search');
        const directUploadInput = document.getElementById('media-picker-direct-upload');
        const folderTabs = document.querySelectorAll('#media-picker-folder-tabs .folder-tab');

        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                searchQuery = e.target.value.trim();
                if (clearBtn) clearBtn.style.display = searchQuery ? 'block' : 'none';
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    fetchMedia();
                }, 250);
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                if (searchInput) {
                    searchInput.value = '';
                    searchQuery = '';
                    clearBtn.style.display = 'none';
                    fetchMedia();
                }
            });
        }

        folderTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                folderTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                activeFolder = this.getAttribute('data-folder') || 'all';
                fetchMedia();
            });
        });

        if (directUploadInput) {
            directUploadInput.addEventListener('change', async function() {
                if (directUploadInput.files.length === 0) return;
                const file = directUploadInput.files[0];
                try {
                    const statusMeta = document.getElementById('media-picker-selected-meta');
                    if (statusMeta) {
                        const spinner = document.createElement('i');
                        spinner.className = 'fa-solid fa-spinner fa-spin';
                        statusMeta.replaceChildren(
                            spinner,
                            document.createTextNode(' Đang tải lên ảnh mới...')
                        );
                    }
                    
                    const optimized = window.optimizeImage ? await window.optimizeImage(file, 1920, 0.82) : file;
                    const res = window.uploadFileToServer ? await window.uploadFileToServer(optimized, '/cpanellogin/upload-image', getCsrfToken(), activeFolder !== 'all' ? activeFolder : 'general') : null;
                    
                    if (res && res.success) {
                        await fetchMedia();
                        // Auto-select newly uploaded media
                        const matchingItem = mediaData.find(m => m.file_path === res.path) || {
                            id: Date.now(),
                            file_path: res.path,
                            file_name: file.name,
                            url: res.url || ('/' + res.path),
                            formatted_size: (optimized.size / 1024).toFixed(1) + ' KB'
                        };
                        selectItem(matchingItem);
                    }
                } catch (e) {
                    alert('Lỗi tải ảnh lên: ' + e.message);
                } finally {
                    directUploadInput.value = '';
                }
            });
        }

        // Close on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                close();
            }
        });
    }

    function open(options = {}) {
        currentOptions = Object.assign({
            mode: 'single',
            filter: 'all',
            currentValue: '',
            onSelect: null
        }, options);

        selectedItems = [];
        const modal = document.getElementById('global-media-picker-modal');
        if (!modal) return;

        modal.style.display = 'flex';

        // Set initial active folder tab
        const folderTabs = document.querySelectorAll('#media-picker-folder-tabs .folder-tab');
        folderTabs.forEach(t => {
            const folder = t.getAttribute('data-folder');
            if (currentOptions.filter && currentOptions.filter.includes(folder)) {
                t.classList.add('active');
                activeFolder = folder;
            } else if (folder === 'all') {
                t.classList.add('active');
                activeFolder = 'all';
            } else {
                t.classList.remove('active');
            }
        });

        // Update confirm button label
        const confirmBtnText = document.getElementById('media-picker-confirm-btn-text');
        if (confirmBtnText) {
            confirmBtnText.textContent = currentOptions.mode === 'gallery' ? 'Chèn Các Ảnh Đã Chọn' : 'Sử Dụng Ảnh Này';
        }

        updateSelectionTelemetry();
        fetchMedia();
    }

    function close() {
        const modal = document.getElementById('global-media-picker-modal');
        if (modal) modal.style.display = 'none';
        currentOptions = null;
        selectedItems = [];
    }

    async function fetchMedia() {
        const loading = document.getElementById('media-picker-loading');
        const grid = document.getElementById('media-picker-grid');
        const empty = document.getElementById('media-picker-empty');

        if (loading) loading.style.display = 'flex';
        if (grid) grid.style.display = 'none';
        if (empty) empty.style.display = 'none';

        try {
            const params = new URLSearchParams({
                type: 'image',
                limit: '100',
                folder: activeFolder !== 'all' ? activeFolder : '',
                q: searchQuery
            });

            const res = await fetch(`/cpanellogin/media/api?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!res.ok) throw new Error('Failed to load media list');
            const json = await res.json();
            mediaData = json.data || [];

            renderGrid();
        } catch (err) {
            console.error('Fetch Media Error:', err);
            if (loading) loading.style.display = 'none';
            if (empty) {
                empty.style.display = 'flex';
                empty.querySelector('p').textContent = 'Lỗi kết nối khi tải danh sách ảnh.';
            }
        }
    }

    function renderGrid() {
        const loading = document.getElementById('media-picker-loading');
        const grid = document.getElementById('media-picker-grid');
        const empty = document.getElementById('media-picker-empty');

        if (loading) loading.style.display = 'none';

        if (mediaData.length === 0) {
            if (grid) grid.style.display = 'none';
            if (empty) empty.style.display = 'flex';
            return;
        }

        if (empty) empty.style.display = 'none';
        if (grid) {
            grid.style.display = 'grid';
            grid.replaceChildren();

            mediaData.forEach(item => {
                const card = document.createElement('div');
                card.className = 'media-picker-card';
                card.dataset.id = item.id;
                card.dataset.path = item.file_path;

                const isSelected = selectedItems.some(s => s.file_path === item.file_path);
                if (isSelected) card.classList.add('selected');

                const fileName = typeof item.file_name === 'string' && item.file_name.trim() !== ''
                    ? item.file_name
                    : String(item.file_path || '').split('/').pop();
                const ext = safeExtension(item.file_path);
                const dim = safeDimension(item);

                const thumbBox = document.createElement('div');
                thumbBox.className = 'media-picker-card-thumb-box';

                const thumbSrc = safeMediaUrl(item.url);
                if (thumbSrc) {
                    const thumb = document.createElement('img');
                    thumb.src = thumbSrc;
                    thumb.className = 'media-picker-card-thumb';
                    thumb.alt = fileName || '';
                    thumb.loading = 'lazy';
                    thumbBox.appendChild(thumb);
                } else {
                    const fallbackIcon = document.createElement('i');
                    fallbackIcon.className = 'fa-solid fa-image';
                    thumbBox.appendChild(fallbackIcon);
                }

                const badge = document.createElement('span');
                badge.className = 'media-picker-badge';
                badge.textContent = ext;

                const check = document.createElement('div');
                check.className = 'media-picker-check';
                const checkIcon = document.createElement('i');
                checkIcon.className = 'fa-solid fa-check';
                check.appendChild(checkIcon);

                const info = document.createElement('div');
                info.className = 'media-picker-card-info';

                const name = document.createElement('div');
                name.className = 'media-picker-card-name';
                name.textContent = fileName || '';
                name.title = fileName || '';

                const meta = document.createElement('div');
                meta.className = 'media-picker-card-meta';

                const size = document.createElement('span');
                size.textContent = typeof item.formatted_size === 'string' ? item.formatted_size : '';

                const dimensions = document.createElement('span');
                dimensions.textContent = dim;

                meta.appendChild(size);
                meta.appendChild(dimensions);
                info.appendChild(name);
                info.appendChild(meta);

                card.appendChild(thumbBox);
                card.appendChild(badge);
                card.appendChild(check);
                card.appendChild(info);

                // Single Click: Select
                card.addEventListener('click', function(e) {
                    e.preventDefault();
                    selectItem(item, card);
                });

                // Double Click: Select & Confirm immediately
                card.addEventListener('dblclick', function(e) {
                    e.preventDefault();
                    selectItem(item, card, true);
                    confirmSelection();
                });

                grid.appendChild(card);
            });
        }
    }

    function selectItem(item, cardEl, forceSingle = false) {
        if (!currentOptions) return;

        if (currentOptions.mode === 'single' || forceSingle) {
            selectedItems = [item];
            document.querySelectorAll('.media-picker-card').forEach(c => c.classList.remove('selected'));
            if (cardEl) cardEl.classList.add('selected');
        } else {
            // Gallery Multi-Select
            const idx = selectedItems.findIndex(s => s.file_path === item.file_path);
            if (idx > -1) {
                selectedItems.splice(idx, 1);
                if (cardEl) cardEl.classList.remove('selected');
            } else {
                selectedItems.push(item);
                if (cardEl) cardEl.classList.add('selected');
            }
        }

        updateSelectionTelemetry();
    }

    function updateSelectionTelemetry() {
        const thumbBox = document.getElementById('media-picker-selected-thumb-box');
        const thumb = document.getElementById('media-picker-selected-thumb');
        const nameEl = document.getElementById('media-picker-selected-name');
        const metaEl = document.getElementById('media-picker-selected-meta');
        const confirmBtn = document.getElementById('media-picker-confirm-btn');
        const confirmBtnText = document.getElementById('media-picker-confirm-btn-text');

        if (selectedItems.length === 0) {
            if (thumbBox) thumbBox.style.display = 'none';
            if (nameEl) nameEl.textContent = 'Chưa chọn ảnh nào';
            if (metaEl) metaEl.textContent = 'Nhấp đúp vào ảnh hoặc chọn và bấm "Sử Dụng Ảnh Này"';
            if (confirmBtn) confirmBtn.disabled = true;
            if (confirmBtnText) confirmBtnText.textContent = currentOptions?.mode === 'gallery' ? 'Chèn Các Ảnh Đã Chọn' : 'Sử Dụng Ảnh Này';
        } else if (selectedItems.length === 1) {
            const item = selectedItems[0];
            const thumbSrc = safeMediaUrl(item.url);
            if (thumbBox) thumbBox.style.display = 'flex';
            if (thumb && thumbSrc) thumb.src = thumbSrc;
            if (nameEl) nameEl.textContent = item.file_name || item.file_path;
            if (metaEl) metaEl.textContent = `${item.file_path} (${item.formatted_size || ''})`;
            if (confirmBtn) confirmBtn.disabled = false;
            if (confirmBtnText) confirmBtnText.textContent = 'Sử Dụng Ảnh Này';
        } else {
            const thumbSrc = safeMediaUrl(selectedItems[0].url);
            if (thumbBox) thumbBox.style.display = 'flex';
            if (thumb && thumbSrc) thumb.src = thumbSrc;
            if (nameEl) nameEl.textContent = `Đã chọn ${selectedItems.length} hình ảnh`;
            if (metaEl) metaEl.textContent = selectedItems.map(s => s.file_name).slice(0, 3).join(', ') + '...';
            if (confirmBtn) confirmBtn.disabled = false;
            if (confirmBtnText) confirmBtnText.textContent = `Chèn ${selectedItems.length} Ảnh Đã Chọn`;
        }
    }

    function confirmSelection() {
        if (!currentOptions || selectedItems.length === 0) return;

        if (typeof currentOptions.onSelect === 'function') {
            if (currentOptions.mode === 'single') {
                currentOptions.onSelect(selectedItems[0]);
            } else {
                currentOptions.onSelect(selectedItems);
            }
        }

        close();
    }

    return {
        init: init,
        open: open,
        close: close,
        selectItem: selectItem,
        confirmSelection: confirmSelection
    };
})();
