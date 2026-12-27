import Alpine from 'alpinejs';
import { animate } from 'motion';

window.Alpine = Alpine;
Alpine.start();

// Neon cursor tracking for Bento cards
document.querySelectorAll('.zf-bento-card').forEach((card) => {
    card.addEventListener('pointermove', (e) => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
        card.style.setProperty('--my', `${e.clientY - rect.top}px`);
    });
});

// Tactile micro-interactions (no scroll effects)
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('.rounded-full').forEach((btn) => {
        btn.addEventListener('pointerdown', () => {
            animate(btn, { scale: 0.97 }, { duration: 0.1 });
        });
        btn.addEventListener('pointerup', () => {
            animate(btn, { scale: 1 }, { duration: 0.12 });
        });
        btn.addEventListener('pointerleave', () => {
            animate(btn, { scale: 1 }, { duration: 0.12 });
        });
    });
}
