@extends('master')
@section('content')
<main class="main">
    <div class="login-area py-90"><div class="container"><div class="col-md-7 col-lg-5 mx-auto"><div class="login-form">
        <div class="login-header"><img src="{{ asset('/img/logo/logo.png') }}" alt="Farmacia19"><h4 class="mt-3">{{ $pending['existing_id'] ? 'Collega il tuo account Google' : 'Completa la registrazione' }}</h4></div>
        @if($errors->any())
            <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        <form method="POST" action="{{ route('google.complete') }}">
            @csrf
            <div class="form-group"><label>Email Google verificata</label><input class="form-control" value="{{ $pending['email'] }}" readonly></div>
            @if($pending['existing_id'])
                <p class="mb-3">Hai già un account Farmacia19. Conferma la tua password per collegarlo a Google. Ti verrà richiesta soltanto questa volta.</p>
                <div class="form-group"><label>Password Farmacia19</label><div style="position:relative"><input id="google-link-password" name="password" type="password" autocomplete="current-password" class="form-control" required style="padding-right:48px"><button type="button" aria-label="Mostra password" aria-pressed="false" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#7186a3;" onclick="var p=document.getElementById('google-link-password');var visible=p.type==='password';p.type=visible?'text':'password';this.setAttribute('aria-pressed',String(visible));this.setAttribute('aria-label',visible?'Nascondi password':'Mostra password');this.querySelector('i').className=visible?'fas fa-eye-slash':'fas fa-eye';"><i class="fas fa-eye" aria-hidden="true"></i></button></div></div>
                <a href="/forgot-password" class="forgot-pass">Ho dimenticato la password</a>
            @else
                <div class="form-group"><label>Nome</label><input name="name" class="form-control" value="{{ old('name', $pending['name']) }}" required maxlength="255" autocomplete="given-name"></div>
                <div class="form-group"><label>Cognome</label><input name="surname" class="form-control" value="{{ old('surname', $pending['surname']) }}" required maxlength="255" autocomplete="family-name"></div>
                <div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="google-terms" name="terms_service" value="1" required><label class="form-check-label" for="google-terms">Accetto i <a href="/terms-of-service" target="_blank" rel="noopener">termini di servizio</a> e ho letto la <a href="/privacy-policy" target="_blank" rel="noopener">privacy policy</a>.</label></div>
            @endif
            <button type="submit" class="theme-btn w-100 mt-3">{{ $pending['existing_id'] ? 'Collega e accedi' : 'Crea account e accedi' }}</button>
        </form>
        <div class="login-footer"><a href="/login">Torna al login</a></div>
    </div></div></div></div>
</main>
@endsection
