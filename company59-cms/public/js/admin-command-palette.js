/**
 * Company 59 CMS - Global Command Palette (Ctrl + K)
 * Keyboard-driven quick navigation and search modal
 */
window.AdminCommandPalette = (function() {
    let debounceTimer = null;
    let selectedIndex = -1;

    function open() {
        const modal = document.getElementById('command-palette-modal');
        const input = document.getElementById('command-palette-input');
        if (modal) {
            modal.style.display = 'flex';
            if (input) {
                input.value = '';
                input.focus();
            }
        }
    }

    function close() {
        const modal = document.getElementById('command-palette-modal');
        if (modal) modal.style.display = 'none';
        selectedIndex = -1;
    }

    async function fetchResults(query) {
        const resultsContainer = document.getElementById('command-palette-results');
        if (!resultsContainer) return;

        if (query.trim().length === 0) {
            resultsContainer.innerHTML = `
                <div style="text-align: center; padding: 2rem 1rem; color: #94a3b8; font-size: 0.9rem;">
                    <i class="fa-solid fa-keyboard" style="font-size: 2rem; margin-bottom: 0.5rem; display: block; color: #cbd5e1;"></i>
                    Nhập từ khóa để tìm kiếm nhanh các bản ghi hoặc trang chức năng...
                </div>
            `;
            return;
        }

        resultsContainer.innerHTML = `
            <div style="text-align: center; padding: 2rem 1rem; color: #0284c7; font-size: 0.9rem;">
                <i class="fa-solid fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 0.5rem; display: block;"></i>
                Đang tìm kiếm dữ liệu...
            </div>
        `;

        try {
            const response = await fetch(`/cpanellogin/api/quick-search?q=${encodeURIComponent(query)}`);
            const data = await response.json();

            if (!data.results || data.results.length === 0) {
                resultsContainer.innerHTML = `
                    <div style="text-align: center; padding: 2rem 1rem; color: #64748b; font-size: 0.9rem;">
                        <i class="fa-solid fa-magnifying-glass" style="font-size: 1.5rem; margin-bottom: 0.5rem; display: block; color: #cbd5e1;"></i>
                        Không tìm thấy kết quả nào phù hợp với "<strong>${query}</strong>".
                    </div>
                `;
                return;
            }

            let html = '';
            data.results.forEach(group => {
                html += `<div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; padding: 0.5rem 0.5rem 0.25rem; margin-top: 0.25rem;">${group.group}</div>`;
                group.items.forEach(item => {
                    html += `
                        <a href="${item.url}" class="palette-item" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.75rem; border-radius: 6px; text-decoration: none; color: #1e293b; transition: background 0.15s; margin-bottom: 2px;">
                            <div style="width: 32px; height: 32px; border-radius: 6px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; flex-shrink: 0;">
                                <i class="${item.icon}"></i>
                            </div>
                            <div style="flex-grow: 1; min-width: 0;">
                                <div style="font-size: 0.9rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.title}</div>
                                <div style="font-size: 0.75rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.subtitle}</div>
                            </div>
                            <i class="fa-solid fa-chevron-right" style="font-size: 0.75rem; color: #cbd5e1;"></i>
                        </a>
                    `;
                });
            });

            resultsContainer.innerHTML = html;
            selectedIndex = -1;

            const items = resultsContainer.querySelectorAll('.palette-item');
            items.forEach((item, index) => {
                item.addEventListener('mouseenter', () => {
                    items.forEach(i => i.style.background = 'transparent');
                    item.style.background = '#f1f5f9';
                    selectedIndex = index;
                });
            });
        } catch (err) {
            resultsContainer.innerHTML = `<div style="text-align:center; padding:1.5rem; color:#dc2626;">Lỗi khi tìm kiếm dữ liệu.</div>`;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('command-palette-input');
        if (input) {
            input.addEventListener('input', function(e) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    fetchResults(e.target.value);
                }, 200);
            });

            input.addEventListener('keydown', function(e) {
                const items = document.querySelectorAll('#command-palette-results .palette-item');
                if (items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex + 1) % items.length;
                    highlightItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                    highlightItem(items);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (selectedIndex >= 0 && items[selectedIndex]) {
                        items[selectedIndex].click();
                    }
                }
            });
        }

        function highlightItem(items) {
            items.forEach((item, index) => {
                if (index === selectedIndex) {
                    item.style.background = '#e0f2fe';
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.style.background = 'transparent';
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                open();
            } else if (e.key === 'Escape') {
                close();
            }
        });
    });

    return {
        open: open,
        close: close
    };
})();
