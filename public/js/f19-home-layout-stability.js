(() => {
    'use strict';
    function init() {
        const nav = document.querySelector('.header .main-navigation > .navbar');
        if (!nav || !document.getElementById('carouselExampleIndicators')) return;
        const wrapper = nav.parentElement;
        if (wrapper.dataset.f19HomeStable === '1') return;
        wrapper.dataset.f19HomeStable = '1';
        let remembered = 0;
        let lastWidth = window.innerWidth;
        const isFixed = () => nav.classList.contains('fixed-top') || getComputedStyle(nav).position === 'fixed';
        function measure() {
            if (isFixed()) return;
            const height = nav.getBoundingClientRect().height;
            if (height <= 0 || Math.abs(height - remembered) < 0.5) return;
            remembered = height;
            wrapper.style.setProperty('--f19-home-nav-height', height + 'px');
        }
        // Never set scrollY, focus an element or change the theme's sticky behavior.
        measure();
        if (typeof ResizeObserver === 'function') new ResizeObserver(measure).observe(nav);
        if (typeof MutationObserver === 'function') {
            new MutationObserver(measure).observe(nav, {attributes: true, attributeFilter: ['class']});
        }
        window.addEventListener('resize', () => {
            if (window.innerWidth === lastWidth) return;
            lastWidth = window.innerWidth;
            if (isFixed()) {
                // On an orientation/breakpoint change, use the CSS fallback until
                // the normal bar can be measured again, rather than a stale height.
                remembered = 0;
                wrapper.style.removeProperty('--f19-home-nav-height');
            } else measure();
        }, {passive: true});
        window.addEventListener('pageshow', measure);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
