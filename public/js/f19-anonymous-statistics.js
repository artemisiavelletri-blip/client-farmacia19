(() => {
    'use strict';
    function allowed() {
        try {
            const cfg=document.getElementById('f19-cookie-config');
            const p=JSON.parse(localStorage.getItem('f19_cookie_preferences_v1')||'null');
            return cfg?.dataset.analytics==='1' && p?.version===cfg.dataset.version && p.analytics===true && !!p.receipt && Number.isFinite(p.expires) && p.expires>Date.now();
        } catch (_) { return false; }
    }
    function send(event, data) {
        if (!allowed()) return;
        fetch('/api/v1/anonymous-statistics', {
            method:'POST', credentials:'omit', referrerPolicy:'no-referrer', keepalive:true,
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({event,channel:'web',consent:true,...data})
        }).catch(()=>{});
    }
    function start() {
        const node=document.querySelector('[data-f19-stat-event]');
        if (node) {
            if (node.dataset.f19StatEvent==='view') send('view',{id:Number(node.dataset.id)});
            if (node.dataset.f19StatEvent==='search') {
                const nav=performance.getEntriesByType?.('navigation')?.[0];
                const ms=nav&&nav.requestStart>0?Math.round(nav.responseStart-nav.requestStart):null;
                send('search',{term:node.dataset.term,zero:node.dataset.zero==='1',ms});
            }
        }
        if (window.jQuery) window.jQuery(document).on('ajaxSuccess.f19Stats',(e,xhr,settings)=>{
            try {
                const url=new URL(settings.url,location.origin);
                if (url.origin!==location.origin || url.pathname.replace(/\/$/,'')!=='/cart/add' || xhr.status!==200 || typeof xhr.responseJSON?.cart_count==='undefined') return;
                const params=new URLSearchParams(typeof settings.data==='string'?settings.data:'');
                const id=Number(params.get('product_id'));
                if (Number.isSafeInteger(id)&&id>0) send('cart',{id});
            } catch (_) {}
        });
    }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
