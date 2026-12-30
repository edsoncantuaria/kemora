@extends('layouts.app', ['title' => __('Confirmar identidade'), 'hideGlobalErrors' => true])

@section('content')
    @php
        $prompt = match ($kind) {
            'document' => __('Últimos 4 dígitos do CPF ou CNPJ do inquilino'),
            'phone' => __('Últimos 4 dígitos do telefone do inquilino'),
            'email' => __('E-mail do inquilino cadastrado no contrato'),
            'pin' => __('PIN de 6 dígitos informado por quem aluga'),
            default => null,
        };
    @endphp
    <div class="auth">
        <h1>{{ __('Confirmar identidade') }}</h1>
        <p class="issuer">
            {{ __('Link enviado por :name pela Kemora.', ['name' => $issuer]) }}
            @if ($validUntil) {{ __('Válido até :date.', ['date' => $validUntil->format('d/m/Y')]) }} @endif
        </p>

        @if ($prompt)
            <form method="POST" action="{{ request()->fullUrl() }}" class="sheet sheet-pad stack-sm" novalidate>
                @csrf
                <x-field :label="$prompt" for="identity" name="identity">
                    <input id="identity" name="identity" class="input" data-required autofocus autocomplete="off"
                           @if ($kind === 'email') type="email" @else type="text" inputmode="numeric" maxlength="{{ $kind === 'pin' ? 6 : 4 }}" @endif>
                </x-field>
                <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __('Ver documento') }}</button>
            </form>
        @else
            <div class="sheet sheet-pad">
                <p>{{ __('Este link ainda não pode ser aberto. Peça a :name para compartilhar o link novamente.', ['name' => $issuer]) }}</p>
            </div>
        @endif
    </div>
@endsection
