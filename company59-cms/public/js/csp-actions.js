/**
 * Company 59 - declarative UI action dispatcher.
 *
 * B-04b removes every inline `on*=` handler from Blade so the CSP can drop
 * `script-src 'unsafe-inline'`. Instead of `onclick="someGlobal()"`, markup
 * declares intent:
 *
 *     <button type="button"
 *             data-csp-action="modal-open"
 *             data-csp-target="upload-modal">Upload</button>
 *
 * This file owns the generic behaviours (modals, confirmations, auto-submit,
 * image fallback) and exposes a tiny registry so page controllers can add
 * their own actions without inline JavaScript. No eval, no new Function, no
 * HTML-string parsing.
 */
(function () {
    'use strict';

    var actions = new Map();

    function register(name, handler) {
        if (typeof name !== 'string' || name === '' || typeof handler !== 'function') {
            return;
        }
        actions.set(name, handler);
    }

    function run(name, element) {
        var handler = actions.get(name);
        if (!handler) {
            return false;
        }

        try {
            handler(element);
        } catch (error) {
            console.error('[csp-actions] action failed:', name, error);
        }

        return true;
    }

    function byId(id) {
        return id ? document.getElementById(id) : null;
    }

    // --- Modal focus management (B-14) -------------------------------------
    // Any element with [data-modal] participates, including modals that other
    // page scripts show by setting style.display directly. Opening moves focus
    // into the dialog; Escape closes the top dialog; Tab is trapped; closing
    // restores the trigger.
    var modalStack = [];
    var focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function focusableIn(container) {
        if (!container) {
            return [];
        }

        return Array.prototype.slice.call(container.querySelectorAll(focusableSelector)).filter(function (el) {
            return el.offsetParent !== null || el === document.activeElement;
        });
    }

    function isModalVisible(modal) {
        return modal && window.getComputedStyle(modal).display !== 'none';
    }

    function activateModal(modal) {
        if (!modal || modalStack.indexOf(modal) !== -1) {
            return;
        }

        modal.__cspOpener = document.activeElement;
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        modalStack.push(modal);
        document.body.style.overflow = 'hidden';

        var focusables = focusableIn(modal);
        if (focusables.length > 0) {
            focusables[0].focus();
        }
    }

    function deactivateModal(modal, restoreFocus) {
        if (!modal) {
            return;
        }

        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');

        var index = modalStack.indexOf(modal);
        if (index !== -1) {
            modalStack.splice(index, 1);
        }

        if (modalStack.length === 0) {
            document.body.style.overflow = '';
        }

        if (restoreFocus !== false && modal.__cspOpener && typeof modal.__cspOpener.focus === 'function') {
            modal.__cspOpener.focus();
        }
        modal.__cspOpener = null;
    }

    function showModal(id) {
        activateModal(byId(id));
    }

    function hideModal(id) {
        deactivateModal(byId(id), true);
    }

    function topModal() {
        return modalStack.length > 0 ? modalStack[modalStack.length - 1] : null;
    }

    function trapTab(event) {
        var modal = topModal();
        if (!modal) {
            return;
        }

        var focusables = focusableIn(modal);
        if (focusables.length === 0) {
            event.preventDefault();
            return;
        }

        var first = focusables[0];
        var last = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    // Page scripts (image picker, command palette, bulk actions) toggle
    // `style.display` directly. Observe the attribute so focus/ARIA stay in
    // sync without rewriting each module.
    function watchModal(modal) {
        if (!modal || modal.__cspWatched) {
            return;
        }

        modal.__cspWatched = true;

        new MutationObserver(function () {
            if (isModalVisible(modal)) {
                if (modalStack.indexOf(modal) === -1) {
                    activateModal(modal);
                }
            } else if (modalStack.indexOf(modal) !== -1) {
                deactivateModal(modal, true);
            }
        }).observe(modal, { attributes: true, attributeFilter: ['style', 'class'] });
    }

    function watchAllModals() {
        document.querySelectorAll('[data-modal]').forEach(watchModal);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', watchAllModals);
    } else {
        watchAllModals();
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var modal = topModal();

            if (!modal) {
                // Fallback for a dialog shown before the observer registered.
                var visible = Array.prototype.slice.call(document.querySelectorAll('[data-modal]')).filter(isModalVisible);
                modal = visible.length > 0 ? visible[visible.length - 1] : null;
            }

            if (modal) {
                event.preventDefault();
                deactivateModal(modal, true);
            }

            return;
        }

        if (event.key === 'Tab') {
            trapTab(event);
        }
    });

    function fallbackSource(image) {
        if (!(image instanceof HTMLImageElement)) {
            return;
        }

        var fallback = image.getAttribute('data-fallback-src');
        if (!fallback) {
            return;
        }

        // Drop the marker first: a broken fallback must not loop.
        image.removeAttribute('data-fallback-src');
        image.src = fallback;
    }

    // --- Generic actions ---------------------------------------------------

    register('modal-open', function (element) {
        showModal(element.getAttribute('data-csp-target'));
    });

    register('modal-close', function (element) {
        hideModal(element.getAttribute('data-csp-target'));
    });

    // Confirm, then submit a specific form (replaces
    // onclick="if(confirm('...')) document.getElementById('x').submit()").
    register('confirm-submit', function (element) {
        if (!window.confirm(element.getAttribute('data-confirm') || '')) {
            return;
        }

        var form = byId(element.getAttribute('data-csp-target'));
        if (form) {
            form.submit();
        }
    });

    // --- Delegated listeners ----------------------------------------------

    // Click dispatch for data-csp-action elements.
    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        var trigger = event.target.closest('[data-csp-action]');
        if (!trigger) {
            return;
        }

        if (run(trigger.getAttribute('data-csp-action'), trigger)) {
            event.preventDefault();
        }
    });

    // data-confirm on a <form> replaces onsubmit="return confirm('...')".
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        var message = form.getAttribute('data-confirm');
        if (message === null) {
            return;
        }

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    }, true);

    // data-auto-submit on a <select> replaces onchange="this.form.submit()".
    document.addEventListener('change', function (event) {
        var field = event.target;
        if (!(field instanceof HTMLSelectElement)) {
            return;
        }

        if (field.hasAttribute('data-auto-submit') && field.form) {
            field.form.submit();
        }
    });

    // Image fallback: error does not bubble, so listen in the capture phase.
    document.addEventListener('error', function (event) {
        fallbackSource(event.target);
    }, true);

    // Images that already failed before this script executed.
    function sweepFallbacks() {
        document.querySelectorAll('img[data-fallback-src]').forEach(function (image) {
            if (image.complete && image.naturalWidth === 0) {
                fallbackSource(image);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', sweepFallbacks);
    } else {
        sweepFallbacks();
    }

    window.CspActions = {
        register: register,
        run: run,
        showModal: showModal,
        hideModal: hideModal
    };
})();
