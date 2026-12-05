/**
 * HelpDesk RAG - Landing Page Interactions (V 3.3.0)
 * Crossfade simultáneo entre vistas, tintes dinámicos, inert y Mockup interactivo.
 */

document.addEventListener('DOMContentLoaded', () => {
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

            // Limpia estados de transición previos en el resto de vistas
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

        // Navegación por teclado (flechas izquierda / derecha)
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName : '';
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;

            if (e.key === 'ArrowRight') {
                goToSlide(activeIdx + 1, 'right');
            } else if (e.key === 'ArrowLeft') {
                goToSlide(activeIdx - 1, 'left');
            }
        });

        // Deslizamiento táctil horizontal en el escenario
        let touchStartX = null;
        viewport.addEventListener('touchstart', (e) => {
            if (e.touches && e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
            }
        }, { passive: true });

        viewport.addEventListener('touchend', (e) => {
            if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) return;
            const deltaX = e.changedTouches[0].clientX - touchStartX;
            touchStartX = null;
            if (Math.abs(deltaX) > 48) {
                if (deltaX < 0) {
                    goToSlide(activeIdx + 1, 'right');
                } else {
                    goToSlide(activeIdx - 1, 'left');
                }
            }
        }, { passive: true });

        applyInitialState();
    }

    // Selector de modo en el Mockup mejorado (Asistente en vivo vs Comparativa)
    const ragModeButtons = document.querySelectorAll('.rs-mockup-mode-btn[data-rag-view]');
    const ragViews = document.querySelectorAll('.rs-rag-view');

    ragModeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const viewKey = btn.getAttribute('data-rag-view');
            ragModeButtons.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            ragViews.forEach((v) => {
                v.classList.toggle('active', v.id === `rag-view-${viewKey}`);
            });
        });
    });

    // Toast discreto para botones del Panel RAG (Aceptar / Modificar / Descartar)
    const toastEl = document.getElementById('rs-toast');
    let toastTimer = null;

    const showToast = (msg) => {
        if (!toastEl || !msg) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.classList.remove('is-visible');
            toastTimer = null;
        }, 2600);
    };

    document.querySelectorAll('.rs-action-btn[data-demo-feedback]').forEach((btn) => {
        btn.addEventListener('click', () => {
            showToast(btn.getAttribute('data-demo-feedback') || '');
        });
    });
});
