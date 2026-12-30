<?php

namespace App\Providers;

use App\Domain\Pix\BrCode;
use App\Models\Competency;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10));

        $perMinute = (int) config('kemora.rate_limit_per_minute');

        RateLimiter::for('login', function (Request $request) use ($perMinute) {
            $email = (string) $request->input('email', '');

            return Limit::perMinute($perMinute)->by(strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        RateLimiter::for('cnpj', function (Request $request) {
            return Limit::perMinute(20)->by((string) $request->user()?->id);
        });

        RateLimiter::for('password-reset', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        // Poucas tentativas: a confirmação pede só 4 dígitos.
        RateLimiter::for('tenant-confirm', function (Request $request) {
            return [
                Limit::perMinutes(15, 10)->by($request->path().'|'.$request->ip()),
                Limit::perDay(50)->by($request->path()),
            ];
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by((string) ($request->bearerToken() ?: $request->ip()));
        });

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            if ($user === null) {
                return;
            }

            $today = CarbonImmutable::today('America/Sao_Paulo');
            $month = $today->startOfMonth();

            $properties = Property::query()
                ->where('user_id', $user->id)
                ->with([
                    'contracts' => fn ($q) => $q->orderByDesc('starts_on'),
                    'contracts.competencies' => fn ($q) => $q->whereDate('reference_month', $month->toDateString())->with('payments'),
                ])
                ->orderBy('id')
                ->get();

            $contextProperties = $properties->map(function (Property $property) use ($today): array {
                $contract = $property->contracts->first(fn ($c) => $c->isActive()) ?? $property->contracts->first();
                $competency = $contract?->competencies->first();
                $statusKey = $competency?->status($today);
                $label = $competency !== null
                    ? __($competency->statusLabel($today))
                    : ($contract !== null ? __('Sem competência') : __('Sem contrato'));

                return [
                    'property' => $property,
                    'contract' => $contract,
                    'status_key' => $statusKey ?? 'none',
                    'status_label' => $label,
                ];
            });

            $openComps = Competency::query()
                ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
                ->with(['contract.property', 'payments', 'receipt'])
                ->orderBy('due_on')
                ->orderBy('id')
                ->get()
                ->filter(fn (Competency $c) => $c->remainingCents() > 0)
                ->take(10)
                ->values();

            $quickReceiveItems = $openComps->map(function (Competency $comp) use ($user, $today): array {
                $property = $comp->contract->property;
                $remaining = $comp->remainingCents();
                $pixPayload = '';
                $pixQrSvg = '';

                if ($user->pix_key) {
                    $txid = 'KEM'.CarbonImmutable::parse($comp->reference_month)->format('Ym').str_pad((string) $property->id, 2, '0', STR_PAD_LEFT);
                    $pixPayload = BrCode::payload(
                        pixKey: $user->pix_key,
                        merchantName: $user->name,
                        merchantCity: $user->city ?: $property->city,
                        amountCents: $remaining,
                        txid: $txid,
                    );
                    $pixQrSvg = BrCode::qrSvg($pixPayload);
                }

                return [
                    'action' => route('competencies.receive', $comp),
                    'label' => $property->nickname.' · '.$comp->contract->tenant_name,
                    'subtitle' => ucfirst(CarbonImmutable::parse($comp->reference_month)->locale(app()->getLocale())->translatedFormat('F/Y')).' · '.$comp->statusLabel($today),
                    'remainingCents' => $remaining,
                    'receivedAt' => $today->toDateString(),
                    'paymentMethod' => 'pix',
                    'emitReceipt' => true,
                    'fixedAmount' => false,
                    'pixPayload' => $pixPayload,
                    'pixQrSvg' => $pixQrSvg,
                ];
            })->all();

            $view->with('contextProperties', $contextProperties)
                ->with('quickReceiveItems', $quickReceiveItems);
        });
    }
}
