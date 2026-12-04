@php
    $tp = $footerTrustpilotStats ?? null;
@endphp
<style>
.f19-review-badge { display:block; box-sizing:border-box; width:100%; max-width:245px; margin:20px 0 0; padding:16px; border:1px solid #dce5df; border-radius:12px; background:#fff; color:#173c31 !important; text-decoration:none !important; line-height:1.45; }
.f19-review-badge:hover { border-color:#00875a; box-shadow:0 3px 12px rgba(0,0,0,.08); }
.f19-review-badge:focus-visible { outline:2px solid #00875a; outline-offset:3px; }
.f19-review-title { display:block; font-size:14px; font-weight:700; margin-bottom:8px; }
.f19-review-stars { display:flex; gap:4px; max-width:180px; margin:8px 0; }
.f19-review-star { display:block; flex:1; min-width:0; aspect-ratio:1; border-radius:2px; overflow:hidden; background:linear-gradient(to right,#00b67a 0%,#00b67a var(--fill),#dcdce6 var(--fill),#dcdce6 100%); }
.f19-review-star svg { display:block; width:100%; height:100%; }
.f19-review-score { display:block; font-size:13px; color:#173c31; }
.f19-review-date { display:block; font-size:11px; color:#59665f; margin-top:5px; }
.f19-review-link { display:block; color:#146b4d; font-size:12px; font-weight:600; margin-top:9px; }
</style>
<a class="f19-review-badge" href="https://it.trustpilot.com/review/farmacia19.it" target="_blank" rel="noopener noreferrer">
    <span class="f19-review-title">Le opinioni dei nostri clienti</span>
    @if($tp)
        <span class="f19-review-stars" aria-hidden="true">
            @for($i = 0; $i < 5; $i++)
                <span class="f19-review-star" style="--fill:{{ round(max(0, min(1, (float) $tp->trust_score - $i)) * 100, 2) }}%">
                    <svg viewBox="0 0 46 46" xmlns="http://www.w3.org/2000/svg" focusable="false">
                        <path d="M23 5 L27.5 18 L41 18 L30 26 L34 40 L23 31.5 L12 40 L16 26 L5 18 L18.5 18 Z" fill="#fff"/>
                    </svg>
                </span>
            @endfor
        </span>
        <span class="f19-review-score"><strong>{{ number_format((float) $tp->trust_score, 1, ',', '') }} su 5</strong> · {{ number_format((int) $tp->total_reviews, 0, ',', '.') }} {{ (int) $tp->total_reviews === 1 ? 'recensione' : 'recensioni' }}</span>
        <span class="f19-review-date">Rilevazione del {{ \Illuminate\Support\Carbon::parse($tp->verified_at)->timezone('Europe/Rome')->format('d/m/Y') }}</span>
    @endif
    <span class="f19-review-link">Leggi le recensioni su Trustpilot ↗</span>
</a>
