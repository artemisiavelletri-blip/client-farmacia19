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
            @if(!empty($pending['code_hash']))
                <p class="mb-3">Ti abbiamo inviato un codice di verifica via email. Il codice scade dopo 10 minuti.</p>
                <div class="form-group"><label for="google-code">Codice di verifica</label><input id="google-code" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div>
            @endif
            @if(!$pending['existing_id'])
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
