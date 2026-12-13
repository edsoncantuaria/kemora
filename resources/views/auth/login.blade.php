@extends('layouts.app', ['title' => 'Entrar', 'hideGlobalErrors' => true])

@section('content')
    <div class="auth" x-data="{ email: @js(old('email', '')), password: '' }">
        <div class="text-center mb-4">
            <div class="eyebrow" style="justify-content:center;">Bem-vindo de volta</div>
            <h1 style="font-size:18px;">Entre no seu fluxo</h1>
            <p class="muted mt-2">O quadro do mês, os recibos e o portal do inquilino esperam por você.</p>
        </div>

        <div class="card auth-card">
            <nav class="auth-tabs" aria-label="Acesso">
                <a href="{{ route('login') }}" class="ativo" aria-current="page">Entrar</a>
                <a href="{{ route('register') }}">Criar conta</a>
                <a href="{{ route('password.request') }}">Recuperar senha</a>
            </nav>

            <form method="POST" action="{{ route('login') }}" class="stack" style="gap:14px;">
                @csrf
                <div class="field">
                    <label for="email">E-mail</label>
                    <input class="input" id="email" name="email" type="email" x-model="email" required autofocus autocomplete="email" placeholder="voce@exemplo.com">
                    @error('email') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password">Senha</label>
                    <input class="input" id="password" name="password" type="password" x-model="password" required autocomplete="current-password" placeholder="Sua senha">
                    @error('password') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <label class="check-item">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Manter conectado neste navegador</span>
                </label>

                <button type="submit" class="btn btn-block">Entrar</button>
                <button type="button" class="btn btn-sec btn-block" @click="email = 'demo@zelo.example'; password = 'senha-demo-1234'; window.zeloToast('Credencial de demonstração preenchida.');">
                    Preencher conta de demonstração
                </button>
            </form>
        </div>

        <p class="muted text-center mt-3" style="font-size:13px;">
            Demonstração: <b>demo@zelo.example</b> · <b>senha-demo-1234</b>
        </p>
    </div>
@endsection
