@extends('layouts.app', ['title' => __('Muitas tentativas')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 429]) }}</p>
        <h1>{{ __('Muitas tentativas') }}</h1>
        <p>{{ __('Aguarde um instante antes de tentar de novo.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
