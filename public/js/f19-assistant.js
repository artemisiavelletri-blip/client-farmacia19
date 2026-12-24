(() => {
    'use strict';
    const root=document.getElementById('f19-ai');
    if(!root)return;
    const $=id=>document.getElementById('f19-ai-'+id);
    const launch=$('launch'),panel=$('panel'),chat=$('chat'),input=$('input'),send=$('send'),reset=$('reset');
    let welcome='',busy=false,resetNext=true,version=0,controller=null;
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
            if(kind==='link'&&!['/modalita-costi-spedizione','/pagamenti-accettati','/returns-policy','/shop-search/offerts','/contact','/track','/privacy-policy'].includes(u.pathname))return null;
            return u.href;
        }catch{return null;}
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
                const price=el('div','f19-ai-price',euro.format(Number(p.price)));
                if(p.old_price!=null)price.append(el('del','',euro.format(Number(p.old_price))));
                content.append(price);
                const link=el('a','f19-ai-link','Vai al prodotto');link.href=url;content.append(link);
                article.append(image,content);list.append(article);
            }
            chat.append(list);
        }
        if(Array.isArray(data.links)){
            const links=el('div','f19-ai-links');
            for(const item of data.links){const url=safeUrl(item.url,'link');if(!url)continue;const a=el('a','f19-ai-link',item.label);a.href=url;links.append(a);}
            if(links.childElementCount)chat.append(links);
        }
        bottom();
    }
    function initial(){
        chat.replaceChildren();resetNext=true;
        bubble(welcome||'Ciao! Come posso aiutarti?');
        const chips=el('div','f19-ai-chips');
        for(const label of ['Creme viso sotto 30 €','Spedizioni','Pagamenti','Traccia ordine']){
            const b=el('button','f19-ai-chip',label);b.type='button';b.addEventListener('click',()=>submit(label));chips.append(b);
        }
        chat.append(chips);bottom();
    }
    function open(){panel.hidden=false;launch.hidden=true;launch.setAttribute('aria-expanded','true');if(!chat.childElementCount)initial();bottom();$('close').focus();}
    function close(){panel.hidden=true;launch.hidden=false;launch.setAttribute('aria-expanded','false');launch.focus();}
    launch.addEventListener('click',open);
    $('close').addEventListener('click',close);
    panel.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();close();}});
    function setBusy(value){busy=value;send.disabled=value;input.disabled=value;reset.disabled=value;}
    reset.addEventListener('click',()=>{if(busy)return;version++;controller?.abort();initial();input.value='';input.focus();});
    async function submit(raw){
        const message=String(raw||'').trim();if(!message||busy)return;
        if(message.length>350)return;
        bubble(message,true);input.value='';setBusy(true);
        const typing=el('div','f19-ai-typing','Sto cercando…');chat.append(typing);bottom();
        const myVersion=++version;
        controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),24000);
        const token=document.querySelector('meta[name="csrf-token"]')?.content||root.dataset.csrf;
        try{
            const r=await fetch(root.dataset.message,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,
                headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},
                body:JSON.stringify({message,reset:resetNext})});
            let data;try{data=await r.json();}catch{data={};}
            if(myVersion!==version)return;
            typing.remove();
            if(r.status===419){bubble('La sessione è scaduta. Aggiorna la pagina per continuare.');return;}
            if(r.status===429){bubble('Hai inviato molte richieste. Attendi un minuto e riprova.');return;}
            if(r.ok)resetNext=false;
            render(data);
        }catch{
            if(myVersion===version){typing.remove();bubble('Non riesco a completare la ricerca in questo momento. Riprova tra poco.');}
        }finally{
            clearTimeout(timeout);if(myVersion===version){setBusy(false);if(!panel.hidden&&matchMedia('(pointer:fine)').matches)input.focus();}
        }
    }
    send.addEventListener('click',()=>submit(input.value));
    input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();submit(input.value);}});
    fetch(root.dataset.status,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}})
        .then(r=>r.ok?r.json():null).then(data=>{if(data?.enabled){welcome=data.welcome;root.hidden=false;}}).catch(()=>{});
})();
