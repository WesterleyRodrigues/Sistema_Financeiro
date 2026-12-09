// public/assets/js/dashboard.js
// Interações do Painel Principal: modo de privacidade rápida e menu responsivo.

(function () {
    'use strict';

    var STORAGE_KEY = 'finflow_privacy_mode';

    function applyPrivacyMode(isHidden) {
        var values = document.querySelectorAll('[data-privacy-value]');
        values.forEach(function (el) {
            if (!el.dataset.originalText) {
                el.dataset.originalText = el.textContent;
            }
            if (isHidden) {
                el.textContent = 'R$ •••••';
                el.classList.add('ep-privacy-masked');
            } else {
                el.textContent = el.dataset.originalText;
                el.classList.remove('ep-privacy-masked');
            }
        });

        var toggleBtn = document.getElementById('privacy-toggle-btn');
        var toggleLabel = document.getElementById('privacy-toggle-label');
        var iconShow = document.getElementById('privacy-icon-show');
        var iconHide = document.getElementById('privacy-icon-hide');

        if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        }
        if (toggleLabel) {
            toggleLabel.textContent = isHidden ? 'Mostrar valores' : 'Ocultar valores';
        }
        if (iconShow && iconHide) {
            iconShow.style.display = isHidden ? 'none' : 'inline-block';
            iconHide.style.display = isHidden ? 'inline-block' : 'none';
        }
    }

    function initPrivacyToggle() {
        var toggleBtn = document.getElementById('privacy-toggle-btn');
        if (!toggleBtn) {
            return;
        }

        var isHidden = false;
        try {
            isHidden = window.localStorage.getItem(STORAGE_KEY) === '1';
        } catch (e) {
            isHidden = false;
        }

        applyPrivacyMode(isHidden);

        toggleBtn.addEventListener('click', function () {
            isHidden = !isHidden;
            try {
                window.localStorage.setItem(STORAGE_KEY, isHidden ? '1' : '0');
            } catch (e) {
                // Ignora indisponibilidade de localStorage
            }
            applyPrivacyMode(isHidden);
        });
    }

    function initMobileSidebar() {
        var sidebar = document.getElementById('ep-sidebar');
        var backdrop = document.getElementById('ep-sidebar-backdrop');
        var openBtn = document.getElementById('ep-mobile-menu-btn');
        var closeBtn = document.getElementById('ep-sidebar-close-btn');

        if (!sidebar || !openBtn) {
            return;
        }

        function setOpen(open) {
            sidebar.classList.toggle('is-open', open);
            if (backdrop) {
                backdrop.classList.toggle('is-open', open);
            }
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        openBtn.addEventListener('click', function () {
            setOpen(true);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false);
            });
        }
    }

    function initDeclarativeActions() {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var message = form.getAttribute('data-confirm') || 'Confirma esta ação?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-auto-submit="true"]').forEach(function (el) {
            el.addEventListener('change', function () {
                if (el.form) {
                    el.form.submit();
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initPrivacyToggle();
        initMobileSidebar();
        initDeclarativeActions();
    });
})();
