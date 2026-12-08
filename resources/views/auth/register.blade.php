@extends('layouts.app', ['title' => 'Criar conta', 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <div class="text-center mb-4">
            <div class="eyebrow" style="justify-content:center;">Comece em um minuto</div>
            <h1 style="font-size:30px;">Criar conta</h1>
            <p class="muted mt-2">Cadastre-se para organizar seus imóveis, competências e recibos.</p>
        </div>

        <div class="card auth-card">
            <nav class="auth-tabs" aria-label="Acesso">
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}" class="ativo" aria-current="page">Criar conta</a>
                <a href="{{ route('password.request') }}">Esqueci a senha</a>
            </nav>

            <form method="POST" action="{{ route('register') }}" class="stack" style="gap:14px;">
                @csrf
                <div class="field">
                    <label for="name">Seu nome</label>
                    <input class="input" id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Ex.: Marina Costa">
                    @error('name') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="email">E-mail</label>
                    <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="voce@exemplo.com">
                    @error('email') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password">Senha</label>
                    <input class="input" id="password" name="password" type="password" required minlength="10" autocomplete="new-password" placeholder="Mínimo de 10 caracteres">
                    @error('password') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirme a senha</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-block">Criar conta</button>
            </form>
        </div>
    </div>
@endsection
