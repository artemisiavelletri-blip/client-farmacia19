@extends('master')

@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-account.css') }}?v={{ filemtime(public_path('css/f19-account.css')) }}">
@endsection
@section('content')

    <main class="main">


        <!-- user dashboard -->
        <div class="user-area fa19-area">
            <div class="container">
                <header class="fa19-title"><h1>Il mio account</h1>
                    <p>Gestisci i tuoi dati, gli indirizzi e i metodi di pagamento.</p>
                </header>
                <div class="row">
                    <div class="col-lg-3">
                        @include('auth.settingsSideBar')
                    </div>
                    <div class="col-lg-9">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if(session('error'))<div class="alert alert-warning">{{ session('error') }}</div>@endif
                        @if (session()->has('success'))
                            <div class="alert alert-success">
                                {{ session()->get('success') }}
                            </div>
                        @endif
                        <div class="user-wrapper">
    <section class="user-card">
        <h2 class="user-card-title">I miei dati</h2>
        <form action="/settings/edit-user-profile" method="POST">
            @csrf
            <div class="row">
                @foreach(['name'=>'Nome','surname'=>'Cognome','email'=>'Email'] as $field19=>$caption19)
                    <div class="{{ $field19 === 'email' ? 'col-12' : 'col-md-6' }} form-group">
                        <label for="profile-{{ $field19 }}">{{ $caption19 }}</label>
                        <input id="profile-{{ $field19 }}" class="form-control" type="{{ $field19 === 'email' ? 'email' : 'text' }}" name="{{ $field19 }}" value="{{ old($field19, auth()->user()->{$field19}) }}">
                    </div>
                @endforeach
            </div>
            <button type="submit" class="fa19-save"><i class="far fa-save" aria-hidden="true"></i> Salva modifiche</button>
        </form>
    </section>
    <section class="user-card">
        <h2 class="user-card-title">Password e sicurezza</h2>
        <form action="/settings/update-password" method="POST">
            @csrf
            <div class="row">
                @foreach(['old_password'=>'Password attuale','new_password'=>'Nuova password','new_password_confirmation'=>'Ripeti nuova password'] as $field19=>$caption19)
                    <div class="{{ $field19 === 'old_password' ? 'col-12' : 'col-md-6' }} form-group">
                        <label for="profile-{{ $field19 }}">{{ $caption19 }}</label>
                        <div class="fa19-password">
                            <input id="profile-{{ $field19 }}" class="form-control" type="password" name="{{ $field19 }}" autocomplete="{{ $field19 === 'old_password' ? 'current-password' : 'new-password' }}">
                            <button type="button" aria-controls="profile-{{ $field19 }}" aria-label="Mostra password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="fa19-save"><i class="fas fa-key" aria-hidden="true"></i> Cambia password</button>
        </form>
    </section>
    <form class="fa19-danger" id="delete-account-form" action="/delete-account" method="POST">
        @csrf
        <strong><i class="far fa-trash-alt" aria-hidden="true"></i> Chiusura account</strong>
        <button type="button" class="button-delete-user">Elimina account</button>
    </form>
</div>
</div></div></div></div>
<!-- user dashboard end -->

    </main>

@endsection

@section('js')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.querySelectorAll('.fa19-password button').forEach(button=>{
            button.addEventListener('click',()=>{
                const input=button.previousElementSibling;
                const reveal=input.type==='password';
                input.type=reveal?'text':'password';
                button.setAttribute('aria-pressed',String(reveal));
                button.setAttribute('aria-label',reveal?'Nascondi password':'Mostra password');
                button.firstElementChild.className=reveal?'far fa-eye-slash':'far fa-eye';
            });
        });
        $('.button-delete-user').on('click',function(){
        Swal.fire({
            title: 'Sei sicuro?',
            text: "Questa azione è irreversibile ed eliminerà definitivamente il tuo account!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sì, elimina account!',
            cancelButtonText: 'Annulla'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#delete-account-form').submit(); // invia il form solo se confermato
            }
        });
    });
    </script>

@endsection