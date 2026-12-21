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

// Promotional slider: uses the original Laravel-rendered images and links.
// No scrollTo, focus(), scrollIntoView or document-height changes on slide changes.
(() => {
    'use strict';
    function init() {
        const root = document.getElementById('carouselExampleIndicators');
        if (!root || root.classList.contains('f19-hero-ready')) return;
        const slides = Array.from(root.querySelectorAll('.carousel-inner > .carousel-item'));
        const dots = Array.from(root.querySelectorAll('.carousel-indicators > button'));
        const indicatorBar = root.querySelector('.carousel-indicators');
        const prev = root.querySelector('.carousel-control-prev');
        const next = root.querySelector('.carousel-control-next');
        if (!slides.length || !indicatorBar || !prev || !next || dots.length !== slides.length) return;

        // Disable the Bootstrap data API ONLY for this particular carousel.
        root.removeAttribute('data-bs-ride');
        const old = window.bootstrap?.Carousel?.getInstance(root);
        if (old) { old.pause(); old.dispose(); }
        [...dots,prev,next].forEach(b => {
            ['data-bs-target','data-bs-slide','data-bs-slide-to'].forEach(a => b.removeAttribute(a));
        });
        root.classList.add('f19-hero-ready');
        root.setAttribute('role','region');
        root.setAttribute('aria-roledescription','carosello');
        root.setAttribute('aria-label','Promozioni Farmacia19');
        prev.setAttribute('aria-label','Promozione precedente');
        next.setAttribute('aria-label','Promozione successiva');
        let index = Math.max(0,slides.findIndex(s=>s.classList.contains('active')));
        let timer = null, interaction = 0, pointerOver = false, focusInside = false, inView = true;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        let userPaused = reduced.matches;
        const invalid = new Set();
        const interval = 6000;
        // Use the active indicator to pause/resume; no separate button.
        function syncIndicators() {
            root.classList.toggle('f19-hero-paused',userPaused);
            dots.forEach((dot,i)=>{
                const selected=i===index;
                const label='Promozione '+(i+1)+' di '+slides.length;
                const action=userPaused?'Avvia presentazione automatica':'Metti in pausa la presentazione';
                dot.setAttribute('aria-label',selected?label+' — '+action:label);
                dot.setAttribute('title',selected?action:label);
            });
        }
        function show(i) {
            index=i;
            slides.forEach((s,j)=>{
                const selected=i===j;
                s.classList.toggle('active',selected);
                s.classList.remove('carousel-item-next','carousel-item-prev','carousel-item-start','carousel-item-end');
                s.setAttribute('aria-hidden',String(!selected));
                s.inert=!selected;
                dots[j].classList.toggle('active',selected);
                dots[j].setAttribute('aria-current',selected?'true':'false');
            });
            syncIndicators();
        }
        function stop(){ if(timer!==null){ clearTimeout(timer); timer=null; } }
        function shouldRun(){
            return slides.length>1 && !userPaused && !pointerOver && !focusInside && inView && !document.hidden;
        }
        function available(from,step) {
            for(let n=1;n<slides.length;n++){
                const i=(from+n*step+slides.length*2)%slides.length;
                if(!invalid.has(i))return i;
            }
            return from;
        }
        function imageReady(i){
            const img=slides[i].querySelector('img');
            if(!img)return Promise.resolve(false);
            img.loading='eager';
            if(img.complete)return Promise.resolve(img.naturalWidth>0);
            return new Promise(resolve=>{
                let done=false;
                const finish=ok=>{
                    if(done)return;done=true;
                    clearTimeout(timeout);
                    img.removeEventListener('load',loaded);img.removeEventListener('error',failed);
                    resolve(ok);
                };
                const loaded=()=>finish(img.naturalWidth>0),failed=()=>finish(false);
                // Do not display a blank slide on a slow network. Retry on future rotations.
                const timeout=setTimeout(()=>finish(null),9000);
                img.addEventListener('load',loaded,{once:true});img.addEventListener('error',failed,{once:true});
                if(img.complete)finish(img.naturalWidth>0);
            });
        }
        function prefetch(){
            const i=available(index,1);
            if(i!==index){const img=slides[i].querySelector('img');if(img) img.loading='eager';}
        }
        function schedule(){
            stop();
            if(shouldRun() && available(index,1)!==index)timer=setTimeout(()=>change(available(index,1),true),interval);
        }
        async function change(i,automatic=false){
            stop();
            if(i===index){schedule();return;}
            const token=++interaction;
            const state=await imageReady(i);
            if(token!==interaction)return;
            if(state===false)invalid.add(i);
            if(state===true && (!automatic || shouldRun())){show(i);prefetch();}
            schedule();
        }
        prev.addEventListener('click',()=>change(available(index,-1)));
        next.addEventListener('click',()=>change(available(index,1)));
        dots.forEach((dot,i)=>dot.addEventListener('click',()=>{
            if(i===index){userPaused=!userPaused;syncIndicators();schedule();}
            else change(i);
        }));
        root.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){pointerOver=true;stop();}});
        root.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'){pointerOver=false;schedule();}});
        root.addEventListener('focusin',()=>{focusInside=true;stop();});
        root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget)){focusInside=false;schedule();}});
        root.addEventListener('keydown',e=>{
            if(e.key==='ArrowLeft'||e.key==='ArrowRight'){
                e.preventDefault();change(available(index,e.key==='ArrowLeft'?-1:1));
            }
        });
        let touch=null, suppressClickUntil=0;
        root.addEventListener('pointerdown',e=>{
            if(e.pointerType==='touch'&&!e.target.closest('button'))touch={x:e.clientX,y:e.clientY,id:e.pointerId};
        },{passive:true});
        root.addEventListener('pointercancel',()=>{touch=null;},{passive:true});
        root.addEventListener('pointerup',e=>{
            if(!touch||touch.id!==e.pointerId)return;
            const dx=e.clientX-touch.x, dy=e.clientY-touch.y;touch=null;
            if(Math.abs(dx)>44&&Math.abs(dx)>Math.abs(dy)*1.5){
                suppressClickUntil=Date.now()+400;
                change(available(index,dx<0?1:-1));
            }
        },{passive:true});
        root.addEventListener('click',e=>{
            if(Date.now()<suppressClickUntil&&e.target.closest('.carousel-item a')){
                e.preventDefault();e.stopPropagation();
            }
        },true);
        if(typeof IntersectionObserver==='function'){
            new IntersectionObserver(entries=>{
                inView=entries[0].isIntersecting&&entries[0].intersectionRatio>=.2;
                schedule();
            },{threshold:[0,.2]}).observe(root);
        }
        document.addEventListener('visibilitychange',schedule);
        if(reduced.addEventListener)reduced.addEventListener('change',()=>{userPaused=reduced.matches;syncIndicators();schedule();});
        if(slides.length===1)root.classList.add('f19-hero-single');
        show(index);syncIndicators();prefetch();schedule();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();
