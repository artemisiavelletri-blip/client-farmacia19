<link rel="stylesheet" href="{{ asset('css/f19-cookie-consent.css') }}?v=3">
<script
    src="{{ asset('js/f19-cookie-consent.js') }}?v=12"
    defer
    id="f19-cookie-config"
    data-version="{{ config('f19-cookies.version') }}"
    data-days="{{ config('f19-cookies.days', 185) }}"
    data-analytics="{{ config('f19-cookies.analytics_enabled', false) ? '1' : '0' }}"
    data-gtm="{{ config('f19-cookies.gtm_id') }}"
    data-endpoint="/cookie-preferences"
    data-safe-page="{{ request()->routeIs('index') && !auth()->check() && !request()->getQueryString() ? '1' : '0' }}"
></script>
@if(config('f19-analytics.enabled', false))
    <script
        id="f19-statistics-config"
        src="{{ asset('js/f19-anonymous-statistics.js') }}?v=6"
        data-personal="{{ config('f19-analytics.personal_enabled', false) && auth()->check() && auth()->user()->role === 'user' ? '1' : '0' }}"
        data-csrf="{{ auth()->check() ? csrf_token() : '' }}"
        defer
    ></script>
@endif

@if(request()->routeIs('index'))
    <link rel="stylesheet" href="{{ asset('css/f19-home-layout-stability.css') }}?v=4">
    <script src="{{ asset('js/f19-home-layout-stability.js') }}?v=4" defer></script>
@endif
