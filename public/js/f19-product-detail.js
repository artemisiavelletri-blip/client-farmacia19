(() => {
    'use strict';
    function init() {
        const bar = document.getElementById('f19-mobile-buy');
        const action = document.getElementById('variant-cart-action');
        const price = document.getElementById('variant-price');
        const stock = document.getElementById('variant-stock');
        const quantity = document.getElementById('quantity');
        const button = document.getElementById('f19-mobile-buy-button');
        const current = document.getElementById('f19-mobile-buy-price');
        const old = document.getElementById('f19-mobile-buy-old');
        const note = document.getElementById('f19-mobile-buy-note');
        const label = document.getElementById('f19-mobile-buy-label');
        if (![bar, action, price, stock, quantity, button, current, old, note, label].every(Boolean)) return;

        const mobile = window.matchMedia('(max-width: 767.98px)');
        const original = () => action.querySelector('.add-to-cart[data-id]');
        const canBuy = (target) => {
            const count = Number(quantity.value);
            return Boolean(target && target.dataset.id && !quantity.disabled &&
                Number.isInteger(count) && count >= 1 && count <= Number(quantity.max) &&
                target.getAttribute('aria-disabled') !== 'true');
        };
        let frame = null;
        function update() {
            frame = null;
            const state = stock.textContent.trim().toLowerCase();
            stock.dataset.state = state === 'disponibile' ? 'available' : state.includes('non disponibile') ? 'unavailable' : 'pending';
            const target = original();
            const priceText = price.querySelector('h3')?.textContent.trim() || '';
            const oldText = price.querySelector('.strike')?.textContent.trim() || '';
            current.textContent = priceText;
            current.hidden = !priceText;
            old.textContent = oldText;
            old.hidden = !oldText;
            const available = canBuy(target);
            button.disabled = !available;
            label.textContent = target ? (available ? 'Aggiungi al carrello' : 'Attendi…') :
                (state === 'non disponibile' ? 'Non disponibile' : 'Seleziona variante');
            note.textContent = state === 'unavailable' || state === 'non disponibile' ? '' : (priceText ? 'Quantità: ' + quantity.value : 'Scegli le opzioni');
            const viewportBottom = window.visualViewport ?
                window.visualViewport.offsetTop + window.visualViewport.height : window.innerHeight;
            // Solo prima di raggiungere il pulsante principale. Mai di nuovo dopo averlo superato.
            bar.hidden = !mobile.matches || action.getBoundingClientRect().top < viewportBottom;
        }
        function schedule() {
            if (frame === null) frame = requestAnimationFrame(update);
        }
        button.addEventListener('click', () => {
            const target = original();
            if (!canBuy(target)) return;
            // Usa ESATTAMENTE l'handler carrello già presente nella vista.
            target.click();
            schedule();
        });
        const observer = new MutationObserver(schedule);
        observer.observe(action, {childList:true, subtree:true, attributes:true, attributeFilter:['aria-disabled','data-id']});
        observer.observe(price, {childList:true, subtree:true, characterData:true});
        observer.observe(stock, {childList:true, subtree:true, characterData:true});
        observer.observe(quantity, {attributes:true, attributeFilter:['disabled','max','value']});
        document.addEventListener('click', schedule, true);
        quantity.addEventListener('input', schedule);
        window.addEventListener('scroll', schedule, {passive:true});
        window.addEventListener('resize', schedule, {passive:true});
        if(window.visualViewport) {
            window.visualViewport.addEventListener('resize', schedule, {passive:true});
            window.visualViewport.addEventListener('scroll', schedule, {passive:true});
        }
        if (typeof ResizeObserver !== 'undefined') {
            const resize = new ResizeObserver(schedule);
            resize.observe(document.querySelector('.f19-product-detail'));
            resize.observe(action);
        }
        update();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
    else init();
})();
