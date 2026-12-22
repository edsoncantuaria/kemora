<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Models\Contract;
use App\Models\Property;
use App\Services\CompetencySynchronizer;
use App\Services\PropertyPhotoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->properties()->exists()) {
            return redirect()->route('dashboard');
        }

        return view('onboarding');
    }

    public function store(OnboardingRequest $request, CompetencySynchronizer $synchronizer, PropertyPhotoService $photos): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'cpf' => $data['cpf'] ?? null,
            'city' => $data['landlord_city'] ?? null,
            'pix_key' => $data['pix_key'] ?? $user->pix_key,
        ]);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'nickname' => $data['nickname'],
            'type' => $data['type'] ?? 'Casa residencial',
            'address' => $data['address'],
            'neighborhood' => $data['neighborhood'] ?? null,
            'city' => $data['property_city'],
            'state' => strtoupper($data['state']),
            'notes' => $data['notes'] ?? null,
        ]);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if ($file !== null) {
                $photos->store($property, $file);
            }
        }

        if (! empty($data['tenant_name']) && ! empty($data['monthly_rent_cents'])) {
            $contract = Contract::query()->create([
                'property_id' => $property->id,
                'tenant_name' => $data['tenant_name'],
                'tenant_email' => $data['tenant_email'] ?? null,
                'monthly_rent_cents' => (int) $data['monthly_rent_cents'],
                'due_day' => (int) ($data['due_day'] ?? 10),
                'starts_on' => CarbonImmutable::today('America/Sao_Paulo')->startOfMonth()->toDateString(),
                'adjustment_note' => 'Reajuste anual; o usuário informa o novo valor.',
            ]);

            $synchronizer->sync($contract, CarbonImmutable::today('America/Sao_Paulo')->startOfMonth());
        }

        return redirect()->route('dashboard')->with('status', 'Tudo pronto. Seu primeiro imóvel foi cadastrado.');
    }
}
