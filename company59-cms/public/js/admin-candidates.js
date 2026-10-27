/**
 * Company 59 - candidate dossier modal (admin/formtuyendung).
 *
 * Externalised from an inline <script> block so the CSP can drop script
 * 'unsafe-inline'. Values come from a JSON data attribute and are written with
 * textContent; the two status badges are built from fixed template elements,
 * never from API data.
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

    // Rebuild a status badge without innerHTML: icon + text only.
    function renderCvStatus(container, iconClass, label, color) {
        if (!container) {
            return;
        }

        container.textContent = '';

        var wrapper = document.createElement('span');
        wrapper.style.color = color;

        var icon = document.createElement('i');
        icon.className = iconClass;

        wrapper.appendChild(icon);
        wrapper.appendChild(document.createTextNode(' ' + label));
        container.appendChild(wrapper);
    }

    function openCandidateDossier(trigger) {
        var row = trigger.closest('.candidate-row');
        if (!row) {
            return;
        }

        try {
            var data = JSON.parse(row.getAttribute('data-candidate'));

            setText('modal-candidate-name', data.name || 'N/A');
            setText('modal-candidate-position', data.position || 'Tuyển dụng chung');

            var emailEl = byId('modal-candidate-email');
            if (emailEl) {
                emailEl.textContent = data.email || 'Chưa cung cấp';
                emailEl.href = data.email ? 'mailto:' + data.email : '#';
            }

            var phoneEl = byId('modal-candidate-phone');
            if (phoneEl) {
                phoneEl.textContent = data.phone || 'Chưa cung cấp';
                phoneEl.href = data.phone ? 'tel:' + data.phone : '#';
            }

            setText('modal-candidate-date', data.date || 'N/A');
            setText('modal-candidate-note', data.note || 'Không có thư giới thiệu.');
            setText('modal-candidate-status', data.status_label || 'Mới tiếp nhận');

            var adminNoteWrap = byId('modal-candidate-admin-note-wrap');
            if (data.admin_note) {
                setText('modal-candidate-admin-note', data.admin_note);
                if (adminNoteWrap) {
                    adminNoteWrap.style.display = 'block';
                }
            } else if (adminNoteWrap) {
                adminNoteWrap.style.display = 'none';
            }

            var cvStatusEl = byId('modal-candidate-cv-status');
            var dlBtn = byId('modal-candidate-download');
            if (data.has_cv) {
                renderCvStatus(cvStatusEl, 'fa-solid fa-circle-check', 'Đã đính kèm', '#16a34a');
                if (dlBtn) {
                    dlBtn.style.display = 'inline-flex';
                    dlBtn.href = data.download_url;
                }
            } else {
                renderCvStatus(cvStatusEl, 'fa-solid fa-circle-xmark', 'Không có file', '#94a3b8');
                if (dlBtn) {
                    dlBtn.style.display = 'none';
                }
            }

            var modal = byId('candidate-dossier-modal');
            if (modal) {
                if (window.CspActions && window.CspActions.showModal) {
                    window.CspActions.showModal('candidate-dossier-modal');
                } else {
                    modal.style.display = 'flex';
                }
            }
        } catch (e) {
            console.error('Error parsing candidate data:', e);
        }
    }

    function closeCandidateDossier() {
        if (window.CspActions && window.CspActions.hideModal) {
            window.CspActions.hideModal('candidate-dossier-modal');
            return;
        }

        var modal = byId('candidate-dossier-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    if (!window.CspActions) {
        return;
    }

    window.CspActions.register('candidate-open', openCandidateDossier);
    window.CspActions.register('candidate-close', closeCandidateDossier);
})();
