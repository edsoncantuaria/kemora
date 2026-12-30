<?php

namespace App\Http\Middleware;

use App\Models\Contract;
use App\Models\Receipt;
use App\Services\TenantIdentity;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Segura os dados de um link assinado até o inquilino confirmar quem é. */
class ConfirmTenantIdentity
{
    public function __construct(private TenantIdentity $identity) {}

    public function handle(Request $request, Closure $next): Response
    {
        $receipt = $request->route('receipt');
        $contract = $receipt instanceof Receipt ? $receipt->competency->contract : $request->route('contract');
        abort_unless($contract instanceof Contract, 404);

        // O próprio locador, já autenticado, não precisa se identificar como inquilino.
        $isOwner = $request->user()?->id === $contract->property->user_id;

        if ($isOwner || $this->identity->isConfirmed($contract)) {
            return $next($request);
        }

        $expires = $request->query('expires');

        return response()->view('portal.confirm', [
            'issuer' => $contract->property->user->name,
            'kind' => $this->identity->expected($contract)['kind'] ?? null,
            'validUntil' => is_numeric($expires) ? CarbonImmutable::createFromTimestamp((int) $expires, 'America/Sao_Paulo') : null,
        ])->header('Cache-Control', 'no-store, private');
    }
}
