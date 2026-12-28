<!-- header area -->
<header class="header">
    @php
        $navbarUser = Auth::user();
        $navbarCartItems = $navbarUser
            ? $navbarUser->cartItems()->with(['product', 'discounts.doctor'])->get()
            : collect();
        $navbarCartItems = $navbarCartItems->filter(fn ($item) => $item->product !== null)->values();
        $navbarCartQuantity = (int) $navbarCartItems->sum('quantity');
        $navbarCartTotal = $navbarCartItems->sum->subtotal;
        $navbarFixedDiscount = 0;
        $navbarCoupon = $navbarCartItems->pluck('discounts')->flatten()->first();
        if ($navbarUser && $navbarCoupon && $navbarCoupon->fixDiscount) {
            $navbarNetTotal = max(0, (float) $navbarUser->cart_total - (float) $navbarUser->cart_shipping_cost);
            $navbarFixedDiscount = max(0, $navbarCartTotal - $navbarNetTotal);
            $navbarCartTotal = $navbarNetTotal;
        }
        $navbarCartTotal = max(0, (float) $navbarCartTotal);
        $navbarShippingThreshold = 49.90; // Soglia attuale del modello User.
        $navbarMissingShipping = $navbarCartTotal >= $navbarShippingThreshold ? 0 : ceil(($navbarShippingThreshold - $navbarCartTotal) * 100 - 0.00000001) / 100;
        $navbarShippingProgress = min(100, max(0, $navbarCartTotal / $navbarShippingThreshold * 100));
    @endphp

    <!-- header middle -->
    <div class="header-middle">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-5 col-lg-3 col-xl-3">
                    <div class="header-middle-logo">
                        <a class="navbar-brand" href="/">
                            <img src="{{ asset('/img/logo/logo.png') }}" alt="logo">
                        </a>
                    </div>
                </div>
                <div class="d-none d-lg-block col-lg-6 col-xl-5">
                    <style>
/* Mantiene la stessa larghezza prima e dopo l'avvio di Nice Select. */
.header-middle-search .search-content > :is(select[name="category"], .nice-select) {
    flex:0 0 min(174px,48%);
    width:min(174px,48%);
    min-width:0;
    height:42px;
    box-sizing:border-box;
}
.header-middle-search .search-content > select[name="category"] {
    -webkit-appearance:none;
    appearance:none;
    padding:0 30px 0 15px;
    font:inherit;
    font-size:16px;
    line-height:42px;
    color:var(--body-text-color,#687581);
    border:0;
    border-right:1px solid var(--border-info-color,#e4e8ec);
    border-radius:50px 0 0 50px;
    background:white url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1L6 6L11 1' fill='none' stroke='%23999' stroke-width='2'/%3E%3C/svg%3E") no-repeat right 12px center;
    cursor:pointer;
    text-overflow:ellipsis;
}
.header-middle-search .search-content > .nice-select .current {
    display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.header-middle-search .search-content > .form-control {min-width:0;flex:1 1 0%}
</style>
                        <div class="header-middle-search">
                        <form action="/shop-search">
                            <div class="search-content">
                                <select class="select" name="category">
                                    <option value="">Tutte le Categorie</option>
                                    @foreach($navbarCategories as $category)
                                        <option value="{{$category->token}}">{{$category->name}}</option>
                                    @endforeach
                                </select>
                                <input type="text" class="form-control" name="search" placeholder="Cerca">
                                <button type="submit" class="search-btn"><i class="far fa-search"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-7 col-lg-3 col-xl-4">
                    <div class="header-middle-right">
                        <ul class="header-middle-list">
                            <li class="dropdown-cart">
                                <a href="{{ $navbarUser ? '/settings/user-profile' : '/login' }}" class="list-item" @if($navbarUser) data-f19-panel="account" aria-controls="f19-panel-account" aria-expanded="false" @endif>
                                    <div class="list-item-icon"><i class="mt-15 far fa-user-circle" aria-hidden="true"></i></div>
                                    <div class="list-item-info">
                                        @if($navbarUser)
                                            <h6>Ciao</h6><h5>{{ $navbarUser->name }}</h5>
                                        @else
                                            <h6>Accedi</h6><h5>Account</h5>
                                        @endif
                                    </div>
                                </a>
                            </li>
                            <li class="dropdown-cart">
                                <a href="{{ route('cart.shop_cart') }}" class="shop-cart list-item" data-f19-panel="cart" aria-controls="f19-panel-cart" aria-expanded="false" aria-label="Carrello">
                                    <div class="list-item-icon">
                                        <i class="mt-15 far fa-shopping-bag" aria-hidden="true"></i>
                                        <span data-f19-cart-badge @if(!$navbarCartQuantity) hidden @endif>{{ $navbarCartQuantity }}</span>
                                    </div>
                                    <div class="list-item-info"><h6 data-f19-cart-price>€{{ number_format($navbarCartTotal, 2, ',', '.') }}</h6><h5>Carrello</h5></div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- header middle end -->

    <!-- navbar -->
    <div class="main-navigation">
        <nav class="navbar navbar-expand-lg">
            <div class="container position-relative">
                <a class="navbar-brand" href="/">
                    <img src="{{ asset('/img/logo/logo.png') }}" class="logo-scrolled" alt="logo">
                </a>
                <div class="category-all">
                    <button class="f19-category-btn" type="button" data-f19-panel="categories" aria-controls="f19-panel-categories" aria-expanded="false" aria-label="Tutte le categorie">
                        <i class="fas fa-list-ul" aria-hidden="true"></i><span>Tutte le Categorie</span>
                    </button>
                </div>
                <div class="mobile-menu-right">
                    <div class="mobile-menu-btn">
                        <a href="#" class="nav-right-link search-box-outer"><i class="far fa-search"></i></a>
                    </div>
                    <div class="mobile-menu-btn dropdown-cart">
                        <a href="{{ $navbarUser ? '/settings/user-profile' : '/login' }}" class="nav-right-link list-item" aria-label="{{ $navbarUser ? 'Il mio account' : 'Accedi' }}" @if($navbarUser) data-f19-panel="account" aria-controls="f19-panel-account" aria-expanded="false" @endif>
                            <i class="far fa-user-circle" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="mobile-menu-btn">
                        <a href="{{ route('cart.shop_cart') }}" class="nav-right-link" id="cart-mobile-counter" data-f19-panel="cart" aria-controls="f19-panel-cart" aria-expanded="false" aria-label="Carrello">
                            <i class="far fa-shopping-bag" aria-hidden="true"></i>
                            <span data-f19-cart-badge @if(!$navbarCartQuantity) hidden @endif>{{ $navbarCartQuantity }}</span>
                        </a>
                    </div>
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar"
                        aria-label="Apri menu di navigazione">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
                <div class="offcanvas offcanvas-start f19-full-mobile-menu" tabindex="-1" id="offcanvasNavbar"
                    aria-labelledby="offcanvasNavbarLabel">
                    <div class="offcanvas-header">
                        <a href="/" class="offcanvas-brand" id="offcanvasNavbarLabel">
                            <img src="{{ asset('/img/logo/logo.png') }}" alt="Farmacia19">
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                            aria-label="Chiudi menu"></button>
                    </div>
                    <div class="offcanvas-body">
                        <ul class="navbar-nav flex-grow-1">
                            <li class="nav-item d-lg-none"><button type="button" class="nav-link f19-mobile-category-link" data-f19-panel="categories" aria-controls="f19-panel-categories" aria-expanded="false"><i class="far fa-list-ul f19-mobile-menu-icon" aria-hidden="true"></i><span>Tutte le categorie</span><i class="far fa-chevron-right f19-mobile-menu-chevron" aria-hidden="true"></i></button></li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('index') ? 'active' : '' }}" href="/"><i class="far fa-house f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Home</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->route('type') === 'offerts' ? 'active' : '' }}" href="/shop-search/offerts"><i class="far fa-tag f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Offerte</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->route('type') === 'new' ? 'active' : '' }}" href="/shop-search/new"><i class="far fa-sparkles f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Novità</a></li>
                            @if(\App\Services\F19GiftCards::settings())
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('f19.gift.index') ? 'active' : '' }}" href="{{ route('f19.gift.index') }}" style="white-space:nowrap;"><i class="far fa-gift f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Gift&nbsp;Card</a></li>
                            @endif
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('brand') ? 'active' : '' }}" href="/brand"><i class="far fa-grid-2 f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Brand</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="/contact"><i class="far fa-comment-dots f19-mobile-menu-icon d-lg-none" aria-hidden="true"></i>Contatti</a></li>
                        </ul>
                        <!-- nav-right -->
                        <div class="nav-right">
                            <a class="nav-right-link" href="/order-list"><i class="fal fa-truck-fast" aria-hidden="true"></i> Traccia Il Mio Ordine</a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>
    <!-- navbar end -->

</header>
<!-- header area end -->
@include('partials.f19-header-panels')
<link rel="stylesheet" href="{{ asset('css/f19-header-panels.css') }}?v={{ filemtime(public_path('css/f19-header-panels.css')) }}">
<script defer src="{{ asset('js/f19-header-panels.js') }}?v={{ filemtime(public_path('js/f19-header-panels.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/f19-mobile-menu.css') }}?v=1">
<style>
/* Menu desktop: tutti i collegamenti rimangono nel contenitore originale. */
@media(min-width:992px){
    .header .main-navigation .navbar > .container{
        display:flex;flex-wrap:nowrap;align-items:center;gap:clamp(10px,1.3vw,20px);
        min-width:0;
    }
    .header .main-navigation .navbar > .container > .navbar-brand{flex:0 0 auto;margin:0;}
    .header .main-navigation .navbar .category-all{flex:0 0 auto;margin:0!important;}
    .header .main-navigation .navbar #offcanvasNavbar{
        flex:1 1 0%;min-width:0;width:auto!important;
    }
    .header .main-navigation .navbar #offcanvasNavbar > .offcanvas-body{
        display:flex;align-items:center;justify-content:space-between;
        gap:clamp(10px,1.4vw,24px)!important;
        min-width:0;padding:0;
    }
    .header .main-navigation .navbar #offcanvasNavbar .navbar-nav{
        display:flex!important;flex:1 1 auto;min-width:0;align-items:center;
        justify-content:center!important;gap:clamp(10px,1.7vw,26px)!important;
        flex-wrap:nowrap;margin:0!important;padding:0;
    }
    .header .main-navigation .navbar #offcanvasNavbar .navbar-nav > .nav-item{
        flex:0 0 auto;margin:0!important;padding:0;
    }
    .header .main-navigation .navbar #offcanvasNavbar .nav-item > .nav-link{
        margin:0!important;padding-left:0!important;padding-right:0!important;white-space:nowrap;
    }
    .header .main-navigation .navbar #offcanvasNavbar .nav-right{
        display:flex!important;flex:0 0 auto;margin:0!important;
    }
    .header .main-navigation .navbar #offcanvasNavbar .nav-right-link{
        white-space:nowrap;margin:0!important;
    }
    .header .main-navigation .navbar.fixed-top > .container > .navbar-brand img{
        width:clamp(105px,10vw,145px);
    }
}
@media(min-width:992px) and (max-width:1199.98px){
    .header .main-navigation .navbar #offcanvasNavbar .navbar-nav{gap:12px!important;}
    .header .main-navigation .navbar #offcanvasNavbar .nav-link,
    .header .main-navigation .navbar #offcanvasNavbar .nav-right-link{font-size:14px;}
    .header .main-navigation .navbar .f19-category-btn{padding-left:12px;padding-right:12px;}
}
</style>
<!-- mobile popup search -->
    <div class="search-popup">
        <button class="close-search"><span class="far fa-times"></span></button>
        <form action="/shop-search">
            <div class="form-group">
                <input type="search" name="search" class="form-control search-btn" placeholder="Cerca" required>
                <button type="submit"><i class="far fa-search"></i></button>
            </div>
        </form>
    </div>
<!-- mobile popup search end -->