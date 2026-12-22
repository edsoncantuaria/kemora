@extends('layouts.app', ['title' => __('Recuperar senha'), 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <h1>{{ __('Recuperar senha') }}</h1>
        <p>{{ __('Informe o e-mail da conta para receber o link de redefinição.') }}</p>
        <form method="POST" action="{{ route('password.email') }}" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            <x-field :label="__('E-mail')" for="email" name="email">
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" data-required autofocus autocomplete="email">
            </x-field>
            <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __('Enviar link') }}</button>
        </form>
        <div class="auth-links"><a href="{{ route('login') }}">{{ __('Voltar para entrar') }}</a></div>
    </div>
@endsection
