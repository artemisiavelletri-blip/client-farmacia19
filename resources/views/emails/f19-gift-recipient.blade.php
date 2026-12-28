<!doctype html><html lang="it"><body style="font-family:Arial,sans-serif;background:#f3f7f7;padding:20px;color:#07364b">
<div style="max-width:560px;margin:auto;background:#fff;border-radius:16px;padding:26px"><div style="background:#07364b;color:white;padding:28px;border-radius:12px"><strong>FARMACIA19</strong><h2 style="color:white">Regala il benessere.</h2><h1 style="color:white">{{ \App\Services\F19GiftCards::money($gift->amount_cents) }}</h1></div>
<h2>Ciao {{ $gift->recipient_name }}, hai ricevuto una Gift Card!</h2><p>Da {{ $gift->sender_name }} {{ $gift->sender_surname }}.</p>
@if($gift->message)<blockquote style="white-space:pre-wrap;background:#e6f5f2;padding:16px;border-radius:10px">{{ $gift->message }}</blockquote>@endif
<p>Accedi o registrati su Farmacia19 e inserisci il codice nella sezione Riscatta Gift Card.</p>
<div style="font-family:monospace;font-size:16px;font-weight:bold;overflow-wrap:anywhere;padding:16px;border:1px dashed #008f85">{{ $code }}</div>
@if($gift->expires_at)<p>Codice valido fino al {{ \Illuminate\Support\Carbon::parse($gift->expires_at)->timezone('Europe/Rome')->format('d/m/Y H:i') }}.</p>@endif
<p>Custodisci il codice: è utilizzabile una sola volta.</p><p><a href="{{ url('/settings/gift-cards') }}" style="display:inline-block;background:#008f85;color:white;padding:13px 22px;text-decoration:none;border-radius:8px">Riscatta Gift Card</a></p><p>Farmacia19 · info@farmacia19.it</p></div></body></html>
