<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Farmacia19</title>
<style>body{margin:0;background:#f4f8f7;color:#083548;font:16px system-ui;display:grid;min-height:100vh;place-items:center}main{max-width:380px;padding:24px;text-align:center}button{background:#087e76;color:#fff;border:0;border-radius:10px;padding:12px 20px}</style>
</head>
<body><main><h1>Farmacia19</h1><p id="message">Apertura del servizio sicuro…</p>
<form id="bridge" action="{{ route('f19.mobile.bridge.consume',[],false) }}" method="POST">
@csrf
<input type="hidden" name="ticket" id="ticket">
</form><noscript>Per continuare abilita JavaScript e riapri il collegamento dall’app.</noscript>
</main><script>
(function(){const t=location.hash.slice(1);history.replaceState(null,'',location.pathname);
if(!/^[a-f0-9]{64}$/.test(t)){document.getElementById('message').textContent='Collegamento scaduto. Torna all’app e riprova.';return;}
document.getElementById('ticket').value=t;document.getElementById('bridge').submit();})();
</script></body></html>
