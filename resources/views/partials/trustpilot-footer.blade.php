@php
    $tp = $footerTrustpilotStats ?? null;
@endphp

<style>
.f19-review-badge {
    display:block;
    box-sizing:border-box;
    width:100%;
    max-width:260px;
    margin:22px 0 0;
    padding:0;
    background:transparent !important;
    border:0 !important;
    box-shadow:none !important;
    color:#ffffff !important;
    text-decoration:none !important;
    line-height:1.45;
}
.f19-review-badge:hover {
    opacity:.96;
}
.f19-review-badge:focus-visible {
    outline:2px solid #00b67a;
    outline-offset:4px;
    border-radius:6px;
}
.f19-review-title {
    display:block;
    font-size:14px;
    font-weight:700;
    margin-bottom:10px;
    color:#ffffff;
}
.f19-review-stars {
    display:flex;
    gap:4px;
    max-width:182px;
    margin:0 0 10px;
}
.f19-review-star {
    display:block;
    flex:1;
    min-width:0;
    aspect-ratio:1;
    border-radius:2px;
    overflow:hidden;
    background:linear-gradient(to right,#00b67a 0%,#00b67a var(--fill),#d9d9e3 var(--fill),#d9d9e3 100%);
}
.f19-review-star svg {
    display:block;
    width:100%;
    height:100%;
}
.f19-review-score {
    display:block;
    font-size:16px;
    color:#ffffff;
    margin-bottom:8px;
}
.f19-review-score strong {
    color:#ffffff;
    font-weight:700;
}
.f19-review-brand {
    display:flex;
    align-items:center;
    gap:8px;
    color:#ffffff;
    font-size:23px;
    font-weight:600;
    margin-bottom:10px;
}
.f19-review-brand svg {
    width:26px;
    height:26px;
    flex:0 0 26px;
}
.f19-review-link {
    display:inline-block;
    color:#b6d5df !important;
    font-size:13px;
    font-weight:600;
}
.f19-review-link:hover {
    color:#8ee3c3 !important;
}
</style>

<a class="f19-review-badge" href="https://it.trustpilot.com/review/farmacia19.it" target="_blank" rel="noopener noreferrer" aria-label="Leggi le recensioni di Farmacia19 su Trustpilot">
    <span class="f19-review-title">Le opinioni dei nostri clienti</span>

    @if($tp)
        <span class="f19-review-stars" aria-hidden="true">
            @for($i = 0; $i < 5; $i++)
                <span class="f19-review-star" style="--fill:{{ round(max(0, min(1, (float) $tp->trust_score - $i)) * 100, 2) }}%">
                    <svg viewBox="0 0 46 46" xmlns="http://www.w3.org/2000/svg" focusable="false" aria-hidden="true">
                        <path d="M23 5 L27.5 18 L41 18 L30 26 L34 40 L23 31.5 L12 40 L16 26 L5 18 L18.5 18 Z" fill="#fff"/>
                    </svg>
                </span>
            @endfor
        </span>

        <span class="f19-review-score">
            <strong>{{ number_format((float) $tp->trust_score, 1, ',', '') }} su 5</strong> · {{ number_format((int) $tp->total_reviews, 0, ',', '.') }} {{ (int) $tp->total_reviews === 1 ? 'recensione' : 'recensioni' }}
        </span>
    @endif

    <span class="f19-review-brand">
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <path fill="#00b67a" d="M12 0l2.755 8.477h8.914l-7.209 5.236 2.754 8.477L12 16.955 4.786 22.19l2.759-8.477L.331 8.477h8.914z"/>
        </svg>
        <span>Trustpilot</span>
    </span>

    <span class="f19-review-link">Leggi tutte le recensioni ↗</span>
</a>
