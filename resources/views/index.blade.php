@extends('master')

@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-home-product-cards.css') }}?v=1">
<style>
/* Bestseller: navigazione desktop a schede, selettore mobile. */
.f19-bestseller .f19-bestseller-nav {
    position: relative;
    margin: 20px 0 30px;
}
.f19-bestseller .f19-bestseller-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: stretch;
    gap: 0 16px;
    padding: 0;
    margin: 0;
    list-style: none;
    border-bottom: 1px solid #dce5e9;
}
.f19-bestseller .f19-bestseller-tabs .nav-item {
    margin: 0;
    min-width: 0;
}
.f19-bestseller .f19-bestseller-tabs .nav-link {
    position: relative;
    width: 100%;
    padding: 12px 0 14px;
    margin: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: #07364c;
    font-size: clamp(14px, 1.15vw, 17px);
    font-weight: 550;
    line-height: 1.4;
    text-align: left;
    box-shadow: none;
    transition: color .18s ease;
}
.f19-bestseller .f19-bestseller-tabs .nav-link:hover,
.f19-bestseller .f19-bestseller-tabs .nav-link.active {
    color: #007f76;
    background: transparent;
}
.f19-bestseller .f19-bestseller-tabs .nav-link.active {
    font-weight: 700;
}
.f19-bestseller .f19-bestseller-tabs .nav-link::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 3px;
    background: #009b91;
    transform: scaleX(0);
    transform-origin: left center;
    transition: transform .2s ease;
}
.f19-bestseller .f19-bestseller-tabs .nav-link.active::after {
    transform: scaleX(1);
}
.f19-bestseller .f19-bestseller-toggle {
    display: none;
}
.f19-bestseller .f19-bestseller-check {
    display: none;
}
.f19-bestseller .f19-bestseller-toggle:focus-visible,
.f19-bestseller .f19-bestseller-tabs .nav-link:focus-visible {
    outline: 2px solid #008b82;
    outline-offset: 3px;
}
@media (max-width: 991px) {
    .f19-bestseller .f19-bestseller-nav {
        margin: 16px 0 24px;
        z-index: 3;
    }
    .f19-bestseller .f19-bestseller-tabs {
        flex-direction: column;
        gap: 0;
    }
    .f19-bestseller .f19-bestseller-nav.is-ready .f19-bestseller-toggle {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 48px;
        padding: 11px 14px;
        color: #07364c;
        background: #fff;
        border: 1px solid #d3e0e5;
        border-radius: 9px;
        font-size: 15px;
        font-weight: 650;
        line-height: 1.4;
        text-align: left;
    }
    .f19-bestseller-toggle > .f19-bestseller-icon {
        flex: 0 0 20px;
        color: #008b82;
        font-size: 19px;
        text-align: center;
    }
    .f19-bestseller-toggle > .f19-bestseller-label {
        flex: 1 1 auto;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .f19-bestseller-toggle > .f19-bestseller-chevron {
        flex: none;
        font-size: 14px;
        transition: transform .18s ease;
    }
    .f19-bestseller-toggle[aria-expanded="true"] > .f19-bestseller-chevron {
        transform: rotate(180deg);
    }
    .f19-bestseller .f19-bestseller-nav.is-ready .f19-bestseller-tabs {
        display: none;
        position: absolute;
        inset: calc(100% + 5px) 0 auto;
        z-index: 4;
        max-height: min(60vh, 360px);
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 5px;
        background: #fff;
        border: 1px solid #dce5e9;
        border-radius: 10px;
        box-shadow: 0 8px 26px rgba(7,54,76,.14);
    }
    .f19-bestseller .f19-bestseller-nav.is-ready.is-open .f19-bestseller-tabs {
        display: flex;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-item {
        flex: none;
        width: 100%;
        border-bottom: 1px solid #edf1f3;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-item:last-child {
        border-bottom: 0;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        min-height: 44px;
        padding: 11px 12px;
        border-radius: 6px;
        font-size: 15px;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-link.active {
        background: #e6f7f4;
        color: #006f68;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-link::after {
        display: none;
    }
    .f19-bestseller .f19-bestseller-tabs .nav-link.active .f19-bestseller-check {
        display: inline-block;
        flex: none;
    }
}
@media (prefers-reduced-motion: reduce) {
    .f19-bestseller .f19-bestseller-tabs .nav-link,
    .f19-bestseller .f19-bestseller-tabs .nav-link::after,
    .f19-bestseller .f19-bestseller-chevron {
        transition: none;
    }
}
</style>
@endsection

@section('content')
    <main class="main">

        <!-- hero slider -->

        @if($sliders->isNotEmpty())
        <div id="carouselExampleIndicators" class="carousel slide {{ $sliders->contains(fn($s) => !empty($s->mobile_path)) ? 'f19-hero-has-mobile' : '' }}" data-bs-ride="carousel">
            <div class="carousel-indicators">
                @foreach($sliders as $slider)
                    <button type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-current="true" aria-label="Slide {{ $loop->index + 1 }}"></button>
                @endforeach
            </div>
            <div class="carousel-inner">
                @foreach($sliders as $slider)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        @if(!empty($slider->link))
                            <a href="{{ $slider->link }}">
                        @else
                            <div class="f19-slide-content">
                        @endif
                            <picture>
                                @if(!empty($slider->mobile_path))
                                    <source media="(max-width: 767.98px)" srcset="{{ asset('/storage-admin/'.$slider->mobile_path) }}">
                                @endif
                                <img src="{{ asset('/storage-admin/'.$slider->path) }}" class="d-block w-100" alt="Promozione {{ $loop->iteration }}" decoding="async" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                            </picture>
                        @if(!empty($slider->link))
                            </a>
                        @else
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>

        
        @endif
        <!-- hero slider end -->


        <!-- category area -->
        <div class="category-area2 pt-80 pb-100">
            <div class="container">
                <div class="category-slider owl-carousel owl-theme wow fadeInUp" data-wow-delay=".25s">
                    @foreach($categories as $category)
                        <div class="category-item">
                            <a href="/shop-grid/{{$category->token}}">
                                <div class="category-info">
                                    <div class="icon">
                                        <img src="{{asset('/storage-admin/' . $category->image)}}" alt="" loading="lazy" decoding="async">
                                    </div>
                                    <div class="content">
                                        <h4 class="category-title">{{$category->name}}</h4>
                                        <p>{{$category->products_count}} Prodotti</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <!-- category area end-->

        <!-- feature area -->
        <div class="feature-area pb-100">
            <div class="container wow fadeInUp" data-wow-delay=".25s">
                <div class="feature-wrap">
                    <div class="row g-0">
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="mt-15 fal fa-truck"></i>
                                </div>
                                <div class="feature-content">
                                    <h4>Spedizione Gratuita</h4>
                                    <p>Ordini superiori a €49,90</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="mt-15 fal fa-sync"></i>
                                </div>
                                <div class="feature-content">
                                    <h4>Resi</h4>
                                    <p>Resi entro 14 giorni</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="mt-15 fal fa-wallet"></i>
                                </div>
                                <div class="feature-content">
                                    <h4>Pagamenti Sicuri</h4>
                                    <p>100% Pagamenti sicuri</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="mt-15 fal fa-headset"></i>
                                </div>
                                <div class="feature-content">
                                    <h4>Supporto</h4>
                                    <p>Chatta con noi</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- feature area end -->
        @auth

            {{-- =====================================================
                 UTENTE REGISTRATO
            ====================================================== --}}

            <div
                class="big-banner pb-100 coupon-home-banner"
                style="cursor: pointer;"
                onclick="window.location.href='/coupon'"
            >
                <div
                    class="container wow fadeInUp"
                    data-wow-delay=".25s"
                    style="visibility: visible; animation-delay: 0.25s; animation-name: fadeInUp;"
                >

                    <div class="coupon-home-wrap">

                        <div class="coupon-home-circle coupon-home-circle-1"></div>
                        <div class="coupon-home-circle coupon-home-circle-2"></div>

                        <div class="row align-items-center">

                            <div class="col-auto d-none d-md-block">

                                <div class="coupon-home-icon">
                                    %
                                </div>

                            </div>


                            <div class="col">

                                <div class="coupon-home-content">

                                    <h6>
                                        COUPON ESCLUSIVI
                                    </h6>

                                    <h2>
                                        Scopri tutti i coupon a te riservati!
                                    </h2>

                                    <p>
                                        Approfitta delle promozioni disponibili
                                        e risparmia sui tuoi acquisti.
                                    </p>

                                </div>

                            </div>


                            <div class="col-lg-auto mt-4 mt-lg-0">

                                <div class="coupon-home-cta">

                                    <span>
                                        Scopri i coupon
                                    </span>

                                    <span class="coupon-home-arrow">
                                        →
                                    </span>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>
            </div>


        @else


            {{-- =====================================================
                 UTENTE NON REGISTRATO / NON AUTENTICATO
            ====================================================== --}}

            <div
                class="big-banner pb-100 coupon-home-banner"
                style="cursor: pointer;"
                onclick="window.location.href='/register'"
            >
                <div
                    class="container wow fadeInUp"
                    data-wow-delay=".25s"
                    style="visibility: visible; animation-delay: 0.25s; animation-name: fadeInUp;"
                >

                    <div class="coupon-home-wrap coupon-home-wrap-guest">

                        <div class="coupon-home-circle coupon-home-circle-1"></div>
                        <div class="coupon-home-circle coupon-home-circle-2"></div>

                        <div class="row align-items-center">

                            <div class="col-auto d-none d-md-block">

                                <div class="coupon-home-icon">
                                    %
                                </div>

                            </div>


                            <div class="col">

                                <div class="coupon-home-content">

                                    <h6>
                                        VANTAGGI ESCLUSIVI
                                    </h6>

                                    <h2>
                                        Accedi ai tuoi sconti esclusivi
                                    </h2>

                                    <p>
                                        Accedi al tuo account oppure registrati gratuitamente
                                        per scoprire coupon e promozioni riservate ai nostri clienti.
                                    </p>

                                </div>

                            </div>


                            <div class="col-lg-auto mt-4 mt-lg-0">

                                <div class="coupon-home-actions">

                                    <a
                                        href="/login?redirect={{ urlencode('/coupon') }}"
                                        class="coupon-home-login"
                                        onclick="event.stopPropagation();"
                                    >
                                        Accedi
                                    </a>

                                    <a
                                        href="/register?redirect={{ urlencode('/coupon') }}"
                                        class="coupon-home-cta"
                                        onclick="event.stopPropagation();"
                                    >
                                        <span>Registrati gratis</span>

                                        <span class="coupon-home-arrow">
                                            →
                                        </span>
                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>
            </div>

        @endauth

        <!-- small banner -->
        <div class="small-banner pb-100">
            <div class="container wow fadeInUp" data-wow-delay=".25s">
                <div class="row g-4">
                    <!-- @foreach($promotions as $promotion)
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="banner-item">
                                <img src="{{asset('/storage-admin/' . $promotion->path)}}" alt="">
                            </div>
                        </div>
                    @endforeach -->
                    <div class="col-12 col-md-6 col-lg-4 text-center">
                        <img class="img-small-banner" src="{{ asset('/img/doctor.png') }}">
                        <h4 class="mt-15 mb-15">PROFESSIONALITA'</h4>
                        <span>Rapporto di massima disponibilità con i clienti</span>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4 text-center">
                        <img class="img-small-banner" src="{{ asset('/img/shield.png') }}">
                        <h4 class="mt-15 mb-15">AFFIDABILITA'</h4>
                        <span>Garantisce sempre un livello di servizio elevato</span>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4 text-center">
                        <img class="img-small-banner" src="{{ asset('/img/pharmacy.png') }}">
                        <h4 class="mt-15 mb-15">AL SERVIZIO DELLA SALUTE</h4>
                        <span>Con i migliori prodotti sul mercato e al miglior prezzo</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- small banner end -->       


        <!-- popular item -->
        <section class="product-area f19-bestseller f19-home-cards pb-100" aria-labelledby="f19-bestseller-title">
            <div class="container">
                <div class="site-heading-inline">
                    <h2 class="site-title" id="f19-bestseller-title">Bestseller</h2>
                </div>
                @if(count($categories))
                    <div class="f19-bestseller-nav">
                        <button class="f19-bestseller-toggle" type="button" aria-expanded="false" aria-controls="f19-bestseller-tabs">
                            <i class="far fa-th-large f19-bestseller-icon" aria-hidden="true"></i>
                            <span class="f19-bestseller-label">{{ $categories->first()->name }}</span>
                            <i class="far fa-chevron-down f19-bestseller-chevron" aria-hidden="true"></i>
                        </button>
                        <ul class="nav f19-bestseller-tabs" id="f19-bestseller-tabs" role="tablist" aria-label="Categorie bestseller">
                            @foreach($categories as $category)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="f19-best-tab-{{ $loop->iteration }}" data-bs-toggle="pill"
                                        data-bs-target="#f19-best-pane-{{ $loop->iteration }}" type="button" role="tab"
                                        aria-controls="f19-best-pane-{{ $loop->iteration }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">
                                        <span class="f19-bestseller-tab-name">{{ $category->name }}</span>
                                        <i class="fas fa-check f19-bestseller-check" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="tab-content" id="f19-bestseller-content">
                        @foreach($categories as $category)
                            <div class="tab-pane {{ $loop->first ? 'show active' : '' }}" id="f19-best-pane-{{ $loop->iteration }}" role="tabpanel" aria-labelledby="f19-best-tab-{{ $loop->iteration }}" tabindex="0">
                                    <div class="row g-3 item-3 f19-home-card-grid">
                                        @foreach($category->productsBestseller as $prodBest)
                                            <div class="col-md-6 col-lg-4 col-xl-3">
                                                <div class="product-item">
                                                    <div class="product-img">
                                                         @if((float)$prodBest->price > 0 && (float)$prodBest->discountPrice > 0 && (float)$prodBest->discountPrice < (float)$prodBest->price)
                                                            <span class="type discount">-{{round((($prodBest->price - $prodBest->discountPrice) / $prodBest->price) * 100)}}%</span>
                                                        @endif
                                                        <a href="/shop-single/{{ $prodBest->ean ?? $prodBest->minsan }}">
                                                            <img src="{{asset('/storage-admin/' . $prodBest->image) }}" alt="" loading="lazy" decoding="async">
                                                        </a>
                                                    </div>
                                                    <div class="product-content">
                                                        <h3 class="product-title"><a href="/shop-single/{{ $prodBest->ean ?? $prodBest->minsan }}">
                                                            {{ $prodBest->name }}
                                                        </a></h3>
                                                        <div class="product-bottom">
                                                            <div class="f19-home-card-stock {{ (int)$prodBest->stock > 0 ? 'is-available' : 'is-unavailable' }}">{{ (int)$prodBest->stock > 0 ? 'Disponibile' : 'Non disponibile' }}</div>
                                                            <div class="product-price">
                                                                @if(!$prodBest->discountPrice || (float)$prodBest->discountPrice >= (float)$prodBest->price)
                                                                    <span>€{{ number_format($prodBest->price, 2, '.', '') }}</span>
                                                                @else
                                                                    <small class="strike">
                                                                        €{{ number_format($prodBest->price, 2, '.', '') }}
                                                                    </small>
                                                                    <span>
                                                                        €{{ number_format($prodBest->discountPrice, 2, '.', '') }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="shop-single-action">
                                                            <div class="row align-items-center text-center">
                                                                <div class="col-md-12">
                                                                    <div class="shop-single-btn">
                                                                        <a href="/shop-single/{{ $prodBest->ean ?? $prodBest->minsan }}" class="theme-btn">Vai al Prodotto</a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
        <!-- popular item end -->

        <div class="big-banner pb-100 shipping-home-banner">

            <div
                class="container wow fadeInUp"
                data-wow-delay=".25s"
                style="
                    visibility: visible;
                    animation-delay: 0.25s;
                    animation-name: fadeInUp;
                "
            >

                <div class="shipping-home-wrap">

                    {{-- Decorazioni --}}
                    <div class="shipping-home-circle shipping-home-circle-1"></div>
                    <div class="shipping-home-circle shipping-home-circle-2"></div>

                    <div class="row align-items-center">

                        {{-- =========================================
                             ICONA
                        ========================================== --}}

                        <div class="col-auto d-none d-md-block">

                            <div class="shipping-home-icon">
                                🚚
                            </div>

                        </div>


                        {{-- =========================================
                             TESTO
                        ========================================== --}}

                        <div class="col">

                            <div class="shipping-home-content">

                                <h6>
                                    SPEDIZIONE GRATUITA
                                </h6>

                                <h2>
                                    Ricevi il tuo ordine senza costi di spedizione
                                </h2>

                                <p>
                                    La spedizione è gratuita per tutti gli ordini
                                    superiori a <strong>€ 49,90</strong>.
                                </p>

                            </div>

                        </div>


                        {{-- =========================================
                             SOGLIA SPEDIZIONE
                        ========================================== --}}

                        <div class="col-lg-auto mt-4 mt-lg-0">

                            <div class="shipping-home-threshold">

                                <div class="shipping-home-threshold-icon">
                                    ✓
                                </div>

                                <div class="shipping-home-threshold-text">

                                    <small>
                                        SPEDIZIONE GRATUITA DA
                                    </small>

                                    <strong>
                                        € 49,90
                                    </strong>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- F19 HOME OFFERS visibility --}}
        @if($productsDiscounted->isNotEmpty())
        <!-- trending item -->
        <div class="product-area f19-home-cards f19-home-promotions pb-100">
            <div class="container">
                <div class="row">
                    <div class="col-12 wow fadeInDown" data-wow-delay=".25s">
                        <div class="site-heading-inline">
                            <h2 class="site-title">Prodotti in Promozione</h2>
                        </div>
                    </div>
                </div>
                <div class="product-wrap item-3 wow fadeInUp" data-wow-delay=".25s">
                    <div class="product-slider owl-carousel owl-theme">
                        @foreach($productsDiscounted as $prodDisc)
                            <div class="product-item">
                                <div class="product-img">
                                     @if((float)$prodDisc->price > 0 && (float)$prodDisc->discountPrice > 0 && (float)$prodDisc->discountPrice < (float)$prodDisc->price)
                                        <span class="type discount">-{{round((($prodDisc->price - $prodDisc->discountPrice) / $prodDisc->price) * 100)}}%</span>
                                    @endif
                                    <a href="/shop-single/{{ $prodDisc->ean ?? $prodDisc->minsan }}">
                                        <img src="{{asset('/storage-admin/' . $prodDisc->image) }}" alt="" loading="lazy" decoding="async">
                                    </a>
                                </div>
                                <div class="product-content">
                                    <h3 class="product-title"><a href="/shop-single/{{ $prodDisc->ean ?? $prodDisc->minsan }}">
                                        {{ $prodDisc->name }}
                                    </a></h3>
                                    <div class="product-bottom">
                                        <div class="f19-home-card-stock {{ (int)$prodDisc->stock > 0 ? 'is-available' : 'is-unavailable' }}">{{ (int)$prodDisc->stock > 0 ? 'Disponibile' : 'Non disponibile' }}</div>
                                        <div class="product-price">
                                            @if(!$prodDisc->discountPrice || (float)$prodDisc->discountPrice >= (float)$prodDisc->price)
                                                <span>€{{ number_format($prodDisc->price, 2, '.', '') }}</span>
                                            @else
                                                <small class="strike">
                                                    €{{ number_format($prodDisc->price, 2, '.', '') }}
                                                </small>
                                                <span>
                                                    €{{ number_format($prodDisc->discountPrice, 2, '.', '') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="shop-single-action">
                                        <div class="row align-items-center text-center">
                                            <div class="col-md-12">
                                                <div class="shop-single-btn">
                                                    <a href="/shop-single/{{ $prodDisc->ean ?? $prodDisc->minsan }}" class="theme-btn">Vai al Prodotto</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <!-- trending item end -->
        @endif
    </main>

    


    


    <!-- modal quick shop-->
    <div class="modal quickview fade" id="quickview" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="quickview" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><i
                        class="far fa-xmark"></i></button>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12">
                            <div class="quickview-img">
                                <img src="{{ asset('/img/product/04.png') }}" alt="#">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12">
                            <div class="quickview-content">
                                <h4 class="quickview-title">Surgical Face Mask</h4>
                                <div class="quickview-rating">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star-half-alt"></i>
                                    <i class="far fa-star"></i>
                                    <span class="rating-count"> (4 Customer Reviews)</span>
                                </div>
                                <div class="quickview-price">
                                    <h5><del>$860</del><span>$740</span></h5>
                                </div>
                                <ul class="quickview-list">
                                    <li>Brand:<span>Medica</span></li>
                                    <li>Category:<span>Healthcare</span></li>
                                    <li>Stock:<span class="stock">Available</span></li>
                                    <li>Code:<span>789FGDF</span></li>
                                </ul>
                                <div class="quickview-cart">
                                    <a href="#" class="theme-btn">Add to cart</a>
                                </div>
                                <div class="quickview-social">
                                    <span>Share:</span>
                                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                                    <a href="#"><i class="fab fa-x-twitter"></i></a>
                                    <a href="#"><i class="fab fa-pinterest-p"></i></a>
                                    <a href="#"><i class="fab fa-instagram"></i></a>
                                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- modal quick shop end -->
@endsection
@section('js')
<script src="{{ asset('js/f19-home-product-cards.js') }}?v=1" defer></script>
<script>
(() => {
    const nav = document.querySelector('.f19-bestseller-nav');
    if (!nav) return;
    const toggle = nav.querySelector('.f19-bestseller-toggle');
    const label = nav.querySelector('.f19-bestseller-label');
    const tabs = nav.querySelector('.f19-bestseller-tabs');
    if (!toggle || !label || !tabs || !tabs.querySelector('[role="tab"]')) return;

    const mobile = window.matchMedia('(max-width: 991px)');
    const sync = () => {
        const active = tabs.querySelector('.nav-link.active');
        if (active) label.textContent = active.querySelector('.f19-bestseller-tab-name').textContent.trim();
    };
    const close = (restoreFocus = false) => {
        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus && mobile.matches) toggle.focus({preventScroll: true});
    };
    toggle.addEventListener('click', () => {
        if (nav.classList.contains('is-open')) {
            close();
        } else {
            nav.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
            tabs.querySelector('.nav-link.active')?.focus({preventScroll: true});
        }
    });
    tabs.addEventListener('shown.bs.tab', sync);
    tabs.addEventListener('click', (event) => {
        if (mobile.matches && event.target.closest('[role="tab"]')) {
            // Bootstrap riceve lo stesso click e attiva il pannello esistente.
            // Aggiorna il testo al termine della gestione del click.
            setTimeout(() => { sync(); close(true); }, 0);
        }
    });
    document.addEventListener('click', (event) => {
        if (!nav.contains(event.target)) close();
    });
    nav.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            event.preventDefault();
            close(true);
        }
    });
    nav.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !nav.contains(event.relatedTarget)) close();
    });
    const onResize = () => close();
    if (mobile.addEventListener) mobile.addEventListener('change', onResize);
    else mobile.addListener(onResize);
    sync();
    nav.classList.add('is-ready');
})();
</script>
@endsection
