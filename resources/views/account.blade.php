@extends('layouts.app', ['title' => 'Conta'])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Conta e backup</div>
            <h1>{{ $user->name }}</h1>
            <p class="page-lead">Seus dados aparecem nos recibos e no Pix copia e cola — mantenha-os certos.</p>
        </div>
        <div class="head-actions">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sec btn-sm">Sair da conta</button>
            </form>
        </div>
    </div>

    <div class="grid-2 grid-2--start">
        <section class="card card-pad">
            <div class="card-head">
                <h2>Perfil da locadora</h2>
            </div>
            <form method="POST" action="{{ route('account.profile') }}" class="stack" style="gap:14px;" x-data="{ cpf: @js(old('cpf', $user->cpf ?? '')) }">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="acc-nome">Nome completo</label>
                    <input id="acc-nome" name="name" type="text" class="input" required value="{{ old('name', $user->name) }}">
                </div>

                <div class="field">
                    <label for="acc-cpf">CPF</label>
                    <input id="acc-cpf" name="cpf" type="text" class="input" inputmode="numeric" x-model="cpf" @input="cpf = window.zeloMasks.cpf($event.target.value)" placeholder="000.000.000-00">
                </div>

                <div class="field">
                    <label for="acc-email">E-mail</label>
                    <input id="acc-email" type="email" class="input" value="{{ $user->email }}" readonly>
                </div>

                <div class="field">
                    <label for="acc-cidade">Cidade</label>
                    <input id="acc-cidade" name="city" type="text" class="input" value="{{ old('city', $user->city) }}" placeholder="Ex.: Belo Horizonte">
                </div>

                <div class="field">
                    <label for="acc-pix">Chave Pix para receber</label>
                    <input id="acc-pix" name="pix_key" type="text" class="input" value="{{ old('pix_key', $user->pix_key) }}" placeholder="E-mail, CPF, telefone ou chave aleatória">
                    <span class="hint">Usada para gerar o Pix copia e cola no portal do inquilino e no recebimento.</span>
                </div>

                <div>
                    <button type="submit" class="btn">Salvar perfil</button>
                </div>
            </form>
        </section>

        <div class="stack">
            <section class="card card-pad">
                <div class="card-head">
                    <h2>Alterar senha</h2>
                </div>
                <form method="POST" action="{{ route('account.password') }}" class="stack" style="gap:14px;">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label for="current_password">Senha atual</label>
                        <input id="current_password" name="current_password" type="password" class="input" required autocomplete="current-password">
                    </div>

                    <div class="field">
                        <label for="password">Nova senha (mín. 10 caracteres)</label>
                        <input id="password" name="password" type="password" class="input" required minlength="10" autocomplete="new-password">
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirmar nova senha</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="input" required minlength="10" autocomplete="new-password">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-sec">Alterar senha</button>
                    </div>
                </form>
            </section>

            <section class="card card-pad" x-data="{ openDelete: false }">
                <div class="card-head">
                    <h2>Exportar e backup</h2>
                </div>
                <div class="row">
                    <a href="{{ route('export.csv') }}" class="btn btn-sec">Exportar CSV</a>
                    <a href="{{ route('export.backup') }}" class="btn btn-sec">Backup JSON</a>
                </div>

                <hr class="hr">

                <div class="row-between">
                    <div>
                        <b style="font-size:14.5px;">Excluir conta</b>
                        <p class="muted" style="font-size:13px;">Apaga imóveis, contratos, despesas e recibos de forma permanente.</p>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" @click="openDelete = true">Excluir…</button>
                </div>

                <div x-show="openDelete" x-cloak @keydown.escape.window="openDelete = false">
                    <div class="modal-backdrop" @click.self="openDelete = false">
                        <div class="modal-box" role="alertdialog" aria-modal="true" aria-labelledby="exc-titulo">
                            <div class="modal-head">
                                <h2 id="exc-titulo">Excluir a conta?</h2>
                                <button type="button" class="modal-close" @click="openDelete = false" aria-label="Fechar">×</button>
                            </div>
                            <p style="font-size:14.5px;">Esta ação é permanente. Faça um backup antes se quiser guardar os recibos. Digite sua senha para confirmar.</p>
                            <form method="POST" action="{{ route('account.destroy') }}" class="stack mt-3" style="gap:14px;">
                                @csrf
                                @method('DELETE')
                                <div class="field">
                                    <label for="delete_password">Sua senha</label>
                                    <input id="delete_password" name="password" type="password" class="input" required autocomplete="current-password">
                                </div>
                                <div class="modal-foot" style="margin-top:4px;">
                                    <button type="button" class="btn btn-sec" @click="openDelete = false">Cancelar</button>
                                    <button type="submit" class="btn btn-danger">Excluir conta</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
