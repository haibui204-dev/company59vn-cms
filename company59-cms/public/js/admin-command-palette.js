/**
 * Company 59 CMS - Global Command Palette (Ctrl + K)
 * Keyboard-driven quick navigation and search modal
 *
 * All server-provided strings are rendered with textContent (or safe DOM
 * properties) and URLs/icon classes are validated before use. Never rebuild
 * markup from API data with HTML string concatenation.
 */
window.AdminCommandPalette = (function() {
    let debounceTimer = null;
    let selectedIndex = -1;

    const FALLBACK_ICON = 'fa-solid fa-circle';

    function createElement(tag, styles) {
        const el = document.createElement(tag);
        if (styles) Object.assign(el.style, styles);
        return el;
    }

    function safeUrl(value) {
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

    function safeIconClass(value) {
        const raw = typeof value === 'string' ? value.trim() : '';
        if (!raw || !/^[a-z0-9\- ]+$/i.test(raw)) return FALLBACK_ICON;

        const parts = raw.split(/\s+/);
        if (parts.length > 4 || parts.some(part => !part.startsWith('fa-'))) {
            return FALLBACK_ICON;
        }

        return parts.join(' ');
    }

    function notice(iconClass, nodes, options) {
        const settings = options || {};
        const container = createElement('div', {
            textAlign: 'center',
            padding: settings.padding || '2rem 1rem',
            color: settings.color || '#64748b',
            fontSize: '0.9rem'
        });

        const icon = createElement('i', {
            fontSize: settings.iconSize || '1.5rem',
            marginBottom: '0.5rem',
            display: 'block',
            color: settings.iconColor || ''
        });
        icon.className = iconClass;
        container.appendChild(icon);

        nodes.forEach(node => container.appendChild(node));

        return container;
    }

    function buildResultItem(item, url) {
        const link = document.createElement('a');
        link.href = url;
        link.className = 'palette-item';
        Object.assign(link.style, {
            display: 'flex',
            alignItems: 'center',
            gap: '0.75rem',
            padding: '0.6rem 0.75rem',
            borderRadius: '6px',
            textDecoration: 'none',
            color: '#1e293b',
            transition: 'background 0.15s',
            marginBottom: '2px'
        });

        const iconBox = createElement('div', {
            width: '32px',
            height: '32px',
            borderRadius: '6px',
            background: '#e0f2fe',
            color: '#0284c7',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            fontSize: '0.9rem',
            flexShrink: '0'
        });
        const icon = document.createElement('i');
        icon.className = safeIconClass(item.icon);
        iconBox.appendChild(icon);

        const body = createElement('div', { flexGrow: '1', minWidth: '0' });

        const title = createElement('div', {
            fontSize: '0.9rem',
            fontWeight: '600',
            whiteSpace: 'nowrap',
            overflow: 'hidden',
            textOverflow: 'ellipsis'
        });
        title.textContent = item.title == null ? '' : String(item.title);

        const subtitle = createElement('div', {
            fontSize: '0.75rem',
            color: '#64748b',
            whiteSpace: 'nowrap',
            overflow: 'hidden',
            textOverflow: 'ellipsis'
        });
        subtitle.textContent = item.subtitle == null ? '' : String(item.subtitle);

        body.appendChild(title);
        body.appendChild(subtitle);

        const chevron = document.createElement('i');
        chevron.className = 'fa-solid fa-chevron-right';
        Object.assign(chevron.style, { fontSize: '0.75rem', color: '#cbd5e1' });

        link.appendChild(iconBox);
        link.appendChild(body);
        link.appendChild(chevron);

        return link;
    }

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
            resultsContainer.replaceChildren(notice(
                'fa-solid fa-keyboard',
                [document.createTextNode('Nhập từ khóa để tìm kiếm nhanh các bản ghi hoặc trang chức năng...')],
                { color: '#94a3b8', iconSize: '2rem', iconColor: '#cbd5e1' }
            ));
            return;
        }

        resultsContainer.replaceChildren(notice(
            'fa-solid fa-spinner fa-spin',
            [document.createTextNode('Đang tìm kiếm dữ liệu...')],
            { color: '#0284c7' }
        ));

        try {
            const response = await fetch(`/cpanellogin/api/quick-search?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            const groups = Array.isArray(data.results) ? data.results : [];

            if (groups.length === 0) {
                const label = document.createElement('span');
                label.appendChild(document.createTextNode('Không tìm thấy kết quả nào phù hợp với "'));
                const strong = document.createElement('strong');
                strong.textContent = String(query);
                label.appendChild(strong);
                label.appendChild(document.createTextNode('".'));

                resultsContainer.replaceChildren(notice(
                    'fa-solid fa-magnifying-glass',
                    [label],
                    { color: '#64748b', iconColor: '#cbd5e1' }
                ));
                return;
            }

            const fragment = document.createDocumentFragment();

            groups.forEach(group => {
                if (!group || typeof group !== 'object' || !Array.isArray(group.items)) return;

                const header = createElement('div', {
                    fontSize: '0.75rem',
                    fontWeight: '700',
                    color: '#64748b',
                    textTransform: 'uppercase',
                    letterSpacing: '0.5px',
                    padding: '0.5rem 0.5rem 0.25rem',
                    marginTop: '0.25rem'
                });
                header.textContent = group.group == null ? '' : String(group.group);
                fragment.appendChild(header);

                group.items.forEach(item => {
                    if (!item || typeof item !== 'object') return;

                    const url = safeUrl(item.url);
                    if (!url) return;

                    fragment.appendChild(buildResultItem(item, url));
                });
            });

            resultsContainer.replaceChildren(fragment);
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
            const error = createElement('div', {
                textAlign: 'center',
                padding: '1.5rem',
                color: '#dc2626'
            });
            error.textContent = 'Lỗi khi tìm kiếm dữ liệu.';
            resultsContainer.replaceChildren(error);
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
