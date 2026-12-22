@extends('layouts.app', ['title' => __('Acesso negado')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 403]) }}</p>
        <h1>{{ __('Acesso negado') }}</h1>
        <p>{{ __('Esta conta não tem acesso a este endereço.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
