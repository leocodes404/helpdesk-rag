/**
 * HelpDesk RAG - Authentication UI Interactions
 * Control dinámico de pestañas, registro en 2 pasos, medidor de clave y visibilidad
 */

document.addEventListener('DOMContentLoaded', () => {
    const AUTH_HEADERS = {
        login: {
            title: 'Acceso al Sistema',
            subtitle: 'Ingresa con tu cuenta de soporte TI.'
        },
        registro1: {
            title: 'Crear Cuenta',
            subtitle: 'Paso 1 de 2: Completa tus datos básicos.'
        },
        registro2: {
            title: 'Seguridad de Acceso',
            subtitle: 'Paso 2 de 2: Elige una clave de 8 o más caracteres.'
        }
    };

    const cardTitle = document.getElementById('auth-card-title');
    const cardSubtitle = document.getElementById('auth-card-subtitle');
    const segmentedControl = document.querySelector('.auth-segmented-control');
    const tabButtons = document.querySelectorAll('.auth-tab-btn');
    const tabContents = document.querySelectorAll('.auth-tab-content');

    let regStep = 1;

    const updateAuthHeader = (tabName, step = 1) => {
        if (!cardTitle || !cardSubtitle) return;
        const key = tabName === 'registro' ? `registro${step}` : 'login';
        const copy = AUTH_HEADERS[key] || AUTH_HEADERS.login;
        cardTitle.textContent = copy.title;
        cardSubtitle.textContent = copy.subtitle;
    };

    // 1. Segmented Control (Pestañas Iniciar Sesión / Crear Cuenta)
    const switchTab = (tabName, shouldFocus = false) => {
        if (!segmentedControl) return;

        segmentedControl.setAttribute('data-active', tabName);

        tabButtons.forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-tab') === tabName);
        });

        tabContents.forEach(content => {
            content.classList.toggle('active', content.id === `tab-${tabName}`);
        });

        updateAuthHeader(tabName, regStep);

        if (shouldFocus) {
            const targetId = tabName === 'login'
                ? 'login_correo'
                : (regStep === 1 ? 'reg_nombre' : 'reg_password');
            const targetEl = document.getElementById(targetId);
            if (targetEl) targetEl.focus();
        }
    };

    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const tabName = btn.getAttribute('data-tab');
            switchTab(tabName, true);
        });
    });

    if (segmentedControl) {
        const initialTab = segmentedControl.getAttribute('data-active') || 'login';
        switchTab(initialTab, false);
    }

    // 2. Mostrar / Ocultar contraseñas
    const toggleButtons = document.querySelectorAll('.auth-password-toggle');
    toggleButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const targetInputId = btn.getAttribute('data-target');
            const input = document.getElementById(targetInputId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : 'block';
                eyeClosed.style.display = isPassword ? 'block' : 'none';
            }
        });
    });

    // 3. Medidor interactivo de fortaleza de contraseña
    const regPassword = document.getElementById('reg_password');
    const strengthFill = document.getElementById('strength-fill');
    const strengthText = document.getElementById('strength-text');

    if (regPassword && strengthFill && strengthText) {
        regPassword.addEventListener('input', () => {
            const val = regPassword.value;
            let score = 0;

            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            if (val.length === 0) {
                strengthFill.style.width = '0%';
                strengthText.textContent = 'Mínimo 8 caracteres';
                strengthText.style.color = 'var(--login-text-secondary)';
            } else if (score <= 1) {
                strengthFill.style.width = '25%';
                strengthFill.style.backgroundColor = '#EF4444';
                strengthText.textContent = 'Débil';
                strengthText.style.color = '#EF4444';
            } else if (score === 2) {
                strengthFill.style.width = '55%';
                strengthFill.style.backgroundColor = '#F59E0B';
                strengthText.textContent = 'Media';
                strengthText.style.color = '#F59E0B';
            } else {
                strengthFill.style.width = '100%';
                strengthFill.style.backgroundColor = '#10B981';
                strengthText.textContent = 'Segura';
                strengthText.style.color = '#10B981';
            }

            checkPasswordMatch();
        });
    }

    // 4. Validación en vivo de coincidencia de contraseñas
    const regConfirm = document.getElementById('reg_password_confirm');
    const matchIndicator = document.getElementById('match-indicator');

    const checkPasswordMatch = () => {
        if (!regPassword || !regConfirm || !matchIndicator) return;

        const p1 = regPassword.value;
        const p2 = regConfirm.value;

        if (p2.length === 0) {
            matchIndicator.textContent = '';
            matchIndicator.className = 'auth-match-indicator';
            return;
        }

        if (p1 === p2) {
            matchIndicator.textContent = '✓ Coinciden';
            matchIndicator.className = 'auth-match-indicator match';
        } else {
            matchIndicator.textContent = '✕ No coinciden';
            matchIndicator.className = 'auth-match-indicator mismatch';
        }
    };

    if (regConfirm) {
        regConfirm.addEventListener('input', checkPasswordMatch);
    }

    // 5. Flujo dinámico en 2 pasos para Crear Cuenta
    const regForm = document.getElementById('form-registro');
    const step1El = document.getElementById('reg-step-1');
    const step2El = document.getElementById('reg-step-2');
    const stepLabelEl = document.getElementById('reg-step-label');
    const stepNameEl = document.getElementById('reg-step-name');
    const progressBarEl = document.getElementById('reg-progressbar');
    const progressFillEl = document.getElementById('reg-progress-fill');
    const stepErrorEl = document.getElementById('reg-step-error');
    const btnRegNext = document.getElementById('btn-reg-next');
    const btnRegPrev = document.getElementById('btn-reg-prev');
    const btnRegSubmit = document.getElementById('btn-reg-submit');

    const regNombre = document.getElementById('reg_nombre');
    const regApellido = document.getElementById('reg_apellido');
    const regEmail = document.getElementById('reg_email');

    const clearStepError = () => {
        if (stepErrorEl) {
            stepErrorEl.textContent = '';
            stepErrorEl.classList.remove('is-visible');
        }
        if (regForm) {
            regForm.querySelectorAll('.auth-form-group.has-error').forEach(g => {
                g.classList.remove('has-error');
            });
        }
    };

    const showStepError = (message, focusField) => {
        clearStepError();
        if (stepErrorEl) {
            stepErrorEl.textContent = message;
            stepErrorEl.classList.add('is-visible');
        }
        if (focusField) {
            const group = focusField.closest('.auth-form-group');
            if (group) group.classList.add('has-error');
            focusField.focus();
        }
    };

    const validateStep1 = () => {
        if (regNombre && regNombre.value.trim() === '') {
            showStepError('Ingresa tus nombres.', regNombre);
            return false;
        }
        if (regApellido && regApellido.value.trim() === '') {
            showStepError('Ingresa tus apellidos.', regApellido);
            return false;
        }
        if (regEmail) {
            const emailVal = regEmail.value.trim();
            if (emailVal === '' || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                showStepError('Ingresa un correo electrónico válido.', regEmail);
                return false;
            }
        }
        clearStepError();
        return true;
    };

    const validateStep2 = () => {
        if (regPassword && regPassword.value.length < 8) {
            showStepError('La contraseña debe tener al menos 8 caracteres.', regPassword);
            return false;
        }
        if (regPassword && regConfirm && regPassword.value !== regConfirm.value) {
            showStepError('Las contraseñas no coinciden.', regConfirm);
            return false;
        }
        clearStepError();
        return true;
    };

    const goToRegStep = (targetStep, shouldFocus = true) => {
        if (!step1El || !step2El) return;

        const isForward = targetStep > regStep;
        regStep = targetStep;

        step1El.classList.remove('is-active', 'anim-forward', 'anim-backward');
        step2El.classList.remove('is-active', 'anim-forward', 'anim-backward');

        const activeStepEl = regStep === 1 ? step1El : step2El;
        const inactiveStepEl = regStep === 1 ? step2El : step1El;

        activeStepEl.classList.add('is-active', isForward ? 'anim-forward' : 'anim-backward');
        activeStepEl.setAttribute('aria-hidden', 'false');
        inactiveStepEl.setAttribute('aria-hidden', 'true');

        if (stepLabelEl) stepLabelEl.textContent = `Paso ${regStep} de 2`;
        if (stepNameEl) stepNameEl.textContent = regStep === 1 ? 'Datos personales' : 'Contraseña';
        if (progressFillEl) progressFillEl.style.width = regStep === 1 ? '50%' : '100%';
        if (progressBarEl) progressBarEl.setAttribute('aria-valuenow', String(regStep));

        clearStepError();
        if (segmentedControl && segmentedControl.getAttribute('data-active') === 'registro') {
            updateAuthHeader('registro', regStep);
        }

        if (shouldFocus) {
            const firstInput = regStep === 1 ? regNombre : regPassword;
            if (firstInput) firstInput.focus();
        }
    };

    if (btnRegNext) {
        btnRegNext.addEventListener('click', () => {
            if (validateStep1()) {
                goToRegStep(2, true);
            }
        });
    }

    if (btnRegPrev) {
        btnRegPrev.addEventListener('click', () => {
            goToRegStep(1, true);
        });
    }

    if (step1El && btnRegNext) {
        step1El.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName !== 'SELECT' && e.target.tagName !== 'BUTTON') {
                e.preventDefault();
                btnRegNext.click();
            }
        });
    }

    if (regForm) {
        regForm.querySelectorAll('input, select').forEach(field => {
            const resetFieldError = () => {
                const group = field.closest('.auth-form-group');
                if (group) group.classList.remove('has-error');
                if (stepErrorEl) stepErrorEl.classList.remove('is-visible');
            };
            field.addEventListener('input', resetFieldError);
            field.addEventListener('change', resetFieldError);
        });
    }

    const originalNodesMap = new WeakMap();

    const crearSpinnerSvg = () => {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('class', 'spinner');
        svg.setAttribute('width', '18');
        svg.setAttribute('height', '18');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2.5');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.style.animation = 'spin 0.8s linear infinite';

        const circle = document.createElementNS(ns, 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '10');
        circle.setAttribute('stroke-opacity', '0.25');

        const path = document.createElementNS(ns, 'path');
        path.setAttribute('d', 'M12 2a10 10 0 0 1 10 10');
        path.setAttribute('stroke-opacity', '0.9');

        svg.appendChild(circle);
        svg.appendChild(path);
        return svg;
    };

    const setLoadingButton = (btn) => {
        if (!btn) return;
        if (!originalNodesMap.has(btn)) {
            const copia = Array.from(btn.childNodes).map((n) => n.cloneNode(true));
            originalNodesMap.set(btn, copia);
        }
        btn.disabled = true;
        btn.classList.add('loading');

        const label = document.createElement('span');
        label.textContent = 'Procesando...';
        btn.replaceChildren(crearSpinnerSvg(), label);
    };

    const resetLoadingButtons = () => {
        document.querySelectorAll('.auth-submit-btn.loading').forEach((btn) => {
            btn.disabled = false;
            btn.classList.remove('loading');
            const nodos = originalNodesMap.get(btn);
            if (nodos) {
                btn.replaceChildren(...nodos.map((n) => n.cloneNode(true)));
            }
        });
    };

    // Restaurar botones si el usuario regresa con el botón Atrás del navegador (bfcache)
    window.addEventListener('pageshow', resetLoadingButtons);

    if (regForm) {
        regForm.addEventListener('submit', (e) => {
            if (!validateStep1()) {
                e.preventDefault();
                goToRegStep(1, false);
                validateStep1();
                return;
            }
            if (!validateStep2()) {
                e.preventDefault();
                if (regStep !== 2) {
                    goToRegStep(2, false);
                    validateStep2();
                }
                return;
            }
            setLoadingButton(btnRegSubmit);
        });
    }

    // 6. Estado de carga y validación preventiva en formulario de Iniciar Sesión
    const loginForm = document.querySelector('#tab-login .auth-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const correoEl = this.querySelector('#login_correo');
            const claveEl = this.querySelector('#login_clave');
            if ((correoEl && !correoEl.checkValidity()) || (claveEl && claveEl.value.trim() === '')) {
                return;
            }
            setLoadingButton(this.querySelector('.auth-submit-btn'));
        });
    }
});
