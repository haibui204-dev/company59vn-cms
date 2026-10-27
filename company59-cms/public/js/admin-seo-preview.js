/**
 * B-13 admin SEO preview: character counters for the owner-editable meta
 * fields, using the same 60/160 limits as App\Services\SeoPresenter.
 */
(function () {
    'use strict';

    function valueOf(input, box) {
        if (input && input.value.trim() !== '') {
            return input.value.trim();
        }

        var fallbackName = input ? input.getAttribute('data-seo-fallback-input') : null;
        var fallback = fallbackName ? document.querySelector('[name="' + fallbackName + '"]') : null;

        if (fallback && fallback.value.trim() !== '') {
            return fallback.value.trim();
        }

        return '';
    }

    document.querySelectorAll('[data-seo-preview]').forEach(function (box) {
        var titleInput = document.querySelector('[data-seo-title-input]');
        var descriptionInput = document.querySelector('[data-seo-description-input]');
        if (!titleInput && !descriptionInput) {
            return;
        }

        var titleLimit = parseInt(box.getAttribute('data-title-limit') || '60', 10);
        var descriptionLimit = parseInt(box.getAttribute('data-description-limit') || '160', 10);
        var titleOut = box.querySelector('[data-seo-preview-title]');
        var descriptionOut = box.querySelector('[data-seo-preview-description]');
        var countOut = box.querySelector('[data-seo-preview-count]');

        function truncate(value, limit) {
            if (value.length <= limit) {
                return value;
            }

            return value.slice(0, Math.max(0, limit - 1)).replace(/\s+$/, '') + '…';
        }

        function render() {
            var rawTitle = valueOf(titleInput, box) || box.getAttribute('data-fallback-title') || 'Tiêu đề trang';
            var rawDescription = valueOf(descriptionInput, box) || box.getAttribute('data-fallback-description') || 'Mô tả trang sẽ được tạo tự động từ nội dung.';

            if (titleOut) {
                titleOut.textContent = truncate(rawTitle, titleLimit);
            }

            if (descriptionOut) {
                descriptionOut.textContent = truncate(rawDescription, descriptionLimit);
            }

            if (countOut) {
                var titleLength = rawTitle.length;
                var descriptionLength = rawDescription.length;
                var over = titleLength > titleLimit || descriptionLength > descriptionLimit;

                countOut.textContent = 'Tiêu đề ' + titleLength + '/' + titleLimit +
                    ' · Mô tả ' + descriptionLength + '/' + descriptionLimit +
                    (over ? ' — vượt giới hạn, hệ thống sẽ tự rút gọn khi hiển thị.' : ' — trong giới hạn.');
                countOut.style.color = over ? '#b45309' : '#047857';
            }
        }

        [titleInput, descriptionInput].forEach(function (input) {
            if (input) {
                input.addEventListener('input', render);
            }
        });

        ['vi_name', 'vi_intro', 'en_name', 'en_intro'].forEach(function (name) {
            var fallback = document.querySelector('[name="' + name + '"]');
            if (fallback) {
                fallback.addEventListener('input', render);
            }
        });

        render();
    });
})();
