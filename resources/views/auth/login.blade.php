@extends('layouts.app', ['title' => __('Entrar'), 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <h1>{{ __('Entrar') }}</h1>
        <p>{{ __('O mês, os recibos e o portal do inquilino em um só lugar.') }}</p>
        <form method="POST" action="{{ route('login') }}" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            <x-field :label="__('E-mail')" for="email" name="email">
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" data-required autofocus autocomplete="email">
            </x-field>
            <x-field :label="__('Senha')" for="password" name="password">
                <input class="input" id="password" name="password" type="password" data-required autocomplete="current-password">
            </x-field>
            <x-check name="remember" :checked="(bool) old('remember')" :label="__('Manter conectado neste navegador')" />
            <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __('Entrar') }}</button>
        </form>
        <div class="auth-links">
            <a href="{{ route('register') }}">{{ __('Criar conta') }}</a>
            <a href="{{ route('password.request') }}">{{ __('Recuperar senha') }}</a>
        </div>
    </div>
@endsection
