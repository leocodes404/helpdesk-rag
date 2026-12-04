/**
 * HelpDesk RAG - Landing Page Interactions & Animations
 * Exclusivo para views/publico/index.php (Aislado de app.js)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Navbar Corporativo Scroll Effect
    const navbarWrapper = document.querySelector('.rs-navbar-wrapper');
    const handleScroll = () => {
        if (!navbarWrapper) return;
        if (window.scrollY > 20) {
            navbarWrapper.classList.add('is-scrolled');
        } else {
            navbarWrapper.classList.remove('is-scrolled');
        }
    };
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    // 2. Scroll Reveal Animations (IntersectionObserver)
    const revealElements = document.querySelectorAll('.rs-reveal');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        revealElements.forEach(el => revealObserver.observe(el));
    } else {
        revealElements.forEach(el => el.classList.add('is-visible'));
    }

    // 3. Interactive Tabs en Bloque RAG (Sin RAG vs Con RAG)
    const tabButtons = document.querySelectorAll('.rs-tab-btn');
    const tabPanes = document.querySelectorAll('.rs-tab-pane');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-tab');

            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabPanes.forEach(pane => pane.classList.remove('active'));

            button.classList.add('active');
            const targetPane = document.getElementById(targetId);
            if (targetPane) {
                targetPane.classList.add('active');
            }
        });
    });

    // Helper de desplazamiento suave animado (sin teletransporte instantáneo)
    let scrollAnimId = null;
    const cancelScrollAnim = () => {
        if (scrollAnimId !== null) {
            cancelAnimationFrame(scrollAnimId);
            scrollAnimId = null;
            document.documentElement.style.scrollBehavior = '';
        }
    };
    window.addEventListener('wheel', cancelScrollAnim, { passive: true });
    window.addEventListener('touchstart', cancelScrollAnim, { passive: true });

    const smoothScrollToTarget = (targetSelector) => {
        if (!targetSelector || targetSelector === '#') return;
        const targetEl = document.querySelector(targetSelector);
        if (!targetEl) return;

        cancelScrollAnim();

        const startY = window.scrollY || window.pageYOffset;
        let targetY = 0;

        if (targetSelector !== '#top') {
            const navbarHeight = navbarWrapper ? navbarWrapper.getBoundingClientRect().height : 84;
            const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            const rawTarget = startY + targetEl.getBoundingClientRect().top - (navbarHeight + 14);
            targetY = Math.min(maxScroll, Math.max(0, rawTarget));
        }

        const distance = targetY - startY;
        if (Math.abs(distance) < 2) return;

        const duration = Math.min(1100, Math.max(650, Math.abs(distance) * 0.55));
        const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

        document.documentElement.style.scrollBehavior = 'auto';
        let startTime = null;

        const step = (timestamp) => {
            if (startTime === null) startTime = timestamp;
            const elapsed = timestamp - startTime;
            const progress = Math.min(1, elapsed / duration);
            const eased = easeInOutCubic(progress);

            window.scrollTo(0, startY + distance * eased);

            if (progress < 1) {
                scrollAnimId = requestAnimationFrame(step);
            } else {
                scrollAnimId = null;
                document.documentElement.style.scrollBehavior = '';
            }
        };

        scrollAnimId = requestAnimationFrame(step);
    };

    // 4. Carrusel de Burbujas SVG con Flechas Laterales y Click Solo en el Centro
    const bubbleCarousel = document.getElementById('rs-bubble-carousel');
    const prevBtn = document.getElementById('rs-carousel-prev');
    const nextBtn = document.getElementById('rs-carousel-next');
    const infoContent = document.getElementById('rs-carousel-info-content');
    const infoIcon = document.getElementById('rs-carousel-info-icon');
    const infoTitle = document.getElementById('rs-carousel-info-title');
    const infoDesc = document.getElementById('rs-carousel-info-desc');

    if (bubbleCarousel) {
        const bubbles = Array.from(bubbleCarousel.querySelectorAll('.rs-emoji-bubble'));
        const total = bubbles.length;
        let activeIdx = 0;
        let carouselTimer = null;

        const pauseCarousel = () => {
            if (carouselTimer) {
                clearInterval(carouselTimer);
                carouselTimer = null;
            }
        };

        const updateBubbles = (animate = false) => {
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

            const activeBubble = bubbles[activeIdx];
            if (!activeBubble) return;

            const title = activeBubble.getAttribute('data-title') || '';
            const desc = activeBubble.getAttribute('data-desc') || '';
            const sourceSvg = activeBubble.querySelector('.rs-bubble-svg');

            if (infoTitle) infoTitle.textContent = title;
            if (infoDesc) infoDesc.textContent = desc;

            if (infoIcon) {
                infoIcon.textContent = '';
                if (sourceSvg) {
                    const clonedSvg = sourceSvg.cloneNode(true);
                    clonedSvg.setAttribute('width', '20');
                    clonedSvg.setAttribute('height', '20');
                    clonedSvg.setAttribute('stroke-width', '2');
                    infoIcon.appendChild(clonedSvg);
                }
            }

            if (animate && infoContent) {
                infoContent.classList.remove('is-updating');
                void infoContent.offsetWidth;
                infoContent.classList.add('is-updating');
            }
        };

        const startCarousel = () => {
            pauseCarousel();
            if (total <= 1) return;
            carouselTimer = setInterval(() => {
                activeIdx = (activeIdx + 1) % total;
                updateBubbles(true);
            }, 4800);
        };

        const stepCarousel = (delta) => {
            if (total <= 1) return;
            activeIdx = (activeIdx + delta + total) % total;
            updateBubbles(true);
            if (carouselTimer) {
                startCarousel();
            }
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                stepCarousel(-1);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                stepCarousel(1);
            });
        }

        bubbles.forEach((b) => {
            b.addEventListener('click', (e) => {
                e.preventDefault();
                if (b.getAttribute('data-pos') !== '0') return;
                smoothScrollToTarget(b.getAttribute('data-target'));
            });
        });

        const wrapper = document.getElementById('rs-bubble-carousel-wrapper');
        if (wrapper) {
            wrapper.addEventListener('mouseenter', pauseCarousel);
            wrapper.addEventListener('mouseleave', startCarousel);
        }

        updateBubbles(false);
        startCarousel();
    }

    // 5. Scroll suave para anclas (footer y enlaces internos)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (!targetId || targetId === '#') return;
            if (document.querySelector(targetId)) {
                e.preventDefault();
                smoothScrollToTarget(targetId);
            }
        });
    });

    // 6. Difuminado progresivo bidireccional ligado al scroll (estilo Steam)
    const scrollFadeVisuals = Array.from(document.querySelectorAll('.rs-scroll-fade-visual'));

    if (scrollFadeVisuals.length > 0) {
        const clamp = (val, min, max) => Math.min(max, Math.max(min, val));
        const smoothstep = (t) => t * t * (3 - 2 * t);
        let fadeRaf = null;

        const updateScrollFadeVisuals = () => {
            fadeRaf = null;
            const vh = window.innerHeight || 800;

            scrollFadeVisuals.forEach((el) => {
                const rect = el.getBoundingClientRect();
                // Al bajar: entra desde abajo (rect.top = 0.98*vh -> 0.36*vh) aclarándose progresivamente
                // Al subir: vuelve hacia abajo (rect.top = 0.36*vh -> 0.98*vh) difuminándose progresivamente
                const enterRaw = clamp((vh * 0.98 - rect.top) / (vh * 0.62), 0, 1);
                // Al salir por la parte superior: difumina suavemente y reaparece nítido al volver a bajar/subir
                const exitRaw = clamp((rect.bottom - vh * 0.02) / (vh * 0.38), 0, 1);

                const p = smoothstep(Math.min(enterRaw, exitRaw));
                const opacity = 0.05 + p * 0.95;
                const blur = (1 - p) * 14;
                const translateY = (1 - p) * 34;
                const scale = 0.95 + p * 0.05;

                el.style.opacity = opacity.toFixed(3);
                el.style.filter = blur > 0.08 ? `blur(${blur.toFixed(2)}px)` : 'none';
                el.style.transform = `translateY(${translateY.toFixed(1)}px) scale(${scale.toFixed(3)})`;
            });
        };

        const requestFadeUpdate = () => {
            if (fadeRaf === null) {
                fadeRaf = requestAnimationFrame(updateScrollFadeVisuals);
            }
        };

        window.addEventListener('scroll', requestFadeUpdate, { passive: true });
        window.addEventListener('resize', requestFadeUpdate, { passive: true });
        window.addEventListener('load', updateScrollFadeVisuals);
        updateScrollFadeVisuals();
    }
});
