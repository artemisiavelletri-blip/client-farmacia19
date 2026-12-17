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
                        aria-label="Toggle navigation">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
                <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasNavbar"
                    aria-labelledby="offcanvasNavbarLabel">
                    <div class="offcanvas-header">
                        <a href="index.html" class="offcanvas-brand" id="offcanvasNavbarLabel">
                            <img src="{{ asset('/img/logo/logo.png') }}" alt="">
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                            aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body">
                        <ul class="navbar-nav flex-grow-1">
                            <li class="nav-item d-lg-none"><button type="button" class="nav-link f19-mobile-category-link" data-f19-panel="categories" aria-controls="f19-panel-categories" aria-expanded="false"><i class="fas fa-list-ul" aria-hidden="true"></i> Tutte le Categorie</button></li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('index') ? 'active' : '' }}" href="/">Home</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->route('type') === 'offerts' ? 'active' : '' }}" href="/shop-search/offerts">Offerte</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->route('type') === 'new' ? 'active' : '' }}" href="/shop-search/new">Novità</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('brand') ? 'active' : '' }}" href="/brand">Brand</a></li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="/contact">Contatti</a></li>
                        </ul>
                        <!-- nav-right -->
                        <div class="nav-right">
                            <a class="nav-right-link" href="/order-list"><i class="fal fa-truck-fast"></i> Traccia Il Mio Ordine</a>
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