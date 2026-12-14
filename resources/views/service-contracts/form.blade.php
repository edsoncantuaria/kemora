@extends('layouts.app', ['title' => $contract ? 'Editar contrato de serviço' : 'Novo contrato de serviço'])

@section('content')
    @php
        $isEdit = $contract !== null;
        $amountFormatted = $contract ? number_format($contract->amount_cents / 100, 2, ',', '.') : '';
        $mode = old('payment_mode', $contract?->payment_mode ?? 'metade');
        $modeOptions = [
            ['value' => 'avista', 'label' => 'À vista'],
            ['value' => 'metade', 'label' => 'Metade na entrada + parcelas'],
            ['value' => 'parcelado', 'label' => 'Parcelado'],
        ];
    @endphp

    <div class="wizard" style="max-width: 760px;">
        <div class="eyebrow">Prestação de serviços · PJ/autônomo</div>
        <h1 style="font-size:18px;">{{ $isEdit ? 'Editar contrato de serviço' : 'Novo contrato de serviço' }}</h1>
        <p class="page-lead">Partes, objeto, valor e foro. O texto sai das cláusulas versionadas.
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o modelo de contrato">i</button>
                <span class="popover" hidden>{{ $warning }}</span>
            </span>
        </p>

        <form method="POST"
              action="{{ $isEdit ? route('service-contracts.update', $contract) : route('service-contracts.store') }}"
              class="card card-pad mt-4 stack" style="gap:14px;"
              x-data="{ mode: @js($mode), amount: @js(old('amount_brl', $amountFormatted)) }"
              @combo-change="mode = $event.detail.value">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="form-grid">
                <div class="field">
                    <label for="contractor_name">Contratante</label>
                    <input id="contractor_name" name="contractor_name" type="text" class="input" required
                           value="{{ old('contractor_name', $contract?->contractor_name) }}"
                           placeholder="Nome ou razão social de quem contrata">
                </div>
                <div class="field">
                    <label for="contractor_document">CPF ou CNPJ do contratante</label>
                    <input id="contractor_document" name="contractor_document" type="text" class="input" required
                           inputmode="numeric" value="{{ old('contractor_document', $contract?->contractor_document) }}"
                           placeholder="000.000.000-00 ou 00.000.000/0001-00">
                </div>
            </div>
            <div class="field">
                <label for="contractor_address">Endereço do contratante (opcional)</label>
                <input id="contractor_address" name="contractor_address" type="text" class="input"
                       value="{{ old('contractor_address', $contract?->contractor_address) }}"
                       placeholder="Rua, número, bairro, cidade/UF">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="provider_name">Contratado(a)</label>
                    <input id="provider_name" name="provider_name" type="text" class="input" required
                           value="{{ old('provider_name', $contract?->provider_name ?? $providerName) }}"
                           placeholder="Nome ou razão social de quem presta">
                </div>
                <div class="field">
                    <label for="provider_document">CPF ou CNPJ do contratado</label>
                    <input id="provider_document" name="provider_document" type="text" class="input" required
                           inputmode="numeric" value="{{ old('provider_document', $contract?->provider_document ?? $providerDocument) }}"
                           placeholder="000.000.000-00 ou 00.000.000/0001-00">
                </div>
            </div>
            <div class="field">
                <label for="provider_address">Endereço do contratado (opcional)</label>
                <input id="provider_address" name="provider_address" type="text" class="input"
                       value="{{ old('provider_address', $contract?->provider_address) }}"
                       placeholder="Rua, número, bairro, cidade/UF">
            </div>

            <div class="field">
                <label for="object">Objeto do serviço</label>
                <textarea id="object" name="object" class="input" rows="3" required
                          placeholder="Ex.: criação de identidade visual e manual de marca, com duas rodadas de ajuste">{{ old('object', $contract?->object) }}</textarea>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="amount_brl">Valor total (R$)</label>
                    <input id="amount_brl" name="amount_brl" type="text" inputmode="decimal" class="input" required
                           x-model="amount" @input="amount = window.zeloMasks.brl($event.target.value)"
                           placeholder="R$ 3.000,00">
                </div>
                <div class="field">
                    <span class="label" id="payment-mode-label">Forma de pagamento</span>
                    <div class="combo"
                         x-data="selectCombobox(@js($modeOptions), @js($mode))"
                         @click.outside="close()"
                         @keydown.escape.window="if (open) close()"
>
                        <input type="hidden" name="payment_mode" :value="value">
                        <button type="button" class="combo-trigger" aria-haspopup="listbox"
                                :aria-expanded="String(open)"
                                :aria-label="`Forma de pagamento: ${currentLabel}`"
                                @click="toggle()">
                            <span x-text="currentLabel"></span>
                            <span class="combo-chev" aria-hidden="true">▾</span>
                        </button>
                        <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Forma de pagamento">
                            <div class="combo-list">
                                <template x-for="opt in options" :key="opt.value">
                                    <button type="button" role="option" class="combo-option"
                                            :class="{ 'is-active': opt.value === value }"
                                            :aria-selected="String(opt.value === value)"
                                            @click="choose(opt.value)" x-text="opt.label"></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-grid">
                <div class="field" x-show="mode !== 'avista'" x-cloak>
                    <label for="installments_count" x-text="mode === 'metade' ? 'Parcelas do restante (1–24)' : 'Quantidade de parcelas (2–24)'">Parcelas</label>
                    <input id="installments_count" name="installments_count" type="number" min="1" max="24" class="input"
                           value="{{ old('installments_count', $contract?->installments_count ?? 3) }}">
                    <p class="hint" x-show="mode === 'metade'">Metade na entrada; o restante, em parcelas mensais.</p>
                </div>
                <div class="field">
                    <label for="first_due_on" x-text="mode === 'avista' ? 'Vencimento' : (mode === 'metade' ? 'Vencimento da entrada' : 'Vencimento da 1ª parcela')">Vencimento</label>
                    <input id="first_due_on" name="first_due_on" type="date" class="input" required
                           value="{{ old('first_due_on', $contract ? \Carbon\CarbonImmutable::parse($contract->first_due_on)->toDateString() : now('America/Sao_Paulo')->toDateString()) }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="starts_on">Início da vigência</label>
                    <input id="starts_on" name="starts_on" type="date" class="input" required
                           value="{{ old('starts_on', $contract ? \Carbon\CarbonImmutable::parse($contract->starts_on)->toDateString() : now('America/Sao_Paulo')->toDateString()) }}">
                </div>
                <div class="field">
                    <label for="ends_on">Fim da vigência (opcional)</label>
                    <input id="ends_on" name="ends_on" type="date" class="input"
                           value="{{ old('ends_on', $contract?->ends_on ? \Carbon\CarbonImmutable::parse($contract->ends_on)->toDateString() : '') }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="forum_city">Cidade do foro</label>
                    <input id="forum_city" name="forum_city" type="text" class="input" required
                           value="{{ old('forum_city', $contract?->forum_city ?? $providerCity) }}"
                           placeholder="Ex.: Niterói">
                </div>
                <div class="field">
                    <label for="forum_uf">UF do foro</label>
                    <input id="forum_uf" name="forum_uf" type="text" class="input" required maxlength="2"
                           style="text-transform: uppercase;"
                           value="{{ old('forum_uf', $contract?->forum_uf) }}" placeholder="RJ">
                </div>
            </div>

            <div class="field">
                <label for="extra_clause">Cláusula adicional (opcional)</label>
                <textarea id="extra_clause" name="extra_clause" class="input" rows="3"
                          placeholder="Ex.: entregas em até 15 dias úteis após a aprovação do briefing.">{{ old('extra_clause', $contract?->extra_clause) }}</textarea>
            </div>

            <div class="row-between mt-2">
                <a href="{{ $isEdit ? route('service-contracts.show', $contract) : route('service-contracts.index') }}" class="btn btn-sec">Cancelar</a>
                <button type="submit" class="btn">{{ $isEdit ? 'Salvar e revisar' : 'Gerar contrato' }}</button>
            </div>
        </form>
    </div>
@endsection
