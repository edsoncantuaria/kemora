<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceContractRequest;
use App\Models\ServiceContract;
use App\Services\ServiceContractRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gerador de contrato de prestação de serviços (PJ/autônomo), módulo do Kemora.
 * Modelo educacional com preview e PDF; não é contrato de locação.
 */
class ServiceContractController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $contracts = $request->user()->serviceContracts()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('contractor_name', 'like', $like)
                        ->orWhere('provider_name', 'like', $like)
                        ->orWhere('object', 'like', $like);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('service-contracts.index', [
            'contracts' => $contracts,
            'search' => $search,
            'warning' => ServiceContractRenderer::WARNING,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('service-contracts.form', [
            'contract' => null,
            'warning' => ServiceContractRenderer::WARNING,
            'providerName' => $user->name,
            'providerDocument' => $user->cpf ?? '',
            'providerCity' => $user->city ?? '',
        ]);
    }

    public function store(ServiceContractRequest $request): RedirectResponse
    {
        $contract = $request->user()->serviceContracts()->create($request->contractData());

        return redirect()
            ->route('service-contracts.show', $contract)
            ->with('status', __('Contrato de serviço gerado. Revise o texto antes de baixar o PDF.'));
    }

    public function show(ServiceContract $contract, ServiceContractRenderer $renderer): View
    {
        $this->authorize('view', $contract);

        return view('service-contracts.show', [
            'contract' => $contract,
            'clauses' => $renderer->clauses($contract),
            'warning' => ServiceContractRenderer::WARNING,
        ]);
    }

    public function edit(ServiceContract $contract): View
    {
        $this->authorize('update', $contract);

        return view('service-contracts.form', [
            'contract' => $contract,
            'warning' => ServiceContractRenderer::WARNING,
            'providerName' => $contract->provider_name,
            'providerDocument' => $contract->provider_document,
            'providerCity' => '',
        ]);
    }

    public function update(ServiceContractRequest $request, ServiceContract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $contract->update($request->contractData());

        return redirect()
            ->route('service-contracts.show', $contract)
            ->with('status', __('Contrato de serviço atualizado.'));
    }

    public function destroy(ServiceContract $contract): RedirectResponse
    {
        $this->authorize('delete', $contract);

        $contract->delete();

        return redirect()
            ->route('service-contracts.index')
            ->with('status', __('Contrato de serviço removido.'))
            ->with('undo', route('service-contracts.restore', $contract));
    }

    public function restore(ServiceContract $contract): RedirectResponse
    {
        $this->authorize('delete', $contract);

        $contract->restore();

        return redirect()
            ->route('service-contracts.show', $contract)
            ->with('status', __('Remoção desfeita.'));
    }

    public function pdf(ServiceContract $contract, ServiceContractRenderer $renderer)
    {
        $this->authorize('view', $contract);

        $pdf = Pdf::loadView('service-contracts.pdf', [
            'contract' => $contract,
            'clauses' => $renderer->clauses($contract),
            'warning' => ServiceContractRenderer::WARNING,
        ])->setPaper('a4');

        return $pdf->download('contrato-servico-'.$contract->id.'.pdf');
    }
}
