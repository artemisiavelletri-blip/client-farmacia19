@extends('master')

@section('css')
<style>
.f19-password-wrap { position: relative; }
.f19-password-wrap input { padding-right: 52px !important; }
.f19-password-wrap.f19-password-register input { padding-right: 94px !important; }
.f19-password-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border: 0; background: transparent; color: #7186a3; cursor: pointer; z-index: 11; }
.f19-password-register .f19-password-toggle { right: 48px; }
.f19-password-toggle:focus-visible { outline: 2px solid #03a297; border-radius: 4px; }
</style>
@endsection

@section('content')

    <main class="main">

        <!-- login area -->
        <div class="login-area py-90">
            <div class="container">
                <div class="col-md-7 col-lg-5 mx-auto">
                    <div class="login-form">
                        <div class="login-header">
                            <img src="{{ asset('/img/logo/logo.png') }}" alt="">
                        </div>
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session()->has('success'))
                            <div class="alert alert-success">
                                {{ session()->get('success') }}
                            </div>
                        @endif
                        <form action="/login" method="POST">
                            @csrf
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" class="form-control" placeholder="Email" name="email">
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <div class="f19-password-wrap">
                                <input type="password" class="form-control" placeholder="Password" name="password" id="f19-password" autocomplete="current-password">
                                <button type="button" class="f19-password-toggle" aria-label="Mostra password" aria-controls="f19-password" aria-pressed="false" onclick="var p=document.getElementById('f19-password'); var visible=p.type==='password'; p.type=visible?'text':'password'; this.setAttribute('aria-pressed',String(visible)); this.setAttribute('aria-label',visible?'Nascondi password':'Mostra password'); this.querySelector('i').className=visible?'fas fa-eye-slash':'fas fa-eye';">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mb-4 align-right">
                                <a href="/forgot-password" class="forgot-pass">Ho dimenticato la password</a>
                            </div>
                            <div class="d-flex align-items-center">
                                <button type="submit" class="theme-btn"><i class="far fa-sign-in"></i> Accedi</button>
                            </div>
                        </form>
                        @include('auth.google-button', ['registration' => false])
                        <div class="login-footer">
                            <p>Non hai un account? <a href="/register">Registrati.</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- login area end -->

    </main>
@endsection