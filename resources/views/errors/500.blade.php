@extends('layouts.app', ['title' => __('Algo deu errado')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 500]) }}</p>
        <h1>{{ __('Algo deu errado') }}</h1>
        <p>{{ __('Ocorreu um erro interno. Tente novamente em instantes.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
