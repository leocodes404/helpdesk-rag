/**
 * HelpDesk RAG - Globo de sugerencia del robot por inactividad
 * Muestra un aviso suave cuando el usuario aún no escribe en el formulario,
 * señalando el ícono de ayuda en la esquina inferior derecha sin detener la animación del robot.
 */
(function () {
    'use strict';

    window.initRobotIdleHint = function (options) {
        const bubble = document.getElementById(options.bubbleId);
        const closeBtn = document.getElementById(options.closeBtnId);
        const helpBtn = document.getElementById(options.helpBtnId);
        const form = document.getElementById(options.formId);
        const delayMs = typeof options.delayMs === 'number' ? options.delayMs : 5500;

        if (!bubble || !form) return;

        const inputs = Array.from(form.querySelectorAll('input:not([type="hidden"]):not([type="file"]), textarea, select'));
        let idleTimer = null;
        let dismissedByUser = false;

        const showHint = () => {
            if (dismissedByUser) return;
            if (helpBtn && helpBtn.getAttribute('aria-expanded') === 'true') return;
            bubble.classList.add('is-visible');
            bubble.setAttribute('aria-hidden', 'false');
            if (helpBtn) helpBtn.classList.add('is-highlighted');
        };

        const hideHint = () => {
            bubble.classList.remove('is-visible');
            bubble.setAttribute('aria-hidden', 'true');
            if (helpBtn) helpBtn.classList.remove('is-highlighted');
        };

        const scheduleHint = () => {
            if (idleTimer) clearTimeout(idleTimer);
            if (dismissedByUser) return;
            idleTimer = setTimeout(showHint, delayMs);
        };

        const onUserActivity = () => {
            hideHint();
            scheduleHint();
        };

        inputs.forEach((el) => {
            el.addEventListener('input', onUserActivity);
            el.addEventListener('change', onUserActivity);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                dismissedByUser = true;
                if (idleTimer) clearTimeout(idleTimer);
                hideHint();
            });
        }

        if (helpBtn) {
            helpBtn.addEventListener('click', () => {
                dismissedByUser = true;
                if (idleTimer) clearTimeout(idleTimer);
                hideHint();
            });
        }

        scheduleHint();
    };
})();
