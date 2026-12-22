@php
    $contract = $contract ?? null;
    $optional = $optional ?? false;
    $rent = old('monthly_rent_brl', $contract ? 'R$ '.number_format($contract->monthly_rent_cents / 100, 2, ',', '.') : '');
    $dueDay = (string) old('due_day', $contract?->due_day ?? 5);
    $startsOn = old('starts_on', $contract?->starts_on ? \Carbon\CarbonImmutable::parse($contract->starts_on)->toDateString() : now('America/Sao_Paulo')->toDateString());
    $days = collect(range(1, 28))->map(fn ($day) => ['value' => $day, 'label' => (string) $day]);
@endphp
<div class="form-grid">
    <x-field :label="__('Aluguel mensal (R$)')" for="monthly_rent_brl" name="monthly_rent_brl">
        <input id="monthly_rent_brl" name="monthly_rent_brl" type="text" inputmode="numeric" class="input tnum" @if (! $optional) data-required data-money @endif value="{{ $rent }}" @input="$el.value = window.kemoraMasks.brl($el.value)" placeholder="R$ 1.500,00">
    </x-field>
    <x-field :label="__('Dia do vencimento')" for="due_day" name="due_day">
        <x-combo id="due_day" name="due_day" :value="$dueDay" :options="$days" :label="__('Dia do vencimento')" />
    </x-field>
    <x-field :label="__('Início do contrato')" for="starts_on" name="starts_on">
        <x-date id="starts_on" name="starts_on" :value="$startsOn" :label="__('Início do contrato')" required />
    </x-field>
</div>
