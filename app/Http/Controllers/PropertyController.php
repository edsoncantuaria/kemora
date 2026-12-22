<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyRequest;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Property;
use App\Rules\CpfOrCnpj;
use App\Services\CompetencySynchronizer;
use App\Services\PropertyPhotoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = CarbonImmutable::today('America/Sao_Paulo');
        $month = $today->startOfMonth();
        $year = $month->year;

        $properties = Property::query()
            ->where('user_id', $user->id)
            ->with(['contracts' => fn ($q) => $q->orderByDesc('starts_on')])
            ->orderBy('id')
            ->get();

        $yearComps = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereYear('reference_month', $year)
            ->with(['contract', 'receipt'])
            ->get();

        $monthExpenses = Expense::query()
            ->where('user_id', $user->id)
            ->whereYear('spent_on', $year)
            ->whereMonth('spent_on', $month->month)
            ->get();

        $cards = $properties->map(function (Property $property) use ($yearComps, $monthExpenses, $month, $today): array {
            $activeContract = $property->contracts->first(fn (Contract $c) => $c->isActive());
            $latestContract = $activeContract ?? $property->contracts->first();

            $propComps = $yearComps->filter(fn (Competency $c) => $c->contract->property_id === $property->id);
            $monthComp = $propComps->first(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->format('Y-m') === $month->format('Y-m'));

            $monthReceivedCents = $monthComp && $monthComp->received_at !== null ? $monthComp->amount_cents : 0;
            $monthExpensesCents = (int) $monthExpenses->where('property_id', $property->id)->sum('amount_cents');
            $yearReceivedCents = (int) $propComps->whereNotNull('received_at')->sum('amount_cents');

            return [
                'property' => $property,
                'active_contract' => $activeContract,
                'latest_contract' => $latestContract,
                'is_rented' => $activeContract !== null,
                'month_comp' => $monthComp,
                'month_visual' => $monthComp?->visualStatus($today),
                'month_received_cents' => $monthReceivedCents,
                'month_expenses_cents' => $monthExpensesCents,
                'month_profit_cents' => $monthReceivedCents - $monthExpensesCents,
                'year_received_cents' => $yearReceivedCents,
            ];
        });

        return view('properties.index', [
            'properties' => $properties,
            'cards' => $cards,
            'month' => $month,
            'today' => $today,
        ]);
    }

    public function create(): View
    {
        return view('properties.form', ['property' => null]);
    }

    public function store(PropertyRequest $request, CompetencySynchronizer $synchronizer, PropertyPhotoService $photos): RedirectResponse
    {
        $data = $request->validated();
        unset($data['photo'], $data['remove_photo']);
        $data['user_id'] = $request->user()->id;
        $data['state'] = strtoupper($data['state']);
        $data['type'] = $data['type'] ?? 'Casa residencial';

        // Se o wizard de 3 passos incluiu dados de contrato, valida antes de gravar
        $hasContractInput = $request->filled('tenant_name') && $request->filled('monthly_rent_brl');
        $contractData = null;

        if ($hasContractInput) {
            $contractData = $request->validate([
                'tenant_name' => ['required', 'string', 'max:120'],
                'tenant_document' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
                'tenant_phone' => ['nullable', 'string', 'max:30'],
                'tenant_email' => ['nullable', 'email', 'max:255'],
                'monthly_rent_brl' => ['required', 'string'],
                'due_day' => ['required', 'integer', 'min:1', 'max:28'],
                'starts_on' => ['required', 'date'],
            ], [
                'due_day.min' => __('O dia de vencimento deve ser entre 1 e 28.'),
                'due_day.max' => __('O dia de vencimento deve ser entre 1 e 28.'),
            ]);

            $cents = $this->parseBrlToCents($contractData['monthly_rent_brl']);
            if ($cents === null || $cents <= 0) {
                return back()->withErrors(['monthly_rent_brl' => __('Informe um valor válido maior que zero.')])->withInput();
            }
            $contractData['monthly_rent_cents'] = $cents;
        }

        $property = Property::query()->create($data);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if ($file !== null) {
                $photos->store($property, $file);
            }
        }

        if ($contractData !== null) {
            $contract = Contract::query()->create([
                'property_id' => $property->id,
                'tenant_name' => $contractData['tenant_name'],
                'tenant_document' => $contractData['tenant_document'] ?? null,
                'tenant_phone' => $contractData['tenant_phone'] ?? null,
                'tenant_email' => $contractData['tenant_email'] ?? null,
                'monthly_rent_cents' => $contractData['monthly_rent_cents'],
                'due_day' => (int) $contractData['due_day'],
                'starts_on' => $contractData['starts_on'],
                'adjustment_note' => __('Reajuste anual; o usuário informa o novo valor.'),
            ]);

            $synchronizer->sync($contract, CarbonImmutable::today('America/Sao_Paulo')->startOfMonth());
        }

        return redirect()->route('properties.index')->with('status', __('Imóvel cadastrado.'));
    }

    public function edit(Property $property): View
    {
        $this->authorize('view', $property);

        return view('properties.form', ['property' => $property]);
    }

    public function update(PropertyRequest $request, Property $property, PropertyPhotoService $photos): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->validated();
        $removePhoto = (bool) ($data['remove_photo'] ?? false);
        unset($data['photo'], $data['remove_photo']);
        $data['state'] = strtoupper($data['state']);
        $data['type'] = $data['type'] ?? $property->type ?? 'Casa residencial';
        $property->update($data);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if ($file !== null) {
                $photos->store($property, $file);
            }
        } elseif ($removePhoto) {
            $photos->remove($property);
        }

        return redirect()->route('properties.index')->with('status', __('Imóvel atualizado.'));
    }

    public function photo(Request $request, Property $property, PropertyPhotoService $photos): Response
    {
        $this->authorize('view', $property);

        if (! $property->hasPhoto() || ! Storage::disk('local')->exists((string) $property->photo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response((string) $property->photo_path, null, [
            'Content-Type' => $photos->mimeFor($property->photo_path),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function parseBrlToCents(string $value): ?int
    {
        $clean = preg_replace('/[^\d,.\s]/', '', $value);
        if ($clean === null) {
            return null;
        }
        $clean = str_replace(' ', '', trim($clean));
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $cents = (int) round(((float) $clean) * 100);

        return $cents > 0 ? $cents : null;
    }
}
