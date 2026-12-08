@extends('layouts.app', ['title' => 'Definir nova senha', 'hideGlobalErrors' => true])

@section('content')
    <div class="auth">
        <div class="text-center mb-4">
            <div class="eyebrow" style="justify-content:center;">Redefinir senha</div>
            <h1 style="font-size:30px;">Definir nova senha</h1>
            <p class="muted mt-2">Escolha uma senha nova com pelo menos 10 caracteres.</p>
        </div>

        <div class="card auth-card">
            <form method="POST" action="{{ route('password.update') }}" class="stack" style="gap:14px;">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label for="email">E-mail</label>
                    <input class="input" id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">
                    @error('email') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password">Nova senha</label>
                    <input class="input" id="password" name="password" type="password" required minlength="10" autofocus autocomplete="new-password">
                    @error('password') <span class="input-err">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirme a nova senha</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-block">Salvar nova senha</button>
            </form>
        </div>
    </div>
@endsection
