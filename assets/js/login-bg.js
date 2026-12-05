/**
 * HelpDesk RAG - Animated Background for Login View
 * Animación interactiva de fondo para la pantalla de acceso (views/erp/login.php):
 * micro-parallax con cursor + partículas y estrellas de 4 puntas en <canvas>
 */
(function () {
    'use strict';

    function initLoginBackground() {
        const parallaxEl = document.getElementById('bgParallax');
        const canvas = document.getElementById('bg-canvas');
        if (!parallaxEl || !canvas) return;

        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        // 1. Micro-parallax suave con el mouse
        let targetX = 0;
        let targetY = 0;
        let currentX = 0;
        let currentY = 0;
        let mouseActive = false;

        window.addEventListener('mousemove', (e) => {
            mouseActive = true;
            parallaxEl.style.animation = 'none';
            const nx = (e.clientX / (window.innerWidth || 1)) - 0.5;
            const ny = (e.clientY / (window.innerHeight || 1)) - 0.5;
            targetX = -nx * 24;
            targetY = -ny * 18;
        }, { passive: true });

        document.addEventListener('mouseleave', () => {
            targetX = 0;
            targetY = 0;
        }, { passive: true });

        // 2. Canvas: estrellas de 4 puntas y partículas en toda la pantalla
        let width = 0;
        let height = 0;
        let dpr = 1;
        const particles = [];
        const stars = [];

        function resizeCanvas() {
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function initScene() {
            particles.length = 0;
            stars.length = 0;

            const palette = ['#fff6d6', '#ffe7a3', '#a8d1ff', '#ffffff'];
            for (let i = 0; i < 28; i++) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    r: 1.6 + Math.random() * 2.8,
                    vy: 0.18 + Math.random() * 0.35,
                    swayAmp: 0.25 + Math.random() * 0.55,
                    swaySpeed: 0.008 + Math.random() * 0.015,
                    phase: Math.random() * Math.PI * 2,
                    alpha: 0.25 + Math.random() * 0.55,
                    color: palette[i % palette.length]
                });
            }

            for (let i = 0; i < 13; i++) {
                stars.push({
                    x: width * (0.08 + Math.random() * 0.84),
                    y: height * (0.04 + Math.random() * 0.42),
                    size: 4 + Math.random() * 6.5,
                    phase: Math.random() * Math.PI * 2,
                    speed: 0.018 + Math.random() * 0.025,
                    color: i % 3 === 0 ? '#cfe4ff' : '#fff8dc'
                });
            }
        }

        function drawFourPointStar(x, y, outerR, alpha, color) {
            const innerR = outerR * 0.26;
            ctx.save();
            ctx.globalAlpha = alpha;
            ctx.fillStyle = color;
            ctx.shadowColor = color;
            ctx.shadowBlur = 10;
            ctx.beginPath();
            for (let i = 0; i < 8; i++) {
                const r = i % 2 === 0 ? outerR : innerR;
                const angle = (i * Math.PI) / 4;
                const px = x + Math.cos(angle) * r;
                const py = y + Math.sin(angle) * r;
                if (i === 0) ctx.moveTo(px, py);
                else ctx.lineTo(px, py);
            }
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        }

        function animate() {
            if (mouseActive) {
                currentX += (targetX - currentX) * 0.06;
                currentY += (targetY - currentY) * 0.06;
                parallaxEl.style.transform = `scale(1.07) translate3d(${currentX.toFixed(2)}px, ${currentY.toFixed(2)}px, 0)`;
            }

            ctx.clearRect(0, 0, width, height);

            for (const p of particles) {
                p.y -= p.vy;
                p.phase += p.swaySpeed;
                p.x += Math.sin(p.phase) * p.swayAmp;

                if (p.y < -12) {
                    p.y = height + 12;
                    p.x = Math.random() * width;
                }

                const twinkle = 0.65 + 0.35 * Math.sin(p.phase * 1.4);
                ctx.save();
                ctx.globalAlpha = p.alpha * twinkle;
                ctx.fillStyle = p.color;
                ctx.shadowColor = p.color;
                ctx.shadowBlur = 8;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            for (const s of stars) {
                s.phase += s.speed;
                const pulse = (Math.sin(s.phase) + 1) / 2;
                const alpha = 0.15 + pulse * 0.8;
                const scale = 0.72 + pulse * 0.35;
                drawFourPointStar(s.x, s.y, s.size * scale, alpha, s.color);
            }

            window.requestAnimationFrame(animate);
        }

        resizeCanvas();
        initScene();
        window.addEventListener('resize', () => {
            resizeCanvas();
            initScene();
        }, { passive: true });

        window.requestAnimationFrame(animate);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLoginBackground);
    } else {
        initLoginBackground();
    }
})();
