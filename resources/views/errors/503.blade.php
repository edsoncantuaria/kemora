@extends('layouts.app', ['title' => __('Em manutenção')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 503]) }}</p>
        <h1>{{ __('Em manutenção') }}</h1>
        <p>{{ __('O sistema volta em instantes.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
