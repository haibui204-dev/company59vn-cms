/**
 * Company 59 - live in-table filter (admin list pages).
 *
 * Replaces five copies of the same inline `DOMContentLoaded` block that each
 * implemented "type in the box, hide non-matching rows". Markup declares the
 * wiring so the CSP does not need script 'unsafe-inline':
 *
 *     <input type="text" id="news-live-filter"
 *            data-live-filter
 *            data-filter-rows="#news-table tbody tr.news-row"
 *            data-filter-empty="#no-news-results"
 *            data-filter-clear="#news-filter-clear">
 *
 * The existing `F` keyboard shortcut in admin.js keeps working because the
 * input ids are unchanged.
 */
(function () {
    'use strict';

    function init(input) {
        var rowsSelector = input.getAttribute('data-filter-rows');
        var rows = rowsSelector ? Array.prototype.slice.call(document.querySelectorAll(rowsSelector)) : [];
        var emptySelector = input.getAttribute('data-filter-empty');
        var clearSelector = input.getAttribute('data-filter-clear');
        var empty = emptySelector ? document.querySelector(emptySelector) : null;
        var clear = clearSelector ? document.querySelector(clearSelector) : null;

        function apply() {
            var query = input.value.toLowerCase().trim();
            var matches = 0;

            rows.forEach(function (row) {
                var hit = row.textContent.toLowerCase().indexOf(query) !== -1;
                row.style.display = hit ? '' : 'none';
                if (hit) {
                    matches++;
                }
            });

            if (clear) {
                clear.style.display = query.length > 0 ? 'block' : 'none';
            }

            if (empty) {
                empty.style.display = (matches === 0 && query.length > 0) ? 'block' : 'none';
            }
        }

        input.addEventListener('input', apply);

        if (clear) {
            clear.addEventListener('click', function () {
                input.value = '';
                apply();
                input.focus();
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-live-filter]').forEach(init);
    });
})();
