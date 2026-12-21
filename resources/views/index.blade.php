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
/* Home: solo categorie in evidenza e fasce informative. */
.f19-home-categories, .f19-home-services, .f19-home-trust {
    --f19-home-ink: #07364c;
    --f19-home-teal: #008b82;
    --f19-home-muted: #526473;
    --f19-home-border: #dce5e9;
}
.f19-home-categories { padding: clamp(30px, 4vw, 56px) 0 clamp(28px, 3.5vw, 48px); }
.f19-home-categories__grid {
    display: grid; grid-template-columns: repeat(6,minmax(0,1fr)); gap: 14px;
}
.f19-home-category {
    display: flex; flex-direction: column; min-width: 0; height: 100%;
    overflow: hidden; border: 1px solid var(--f19-home-border); border-radius: 14px;
    color: var(--f19-home-ink); background: #fff; text-align: center;
    text-decoration: none; transition: box-shadow .18s ease, border-color .18s ease;
}
.f19-home-category:hover, .f19-home-category:focus-visible {
    color: var(--f19-home-ink); border-color: var(--f19-home-teal);
    box-shadow: 0 5px 16px rgba(7,54,76,.09);
}
.f19-home-category:focus-visible { outline: 2px solid var(--f19-home-teal); outline-offset: 3px; }
.f19-home-category__media {
    display: block; width: 100%; aspect-ratio: 1.12; overflow: hidden;
    background: #edf5f4; border-radius: 13px 13px 0 0;
}
.f19-home-category__media img { display: block; width: 100%; height: 100%; object-fit: cover; }
.f19-home-category__media--fallback img { object-fit: contain; padding: 18px; }
.f19-home-category__content {
    display: flex; flex: 1 1 auto; flex-direction: column; align-items: center;
    justify-content: space-between; gap: 8px; padding: 13px 8px 14px;
}
.f19-home-category__name {
    color: var(--f19-home-ink); font-size: clamp(14px, 1.15vw, 17px);
    line-height: 1.26; font-weight: 700; margin: 0; overflow-wrap: anywhere;
}
.f19-home-category__count { color: var(--f19-home-teal); font-size: 13px; line-height: 1.4; margin: 0; }
.f19-home-services { padding: 0 0 clamp(30px, 4vw, 54px); }
.f19-home-trust { padding: 0 0 clamp(30px, 4vw, 54px); }
.f19-home-services__grid, .f19-home-trust__grid {
    display: grid; overflow: hidden; border-radius: 13px; margin: 0;
}
.f19-home-services__grid {
    grid-template-columns: repeat(4,minmax(0,1fr)); border: 1px solid var(--f19-home-border);
    background: #fff; padding: 16px 0;
}
.f19-home-trust__grid { grid-template-columns: repeat(3,minmax(0,1fr)); background: #eef8f7; padding: 17px 0; }
.f19-home-services__item, .f19-home-trust__item {
    display: flex; align-items: center; gap: 11px; min-width: 0;
    padding: 9px clamp(10px,1.3vw,20px);
}
.f19-home-services__item + .f19-home-services__item,
.f19-home-trust__item + .f19-home-trust__item { border-left: 1px solid var(--f19-home-border); }
.f19-home-services__icon {
    display: grid; place-items: center; flex: 0 0 48px; width: 48px; height: 48px;
    border-radius: 50%; background: #e6f7f4; color: var(--f19-home-teal); font-size: 25px;
}
.f19-home-services__icon i { line-height: 1; }
.f19-home-trust__icon { flex: 0 0 48px; width: 48px; height: 48px; object-fit: contain; }
.f19-home-services__copy, .f19-home-trust__copy { min-width: 0; }
.f19-home-services__copy h3, .f19-home-trust__copy h3 {
    margin: 0 0 4px; color: var(--f19-home-ink); font-size: 16px; font-weight: 700; line-height: 1.3;
}
.f19-home-services__copy p, .f19-home-trust__copy p {
    margin: 0; color: var(--f19-home-muted); font-size: 13px; line-height: 1.4;
    overflow-wrap: anywhere;
}
@media (max-width:1199.98px) {
    .f19-home-categories__grid { grid-template-columns: repeat(3,minmax(0,1fr)); }
    .f19-home-category__media { aspect-ratio: 1.55; }
    .f19-home-services__grid { grid-template-columns: repeat(2,minmax(0,1fr)); padding: 0 12px; }
    .f19-home-services__item { padding: 14px 12px; }
    .f19-home-services__item:nth-child(odd) { border-left: 0; }
    .f19-home-services__item:nth-child(n+3) { border-top: 1px solid var(--f19-home-border); }
}
@media (max-width:767.98px) {
    .f19-home-categories__grid { grid-template-columns: repeat(2,minmax(0,1fr)); gap: 10px; }
    .f19-home-category { border-radius: 11px; }
    .f19-home-category__media { aspect-ratio: 1.4; border-radius: 10px 10px 0 0; }
    .f19-home-category__content { gap: 6px; padding: 10px 6px 11px; }
    .f19-home-category__name { font-size: 14px; }
    .f19-home-category__count { font-size: 12px; }
    .f19-home-services__grid { padding: 0 7px; }
    .f19-home-services__item { gap: 7px; padding: 11px 6px; align-items: flex-start; }
    .f19-home-services__icon { flex-basis: 34px; width: 34px; height: 34px; font-size: 19px; }
    .f19-home-services__copy h3, .f19-home-trust__copy h3 { font-size: 14px; }
    .f19-home-services__copy p, .f19-home-trust__copy p { font-size: 12px; }
    .f19-home-trust__grid { grid-template-columns: 1fr; padding: 0 12px; }
    .f19-home-trust__item { padding: 12px 4px; }
    .f19-home-trust__item + .f19-home-trust__item { border-left: 0; border-top: 1px solid var(--f19-home-border); }
    .f19-home-trust__icon { flex-basis: 40px; width: 40px; height: 40px; }
}
@media (prefers-reduced-motion: reduce) { .f19-home-category { transition: none; } }
/* Solo homepage: i testi non si selezionano; i campi editabili restano utilizzabili. */
.f19-home-page, .f19-home-page * {
    -webkit-user-select: none;
    user-select: none;
}
.f19-home-page input, .f19-home-page textarea,
.f19-home-page [contenteditable]:not([contenteditable="false"]),
.f19-home-page [contenteditable]:not([contenteditable="false"]) * {
    -webkit-user-select: text;
    user-select: text;
}

/* Banner coupon e spedizione: stesso linguaggio visivo delle nuove sezioni. */
.f19-home-promo {
    --f19-promo-ink: #07364c;
    --f19-promo-teal: #00857b;
    --f19-promo-muted: #526473;
    padding: 0 0 clamp(30px, 4vw, 54px);
}
.f19-home-promo__panel {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) auto;
    align-items: center;
    gap: 18px;
    min-width: 0;
    padding: 22px 24px;
    background: #eef9f8;
    border: 1px solid #c9e8e4;
    border-radius: 14px;
}
.f19-home-promo--shipping .f19-home-promo__panel { background: #f3faf9; }
.f19-home-promo--coupon .f19-home-promo__panel { cursor: pointer; }
.f19-home-promo__icon {
    display: grid; place-items: center;
    width: 64px; height: 64px;
    border-radius: 50%; background: #dff4f1;
    color: var(--f19-promo-teal);
    font-size: 32px; font-weight: 750; line-height: 1;
}
.f19-home-promo__icon i { line-height: 1; }
.f19-home-promo__content { min-width: 0; }
.f19-home-promo__eyebrow {
    margin: 0 0 5px;
    color: var(--f19-promo-teal);
    font-size: 11px; font-weight: 700; line-height: 1.3;
    text-transform: uppercase; letter-spacing: .095em;
}
.f19-home-promo__title {
    margin: 0 0 6px;
    color: var(--f19-promo-ink);
    font-size: clamp(18px, 1.7vw, 24px);
    font-weight: 750; line-height: 1.25;
    overflow-wrap: anywhere;
}
.f19-home-promo__text {
    margin: 0; color: var(--f19-promo-muted);
    font-size: 13px; line-height: 1.5;
}
.f19-home-promo__text strong { color: var(--f19-promo-teal); }
.f19-home-promo__actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; }
.f19-home-promo__button {
    display: inline-flex; align-items: center; justify-content: center; gap: 9px;
    min-height: 44px; padding: 10px 16px;
    color: #fff; background: var(--f19-promo-teal);
    border: 1px solid var(--f19-promo-teal); border-radius: 9px;
    font-size: 14px; font-weight: 700; line-height: 1.3;
    text-decoration: none; text-align: center;
    transition: background .15s ease, color .15s ease, border-color .15s ease;
}
.f19-home-promo__button:hover { color: #fff; background: #006a62; border-color: #006a62; }
.f19-home-promo__button--outline { color: var(--f19-promo-teal); background: transparent; }
.f19-home-promo__button--outline:hover { background: #dff4f1; color: #006a62; }
.f19-home-promo__button:focus-visible { outline: 2px solid #07364c; outline-offset: 3px; }
.f19-home-promo__threshold {
    display: flex; align-items: center; justify-content: center; gap: 10px;
    padding: 12px 16px; border: 1px solid #a9d8d2; border-radius: 10px;
    background: #fff;
}
.f19-home-promo__check {
    display: grid; place-items: center; flex: 0 0 34px;
    width: 34px; height: 34px; border-radius: 50%;
    color: var(--f19-promo-teal); background: #e6f7f4; font-weight: 750; font-size: 19px;
}
.f19-home-promo__threshold small {
    display: block; color: var(--f19-promo-muted); font-weight: 700;
    font-size: 10px; line-height: 1.3; letter-spacing: .035em;
}
.f19-home-promo__threshold strong {
    display: block; color: var(--f19-promo-teal); font-weight: 750; font-size: 24px; line-height: 1.2;
}
@media (max-width: 991.98px) {
    .f19-home-promo__panel { grid-template-columns: 54px minmax(0,1fr); gap: 12px 15px; padding: 18px; }
    .f19-home-promo__icon { width: 54px; height: 54px; font-size: 27px; align-self: start; }
    .f19-home-promo__actions, .f19-home-promo__threshold { grid-column: 2; justify-self: start; }
}
@media (max-width: 575.98px) {
    .f19-home-promo__panel { grid-template-columns: 42px minmax(0,1fr); gap: 12px; padding: 14px; border-radius: 12px; }
    .f19-home-promo__icon { width: 42px; height: 42px; font-size: 22px; }
    .f19-home-promo__title { font-size: 18px; }
    .f19-home-promo__eyebrow { font-size: 10px; }
    .f19-home-promo__text { font-size: 12px; }
    .f19-home-promo__actions { grid-column: 1 / -1; width: 100%; }
    .f19-home-promo__button { flex: 1; padding: 10px 9px; font-size: 13px; }
    .f19-home-promo__threshold { grid-column: 1 / -1; width: 100%; padding: 10px; }
    .f19-home-promo__threshold strong { font-size: 21px; }
}
@media (prefers-reduced-motion: reduce) { .f19-home-promo__button { transition: none; } }
</style>
@endsection

@section('content')
    <main class="main f19-home-page">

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
        @if(count($categories))
            @php
                $f19HomeCategoryImages = [
                    'vitamine-e-integratori' => 'vitamine-e-integratori.webp',
                    'salute-e-bellezza' => 'salute-e-bellezza.webp',
                    'igiene-dentale' => 'igiene-dentale.webp',
                    'prima-infanzia' => 'prima-infanzia.webp',
                    'farmaci' => 'farmaci.webp',
                    'trattamento-per-capelli' => 'trattamento-per-capelli.webp',
                ];
            @endphp
            <section class="f19-home-categories" aria-labelledby="f19-home-categories-title">
                <div class="container">
                    <div class="site-heading-inline">
                        <h2 class="site-title" id="f19-home-categories-title">Categorie in evidenza</h2>
                    </div>
                    <div class="f19-home-categories__grid">
                        @foreach($categories as $category)
                            @php
                                $f19HomeCategoryImage = $f19HomeCategoryImages[\Illuminate\Support\Str::slug($category->name)] ?? null;
                            @endphp
                            <a class="f19-home-category" href="/shop-grid/{{$category->token}}">
                                <div class="f19-home-category__media{{ $f19HomeCategoryImage ? '' : ' f19-home-category__media--fallback' }}">
                                    <img src="{{ $f19HomeCategoryImage ? asset('img/home-categories/' . $f19HomeCategoryImage) : asset('/storage-admin/' . $category->image) }}"
                                         alt="" loading="lazy" decoding="async">
                                </div>
                                <div class="f19-home-category__content">
                                    <h3 class="f19-home-category__name">{{$category->name}}</h3>
                                    <p class="f19-home-category__count">{{$category->products_count}} Prodotti</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
        <!-- category area end-->

        <!-- feature area -->
        <section class="f19-home-services" aria-label="Servizi Farmacia19">
            <div class="container">
                <div class="f19-home-services__grid">
                    <div class="f19-home-services__item">
                        <span class="f19-home-services__icon" aria-hidden="true"><i class="fal fa-truck"></i></span>
                        <div class="f19-home-services__copy"><h3>Spedizione gratuita</h3><p>Ordini superiori a €49,90</p></div>
                    </div>
                    <div class="f19-home-services__item">
                        <span class="f19-home-services__icon" aria-hidden="true"><i class="fal fa-sync"></i></span>
                        <div class="f19-home-services__copy"><h3>Resi</h3><p>Resi entro 14 giorni</p></div>
                    </div>
                    <div class="f19-home-services__item">
                        <span class="f19-home-services__icon" aria-hidden="true"><i class="fal fa-wallet"></i></span>
                        <div class="f19-home-services__copy"><h3>Pagamenti sicuri</h3><p>100% pagamenti sicuri</p></div>
                    </div>
                    <div class="f19-home-services__item">
                        <span class="f19-home-services__icon" aria-hidden="true"><i class="fal fa-headset"></i></span>
                        <div class="f19-home-services__copy"><h3>Supporto</h3><p>Chatta con noi</p></div>
                    </div>
                </div>
            </div>
        </section>
        <!-- feature area end -->
        @auth
            <section class="f19-home-promo f19-home-promo--coupon" aria-labelledby="f19-coupon-title">
                <div class="container">
                    <div class="f19-home-promo__panel" onclick="window.location.href='/coupon'">
                        <span class="f19-home-promo__icon" aria-hidden="true">%</span>
                        <div class="f19-home-promo__content">
                            <p class="f19-home-promo__eyebrow">Coupon esclusivi</p>
                            <h2 class="f19-home-promo__title" id="f19-coupon-title">Scopri tutti i coupon a te riservati!</h2>
                            <p class="f19-home-promo__text">Approfitta delle promozioni disponibili e risparmia sui tuoi acquisti.</p>
                        </div>
                        <div class="f19-home-promo__actions">
                            <a class="f19-home-promo__button" href="/coupon" onclick="event.stopPropagation();">Scopri i coupon <span aria-hidden="true">→</span></a>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="f19-home-promo f19-home-promo--coupon" aria-labelledby="f19-coupon-title">
                <div class="container">
                    <div class="f19-home-promo__panel" onclick="window.location.href='/register'">
                        <span class="f19-home-promo__icon" aria-hidden="true">%</span>
                        <div class="f19-home-promo__content">
                            <p class="f19-home-promo__eyebrow">Vantaggi esclusivi</p>
                            <h2 class="f19-home-promo__title" id="f19-coupon-title">Accedi ai tuoi sconti esclusivi</h2>
                            <p class="f19-home-promo__text">Accedi al tuo account oppure registrati gratuitamente per scoprire coupon e promozioni riservate ai nostri clienti.</p>
                        </div>
                        <div class="f19-home-promo__actions">
                            <a class="f19-home-promo__button f19-home-promo__button--outline" href="/login?redirect={{ urlencode('/coupon') }}" onclick="event.stopPropagation();">Accedi</a>
                            <a class="f19-home-promo__button" href="/register?redirect={{ urlencode('/coupon') }}" onclick="event.stopPropagation();">Registrati gratis <span aria-hidden="true">→</span></a>
                        </div>
                    </div>
                </div>
            </section>
        @endauth

        <!-- small banner -->
        <section class="f19-home-trust" aria-label="I nostri valori">
            <div class="container">
                <div class="f19-home-trust__grid">
                    <div class="f19-home-trust__item">
                        <img class="f19-home-trust__icon" src="{{ asset('img/home-trust/professionalita.webp') }}" alt="" loading="lazy" decoding="async">
                        <div class="f19-home-trust__copy"><h3>Professionalità</h3><p>Rapporto di massima disponibilità con i clienti</p></div>
                    </div>
                    <div class="f19-home-trust__item">
                        <img class="f19-home-trust__icon" src="{{ asset('img/home-trust/affidabilita.webp') }}" alt="" loading="lazy" decoding="async">
                        <div class="f19-home-trust__copy"><h3>Affidabilità</h3><p>Garantisce sempre un livello di servizio elevato</p></div>
                    </div>
                    <div class="f19-home-trust__item">
                        <img class="f19-home-trust__icon" src="{{ asset('img/home-trust/salute.webp') }}" alt="" loading="lazy" decoding="async">
                        <div class="f19-home-trust__copy"><h3>Al servizio della salute</h3><p>Con i migliori prodotti sul mercato e al miglior prezzo</p></div>
                    </div>
                </div>
            </div>
        </section>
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

        <section class="f19-home-promo f19-home-promo--shipping" aria-labelledby="f19-shipping-title">
            <div class="container">
                <div class="f19-home-promo__panel">
                    <span class="f19-home-promo__icon" aria-hidden="true"><i class="fal fa-truck"></i></span>
                    <div class="f19-home-promo__content">
                        <p class="f19-home-promo__eyebrow">Spedizione gratuita</p>
                        <h2 class="f19-home-promo__title" id="f19-shipping-title">Ricevi il tuo ordine senza costi di spedizione</h2>
                        <p class="f19-home-promo__text">La spedizione è gratuita per tutti gli ordini superiori a <strong>€ 49,90</strong>.</p>
                    </div>
                    <div class="f19-home-promo__threshold">
                        <span class="f19-home-promo__check" aria-hidden="true">✓</span>
                        <div><small>Spedizione gratuita da</small><strong>€ 49,90</strong></div>
                    </div>
                </div>
            </div>
        </section>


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
