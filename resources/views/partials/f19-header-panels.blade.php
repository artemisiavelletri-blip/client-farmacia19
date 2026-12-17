<div id="f19-header-backdrop" class="f19-header-backdrop" hidden></div>

@if($navbarUser)
    <section class="f19-header-panel f19-account-panel" id="f19-panel-account" aria-labelledby="f19-account-title" tabindex="-1" hidden>
        <div class="f19-panel-account-head">
            <span class="f19-account-avatar"><i class="far fa-user-circle" aria-hidden="true"></i></span>
            <div class="f19-account-identity"><h2 id="f19-account-title">Ciao, {{ $navbarUser->name }}</h2><p>Il mio account</p></div>
            <button type="button" class="f19-panel-close" data-f19-close aria-label="Chiudi account"><i class="far fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="f19-panel-links">
            <a href="/order-list"><i class="far fa-box" aria-hidden="true"></i><span>I miei ordini</span><i class="far fa-angle-right f19-link-chevron" aria-hidden="true"></i></a>
            <a href="/settings/user-profile"><i class="far fa-cog" aria-hidden="true"></i><span>Impostazioni account</span><i class="far fa-angle-right f19-link-chevron" aria-hidden="true"></i></a>
        </div>
        <div class="f19-account-footer"><a href="/logout" class="f19-panel-logout"><i class="far fa-sign-out-alt" aria-hidden="true"></i><span>Esci</span></a></div>
    </section>
@endif

{{-- Mantiene l'ID usato dagli aggiornamenti AJAX di carrello e schede prodotto. --}}
<div id="cart-wrapper">
    <section class="f19-header-panel f19-cart-panel" id="f19-panel-cart" data-count="{{ $navbarCartQuantity }}" data-price="€{{ number_format($navbarCartTotal, 2, ',', '.') }}" aria-labelledby="f19-cart-title" tabindex="-1" hidden>
        <div class="f19-panel-heading">
            <h2 id="f19-cart-title">Il tuo carrello</h2>
            <span class="f19-panel-count">{{ $navbarCartQuantity }} {{ $navbarCartQuantity === 1 ? 'prodotto' : 'prodotti' }}</span>
            <button type="button" class="f19-panel-close" data-f19-close aria-label="Chiudi carrello"><i class="far fa-times" aria-hidden="true"></i></button>
        </div>
        @if($navbarCartItems->isNotEmpty())
            <ul class="dropdown-cart-list f19-panel-cart-list">
                @foreach($navbarCartItems as $item)
                    @php $productUrl = '/shop-single/' . (!empty($item->product->minsan) ? $item->product->minsan : $item->product->ean); @endphp
                    <li id="cart-item-{{ $item->id }}">
                        <div class="f19-mini-cart-item">
                            <a class="f19-mini-cart-image" href="{{ $productUrl }}" tabindex="-1" aria-hidden="true"><img src="{{ asset('/storage-admin/' . $item->product->image) }}" alt="" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='{{ addslashes(asset('/storage-admin/products/file-non-disponibile.jpg')) }}';"></a>
                            <div class="f19-mini-cart-info"><a href="{{ $productUrl }}">{{ $item->product->name }}</a><span>Quantità: {{ $item->quantity }}</span><strong>€{{ number_format((float) $item->subtotal, 2, ',', '.') }}</strong></div>
                            <button type="button" class="cart-remove f19-mini-cart-remove" data-id="{{ $item->id }}" aria-label="Rimuovi {{ $item->product->name }}" title="Rimuovi questo prodotto"><i class="far fa-trash-alt" aria-hidden="true"></i></button>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="f19-mini-cart-footer">
                <div class="f19-mini-shipping">
                    <div><i class="far fa-truck" aria-hidden="true"></i><span>
                        @if($navbarMissingShipping <= 0)
                            Hai ottenuto la spedizione gratuita!
                        @else
                            Ti mancano <strong>€{{ number_format($navbarMissingShipping, 2, ',', '.') }}</strong> per la spedizione gratuita.
                        @endif
                    </span></div>
                    <div class="f19-mini-progress" aria-hidden="true"><span style="width:{{ number_format($navbarShippingProgress, 2, '.', '') }}%"></span></div>
                </div>
                @if($navbarFixedDiscount > 0)
                    <div class="f19-mini-discount"><span>Coupon applicato</span><strong>- €{{ number_format($navbarFixedDiscount, 2, ',', '.') }}</strong></div>
                @endif
                <div class="f19-mini-total"><span>Totale prodotti</span><strong>€{{ number_format($navbarCartTotal, 2, ',', '.') }}</strong></div>
                <a class="f19-mini-primary" href="{{ route('cart.shop_checkout') }}">Procedi al checkout</a>
                <a class="f19-mini-secondary" href="{{ route('cart.shop_cart') }}">Vai al carrello</a>
            </div>
        @else
            <div class="f19-mini-empty">
                <i class="far fa-shopping-bag" aria-hidden="true"></i><strong>Il tuo carrello è vuoto</strong>
                <p>Esplora il catalogo e aggiungi i tuoi prodotti preferiti.</p>
                <a href="/" class="f19-mini-primary">Continua gli acquisti</a>
            </div>
        @endif
    </section>
</div>

<section class="f19-header-panel f19-categories-panel" id="f19-panel-categories" aria-labelledby="f19-category-title" tabindex="-1" hidden>
    <div class="f19-panel-heading"><h2 id="f19-category-title">Tutte le categorie</h2><button type="button" class="f19-panel-close" data-f19-close aria-label="Chiudi categorie"><i class="far fa-times" aria-hidden="true"></i></button></div>
    <div class="f19-category-search"><i class="far fa-search" aria-hidden="true"></i><input id="f19-category-filter" type="search" placeholder="Cerca una categoria" aria-label="Cerca una categoria" autocomplete="off"></div>
    <ul class="f19-category-grid" id="f19-category-grid">
        @foreach($navbarCategories as $category)
            <li><a href="/shop-grid/{{ $category->token }}"><img src="{{ asset('/storage-admin/' . $category->image) }}" alt="" loading="lazy" decoding="async"><span>{{ $category->name }}</span><i class="far fa-angle-right" aria-hidden="true"></i></a></li>
        @endforeach
    </ul>
    <p class="f19-category-empty" hidden>Nessuna categoria trovata.</p>
</section>
