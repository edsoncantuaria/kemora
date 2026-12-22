@extends('layouts.app', ['title' => __('Página não encontrada')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 404]) }}</p>
        <h1>{{ __('Página não encontrada') }}</h1>
        <p>{{ __('O endereço não existe ou mudou de lugar.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
