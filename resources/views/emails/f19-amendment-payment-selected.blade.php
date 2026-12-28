<!doctype html><html lang="it"><body style="font-family:Arial,sans-serif;color:#08364b">
<h2>Pagamento ordine #{{ $order->order_number }}</h2>
<p>Il nuovo totale dell'ordine è {{ \App\Services\F19OrderBalance::money((int)$balance->total_cents) }}.</p>
@if($balance->selected_payment_method==='cash_on_delivery')
<p>Contrassegno confermato. Importo effettivo da versare al corriere: <strong>{{ \App\Services\F19OrderBalance::money((int)$balance->due_cents) }}</strong>.</p>
@elseif($balance->selected_payment_method==='bank_transfer')
@include('partials.f19-bank-transfer-instructions',['bankAmount'=>$balance->due_cents/100,'bankOrderNumber'=>$order->order_number])
<p>La spedizione avverrà dopo la conferma dell'incasso.</p>
@endif
<p><a href="https://farmacia19.it/order-detail/{{ rawurlencode($order->order_number) }}" style="background:#008d83;color:white;padding:12px 20px;border-radius:8px;text-decoration:none">Visualizza ordine</a></p>
<p>Grazie, Farmacia19</p></body></html>
