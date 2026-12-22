<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\Property;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ApiController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('api_user');

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'locale' => app()->getLocale(),
            ],
        ]);
    }

    public function properties(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('api_user');

        $properties = Property::query()
            ->where('user_id', $user->id)
            ->with(['contracts' => fn ($q) => $q->orderByDesc('starts_on')])
            ->orderBy('id')
            ->get()
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'nickname' => $property->nickname,
                'type' => $property->type,
                'city' => $property->city,
                'state' => $property->state,
                'has_photo' => $property->hasPhoto(),
                'contracts' => $property->contracts->map(fn ($contract): array => [
                    'id' => $contract->id,
                    'tenant_name' => $contract->tenant_name,
                    'monthly_rent_cents' => $contract->monthly_rent_cents,
                    'due_day' => $contract->due_day,
                    'starts_on' => CarbonImmutable::parse($contract->starts_on)->toDateString(),
                    'ends_on' => $contract->ends_on ? CarbonImmutable::parse($contract->ends_on)->toDateString() : null,
                    'active' => $contract->isActive(),
                ])->values()->all(),
            ])->values()->all();

        return response()->json(['data' => $properties]);
    }

    public function competencies(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('api_user');
        $month = (string) $request->query('month', '');

        $query = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->with(['contract.property', 'receipt', 'activeReceipts', 'payments.receipt']);

        if (preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            $query->whereDate('reference_month', $month.'-01');
        }

        $rows = $query->orderByDesc('reference_month')->orderBy('due_on')->limit(200)->get()
            ->map(fn (Competency $c): array => [
                'id' => $c->id,
                'property' => $c->contract->property->nickname,
                'tenant' => $c->contract->tenant_name,
                'reference_month' => CarbonImmutable::parse($c->reference_month)->format('Y-m'),
                'due_on' => CarbonImmutable::parse($c->due_on)->toDateString(),
                'amount_cents' => $c->amount_cents,
                'received_cents' => $c->receivedCents(),
                'remaining_cents' => $c->remainingCents(),
                'status' => $c->status(),
                'receipt_number' => $c->receipt?->number,
                'receipts' => $c->activeReceipts->pluck('number')->values()->all(),
            ])->values()->all();

        return response()->json(['data' => $rows]);
    }

    public function storePayment(Request $request, Competency $competency, PaymentService $payments): JsonResponse
    {
        /** @var User $user */
        $user = $request->attributes->get('api_user');

        if ($competency->contract->property->user_id !== $user->id) {
            return response()->json(['message' => 'Competência não pertence a este locador.'], 403);
        }

        $data = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:1'],
            'paid_on' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(Competency::PAYMENT_METHODS)],
            'emit_receipt' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $payments->recordPayment(
                user: $user,
                competency: $competency,
                amountCents: (int) $data['amount_cents'],
                paidOn: CarbonImmutable::parse($data['paid_on']),
                paymentMethod: (string) $data['payment_method'],
                emitReceipt: (bool) ($data['emit_receipt'] ?? true),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'payment_id' => $result['payment']->id,
                'receipt_number' => $result['receipt']?->number,
                'remaining_cents' => $competency->fresh()?->remainingCents(),
            ],
        ], 201);
    }
}
