@extends('master')

@section('content')

    <main class="main">

        <!-- shop-area -->
        <div class="shop-area bg py-90">
            <div class="container">
                <div class="row category-title">
                    <h3>{{$category->name}}</h3>
                </div>
                <div class="row">
                    <div class="col-lg-3">
                        <div class="shop-sidebar">
                            <div class="shop-widget">
                                <div class="shop-search-form">
                                    <h4 class="shop-widget-title">Cerca Prodotto</h4>
                                    <div class="form-group">
                                        <input type="text" class="form-control mobile-hidden" id="search" placeholder="Cerca" value="{{ $search ?? '' }}">
                                        <div class="search-content">
                                            <input type="text" class="form-control mobile-show" id="searchMobile" name="search" placeholder="Cerca" value="{{ $search ?? '' }}">
                                            <button class="search-btn" id="search-btn-mobile"><i class="far fa-search" style="margin-top: 5px;"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>                            
                            <div class="shop-widget filters mobile-hidden">
                                <h4 class="shop-widget-title">Sotto Categorie</h4>
                                <ul class="shop-category-list">
                                    <li>
                                        <a data-id="0" @class(['active' => (int) request('sub_category', 0) === 0])>Tutte<span>({{ $categoryProductCount }})</span></a>
                                    </li>
                                    @foreach($subcategory as $sub)
                                        <li>
                                            <a
                                                data-id="{{$sub->id}}" @class(['active' => (int) request('sub_category', 0) === (int) $sub->id])>
                                                {{ $sub->name }}
                                                <span>({{ $subcategoryCounts->get($sub->id, 0) }})</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="shop-widget filters mobile-hidden">
                                <h4 class="shop-widget-title">Brands</h4>
                                <ul class="shop-checkbox-list">
                                    @foreach($categoryBrands as $brand)
                                        <div class="form-check">
                                            <input class="form-check-input brand-checkbox"
                                                   type="checkbox"
                                                   value="{{ $brand->id }}"
                                                   id="brand{{ $brand->id }}"
                                                   {{ in_array($brand->id, request('brands', [])) ? 'checked' : '' }}>
                                            <label for="brand{{ $brand->id }}">
                                                {{ $brand->name }} ({{ $brandCounts->get($brand->id, 0) }})
                                            </label>
                                        </div>
                                    @endforeach                                 
                                </ul>
                            </div>
                            <button id="show-filters" class="btn btn-md btn-outline-secondary mb-15 mobile-show" style="width:100%">Mostra Filtri</button>
                            <button id="reset-filters" class="btn btn-md btn-outline-secondary" style="width:100%">Azzera filtri</button>

                            <div class="shop-widget-banner mt-30 mb-50 mobile-hidden">
                                <div class="banner-img" style="background-image:url({{asset('img/product/free_shipping.png')}})"></div>
                                <div class="banner-content">
                                    <h6>SPEDIZIONI <span>VELOCI</span></h6>
                                    <h4>1-2 Giorni</h4>
                                    <h6>SPEDIZIONI <span>GRATUITE</span></h6>
                                    <h4>Per ordini superiori ai €49,90</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-9">
                        <div class="shop-item-wrap item-4">
                            <div class="row g-4">
                                <div id="products-filter-error" class="alert alert-warning d-none" role="alert">Non è stato possibile aggiornare i prodotti. Riprova.</div>
                                <div id="products-wrapper">
                                    @include('products.partials', ['products' => $products])
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mobile-show">
                        <div class="shop-widget-banner mt-30 mb-50">
                            <div class="banner-img" style="background-image:url({{asset('img/product/free_shipping.png')}})"></div>
                            <div class="banner-content">
                                <h6>SPEDIZIONI <span>VELOCI</span></h6>
                                <h4>1-2 Giorni</h4>
                                <h6>SPEDIZIONI <span>GRATUITE</span></h6>
                                <h4>Per ordini superiori ai €49,90</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- shop-area end -->

    </main>

@endsection

@section('js')

    <script type="text/javascript">
        let searchTimer = null;
        let pendingProducts = null;
        let productRequestVersion = 0;

        function updateProducts(scrollToTop = false) {
            clearTimeout(searchTimer);
            const version = ++productRequestVersion;
            if (pendingProducts) pendingProducts.abort();

            const params = new URLSearchParams();
            const search = $('#search').val().trim();
            const subCategory = $('.shop-category-list a.active').data('id');
            if (search) params.set('search', search);
            if (subCategory) params.set('sub_category', subCategory);
            $('.brand-checkbox:checked').each(function () { params.append('brands[]', $(this).val()); });

            const queryString = params.toString();
            const requestParams = new URLSearchParams(queryString);
            requestParams.set('_partial', '1');
            $('#products-filter-error').addClass('d-none');
            $('#products-wrapper').attr('aria-busy', 'true');
            pendingProducts = $.ajax({
                url: window.location.pathname,
                data: requestParams.toString(),
                dataType: 'html'
            }).done(function (html, status, xhr) {
                if (version !== productRequestVersion) return;
                if (xhr.getResponseHeader('X-Farmacia19-Partial') !== 'products') {
                    $('#products-filter-error').removeClass('d-none');
                    return;
                }
                $('#products-wrapper').html(html);
                history.replaceState(null, '', window.location.pathname + (queryString ? '?' + queryString : ''));
                if (scrollToTop) $('html, body').stop(true).animate({scrollTop: 0}, 200);
            }).fail(function (_, status) {
                if (version === productRequestVersion && status !== 'abort') {
                    $('#products-filter-error').removeClass('d-none');
                }
            }).always(function () {
                if (version === productRequestVersion) {
                    pendingProducts = null;
                    $('#products-wrapper').removeAttr('aria-busy');
                }
            });
        }

        $('#search').on('input', function () {
            $('#searchMobile').val(this.value);
            clearTimeout(searchTimer);
            // Ignora anche eventuali risposte di una ricerca ormai superata.
            ++productRequestVersion;
            if (pendingProducts) pendingProducts.abort();
            searchTimer = setTimeout(updateProducts, 350);
        });
        $('#searchMobile').on('input', function () { $('#search').val(this.value); });
        $('#search-btn-mobile').on('click', function () { updateProducts(); });
        $('#searchMobile').on('keypress', function (e) {
            if (e.which === 13) { e.preventDefault(); updateProducts(); }
        });
        $('.shop-category-list a').on('click', function (e) {
            e.preventDefault();
            $('.shop-category-list a').removeClass('active');
            $(this).addClass('active');
            updateProducts();
        });
        $('.brand-checkbox').on('change', function () { updateProducts(); });
        $('#reset-filters').on('click', function () {
            $('#search, #searchMobile').val('');
            $('.brand-checkbox').prop('checked', false);
            $('.shop-category-list a').removeClass('active').filter('[data-id="0"]').addClass('active');
            updateProducts(true);
        });

        $('#show-filters').on('click',function(){
            if($('.filters').hasClass('mobile-hidden')){
                $('.filters').removeClass('mobile-hidden');
                $('#show-filters').text('Nascondi Filtri');
            } else {
                $('.filters').addClass('mobile-hidden');
                $('#show-filters').text('Mostra Filtri');
            }
        })
    </script>
@endsection