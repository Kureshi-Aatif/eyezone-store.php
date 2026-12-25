/**
 * EyeZone - Main Client-Side Animations & Interactions
 */

document.addEventListener('DOMContentLoaded', () => {
    initScrollReveal();
    initBackToTop();
    initGallerySwitcher();
    initQuantitySteppers();
    initTiltEffect();
});

// Scroll Reveal with IntersectionObserver
function initScrollReveal() {
    const reveals = document.querySelectorAll('.reveal');
    if (!reveals.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -40px 0px'
    });

    reveals.forEach(el => observer.observe(el));
}

// Back to Top Button
function initBackToTop() {
    let btn = document.getElementById('backToTop');
    if (!btn) {
        btn = document.createElement('button');
        btn.id = 'backToTop';
        btn.setAttribute('aria-label', 'Back to top');
        btn.innerHTML = '<i class="fas fa-arrow-up"></i>';
        document.body.appendChild(btn);
    }

    window.addEventListener('scroll', () => {
        if (window.scrollY > 400) {
            btn.classList.add('show');
        } else {
            btn.classList.remove('show');
        }
    }, { passive: true });

    btn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// Interactive Product Image Gallery
function initGallerySwitcher() {
    const mainImg = document.getElementById('mainProductImg');
    const thumbs = document.querySelectorAll('.gallery-thumb');

    if (!mainImg || !thumbs.length) return;

    thumbs.forEach(thumb => {
        thumb.addEventListener('click', () => {
            thumbs.forEach(t => t.classList.remove('active'));
            thumb.classList.add('active');

            const targetSrc = thumb.getAttribute('data-img-src') || thumb.src;
            if (targetSrc && mainImg.src !== targetSrc) {
                mainImg.style.opacity = '0.3';
                mainImg.style.transform = 'scale(0.97)';
                setTimeout(() => {
                    mainImg.src = targetSrc;
                    mainImg.style.opacity = '1';
                    mainImg.style.transform = 'scale(1)';
                }, 180);
            }
        });
    });
}

// Quantity Steppers (+ and - buttons)
function initQuantitySteppers() {
    document.querySelectorAll('.qty-control').forEach(wrap => {
        const input = wrap.querySelector('input[type="number"]');
        const btnMinus = wrap.querySelector('.qty-minus');
        const btnPlus = wrap.querySelector('.qty-plus');

        if (!input) return;

        if (btnMinus) {
            btnMinus.addEventListener('click', (e) => {
                e.preventDefault();
                let val = parseInt(input.value) || 1;
                if (val > 1) {
                    input.value = val - 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }

        if (btnPlus) {
            btnPlus.addEventListener('click', (e) => {
                e.preventDefault();
                let val = parseInt(input.value) || 1;
                let max = parseInt(input.getAttribute('max')) || 99;
                if (val < max) {
                    input.value = val + 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
}

// Subtle 3D Card Hover Tilt
function initTiltEffect() {
    const cards = document.querySelectorAll('.tilt-card');
    cards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = ((y - centerY) / centerY) * -5;
            const rotateY = ((x - centerX) / centerX) * 5;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-4px)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0)';
        });
    });
}

// Global Toast Notification Helper
window.showToast = function(message, type = 'success') {
    let container = document.getElementById('ezToastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'ezToastContainer';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'ez-toast';
    
    let icon = 'check-circle';
    let borderColor = '#22c55e';
    if (type === 'error') {
        icon = 'exclamation-circle';
        borderColor = '#ef4444';
    } else if (type === 'info') {
        icon = 'info-circle';
        borderColor = '#3b82f6';
    }
    toast.style.borderLeftColor = borderColor;

    toast.innerHTML = `
        <i class="fas fa-${icon}" style="color: ${borderColor}; font-size: 1.1rem;"></i>
        <span class="flex-1">${message}</span>
        <button onclick="this.parentElement.remove()" class="text-gray-400 hover:text-white transition-colors" style="cursor:pointer; background:none; border:none; padding:0;">
            <i class="fas fa-times text-xs"></i>
        </button>
    `;

    container.appendChild(toast);

    // Bump cart badge if success
    const badge = document.querySelector('.cart-badge');
    if (badge && type === 'success' && message.toLowerCase().includes('cart')) {
        badge.classList.remove('badge-bounce');
        void badge.offsetWidth; // trigger reflow
        badge.classList.add('badge-bounce');
    }

    setTimeout(() => {
        toast.classList.add('toast-leave');
        setTimeout(() => toast.remove(), 320);
    }, 4000);
};
