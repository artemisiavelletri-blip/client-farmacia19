@php
    $f19Current = max(1, (int) $products->currentPage());
    $f19Last = max(1, (int) $products->lastPage());
    $f19Pages = array_values(array_unique(array_filter([1, $f19Current - 1, $f19Current, $f19Current + 1, $f19Last], fn($p) => $p >= 1 && $p <= $f19Last)));
    sort($f19Pages);
@endphp
<nav class="f19-page-nav" aria-label="Paginazione prodotti" @if($f19Last <= 1) hidden @endif>
    <p class="f19-page-status">Pagina {{ number_format($f19Current, 0, ',', '.') }} di {{ number_format($f19Last, 0, ',', '.') }}</p>
    <div class="f19-page-links">
        @if($products->onFirstPage())<span class="f19-page-link f19-page-disabled" aria-disabled="true">‹</span>@else<a class="f19-page-link" href="{{ $products->previousPageUrl() }}" aria-label="Pagina precedente">‹</a>@endif
        @foreach($f19Pages as $i => $p)
            @if($i > 0 && $p > $f19Pages[$i-1] + 1)<span class="f19-page-ellipsis" aria-hidden="true">…</span>@endif
            @if($p === $f19Current)<span class="f19-page-link is-current" aria-current="page">{{ $p }}</span>@else<a class="f19-page-link" href="{{ $products->url($p) }}" aria-label="Pagina {{ $p }}">{{ $p }}</a>@endif
        @endforeach
        @if($products->hasMorePages())<a class="f19-page-link" href="{{ $products->nextPageUrl() }}" aria-label="Pagina successiva">›</a>@else<span class="f19-page-link f19-page-disabled" aria-disabled="true">›</span>@endif
    </div>
</nav>
