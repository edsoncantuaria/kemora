<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Property;
use App\Models\Receipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $like = '%'.$q.'%';

        $items = [];

        $actions = [
            ['label' => __('Registrar recebimento'), 'sub' => __('Abrir o painel do mês'), 'url' => route('dashboard', ['receber' => 1]), 'icon' => 'hand-coins'],
            ['label' => __('Novo imóvel'), 'sub' => __('Cadastrar imóvel na carteira'), 'url' => route('properties.create'), 'icon' => 'plus'],
            ['label' => __('Imóveis'), 'sub' => __('Carteira de imóveis'), 'url' => route('properties.index'), 'icon' => 'building-2'],
            ['label' => __('Recibos'), 'sub' => __('Buscar e emitir recibos'), 'url' => route('receipts.index'), 'icon' => 'receipt-text'],
            ['label' => __('Relatórios'), 'sub' => __('O ano em números'), 'url' => route('reports.index'), 'icon' => 'chart-column'],
            ['label' => __('Contratos de serviço'), 'sub' => __('Prestação de serviços PJ/autônomo'), 'url' => route('service-contracts.index'), 'icon' => 'file-text'],
            ['label' => __('Conta'), 'sub' => __('Perfil, senha, API e backup'), 'url' => route('account.show'), 'icon' => 'user-round'],
        ];

        foreach ($actions as $action) {
            if ($q === '' || mb_stripos($action['label'].' '.$action['sub'], $q) !== false) {
                $items[] = ['type' => 'action', ...$action];
            }
        }

        if ($q !== '') {
            Property::query()
                ->where('user_id', $user->id)
                ->where(fn ($query) => $query->where('nickname', 'like', $like)->orWhere('address', 'like', $like)->orWhere('city', 'like', $like))
                ->orderBy('nickname')
                ->limit(5)
                ->get()
                ->each(function (Property $property) use (&$items): void {
                    $contract = $property->contracts()->orderByDesc('starts_on')->first();
                    $items[] = [
                        'type' => 'property',
                        'label' => $property->nickname,
                        'sub' => $property->city.'/'.$property->state,
                        'url' => $contract instanceof Contract
                            ? route('contracts.show', $contract)
                            : route('properties.edit', $property),
                        'icon' => 'building-2',
                    ];
                });

            Contract::query()
                ->whereHas('property', fn ($query) => $query->where('user_id', $user->id))
                ->where(fn ($query) => $query->where('tenant_name', 'like', $like)->orWhere('tenant_document', 'like', $like))
                ->with('property')
                ->limit(5)
                ->get()
                ->each(function (Contract $contract) use (&$items): void {
                    $items[] = [
                        'type' => 'tenant',
                        'label' => $contract->tenant_name,
                        'sub' => $contract->property->nickname,
                        'url' => route('contracts.show', $contract),
                        'icon' => 'user-round',
                    ];
                });

            Receipt::query()
                ->where('user_id', $user->id)
                ->where(fn ($query) => $query->where('number', 'like', $like)->orWhere('tenant_name', 'like', $like)->orWhere('property_nickname', 'like', $like))
                ->orderByDesc('number_int')
                ->limit(5)
                ->get()
                ->each(function (Receipt $receipt) use (&$items): void {
                    $items[] = [
                        'type' => 'receipt',
                        'label' => $receipt->number,
                        'sub' => $receipt->property_nickname.' · '.$receipt->tenant_name,
                        'url' => route('receipts.show', $receipt),
                        'icon' => 'receipt-text',
                    ];
                });
        }

        return response()->json(['items' => array_slice($items, 0, 16)]);
    }
}
