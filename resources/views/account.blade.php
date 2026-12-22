@extends('layouts.app', ['title' => __('Conta')])

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('Conta') }}</h1>
            <p>{{ __('Os dados do perfil aparecem nos recibos e no Pix copia e cola.') }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn"><x-icon name="log-out" :size="16" />{{ __('Sair da conta') }}</button>
        </form>
    </div>

    <div class="grid-2">
        <section class="sheet sheet-pad">
            <div class="sheet-head"><h2>{{ __('Perfil de quem aluga') }}</h2></div>
            <form method="POST" action="{{ route('account.profile') }}" class="stack-sm" novalidate>
                @csrf
                @method('PUT')
                <x-field :label="__('Nome completo')" for="name" name="name">
                    <input id="name" name="name" type="text" class="input" data-required value="{{ old('name', $user->name) }}">
                </x-field>
                <x-field label="CPF" for="cpf" name="cpf">
                    <input id="cpf" name="cpf" type="text" class="input tnum" inputmode="numeric" value="{{ old('cpf', $user->cpf) }}" @input="$el.value = window.kemoraMasks.cpf($el.value)" placeholder="000.000.000-00">
                </x-field>
                <x-field :label="__('E-mail')" for="email">
                    <input id="email" type="email" class="input" value="{{ $user->email }}" readonly>
                </x-field>
                <x-field :label="__('Cidade')" for="city" name="city">
                    <input id="city" name="city" type="text" class="input" value="{{ old('city', $user->city) }}">
                </x-field>
                <x-field :label="__('Chave Pix para receber')" for="pix_key" name="pix_key" :hint="__('Gera o Pix copia e cola no portal do inquilino e no recebimento.')">
                    <input id="pix_key" name="pix_key" type="text" class="input" value="{{ old('pix_key', $user->pix_key) }}" placeholder="{{ __('E-mail, CPF, telefone ou chave aleatória') }}">
                </x-field>
                <div><button type="submit" class="btn btn-primary">{{ __('Salvar perfil') }}</button></div>
            </form>
        </section>

        <div class="stack">
            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('Alterar senha') }}</h2></div>
                <form method="POST" action="{{ route('account.password') }}" class="stack-sm" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field :label="__('Senha atual')" for="current_password" name="current_password">
                        <input id="current_password" name="current_password" type="password" class="input" data-required autocomplete="current-password">
                    </x-field>
                    <x-field :label="__('Nova senha (mínimo de 10 caracteres)')" for="password" name="password">
                        <input id="password" name="password" type="password" class="input" data-required minlength="10" autocomplete="new-password">
                    </x-field>
                    <x-field :label="__('Confirmar nova senha')" for="password_confirmation">
                        <input id="password_confirmation" name="password_confirmation" type="password" class="input" data-required data-match="password" autocomplete="new-password">
                    </x-field>
                    <div><button type="submit" class="btn">{{ __('Alterar senha') }}</button></div>
                </form>
            </section>

            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('API e backup') }}</h2></div>
                @if (session('api_token_plain'))
                    <div class="notice notice-ok" style="margin-bottom:10px;">
                        <x-icon name="key-round" />
                        <div style="min-width:0">
                            <b>{{ __('Token novo (exibido uma única vez):') }}</b>
                            <div class="pix-code" tabindex="0" aria-label="{{ __('Token de API') }}">{{ session('api_token_plain') }}</div>
                            <button type="button" class="btn btn-sm" data-copy-text="{{ session('api_token_plain') }}"><x-icon name="copy" :size="14" />{{ __('Copiar token') }}</button>
                        </div>
                    </div>
                @endif
                <p class="muted small">{{ __('A API versionada em /api/v1 dá acesso de leitura aos dados desta conta.') }}</p>
                <div class="row" style="margin-top:10px;">
                    <button type="button" class="btn" @click="$dispatch('kemora-confirm', {
                        title: @js(__('Gerar novo token?')),
                        message: @js(__('O token anterior deixa de funcionar imediatamente.')),
                        confirmLabel: @js(__('Gerar token')),
                        action: @js(route('account.api-token')),
                        trigger: $el
                    })">{{ __('Gerar token de API') }}</button>
                    <a href="{{ route('export.csv') }}" class="btn">{{ __('Exportar CSV') }}</a>
                    <a href="{{ route('export.backup') }}" class="btn">{{ __('Backup JSON') }}</a>
                </div>
            </section>

            <section class="sheet sheet-pad" x-data="modal({{ $errors->has('password') && old('_method') === 'DELETE' ? 'true' : 'false' }})">
                <div class="row-between">
                    <div>
                        <h3>{{ __('Excluir conta') }}</h3>
                        <p class="muted small">{{ __('Apaga imóveis, contratos, despesas e recibos de forma permanente.') }}</p>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" @click="show($el)">{{ __('Excluir conta') }}</button>
                </div>
                <x-modal id="delete-title" :title="__('Excluir a conta?')" alert>
                    <p>{{ __('A exclusão é permanente. Baixe o backup antes para guardar os recibos. Digite a senha para confirmar.') }}</p>
                    <form method="POST" action="{{ route('account.destroy') }}" class="stack-sm" novalidate>
                        @csrf
                        @method('DELETE')
                        <x-field :label="__('Senha')" for="delete_password" name="password">
                            <input id="delete_password" name="password" type="password" class="input" data-required data-autofocus autocomplete="current-password">
                        </x-field>
                        <div class="modal-foot">
                            <button type="button" class="btn" @click="hide()">{{ __('Cancelar') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('Excluir conta') }}</button>
                        </div>
                    </form>
                </x-modal>
            </section>
        </div>
    </div>
@endsection
