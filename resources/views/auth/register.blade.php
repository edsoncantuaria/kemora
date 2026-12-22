@extends('layouts.app', ['title' => __('Criar conta'), 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <h1>{{ __('Criar conta') }}</h1>
        <p>{{ __('Depois do cadastro, o primeiro imóvel entra em poucos passos.') }}</p>
        <form method="POST" action="{{ route('register') }}" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            <x-field :label="__('Nome')" for="name" name="name">
                <input class="input" id="name" name="name" type="text" value="{{ old('name') }}" data-required autofocus autocomplete="name">
            </x-field>
            <x-field :label="__('E-mail')" for="email" name="email">
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" data-required autocomplete="email">
            </x-field>
            <x-field :label="__('Senha')" for="password" name="password" :hint="__('Mínimo de 10 caracteres.')">
                <input class="input" id="password" name="password" type="password" data-required minlength="10" autocomplete="new-password">
            </x-field>
            <x-field :label="__('Confirmar senha')" for="password_confirmation">
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" data-required data-match="password" autocomplete="new-password">
            </x-field>
            <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __('Criar conta') }}</button>
        </form>
        <div class="auth-links"><a href="{{ route('login') }}">{{ __('Entrar em uma conta existente') }}</a></div>
    </div>
@endsection
