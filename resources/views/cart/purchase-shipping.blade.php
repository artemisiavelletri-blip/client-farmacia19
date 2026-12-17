{{-- Indicatore informativo: usa i totali effettivi del carrello, senza modificare il calcolo. --}}
@php
    $f19NetMerchandise = max(0, $f19CartTotal - $f19ShippingCost);
    $f19ShippingThreshold = 49.90; // Soglia attuale del modello User.
    $f19Remaining = max(0, $f19ShippingThreshold - $f19NetMerchandise);
    $f19Progress = $f19ShippingCost <= 0 ? 100 : min(100, max(0, 100 * $f19NetMerchandise / $f19ShippingThreshold));
@endphp
<div class="f19-shipping-progress">
    <div><i class="fas fa-truck" aria-hidden="true"></i>
        <span>
            @if($f19ShippingCost <= 0)
                Hai ottenuto la spedizione gratuita!
            @elseif($f19Remaining > 0)
                Ti mancano <strong>€{{ number_format($f19Remaining, 2, ',', '.') }}</strong> per la spedizione gratuita.
            @else
                Spese di spedizione calcolate nel riepilogo.
            @endif
        </span>
    </div>
    <div class="f19-shipping-track" aria-hidden="true"><span style="width: {{ number_format($f19Progress, 2, '.', '') }}%"></span></div>
</div>
