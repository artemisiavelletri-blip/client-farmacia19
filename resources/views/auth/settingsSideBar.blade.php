@php
    $customer19 = auth()->user();
    $menu19 = [
        ['user-profile','Profilo','user'],
        ['billing-address','Indirizzo di fatturazione','file-alt'],
        ['shipping-address','Indirizzi di spedizione','map-marker-alt'],
        ['payment-method','Metodi di pagamento','credit-card'],
        ['wallet','Il mio saldo','wallet'],
        ['logout','Esci','sign-out-alt'],
    ];
    if (\Illuminate\Support\Facades\Schema::hasTable('f19_gift_cards')) {
        array_splice($menu19,5,0,[['gift-cards','Le mie Gift Card','gift']]);
    }
    $active19 = match(true) {
        request()->is('settings/*/billing','settings/billing-address') => 1,
        request()->is('settings/*/shipping*','settings/shipping-address') => 2,
        request()->is('settings/payment-method') => 3,
        request()->is('settings/wallet') => 4,
        request()->is('settings/gift-cards') && isset($menu19[5]) && $menu19[5][0]==='gift-cards' => 5,
        default => 0
    };
@endphp
<aside class="fa19-side">
    <div class="fa19-id">
        <span aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string)$customer19->name),0,1).mb_substr(trim((string)$customer19->surname),0,1)) }}</span>
        <div><strong>{{ $customer19->name }} {{ $customer19->surname }}</strong><small>{{ $customer19->email }}</small></div>
    </div>
    <details open>
        <summary>{{ $menu19[$active19][1] }} <i class="fas fa-chevron-down" aria-hidden="true"></i></summary>
        <nav aria-label="Impostazioni account">
            @foreach($menu19 as $index19 => [$path19,$label19,$icon19])
                @if($path19 === 'logout' && \Illuminate\Support\Facades\Schema::hasTable('f19_gift_cards'))
                    <a href="{{ url('/settings/gift-cards') }}#riscatta"><i class="fas fa-ticket-alt" aria-hidden="true"></i>Riscatta Gift Card<i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                @endif
                @if($path19 === 'logout')
                    <a href="{{ url('/privacy-policy') }}#cookie-policy" data-f19-cookie-open>
                        <i class="fas fa-shield-alt" aria-hidden="true"></i>Preferenze privacy<i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </a>
                @endif
                <a href="{{ $path19 === 'logout' ? '/logout' : '/settings/'.$path19 }}" @if($active19 === $index19) aria-current="page" @endif>
                    <i class="fas fa-{{ $icon19 }}" aria-hidden="true"></i>{{ $label19 }}<i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            @endforeach
        </nav>
    </details>
</aside>
<script>
(() => {
    const menu=document.currentScript.previousElementSibling.querySelector('details');
    const small=matchMedia('(max-width:991px)');
    const sync=()=>menu.open=!small.matches;
    sync();
    small.addEventListener?.('change',sync);
})();
</script>
