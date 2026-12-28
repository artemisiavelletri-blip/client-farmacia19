<!doctype html><html lang="it"><body style="font-family:Arial,sans-serif;color:#08364b"><h2>Ordine #{{ $order->order_number }}</h2>
<p>Grazie per il tuo ordine. Credito utilizzato: {{ \App\Services\F19OrderBalance::money((int)$balance->wallet_used_cents) }}.</p>
@if($balance->status==='due')
<p>Importo residuo: {{ \App\Services\F19OrderBalance::money((int)$balance->due_cents) }}. Metodo: {{ \App\Services\F19OrderBalance::checkoutMethodLabel($balance) }}. Accedi al tuo account per verificare lo stato o completare il pagamento.</p>
@elseif($balance->status==='external_due')
@if($balance->selected_payment_method==='cash_on_delivery')
<p>Importo effettivo da versare al corriere: <strong>{{ \App\Services\F19OrderBalance::money((int)$balance->due_cents) }}</strong>.</p>
@elseif($balance->selected_payment_method==='bank_transfer')
@include('partials.f19-bank-transfer-instructions',['bankAmount'=>$balance->due_cents/100,'bankOrderNumber'=>$order->order_number])
<p>La spedizione avverrà dopo la conferma dell'incasso.</p>
@endif
@elseif($balance->status==='settled')<p>Ordine interamente saldato.</p>@endif
<p><a href="https://farmacia19.it/order-detail/{{ rawurlencode($order->order_number) }}" style="background:#087e76;color:#fff;padding:12px;border-radius:8px;text-decoration:none">Visualizza ordine</a></p></body></html>
