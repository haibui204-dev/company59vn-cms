/**
 * Company 59 - frontend boot tasks that used to live in an inline <script>
 * block in resources/views/frontend/layouts/main.blade.php.
 *
 * Loaded with `defer`, after aos.js and main.js, so `AOS` is available by the
 * time DOMContentLoaded fires (same effective ordering as the old inline block).
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.AOS !== 'undefined') {
            window.AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                offset: 50
            });
        }
    });

    // B-14: the overlay must never survive a JavaScript error. Hide it on
    // window.load AND from an independent timeout, even if another module
    // throws before load; CSS has an 8s failsafe and <noscript> covers JS off.
    var preloaderHidden = false;
    function hidePreloader() {
        if (preloaderHidden) {
            return;
        }

        preloaderHidden = true;

        var preloader = document.getElementById('preloader');
        if (!preloader) {
            return;
        }

        preloader.classList.add('is-hidden');
        preloader.setAttribute('aria-hidden', 'true');
        setTimeout(function () {
            preloader.style.display = 'none';
        }, 500);
    }

    if (document.readyState === 'complete') {
        hidePreloader();
    } else {
        window.addEventListener('load', hidePreloader);
    }
    setTimeout(hidePreloader, 4000);
})();
