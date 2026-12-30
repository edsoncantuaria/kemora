<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Receipt;
use App\Services\TenantIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantConfirmationController extends Controller
{
    /** Recebe a confirmação no mesmo endereço assinado e devolve o conteúdo pedido. */
    public function receipt(Request $request, Receipt $receipt, TenantIdentity $identity): RedirectResponse
    {
        return $this->confirm($request, $receipt->competency->contract, $identity);
    }

    public function contract(Request $request, Contract $contract, TenantIdentity $identity): RedirectResponse
    {
        return $this->confirm($request, $contract, $identity);
    }

    private function confirm(Request $request, Contract $contract, TenantIdentity $identity): RedirectResponse
    {
        $data = $request->validate(
            ['identity' => ['required', 'string', 'max:255']],
            ['identity.required' => __('Preencha este campo.')],
        );

        if (! $identity->matches($contract, $data['identity'])) {
            return redirect($request->fullUrl())->withErrors(['identity' => __('O dado informado não confere com o cadastro.')]);
        }

        $request->session()->regenerate();
        $identity->remember($contract);

        return redirect($request->fullUrl());
    }
}
