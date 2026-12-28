@extends('master')
@section('css')
@include('gift-cards.style')
@endsection
@section('content')
<main class="gc-page">
    <div class="container">
        <section class="gc-card mx-auto" style="max-width:640px">
            <div class="gc-hero mb-4">
                <div class="d-flex justify-content-between align-items-center">
                    <strong>FARMACIA19</strong>
                    <i class="far fa-gift" aria-hidden="true"></i>
                </div>
                <div><small>GIFT CARD DIGITALE</small><h2 class="mt-2">Regala il benessere.</h2></div>
            </div>
            <h1>Gift Card Farmacia19</h1>
            <p>Le Gift Card non sono ancora disponibili per l'acquisto. Torna a trovarci presto.</p>
            <a class="gc-btn mt-3" href="{{ route('f19.gift.account') }}#riscatta">Hai già una Gift Card? Riscattala</a>
        </section>
    </div>
</main>
@endsection
