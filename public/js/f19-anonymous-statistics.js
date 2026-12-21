(() => {
    'use strict';
    const cfg=document.getElementById('f19-statistics-config');
    let personalStatus;
    function personal(event,data) {
        if (cfg?.dataset.personal!=='1' || !['view','search'].includes(event)) return;
        const dim=event==='view'?String(data.id):data.term;
        if (!dim||dim==='other') return;
        // Status request does not contain browsing data. Server rechecks consent on every write.
        personalStatus ||= Promise.resolve(window.f19PersonalClaim).then(()=>fetch('/statistics-personal/status',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},referrerPolicy:'no-referrer'})).then(r=>r.ok?r.json():null).catch(()=>null);
        personalStatus.then(p=>{
            if (!p?.enabled || !(event==='view'?p.products:p.terms)?.includes(dim)) return;
            const csrf=document.querySelector('meta[name="csrf-token"]')?.content || cfg.dataset.csrf;
            if (!csrf) return;
            fetch('/statistics-personal/event',{method:'POST',credentials:'same-origin',referrerPolicy:'no-referrer',keepalive:true,
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,Accept:'application/json'},
                body:JSON.stringify({event,dimension:dim,generation:p.generation})}).catch(()=>{});
        });
    }
    function send(event,data) {
        // No cookie preference, login, account identifier or device identifier is read/sent.
        fetch('/api/v1/anonymous-statistics',{
            method:'POST',credentials:'omit',referrerPolicy:'no-referrer',keepalive:true,headers:{'Content-Type':'application/json'},
            body:JSON.stringify({event,channel:'web',...data})
        }).catch(()=>{});
        personal(event,data);
    }
    function start() {
        const node=document.querySelector('[data-f19-stat-event]');
        if (node) {
            // Web product and search counts are already queued by Laravel after response.
            if (node.dataset.f19StatEvent==='view') personal('view',{id:Number(node.dataset.id)});
            if (node.dataset.f19StatEvent==='search') personal('search',{term:node.dataset.term});

        }
        if (window.jQuery) window.jQuery(document).on('ajaxSuccess.f19Stats',(e,xhr,settings)=>{
            try {
                const url=new URL(settings.url,location.origin);
                if (url.origin!==location.origin || url.pathname.replace(/\/$/,'')!=='/cart/add' || xhr.status!==200 || typeof xhr.responseJSON?.cart_count==='undefined' || xhr.responseJSON?.success===false) return;
                const params=new URLSearchParams(typeof settings.data==='string'?settings.data:'');
                const id=Number(params.get('product_id'));
                if (Number.isSafeInteger(id)&&id>0) send('cart',{id});
            } catch (_) {}
        });
    }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
