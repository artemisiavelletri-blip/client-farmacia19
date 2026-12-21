/* Adatta esclusivamente il carosello offerte esistente. Nessuna seconda inizializzazione. */
(function () {
    'use strict';
    if (!window.jQuery) return;
    const $ = window.jQuery;
    function adapt() {
        $('.f19-home-promotions .product-slider').each(function () {
            const owl = $(this).data('owl.carousel');
            if (!owl || !owl.options || typeof owl.refresh !== 'function' || this.dataset.f19CardsReady) return;
            this.dataset.f19CardsReady = '1';
            const original = owl.options.responsive || {};
            const existing = Object.keys(original).map(Number).filter(Number.isFinite).sort((a,b) => a-b);
            const points = [...new Set([0,768,992,...existing])].sort((a,b) => a-b);
            const responsive = {};
            for (const w of points) {
                const previous = existing.filter(p => p <= w).pop();
                responsive[w] = Object.assign({}, previous === undefined ? {} : original[previous], {
                    items: w < 768 ? 2 : w < 992 ? 3 : 4,
                    margin: w < 768 ? 9 : 12,
                    autoWidth: false,
                    autoHeight: false,
                    stagePadding: 0
                });
            }
            owl.options.responsive = responsive;
            owl.refresh();
        });
    }
    $(adapt);
    if (document.readyState !== 'complete') window.addEventListener('load', adapt, {once:true});
})();
