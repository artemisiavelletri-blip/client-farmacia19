<form id="nexiForm" method="POST" action="{{ $requestUrl }}">
    @foreach($params as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <noscript><button type="submit">Continua al pagamento</button></noscript>
</form>
<script>
    // Same hosted payment form as the ordinary checkout. Never repost it on history return.
    (() => {
        let sent=false;
        const backUrl=@json($backUrl);
        const key='f19-credit-nexi:'+@json($params['codTrans']);
        window.addEventListener('pageshow', event => {
            const navigation=performance.getEntriesByType('navigation')[0];
            let dispatched=false;
            try { dispatched=sessionStorage.getItem(key)==='1'; } catch (_) {}
            if(sent || dispatched || event.persisted || navigation?.type==='back_forward'){
                window.location.replace(backUrl);
                return;
            }
            sent=true;
            try { sessionStorage.setItem(key,'1'); } catch (_) {}
            document.getElementById('nexiForm').submit();
        });
    })();
</script>
