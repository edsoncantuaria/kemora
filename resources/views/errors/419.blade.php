@extends('layouts.app', ['title' => __('Sessão expirada')])

@section('content')
    <div class="auth">
        <p>{{ __('Erro :code', ['code' => 419]) }}</p>
        <h1>{{ __('Sessão expirada') }}</h1>
        <p>{{ __('Atualize a página e envie o formulário novamente.') }}</p>
        <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
    </div>
@endsection
