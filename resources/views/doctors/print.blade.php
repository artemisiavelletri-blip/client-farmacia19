<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Farmacia19 – Venduto {{ $doctor->surname }} {{ $doctor->name }} – {{ $periodLabel }}</title>
<style>
@page { size: A4 portrait; margin: 11mm 10mm; }
* { box-sizing: border-box; }
body { margin: 0; color: #141414; background: #f2f4f6; font: 10pt/1.3 Arial, Helvetica, sans-serif; }
.report { max-width: 210mm; margin: 20px auto; padding: 11mm 10mm; background: white; }
.toolbar { max-width: 210mm; margin: 20px auto 0; padding: 0 10px; text-align: right; }
button { padding: 10px 18px; border: 0; border-radius: 6px; color: white; background: #155e45; font: inherit; cursor: pointer; }
h1 { margin: 0 0 3mm; font-size: 15pt; line-height: 1.15; }
.meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1mm 5mm; margin: 0 0 3mm; }
.meta span { white-space: normal; }
.summary { display: grid; grid-template-columns: repeat(4,1fr); gap: 2mm; margin: 0 0 4mm; border-top: 1px solid #333; border-bottom: 1px solid #333; padding: 2mm 0; }
.summary span { display: block; font-size: 8pt; color: #444; }
.summary strong { font-size: 11pt; white-space: nowrap; }
table { border-collapse: collapse; width: 100%; table-layout: fixed; font-size: 8.5pt; line-height: 1.2; }
thead { display: table-header-group; }
th,td { border-bottom: 1px solid #d5d5d5; vertical-align: top; padding: 1.45mm 1mm; overflow-wrap: anywhere; }
th { border-bottom: 1px solid #333; border-top: 1px solid #333; text-align: left; font-size: 8pt; }
.num { text-align: right; white-space: nowrap; }
.date { white-space: nowrap; }
.order { font-size: 8pt; }
tr { break-inside: avoid; page-break-inside: avoid; }
.total td { border-top: 1px solid #333; border-bottom: 1px solid #333; font-weight: bold; }
.empty { padding: 4mm 0; text-align: center; }
.note { margin: 3mm 0 0; color: #444; font-size: 8pt; }
@media print {
 body { background: white; }
 .toolbar { display: none !important; }
 .report { padding: 0; margin: 0; max-width: none; }
}
@media screen and (max-width: 700px) {
 .report { overflow-x: auto; padding: 16px; }
 table { min-width: 590px; }
 .summary { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Stampa / Salva PDF</button></div>
<main class="report">
    <h1>Farmacia19 · Report vendite medico</h1>
    <div class="meta">
        <span><strong>Medico:</strong> {{ $doctor->surname }} {{ $doctor->name }} · {{ $doctor->token }}</span>
        <span><strong>Periodo:</strong> {{ $periodLabel }}</span>
        <span><strong>Stato commissioni:</strong> {{ $paymentLabel }}</span>
    </div>
    <section class="summary" aria-label="Riepilogo">
        <div><span>Ordini</span><strong>{{ $orderCount }}</strong></div>
        <div><span>Pezzi venduti</span><strong>{{ $totalPrescriber }}</strong></div>
        <div><span>Venduto netto</span><strong>€ {{ number_format($totalNet, 2, ',', '.') }}</strong></div>
        <div><span>Commissioni</span><strong>€ {{ number_format($totalCommission, 2, ',', '.') }}</strong></div>
    </section>
    <p class="note" style="margin:0 0 3mm"><strong>Pagate:</strong> € {{ number_format($filteredPaid, 2, ',', '.') }} &nbsp; <strong>Da pagare:</strong> € {{ number_format($filteredDue, 2, ',', '.') }}</p>
    <table aria-label="Dettaglio prodotti venduti">
        <colgroup><col style="width:11%"><col style="width:11%"><col style="width:29%"><col style="width:6%"><col style="width:11%"><col style="width:8%"><col style="width:12%"><col style="width:12%"></colgroup>
        <thead><tr><th>Data</th><th>Ordine</th><th>Prodotto</th><th class="num">Qtà</th><th class="num">Netto riga €</th><th class="num">%</th><th class="num">Compenso €</th><th>Stato</th></tr></thead>
        <tbody>
        @forelse($periodOrders as $order)
            @foreach($order->validProducts as $product)
                <tr>
                    <td class="date">{{ $order->created_at->format('d/m/Y') }}</td>
                    <td class="order">{{ $order->order_number }}</td>
                    <td>{{ $product['product_name'] }}</td>
                    <td class="num">{{ $product['quantity'] }}</td>
                    <td class="num">{{ number_format($product['net_amount'], 2, ',', '.') }}</td>
                    <td class="num">{{ number_format($product['percentage'], 2, ',', '.') }}</td>
                    <td class="num">{{ number_format($product['total_gain'], 2, ',', '.') }}</td>
                    <td>@if($order->settlement) Pagato ordine € {{ number_format($order->paidCents / 100, 2, ',', '.') }} @endif @if($order->dueCents > 0) Da pagare ordine € {{ number_format($order->dueCents / 100, 2, ',', '.') }} @elseif(!$order->settlement) € 0 @endif</td>
                </tr>
            @endforeach
        @empty
            <tr><td class="empty" colspan="8">Nessuna vendita nel periodo selezionato.</td></tr>
        @endforelse
        <tr class="total"><td colspan="3">Totale periodo</td><td class="num">{{ $totalPrescriber }}</td><td class="num">{{ number_format($totalNet, 2, ',', '.') }}</td><td></td><td class="num">{{ number_format($totalCommission, 2, ',', '.') }}</td><td></td></tr>
        </tbody>
    </table>
    <p class="note">Netto riga dopo gli sconti applicati al cliente; commissioni registrate nelle vendite. Ordini annullati esclusi. Il pagato riporta gli importi effettivamente registrati nella liquidazione; eventuali differenze sono consultabili nello storico.</p>
</main>
<script>window.addEventListener('load', function () { window.print(); }, { once: true });</script>
</body>
</html>
