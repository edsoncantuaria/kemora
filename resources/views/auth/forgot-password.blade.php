@extends('layouts.app', ['title' => 'Esqueci minha senha', 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <div class="text-center mb-4">
            <div class="eyebrow" style="justify-content:center;">Recuperar acesso</div>
            <h1 style="font-size:18px;">Esqueci minha senha</h1>
            <p class="muted mt-2">Informe seu e-mail para receber o link de redefinição.</p>
        </div>

        <div class="card auth-card">
            <nav class="auth-tabs" aria-label="Acesso">
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}">Criar conta</a>
                <a href="{{ route('password.request') }}" class="ativo" aria-current="page">Esqueci a senha</a>
            </nav>

            <form method="POST" action="{{ route('password.email') }}" class="stack" style="gap:14px;">
                @csrf
                <div class="field">
                    <label for="email">E-mail</label>
                    <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="voce@exemplo.com">
                    @error('email') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn btn-block">Enviar link</button>
            </form>
        </div>
    </div>
@endsection
