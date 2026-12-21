/**
 * HelpDesk RAG - Landing Page Interactions
 * Crossfade simultáneo entre vistas, navegación por teclado, rueda con antirrebote (700ms) y accesibilidad.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Menú móvil hamburguesa de la barra superior (<= 768px)
    const mobileNavBtn = document.getElementById('rs-mobile-nav-btn');
    const primaryNav = document.getElementById('rs-primary-nav');
    if (mobileNavBtn && primaryNav) {
        const setMobileNav = (open) => {
            primaryNav.classList.toggle('is-open', open);
            mobileNavBtn.classList.toggle('is-open', open);
            mobileNavBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            mobileNavBtn.setAttribute('aria-label', open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
        };

        mobileNavBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            setMobileNav(!primaryNav.classList.contains('is-open'));
        });

        primaryNav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMobileNav(false));
        });

        document.addEventListener('click', (e) => {
            if (!primaryNav.classList.contains('is-open')) return;
            if (!primaryNav.contains(e.target) && !mobileNavBtn.contains(e.target)) {
                setMobileNav(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && primaryNav.classList.contains('is-open')) {
                setMobileNav(false);
                mobileNavBtn.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 768 && primaryNav.classList.contains('is-open')) {
                setMobileNav(false);
            }
        });
    }

    const stageRoot = document.getElementById('rs-stage-root');
    const bubbleCarousel = document.getElementById('rs-bubble-carousel');
    const prevBtn = document.getElementById('rs-carousel-prev');
    const nextBtn = document.getElementById('rs-carousel-next');
    const viewport = document.getElementById('rs-slides-viewport');

    if (bubbleCarousel && viewport) {
        const bubbles = Array.from(bubbleCarousel.querySelectorAll('.rs-emoji-bubble'));
        const slides = Array.from(viewport.querySelectorAll('.rs-hero-slide'));
        const total = Math.min(bubbles.length, slides.length);
        const TRANSITION_CLASSES = ['is-active', 'is-exiting-left', 'is-exiting-right', 'pre-from-right', 'pre-from-left'];
        let activeIdx = 0;
        let cleanupTimer = null;
        let enterRaf1 = null;
        let enterRaf2 = null;
        let lastWheelTime = 0;
        const WHEEL_DEBOUNCE_MS = 700;

        const cancelPendingFrames = () => {
            if (enterRaf1 !== null) {
                cancelAnimationFrame(enterRaf1);
                enterRaf1 = null;
            }
            if (enterRaf2 !== null) {
                cancelAnimationFrame(enterRaf2);
                enterRaf2 = null;
            }
        };

        const syncBubbles = () => {
            bubbles.forEach((b, idx) => {
                let diff = idx - activeIdx;
                if (diff > total / 2) diff -= total;
                if (diff < -total / 2) diff += total;

                if (diff >= -3 && diff <= 3) {
                    b.setAttribute('data-pos', String(diff));
                } else {
                    b.setAttribute('data-pos', 'hidden');
                }

                const isCenter = idx === activeIdx;
                b.setAttribute('aria-pressed', isCenter ? 'true' : 'false');
                if (isCenter) {
                    b.setAttribute('aria-current', 'true');
                } else {
                    b.removeAttribute('aria-current');
                }
                b.tabIndex = isCenter ? 0 : -1;
            });
        };

        const applyInitialState = () => {
            if (stageRoot) {
                stageRoot.setAttribute('data-active-slide', String(activeIdx));
            }
            slides.forEach((slide, idx) => {
                const isActive = idx === activeIdx;
                slide.classList.remove(...TRANSITION_CLASSES);
                if (isActive) slide.classList.add('is-active');
                slide.inert = !isActive;
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });
            syncBubbles();
        };

        const goToSlide = (targetIdx, direction) => {
            if (total <= 1) return;
            const nextIdx = ((targetIdx % total) + total) % total;
            if (nextIdx === activeIdx) return;

            const prevIdx = activeIdx;
            const prevSlide = slides[prevIdx];
            const nextSlide = slides[nextIdx];
            activeIdx = nextIdx;

            cancelPendingFrames();
            if (cleanupTimer) {
                clearTimeout(cleanupTimer);
                cleanupTimer = null;
            }

            slides.forEach((slide, idx) => {
                if (idx !== prevIdx && idx !== nextIdx) {
                    slide.classList.remove(...TRANSITION_CLASSES);
                    slide.inert = true;
                    slide.setAttribute('aria-hidden', 'true');
                }
            });

            if (stageRoot) {
                stageRoot.setAttribute('data-active-slide', String(activeIdx));
            }

            const isBackward = direction === 'left';

            if (prevSlide) {
                prevSlide.classList.remove(...TRANSITION_CLASSES);
                prevSlide.inert = true;
                prevSlide.setAttribute('aria-hidden', 'true');
                prevSlide.classList.add(isBackward ? 'is-exiting-right' : 'is-exiting-left');
            }

            if (nextSlide) {
                nextSlide.classList.remove(...TRANSITION_CLASSES);
                nextSlide.classList.add(isBackward ? 'pre-from-left' : 'pre-from-right');
                enterRaf1 = requestAnimationFrame(() => {
                    enterRaf1 = null;
                    enterRaf2 = requestAnimationFrame(() => {
                        enterRaf2 = null;
                        nextSlide.classList.remove('pre-from-left', 'pre-from-right');
                        nextSlide.classList.add('is-active');
                        nextSlide.inert = false;
                        nextSlide.setAttribute('aria-hidden', 'false');
                    });
                });
            }

            syncBubbles();

            cleanupTimer = setTimeout(() => {
                slides.forEach((slide, idx) => {
                    if (idx !== activeIdx) {
                        slide.classList.remove('is-exiting-left', 'is-exiting-right', 'pre-from-right', 'pre-from-left');
                    }
                });
                cleanupTimer = null;
            }, 380);
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                goToSlide(activeIdx - 1, 'left');
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                goToSlide(activeIdx + 1, 'right');
            });
        }

        bubbles.forEach((b) => {
            b.addEventListener('click', (e) => {
                e.preventDefault();
                const idx = Number(b.getAttribute('data-slide-index'));
                if (Number.isNaN(idx) || idx === activeIdx) return;

                let diff = idx - activeIdx;
                if (diff > total / 2) diff -= total;
                if (diff < -total / 2) diff += total;

                goToSlide(idx, diff < 0 ? 'left' : 'right');
            });
        });

        // Navegación por teclado (flechas, Inicio y Fin)
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName : '';
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;

            if (e.key === 'ArrowRight') {
                goToSlide(activeIdx + 1, 'right');
            } else if (e.key === 'ArrowLeft') {
                goToSlide(activeIdx - 1, 'left');
            } else if (e.key === 'Home') {
                goToSlide(0, 'left');
            } else if (e.key === 'End') {
                goToSlide(total - 1, 'right');
            }
        });

        // Navegación por rueda del mouse (respeta siempre el scroll vertical interno de tarjetas/slides)
        window.addEventListener('wheel', (e) => {
            if (e.ctrlKey || e.metaKey) return;

            const scrollEl = e.target && e.target.closest
                ? e.target.closest('.rs-slide-panel, .rs-hero-slide')
                : slides[activeIdx];

            if (scrollEl && scrollEl.scrollHeight > scrollEl.clientHeight + 2) {
                const puedeBajar = e.deltaY > 0 && (scrollEl.scrollTop + scrollEl.clientHeight < scrollEl.scrollHeight - 2);
                const puedeSubir = e.deltaY < 0 && scrollEl.scrollTop > 2;
                if (puedeBajar || puedeSubir) {
                    return;
                }
            }

            if (window.innerWidth <= 768) return;

            const delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
            if (Math.abs(delta) < 12) return;

            e.preventDefault();
            const now = Date.now();
            if (now - lastWheelTime < WHEEL_DEBOUNCE_MS) return;
            lastWheelTime = now;

            if (delta > 0) {
                goToSlide(activeIdx + 1, 'right');
            } else {
                goToSlide(activeIdx - 1, 'left');
            }
        }, { passive: false });

        // Deslizamiento táctil estrictamente horizontal (sin interferir con el scroll vertical)
        let touchStartX = null;
        let touchStartY = null;
        viewport.addEventListener('touchstart', (e) => {
            if (e.touches && e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
            }
        }, { passive: true });

        viewport.addEventListener('touchend', (e) => {
            if (touchStartX === null || touchStartY === null || !e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            touchStartX = null;
            touchStartY = null;

            if (Math.abs(dx) > Math.abs(dy) * 1.5 && Math.abs(dx) > 50) {
                if (dx < 0) {
                    goToSlide(activeIdx + 1, 'right');
                } else {
                    goToSlide(activeIdx - 1, 'left');
                }
            }
        }, { passive: true });

        applyInitialState();
    }
});
