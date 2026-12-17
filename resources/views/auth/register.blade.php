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


        <!-- register area -->
        <div class="login-area py-100">
            <div class="container">
                <div class="col-md-5 mx-auto">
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
                        <form id="registerForm" action="{{ asset('/register') }}" method="POST">
                            @csrf
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="user_type" id="privateUser" value="0" {{ old('user_type', '0') == '0' ? 'checked' : '' }}>
                                <label class="form-check-label" for="privateUser">
                                    Registrati come privato
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="user_type" value="1" id="companyUser" {{ old('user_type') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="companyUser">
                                    Registrati come azienda
                                </label>
                            </div>
                            <div class="login-footer">                         
                            </div>
                            <div class="privateUser{{ old('user_type', '0') == '1' ? ' hidden' : '' }}">                                
                                <p>Dati personali</p>                                
                                <div class="form-group">
                                    <input type="text" class="form-control required-private" placeholder="Nome" name="private_name" value="{{ old('private_name') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control required-private" placeholder="Cognome" name="private_surname" value="{{ old('private_surname') }}">
                                </div>
                            </div>
                            <div class="companyUser{{ old('user_type', '0') == '1' ? '' : ' hidden' }}">                                
                                <p>Dati aziendali</p>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Ragione Sociale" name="company_society" value="{{ old('company_society') }}">
                                </div>                                
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Nome" name="company_name" value="{{ old('company_name') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Cognome" name="company_surname" value="{{ old('company_surname') }}">
                                </div>
                            </div>
                            <p>Dati account</p>
                            <div class="form-group">
                                <input type="email" class="form-control" placeholder="Email" name="email" value="{{ old('email') }}">
                            </div>
                            <div class="form-group f19-password-wrap f19-password-register" style="position: relative;">
                                <input type="password"
                                       class="form-control"
                                       placeholder="Password"
                                       name="password" id="f19-password" autocomplete="new-password">
                                <button type="button" class="f19-password-toggle" aria-label="Mostra password" aria-controls="f19-password" aria-pressed="false" onclick="var p=document.getElementById('f19-password'); var visible=p.type==='password'; p.type=visible?'text':'password'; this.setAttribute('aria-pressed',String(visible)); this.setAttribute('aria-label',visible?'Nascondi password':'Mostra password'); this.querySelector('i').className=visible?'fas fa-eye-slash':'fas fa-eye';">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>

                                <div class="password-info" tabindex="0"
                                     role="button"
                                     aria-label="Mostra i requisiti della password"
                                     aria-expanded="false">

                                    <i class="fa fa-info-circle" aria-hidden="true"></i>

                                    <div class="password-tooltip">
                                        <strong>La password deve contenere:</strong>
                                        <ul>
                                            <li>Almeno 8 caratteri</li>
                                            <li>Una lettera maiuscola</li>
                                            <li>Una lettera minuscola</li>
                                            <li>Un numero</li>
                                            <li>Un carattere speciale</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="companyUser{{ old('user_type', '0') == '1' ? '' : ' hidden' }}">
                                <p>Indirizzo di fatturazione</p>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Codice Fiscale" name="company_cf" value="{{ old('company_cf') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Patita Iva" name="company_pi" value="{{ old('company_pi') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control company-sdi" placeholder="Codice Univoco SDI" name="company_sdi" value="{{ old('company_sdi') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control company-pec" placeholder="Indirizzo PEC" name="company_pec" value="{{ old('company_pec') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Indirizzo e Numero Civico" name="company_address" value="{{ old('company_address') }}">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control" placeholder="Note Indirizzo" name="company_note" value="{{ old('company_note') }}">
                                </div>
                                <div class="form-group row">
                                    <div class="col-8">
                                        <div class="form-group position-relative width-100">
                                            <input type="text" id="cityInput1" name="cityInput3" class="form-control city-autocomplete required-company" placeholder="Scrivi la città..." value="{{ old('cityInput3') }}">
                                            <input type="hidden" name="company_city_id" id="birthCityId" value="{{ old('company_city_id') }}">
                                            <ul class="dropdown-menu"></ul>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <input type="text" class="form-control required-company" placeholder="CAP" name="company_cap" value="{{ old('company_cap') }}">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control required-company" placeholder="Telefono" name="company_phone" value="{{ old('company_phone') }}">
                                </div>
                                <p>Indirizzo di spedizione</p>
                                <div class="form-check">
                                    <input type="hidden" name="company_check_second_address" value="0">
                                    <input class="form-check-input" type="checkbox" value="1" id="addressCheckCompany" name="company_check_second_address" {{ old('company_check_second_address', '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="addressChek">
                                        Uguale a indirizzo di fatturazione
                                    </label>
                                </div>
                                <div class="notSameCompany hidden">
                                    <div class="form-group">
                                        <input type="text" class="form-control required-company" placeholder="Ragione Sociale" name="company_second_society" value="{{ old('company_second_society') }}">
                                    </div>
                                    <div class="form-group">
                                        <input type="text" class="form-control required-company" placeholder="Indirizzo e Numero Civico" name="company_second_address" value="{{ old('company_second_address') }}">
                                    </div>
                                    <div class="form-group">
                                        <input type="text" class="form-control" placeholder="Note Indirizzo" name="company_second_note" value="{{ old('company_second_note') }}">
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-8">
                                            <div class="form-group position-relative width-100">
                                                <input type="text" id="cityInput2" name="cityInput4" class="form-control city-autocomplete required-company" placeholder="Scrivi la città..." value="{{ old('cityInput4') }}">
                                                <input type="hidden" name="company_second_city_id" id="residenceCityId" value="{{ old('company_second_city_id') }}">
                                                <ul class="dropdown-menu"></ul>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <input type="text" class="form-control required-company" placeholder="CAP" name="company_second_cap" value="{{ old('company_second_cap') }}">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <input type="text" class="form-control required-company" placeholder="Telefono" name="company_second_phone" value="{{ old('company_second_phone') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="form-check form-group">
                                <input class="form-check-input required-company" type="checkbox" value="1" id="agree" name="terms_service" required>
                                <label class="form-check-label" for="agree">
                                   Accetto i <a href="#">Terms Of Service.</a>
                                </label>
                            </div>
                            <div class="d-flex align-items-center">
                                <button type="submit" class="theme-btn"><i class="far fa-paper-plane"></i> Registrati</button>
                            </div>
                        </form>
                        @include('auth.google-button', ['registration' => true])
                        <div class="login-footer">
                            <p>Hai già un account? <a href="/login">Accedi.</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- register area end -->
        
    </main>
@endsection
@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            /* =========================================================
                AUTOCOMPLETE CITTA'
            ========================================================= */
            function setupCityAutocomplete(input, hidden) {

                const dropdown = input.parentElement.querySelector('.dropdown-menu');

                let selected = null;
                let timeout = null;

                input.addEventListener('input', () => {

                    clearTimeout(timeout);

                    const term = input.value.trim();

                    selected = null;
                    hidden.value = '';

                    if (term.length < 2) {
                        dropdown.style.display = 'none';
                        return;
                    }

                    timeout = setTimeout(() => {

                        fetch(`/cities/search?q=${encodeURIComponent(term)}`)
                            .then(res => res.json())
                            .then(data => {

                                dropdown.innerHTML = '';

                                if (data.length === 0) {
                                    dropdown.style.display = 'none';
                                    return;
                                }

                                data.forEach(city => {

                                    const li = document.createElement('li');

                                    li.textContent = city.name;
                                    li.style.padding = '8px';
                                    li.style.cursor = 'pointer';

                                    li.addEventListener('click', () => {

                                        input.value = city.name;
                                        hidden.value = city.id;

                                        selected = city.name;

                                        dropdown.style.display = 'none';
                                    });

                                    dropdown.appendChild(li);
                                });

                                dropdown.style.display = 'block';
                            })
                            .catch(err => {
                                console.error(err);
                            });

                    }, 300);
                });

                input.addEventListener('blur', () => {

                    setTimeout(() => {

                        if (!selected) {
                            input.value = '';
                            hidden.value = '';
                        }

                        dropdown.style.display = 'none';

                    }, 150);
                });

                document.addEventListener('click', e => {

                    if (!e.target.closest('.form-group')) {
                        dropdown.style.display = 'none';
                    }
                });
            }

            document.querySelectorAll('.city-autocomplete').forEach(input => {

                const hidden = input.parentElement.querySelector('input[type="hidden"]');

                if (hidden) {
                    setupCityAutocomplete(input, hidden);
                }
            });


            /* =========================================================
                FORM
            ========================================================= */

            const form = document.getElementById('registerForm');

            if (!form) return;

            const privateRadio = document.getElementById('privateUser');
            const companyRadio = document.getElementById('companyUser');

            const privateBox = document.querySelector('.privateUser');
            const companyBoxes = document.querySelectorAll('.companyUser');

            const privateCheck = document.getElementById('addressChek');
            const companyCheck = document.getElementById('addressCheckCompany');

            const privateShipping = document.querySelector('.notSame');
            const companyShipping = document.querySelector('.notSameCompany');



            /* =========================================================
                TOGGLE UTENTE
            ========================================================= */

            function toggleUserType() {

                if (privateRadio.checked) {

                    privateBox.classList.remove('hidden');
                    companyBoxes.forEach(box => box.classList.add('hidden'));

                } else {

                    privateBox.classList.add('hidden');
                    companyBoxes.forEach(box => box.classList.remove('hidden'));
                }
            }

            privateRadio.addEventListener('change', toggleUserType);
            companyRadio.addEventListener('change', toggleUserType);

            toggleUserType();



            /* =========================================================
                TOGGLE SHIPPING
            ========================================================= */

            function toggleShipping(checkbox, container) {

                if (!checkbox || !container) return;

                if (checkbox.checked) {
                    container.classList.add('hidden');
                } else {
                    container.classList.remove('hidden');
                }
            }

            privateCheck?.addEventListener('change', () => {
                toggleShipping(privateCheck, privateShipping);
            });

            companyCheck?.addEventListener('change', () => {
                toggleShipping(companyCheck, companyShipping);
            });

            toggleShipping(privateCheck, privateShipping);
            toggleShipping(companyCheck, companyShipping);



            /* =========================================================
                ERRORI
            ========================================================= */

            function showError(input, message = 'Campo richiesto') {

                input.classList.add('is-invalid');

                const existing =
                    input.parentNode.querySelector('.invalid-feedback');

                if (existing) return;

                const error = document.createElement('div');

                error.className = 'invalid-feedback';
                error.textContent = message;

                input.parentNode.appendChild(error);
            }

            function clearError(input) {

                input.classList.remove('is-invalid');

                const feedback =
                    input.parentNode.querySelector('.invalid-feedback');

                if (feedback) {
                    feedback.remove();
                }
            }



            /* =========================================================
                SUBMIT
            ========================================================= */

            form.addEventListener('submit', (e) => {

                e.preventDefault();

                let valid = true;

                form.querySelectorAll('.is-invalid')
                    .forEach(el => clearError(el));



                /* ---------- SEMPRE OBBLIGATORI ---------- */

                form.querySelectorAll('.required-always').forEach(input => {

                    if (!input.value.trim()) {

                        showError(input);

                        valid = false;
                    }
                });



                /* ---------- PRIVATO ---------- */

                if (privateRadio.checked) {

                    form.querySelectorAll('.required-private')
                        .forEach(input => {

                            if (!input.offsetParent) return;

                            if (input.type === 'hidden') return;

                            if (!input.value.trim()) {

                                showError(input);

                                valid = false;
                            }
                        });
                }



                /* ---------- AZIENDA ---------- */

                if (companyRadio.checked) {

                    form.querySelectorAll('.required-company')
                        .forEach(input => {

                            if (!input.offsetParent) return;

                            if (!input.value.trim()) {

                                showError(input);

                                valid = false;
                            }
                        });

                    const pec = form.querySelector('.company-pec');
                    const sdi = form.querySelector('.company-sdi');

                    if ((!pec?.value.trim()) && (!sdi?.value.trim())) {

                        if (pec) {
                            showError(pec, 'Inserisci PEC o SDI');
                        }

                        if (sdi) {
                            showError(sdi, 'Inserisci PEC o SDI');
                        }

                        valid = false;
                    }
                }



                /* ---------- BLOCCA ---------- */

                if (!valid) {

                    $('.preloader').hide();

                    form.querySelector('.is-invalid')
                        ?.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });

                    return;
                }



                /* ---------- SUBMIT REALE ---------- */

                HTMLFormElement.prototype.submit.call(form);
            });



            /* =========================================================
                CLEAR ERROR LIVE
            ========================================================= */

            form.querySelectorAll('input, select, textarea')
                .forEach(input => {

                    input.addEventListener('input', () => {
                        clearError(input);
                    });

                    input.addEventListener('change', () => {
                        clearError(input);
                    });
                });

        });
        document.addEventListener('DOMContentLoaded', function () {

            document.querySelectorAll('.password-info').forEach(function(info) {

                info.addEventListener('click', function(e) {
                    e.stopPropagation();

                    const isActive = this.classList.contains('active');

                    document.querySelectorAll('.password-info').forEach(function(el) {
                        el.classList.remove('active');
                        el.setAttribute('aria-expanded', 'false');
                    });

                    if (!isActive) {
                        this.classList.add('active');
                        this.setAttribute('aria-expanded', 'true');
                    }
                });

                info.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.click();
                    }
                });

            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('.password-info')) {
                    document.querySelectorAll('.password-info').forEach(function(el) {
                        el.classList.remove('active');
                        el.setAttribute('aria-expanded', 'false');
                        el.blur();
                    });
                }
            });

        });
    </script>
@endsection