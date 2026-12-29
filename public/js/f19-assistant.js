(() => {
    'use strict';
    const root=document.getElementById('f19-ai');
    if(!root)return;
    const $=id=>document.getElementById('f19-ai-'+id);
    const launch=$('launch'),panel=$('panel'),chat=$('chat'),input=$('input'),send=$('send'),reset=$('reset');
    const notice=$('notice'),compose=$('compose'),start=$('start'),end=$('end'),noticeError=$('notice-error');
    let welcome='',busy=false,resetNext=true,version=0,controller=null,noticeAccepted=false,noticeBusy=false;
    const STORAGE_KEY='f19_assistant_tab_v1', MAX_TURNS=20, HISTORY_AGE=2*60*60*1000;
    let conversationId=null, turns=[], activePage=true;
    const validId=id=>typeof id==='string'&&/^[a-f0-9]{32}$/.test(id);
    function clearState(){try{sessionStorage.removeItem(STORAGE_KEY);}catch{}}
    function compactData(data){
        const str=(v,max)=>typeof v==='string'?v.slice(0,max):'';
        return {
            text:str(data?.text,1800),
            products:(Array.isArray(data?.products)?data.products:[]).slice(0,6).filter(p=>p&&safeUrl(p.url,'product')&&(p.price==null||Number.isFinite(Number(p.price)))).map(p=>({
                name:str(p.name,350),brand:str(p.brand,160),price:p.price==null?null:Number(p.price),
                available:typeof p.available==='boolean'?p.available:null,
                old_price:p.old_price!=null&&Number.isFinite(Number(p.old_price))?Number(p.old_price):null,
                url:str(p.url,1000),image:str(p.image,1000)
            })),
            links:(Array.isArray(data?.links)?data.links:[]).slice(0,5).filter(i=>i&&safeUrl(i.url,'link')).map(i=>({label:str(i.label,160),url:str(i.url,1000)}))
        };
    }
    function saveState(){
        if(!activePage||!noticeAccepted||!validId(conversationId))return;
        try{sessionStorage.setItem(STORAGE_KEY,JSON.stringify({id:conversationId,at:Date.now(),open:!panel.hidden,resetNext,turns:turns.slice(-MAX_TURNS)}));}catch{}
    }
    function loadState(){
        try{
            const raw=sessionStorage.getItem(STORAGE_KEY);
            if(!raw)return null;
            const data=JSON.parse(raw);
            if(data?.id!==conversationId||!Number.isFinite(data.at)||Date.now()-data.at>HISTORY_AGE||data.at>Date.now()+60000||!Array.isArray(data.turns)){clearState();return null;}
            return {open:data.open===true,resetNext:data.resetNext!==false,turns:data.turns.slice(-MAX_TURNS).filter(t=>t&&typeof t.message==='string'&&t.message.length<=350&&t.data&&typeof t.data.text==='string').map(t=>({message:t.message,data:compactData(t.data)}))};
        }catch{clearState();return null;}
    }
    function restoreHistory(){
        const saved=loadState();
        turns=saved?.turns||[];
        initial();
        for(const t of turns){bubble(t.message,true);render(t.data);}
        resetNext=saved?.resetNext??true;
        if(saved?.open)open(false);else close(false);
    }
    function syncFloatingButtons(){
        document.body.classList.toggle('f19-ai-available',!root.hidden);
        document.body.classList.toggle('f19-ai-panel-open',!root.hidden&&!panel.hidden);
    }
    const token=()=>document.querySelector('meta[name="csrf-token"]')?.content||root.dataset.csrf;
    function noticeErrorText(text){noticeError.textContent=text;noticeError.hidden=!text;}
    function setNoticeBusy(value){noticeBusy=value;start.disabled=value;end.disabled=value||busy;}
    function displayNotice(){
        noticeAccepted=false;conversationId=null;turns=[];clearState();
        notice.hidden=false;chat.hidden=true;compose.hidden=true;
        chat.replaceChildren();resetNext=true;input.value='';
        reset.disabled=true;noticeErrorText('');setNoticeBusy(false);
    }
    function displayChat(){
        noticeAccepted=true;
        notice.hidden=true;chat.hidden=false;compose.hidden=false;
        reset.disabled=busy;end.disabled=busy;
        if(!chat.childElementCount)initial();
        bottom();
    }
    async function noticeRequest(url,data){
        const c=new AbortController();const timeout=setTimeout(()=>c.abort(),12000);
        try{
            const r=await fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',signal:c.signal,
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token()},
                body:JSON.stringify(data)});
            let result={};try{result=await r.json();}catch{}
            if(!r.ok)throw new Error(r.status===419?'La sessione è scaduta. Ricarica la pagina.':'Operazione non riuscita. Riprova.');
            return result;
        }finally{clearTimeout(timeout);}
    }
    start.addEventListener('click',async()=>{
        if(noticeBusy||noticeAccepted)return;
        setNoticeBusy(true);noticeErrorText('');
        try{
            const data=await noticeRequest(root.dataset.begin,{notice:true});
            if(data.noticeAccepted!==true)throw new Error('Impossibile iniziare. Riprova.');
            conversationId=validId(data.conversationId)?data.conversationId:null;turns=[];clearState();
            displayChat();saveState();
            if(!panel.hidden&&matchMedia('(pointer:fine)').matches)input.focus();
        }catch(e){noticeErrorText(e.message||'Operazione non riuscita. Riprova.');}
        finally{setNoticeBusy(false);}
    });
    end.addEventListener('click',async()=>{
        if(busy||noticeBusy)return;
        setNoticeBusy(true);reset.disabled=true;input.disabled=true;send.disabled=true;
        try{
            const data=await noticeRequest(root.dataset.end,{});
            if(data.noticeAccepted!==false)throw new Error('Impossibile terminare. Riprova.');
            displayNotice();close();
        }catch(e){bubble(e.message||'Impossibile terminare. Riprova.');}
        finally{setNoticeBusy(false);setBusy(false);}
    });
    const euro=new Intl.NumberFormat('it-IT',{style:'currency',currency:'EUR'});
    const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
    const bottom=()=>{chat.scrollTop=chat.scrollHeight;};
    function bubble(text,user=false){const e=el('div','f19-ai-bubble'+(user?' user':''),text);chat.append(e);bottom();return e;}
    function safeUrl(value,kind){
        try {
            const u=new URL(value,location.origin);
            if(u.origin!=='https://farmacia19.it'&&u.origin!==location.origin)return null;
            if(!['https:','http:'].includes(u.protocol))return null;
            if(kind==='image'&&!u.pathname.startsWith('/storage-admin/'))return null;
            if(kind==='product'&&!/^\/shop-single\/[0-9]+$/.test(u.pathname))return null;
            // Redirect older locally saved tracking links to the order list too.
            if(kind==='link'&&u.pathname==='/track'){u.pathname='/order-list';u.search='';u.hash='';}
            if(kind==='link'&&!['/modalita-costi-spedizione','/pagamenti-accettati','/returns-policy','/shop-search/offerts','/contact','/order-list','/privacy-policy'].includes(u.pathname))return null;
            return u.href;
        }catch{return null;}
    }
    function followLink(e){
        // Keep the conversation, but don't cover the destination on smaller screens.
        if(!e.defaultPrevented&&!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&!e.altKey&&matchMedia('(max-width: 600px)').matches)close(false);
    }
    function render(data){
        bubble(typeof data.text==='string'?data.text:'Non riesco a rispondere in questo momento.');
        if(Array.isArray(data.products)&&data.products.length){
            const list=el('div','f19-ai-products');
            for(const p of data.products.slice(0,6)){
                const url=safeUrl(p.url,'product');if(!url)continue;
                const article=el('article','f19-ai-product');
                const image=el('img');image.alt='';image.loading='lazy';
                const src=safeUrl(p.image,'image');
                if(src){image.src=src;image.addEventListener('error',()=>{image.removeAttribute('src');},{once:true});}
                const content=el('div','f19-ai-product-text');if(p.brand)content.append(el('small','',p.brand));
                content.append(el('strong','',p.name));
                // Historical responses may not have a stock flag. Do not invent it.
                if(typeof p.available==='boolean'){
                    const status=el('div','f19-ai-stock '+(p.available?'is-available':'is-unavailable'),p.available?'Disponibile':'Non disponibile');
                    status.title='Disponibilità al momento della ricerca';
                    content.append(status);
                }
                if(p.price!=null&&Number.isFinite(Number(p.price))&&Number(p.price)>0){
                    const price=el('div','f19-ai-price',euro.format(Number(p.price)));
                    if(p.old_price!=null&&Number.isFinite(Number(p.old_price)))price.append(el('del','',euro.format(Number(p.old_price))));
                    content.append(price);
                }
                const link=el('a','f19-ai-link','Vai al prodotto');link.href=url;link.addEventListener('click',followLink);content.append(link);
                article.append(image,content);list.append(article);
            }
            chat.append(list);
        }
        if(Array.isArray(data.links)){
            const links=el('div','f19-ai-links');
            for(const item of data.links){const url=safeUrl(item.url,'link');if(!url)continue;const a=el('a','f19-ai-link',item.label);a.href=url;a.addEventListener('click',followLink);links.append(a);}
            if(links.childElementCount)chat.append(links);
        }
        bottom();
    }
    function initial(){
        chat.replaceChildren();resetNext=true;
        bubble(welcome||'Ciao! Come posso aiutarti?');
        const chips=el('div','f19-ai-chips');
        for(const label of ['Creme viso sotto 30 €','Spedizioni','Pagamenti','Traccia il mio ordine']){
            const b=el('button','f19-ai-chip',label);b.type='button';b.addEventListener('click',()=>submit(label));chips.append(b);
        }
        chat.append(chips);bottom();
    }
    function open(focus=true){panel.hidden=false;launch.hidden=true;launch.setAttribute('aria-expanded','true');if(noticeAccepted)displayChat();else if(!noticeBusy)displayNotice();if(focus)$('close').focus();syncFloatingButtons();saveState();}
    function close(focus=true){panel.hidden=true;launch.hidden=false;launch.setAttribute('aria-expanded','false');if(focus)launch.focus();syncFloatingButtons();saveState();}
    launch.addEventListener('click',()=>open());
    $('close').addEventListener('click',()=>close());
    panel.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();close();}});
    function setBusy(value){busy=value;send.disabled=value||noticeBusy;input.disabled=value||noticeBusy;reset.disabled=value||noticeBusy||!noticeAccepted;end.disabled=value||noticeBusy;}
    reset.addEventListener('click',()=>{if(busy||noticeBusy||!noticeAccepted)return;version++;controller?.abort();turns=[];initial();saveState();input.value='';input.focus();});
    async function submit(raw){
        const message=String(raw||'').trim();if(!message||busy||noticeBusy||!noticeAccepted)return;
        if(message.length>350)return;
        bubble(message,true);input.value='';setBusy(true);
        const typing=el('div','f19-ai-typing','Sto cercando…');chat.append(typing);bottom();
        const myVersion=++version;
        controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),24000);
        try{
            const r=await fetch(root.dataset.message,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,
                headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token()},
                body:JSON.stringify({message,reset:resetNext})});
            let data;try{data=await r.json();}catch{data={};}
            if(myVersion!==version)return;
            typing.remove();
            if(r.status===428&&data.noticeRequired===true){displayNotice();return;}
            if(r.status===403||r.status===401){displayNotice();root.hidden=true;syncFloatingButtons();return;}
            if(r.status===419){displayNotice();noticeErrorText('La sessione è scaduta. Aggiorna la pagina per continuare.');return;}
            if(r.status===429){bubble('Hai inviato molte richieste. Attendi un minuto e riprova.');return;}
            if(r.ok){
                resetNext=false;
                if(data.remember===true&&typeof data.text==='string'){
                    turns.push({message,data:compactData(data)});
                    turns=turns.slice(-MAX_TURNS);
                }
                saveState();
            }
            render(data);
        }catch{
            if(myVersion===version){typing.remove();bubble('Non riesco a completare la ricerca in questo momento. Riprova tra poco.');}
        }finally{
            clearTimeout(timeout);if(myVersion===version){setBusy(false);if(noticeAccepted&&!panel.hidden&&matchMedia('(pointer:fine)').matches)input.focus();}
        }
    }
    send.addEventListener('click',()=>submit(input.value));
    input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();submit(input.value);}});
    async function checkStatus(){
        try{
            const r=await fetch(root.dataset.status,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
            if(r.status===401||r.status===403){displayNotice();root.hidden=true;syncFloatingButtons();return;}
            if(!r.ok)return; // A transient connection failure must not erase history.
            const data=await r.json();
            if(!data?.enabled){displayNotice();root.hidden=true;syncFloatingButtons();return;}
            welcome=data.welcome;noticeAccepted=data.noticeAccepted===true;root.hidden=false;syncFloatingButtons();
            if(noticeAccepted){
                conversationId=validId(data.conversationId)?data.conversationId:null;
                if(conversationId)restoreHistory();else clearState();
            }else{displayNotice();close(false);}
        }catch{}
    }
    window.addEventListener('pagehide',()=>{activePage=false;});
    window.addEventListener('pageshow',e=>{
        if(e.persisted){root.hidden=true;syncFloatingButtons();activePage=true;version++;controller?.abort();setBusy(false);checkStatus();}
    });
    checkStatus();
})();
