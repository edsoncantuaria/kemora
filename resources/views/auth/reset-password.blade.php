@extends('layouts.app', ['title' => __('Definir nova senha'), 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <h1>{{ __('Definir nova senha') }}</h1>
        <p>{{ __('Mínimo de 10 caracteres.') }}</p>
        <form method="POST" action="{{ route('password.update') }}" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field :label="__('E-mail')" for="email" name="email">
                <input class="input" id="email" name="email" type="email" value="{{ old('email', $email) }}" data-required autocomplete="email">
            </x-field>
            <x-field :label="__('Nova senha')" for="password" name="password">
                <input class="input" id="password" name="password" type="password" data-required minlength="10" autofocus autocomplete="new-password">
            </x-field>
            <x-field :label="__('Confirmar nova senha')" for="password_confirmation">
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" data-required data-match="password" autocomplete="new-password">
            </x-field>
            <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __('Salvar nova senha') }}</button>
        </form>
    </div>
@endsection
