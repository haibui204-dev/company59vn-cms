/**
 * Company 59 - contact message modal (admin/contact).
 *
 * Externalised from an inline <script> block so the CSP can drop script
 * 'unsafe-inline'. Values come from a JSON data attribute and are written with
 * textContent, never innerHTML.
 */
(function () {
    'use strict';

    function byId(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        var el = byId(id);
        if (el) {
            el.textContent = value;
        }
    }

    function openContactModal(trigger) {
        var row = trigger.closest('.contact-row');
        if (!row) {
            return;
        }

        try {
            var data = JSON.parse(row.getAttribute('data-message'));

            setText('modal-contact-name', data.name || 'Khách hàng');
            setText('modal-contact-subject', data.subject || 'Không có tiêu đề');

            var emailEl = byId('modal-contact-email');
            if (emailEl) {
                emailEl.textContent = data.email || 'Chưa cung cấp';
                emailEl.href = data.email ? 'mailto:' + data.email : '#';
            }

            var phoneEl = byId('modal-contact-phone');
            if (phoneEl) {
                phoneEl.textContent = data.phone || 'Chưa cung cấp';
                phoneEl.href = data.phone ? 'tel:' + data.phone : '#';
            }

            setText('modal-contact-date', data.date || 'N/A');
            setText('modal-contact-ip', data.ip || 'N/A');
            setText('modal-contact-body', data.message || 'Nội dung trống.');

            var replyBtn = byId('modal-contact-reply');
            if (replyBtn) {
                if (data.email) {
                    replyBtn.href = 'mailto:' + data.email + '?subject=' +
                        encodeURIComponent('Phản hồi: ' + (data.subject || 'Liên hệ từ Company 59'));
                    replyBtn.style.display = 'inline-flex';
                } else {
                    replyBtn.style.display = 'none';
                }
            }

            var modal = byId('contact-message-modal');
            if (modal) {
                if (window.CspActions && window.CspActions.showModal) {
                    window.CspActions.showModal('contact-message-modal');
                } else {
                    modal.style.display = 'flex';
                }
            }
        } catch (e) {
            console.error('Error parsing contact data:', e);
        }
    }

    function closeContactModal() {
        if (window.CspActions && window.CspActions.hideModal) {
            window.CspActions.hideModal('contact-message-modal');
            return;
        }

        var modal = byId('contact-message-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    if (!window.CspActions) {
        return;
    }

    window.CspActions.register('contact-open', openContactModal);
    window.CspActions.register('contact-close', closeContactModal);
})();
