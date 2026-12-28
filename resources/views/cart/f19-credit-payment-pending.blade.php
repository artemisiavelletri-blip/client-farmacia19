@extends('master')
@section('content')
<main class="main">
    <div class="container py-5">
        <div class="mx-auto p-4 bg-white border rounded-4" style="max-width:560px">
            <h2 class="mb-3">Pagamento in verifica</h2>
            @if(session('error'))<div class="alert alert-warning">{{ session('error') }}</div>@endif
            @if($attempt->verified_at)
                <p>Il pagamento è stato confermato. Stiamo verificando la registrazione dell'ordine.</p>
            @else
                <p>Il pagamento non è ancora confermato. Il carrello è conservato.
                @if(!empty($attempt->credit_deferred))
                    Il credito non è ancora stato scalato.
                @else
                    Il credito è riservato.
                @endif
                Non effettuare un secondo pagamento.</p>
            @endif
            <form method="post" action="{{ route('f19.credit.verify',$attempt->request_id) }}" class="mt-3">@csrf
                <button class="theme-btn w-100" type="submit">Verifica pagamento</button>
            </form>
            @if(!$attempt->verified_at && !$attempt->capture_started_at)
                <form method="post" action="{{ route('f19.credit.cancel',$attempt->request_id) }}" class="mt-3">@csrf
                    <button class="btn btn-outline-secondary w-100" type="submit">Annulla pagamento</button>
                </form>
            @endif
            <p class="mt-3 mb-0 text-muted">Riferimento: {{ $attempt->request_id }}</p>
        </div>
    </div>
</main>
@endsection
