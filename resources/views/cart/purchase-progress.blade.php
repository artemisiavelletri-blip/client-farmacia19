<nav class="f19-purchase-progress f19-progress-{{ $stage }}" aria-label="Avanzamento ordine">
    <ol>
        <li class="f19-progress-cart" @if($stage === 'cart') aria-current="step" @endif>
            <a href="{{ route('cart.shop_cart') }}"><span class="f19-step-dot">@if($stage === 'cart') 1 @else <i class="fas fa-check" aria-hidden="true"></i> @endif</span><span>Carrello</span></a>
        </li>
        <li class="f19-progress-shipping" @if($stage === 'shipping') aria-current="step" @endif>
            <span class="f19-step-label"><span class="f19-step-dot">@if($stage === 'payment') <i class="fas fa-check" aria-hidden="true"></i> @else 2 @endif</span><span>Spedizione</span></span>
        </li>
        <li class="f19-progress-payment" @if($stage === 'payment') aria-current="step" @endif>
            <span class="f19-step-label"><span class="f19-step-dot">3</span><span>Pagamento</span></span>
        </li>
    </ol>
</nav>
