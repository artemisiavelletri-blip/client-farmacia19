/* Pannelli header Farmacia19. Nessuna chiamata AJAX aggiuntiva:
   il mini-carrello viene aggiornato dal #cart-wrapper già usato dal sito. */
(() => {
    'use strict';
    const mq=window.matchMedia('(max-width: 991px)');
    const hoverMq=window.matchMedia('(hover: hover) and (pointer: fine)');
    const backdrop=document.getElementById('f19-header-backdrop');
    const cartRoot=document.getElementById('cart-wrapper');
    if (!backdrop || !cartRoot) return;
    let active=null, trigger=null, pinned=false, timer=null, lastMobile=mq.matches;
    const panelFor=key=>document.getElementById('f19-panel-'+key);
    const triggers=()=>Array.from(document.querySelectorAll('[data-f19-panel]'));
    const visible=element=>element && element.getClientRects().length>0;
    const cancelTimer=()=>{clearTimeout(timer);timer=null;};
    function updateBadges() {
        const panel=panelFor('cart');
        if(!panel) return;
        const count=Number(panel.dataset.count)||0;
        document.querySelectorAll('[data-f19-cart-badge]').forEach(b=>{b.textContent=String(count);b.hidden=count<1;});
        document.querySelectorAll('[data-f19-cart-price]').forEach(p=>{p.textContent=panel.dataset.price || '€0,00';});
    }
    function layout() {
        if(!active) return;
        const panel=panelFor(active);
        if(!panel) return;
        panel.hidden=false;
        if(mq.matches) {
            panel.style.removeProperty('left');panel.style.removeProperty('top');panel.style.removeProperty('max-height');
            panel.setAttribute('role','dialog');panel.setAttribute('aria-modal','true');
            backdrop.hidden=false;document.body.classList.add('f19-panel-lock');
        } else {
            panel.removeAttribute('role');panel.removeAttribute('aria-modal');
            backdrop.hidden=true;document.body.classList.remove('f19-panel-lock');
            if(!visible(trigger)) {close(false);return;}
            const rect=trigger.getBoundingClientRect();
            const top=Math.max(8,rect.bottom+8);
            if(top>=window.innerHeight-35){close(false);return;}
            const width=panel.getBoundingClientRect().width;
            const left=Math.max(12,Math.min(active==='categories'?rect.left:rect.right-width,window.innerWidth-width-12));
            panel.style.left=left+'px';panel.style.top=top+'px';
            panel.style.maxHeight=Math.max(0,window.innerHeight-top-12)+'px';
        }
    }
    function close(restoreFocus=true) {
        cancelTimer();
        const previous=trigger, panel=active&&panelFor(active);
        if(panel){panel.hidden=true;panel.removeAttribute('role');panel.removeAttribute('aria-modal');}
        triggers().forEach(t=>t.setAttribute('aria-expanded','false'));
        backdrop.hidden=true;document.body.classList.remove('f19-panel-lock');
        active=null;trigger=null;pinned=false;
        if(restoreFocus&&visible(previous)) previous.focus({preventScroll:true});
    }
    const loader=document.querySelector('body > .preloader');
    const loading=()=>loader && !loader.hidden && getComputedStyle(loader).display!=='none' && getComputedStyle(loader).visibility!=='hidden';
    if(loader){
        new MutationObserver(()=>{
            if(loading()) close(false);
        }).observe(loader,{attributes:true,attributeFilter:['style','class','hidden']});
    }
    function open(key, anchor, click, keyboard=false) {
        if(loading()) return;
        const panel=panelFor(key);
        if(!panel)return;
        cancelTimer();
        const changed=active!==key;
        if(changed)close(false);
        active=key;trigger=anchor;pinned=Boolean(click && (mq.matches || !hoverMq.matches || keyboard));
        triggers().forEach(t=>t.setAttribute('aria-expanded',String(t===anchor)));
        if(key==='categories' && changed){
            const input=document.getElementById('f19-category-filter');
            if(input){input.value='';filterCategories('');}
        }
        layout();
        if(active && pinned) panel.focus({preventScroll:true});
    }
    function scheduleClose() {
        if(!active||pinned||mq.matches)return;
        cancelTimer();
        timer=setTimeout(()=>close(false),220);
    }
    function filterCategories(query) {
        const normalize=value=>value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
        const term=normalize(query);
        let count=0;
        document.querySelectorAll('#f19-category-grid li').forEach(li=>{
            const match=normalize(li.textContent).includes(term);li.hidden=!match;if(match)count++;
        });
        const empty=document.querySelector('.f19-category-empty');if(empty)empty.hidden=count>0;
    }
    document.addEventListener('input',e=>{if(e.target.id==='f19-category-filter')filterCategories(e.target.value);});
    document.addEventListener('click',e=>{
        const anchor=e.target.closest('[data-f19-panel]');
        if(anchor && panelFor(anchor.dataset.f19Panel)){
            e.preventDefault();
            const key=anchor.dataset.f19Panel;
            const offcanvas=anchor.closest('.offcanvas.show');
            if(offcanvas && window.bootstrap){
                const fallback=document.querySelector('[data-bs-target="#offcanvasNavbar"]');
                offcanvas.addEventListener('hidden.bs.offcanvas',()=>open(key,fallback||anchor,true),{once:true});
                window.bootstrap.Offcanvas.getOrCreateInstance(offcanvas).hide();
                return;
            }
            // Mouse desktop: al passaggio si apre, lasciando il menu si chiude.
            // Click/tastiera rimangono disponibili per touch e accessibilità.
            const keyboard=e.detail===0;
            if(!mq.matches && hoverMq.matches && !keyboard){
                if(active!==key)open(key,anchor,false);
                return;
            }
            if(active===key&&pinned)close(true);
            else open(key,anchor,true,keyboard);
            return;
        }
        if(e.target.closest('[data-f19-close]')||e.target===backdrop){close(true);return;}
        if(active&&!e.target.closest('.f19-header-panel'))close(false);
    });
    document.addEventListener('pointerover',e=>{
        if(mq.matches||!hoverMq.matches||e.pointerType!=='mouse')return;
        const anchor=e.target.closest('[data-f19-panel]');
        if(anchor && panelFor(anchor.dataset.f19Panel)){
            if(!anchor.contains(e.relatedTarget)){
                cancelTimer();if(active!==anchor.dataset.f19Panel)open(anchor.dataset.f19Panel,anchor,false);
            }
        } else if(e.target.closest('.f19-header-panel'))cancelTimer();
    });
    document.addEventListener('pointerout',e=>{
        if(mq.matches||!hoverMq.matches||e.pointerType!=='mouse')return;
        if(active && ((trigger&&trigger.contains(e.target))||panelFor(active)?.contains(e.target))){
            if(trigger?.contains(e.relatedTarget)||panelFor(active)?.contains(e.relatedTarget))return;
            scheduleClose();
        }
    });
    document.addEventListener('keydown',e=>{
        if(!active)return;
        if(e.key==='Escape'){e.preventDefault();close(true);return;}
        if(e.key==='Tab'&&mq.matches){
            const panel=panelFor(active);
            const items=[...panel.querySelectorAll('a[href],button:not([disabled]),input:not([disabled])')].filter(el=>visible(el)&&el.tabIndex>=0);
            if(!items.length){e.preventDefault();return;}
            const first=items[0],last=items[items.length-1];
            if(e.shiftKey&&(document.activeElement===first||document.activeElement===panel)){e.preventDefault();last.focus();}
            else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}
        }
    });
    window.addEventListener('resize',()=>{
        if(lastMobile!==mq.matches){lastMobile=mq.matches;close(false);}else layout();
    },{passive:true});
    // Scroll interno non genera uno scroll sulla finestra: elenco sempre raggiungibile.
    window.addEventListener('scroll',()=>{if(active&&!mq.matches)close(false);},{passive:true});
    // Ricaricare il markup non deve chiudere il pannello aperto né lasciare badge obsoleti.
    new MutationObserver(()=>{
        updateBadges();
        if(active==='cart'){
            const panel=panelFor('cart');
            if(panel){layout();if(mq.matches&& !panel.contains(document.activeElement))panel.focus({preventScroll:true});}
            else close(false);
        }
    }).observe(cartRoot,{childList:true});
    updateBadges();
})();
