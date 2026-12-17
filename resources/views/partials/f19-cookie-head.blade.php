<link rel="stylesheet" href="{{ asset('css/f19-cookie-consent.css') }}?v=1">
<script
    src="{{ asset('js/f19-cookie-consent.js') }}?v=1"
    defer
    id="f19-cookie-config"
    data-version="{{ config('f19-cookies.version') }}"
    data-days="{{ config('f19-cookies.days', 185) }}"
    data-analytics="{{ config('f19-cookies.analytics_enabled', false) ? '1' : '0' }}"
    data-gtm="{{ config('f19-cookies.gtm_id') }}"
    data-endpoint="{{ url('/cookie-preferences') }}"
    data-safe-page="{{ request()->routeIs('index') && !auth()->check() && !request()->getQueryString() ? '1' : '0' }}"
></script>
