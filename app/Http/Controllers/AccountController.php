<?php

namespace App\Http\Controllers;

use App\Rules\Cpf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.current_password' => __('A senha atual não confere.'),
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('status', __('Senha atualizada.'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'cpf' => ['nullable', 'string', 'max:14', new Cpf],
            'city' => ['nullable', 'string', 'max:120'],
            'pix_key' => ['nullable', 'string', 'max:140'],
        ]);

        $request->user()->update($data);

        return back()->with('status', __('Dados atualizados.'));
    }

    public function regenerateApiToken(Request $request): RedirectResponse
    {
        $plain = Str::random(48);
        $request->user()->forceFill(['api_token' => hash('sha256', $plain)])->save();

        return back()->with('status', __('Novo token de API gerado. Copie agora: ele não será exibido de novo.'))
            ->with('api_token_plain', $plain);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => __('A senha não confere.'),
        ]);

        $user = $request->user();

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('Sua conta foi apagada.'));
    }
}
