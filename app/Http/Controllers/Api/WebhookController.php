<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WebhookController extends Controller
{
    public function payments(Request $request, PaymentService $payments): JsonResponse
    {
        $secret = (string) config('kemora.webhook_secret', '');
        if ($secret === '') {
            return response()->json(['message' => 'Webhook não configurado: defina KEMORA_WEBHOOK_SECRET.'], 503);
        }

        $signature = (string) $request->header('X-Kemora-Signature', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Assinatura HMAC inválida.'], 401);
        }

        $payload = $request->json()->all();
        $eventId = is_string($payload['id'] ?? null) ? trim((string) $payload['id']) : '';
        $type = is_string($payload['type'] ?? null) ? (string) $payload['type'] : '';
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        if ($eventId === '' || $type !== 'payment.received') {
            return response()->json(['message' => 'Evento inválido: esperado {id, type: payment.received, data}.'], 422);
        }

        $user = User::query()->find((int) ($data['user_id'] ?? 0));
        $competency = Competency::query()->with('contract.property')->find((int) ($data['competency_id'] ?? 0));

        if (! $user || ! $competency || $competency->contract->property->user_id !== $user->id) {
            return response()->json(['message' => 'user_id ou competency_id inválido para o evento.'], 422);
        }

        try {
            $result = DB::transaction(function () use ($eventId, $type, $payload, $user, $competency, $data, $payments): array {
                $event = WebhookEvent::query()->create([
                    'event_id' => $eventId,
                    'type' => $type,
                    'payload' => $payload,
                ]);

                $payment = $payments->recordPayment(
                    user: $user,
                    competency: $competency,
                    amountCents: (int) ($data['amount_cents'] ?? $competency->remainingCents()),
                    paidOn: CarbonImmutable::parse((string) ($data['paid_on'] ?? CarbonImmutable::today('America/Sao_Paulo')->toDateString())),
                    paymentMethod: in_array($data['payment_method'] ?? null, Competency::PAYMENT_METHODS, true) ? (string) $data['payment_method'] : 'pix',
                    emitReceipt: (bool) ($data['emit_receipt'] ?? true),
                );

                $event->update(['processed_at' => now()]);

                return ['payment' => $payment['payment'], 'receipt' => $payment['receipt']];
            });
        } catch (QueryException) {
            $existing = WebhookEvent::query()->where('event_id', $eventId)->first();
            if ($existing !== null) {
                return response()->json([
                    'ok' => true,
                    'duplicate' => true,
                    'event_id' => $eventId,
                    'receipt_number' => $existing->payload['_receipt_number'] ?? null,
                ]);
            }

            return response()->json(['message' => 'Não foi possível registrar o evento.'], 500);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $receipt = $result['receipt'];

        if ($receipt !== null) {
            $stored = WebhookEvent::query()->where('event_id', $eventId)->first();
            if ($stored !== null) {
                $storedPayload = $stored->payload;
                $storedPayload['_receipt_number'] = $receipt->number;
                $stored->update(['payload' => $storedPayload]);
            }
        }

        return response()->json([
            'ok' => true,
            'duplicate' => false,
            'event_id' => $eventId,
            'payment_id' => $result['payment']->id,
            'receipt_number' => $receipt?->number,
        ]);
    }
}
