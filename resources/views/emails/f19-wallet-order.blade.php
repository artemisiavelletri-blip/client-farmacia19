<!doctype html><html lang="it"><body style="font-family:Arial,sans-serif;color:#08364b"><h2>Ordine #{{ $order->order_number }}</h2>
<p>Grazie per il tuo ordine. Credito utilizzato: {{ \App\Services\F19OrderBalance::money((int)$balance->wallet_used_cents) }}.</p>
@if($balance->status==='due')<p>Completa il pagamento di {{ \App\Services\F19OrderBalance::money((int)$balance->due_cents) }} tramite PayPal accedendo al tuo account.</p>@else<p>Ordine interamente saldato.</p>@endif
<p><a href="https://farmacia19.it/order-detail/{{ rawurlencode($order->order_number) }}" style="background:#087e76;color:#fff;padding:12px;border-radius:8px;text-decoration:none">Visualizza ordine</a></p></body></html>
