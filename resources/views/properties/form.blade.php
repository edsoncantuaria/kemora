@extends('layouts.app', ['title' => $property ? 'Editar imóvel' : 'Novo imóvel'])

@section('content')
    @php
        $isEdit = $property !== null;
        $states = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
    @endphp

    @if ($isEdit)
        <div class="wizard">
            <div class="eyebrow">Editar imóvel</div>
            <h1 style="font-size:18px;">{{ $property->nickname }}</h1>
            <p class="page-lead">Atualize o apelido, endereço ou observações do imóvel.</p>

            <form method="POST" action="{{ route('properties.update', $property) }}" class="card card-pad mt-4 stack" style="gap:14px;">
                @csrf
                @method('PUT')

                <div class="form-grid">
                    <div class="field">
                        <label for="nickname">Apelido do imóvel</label>
                        <input id="nickname" name="nickname" type="text" class="input" required value="{{ old('nickname', $property->nickname) }}">
                    </div>
                    <div class="field">
                        <span class="label">Tipo</span>
                        <div class="segmented" role="group" aria-label="Tipo">
                            @foreach (\App\Models\Property::TYPES as $typeOption)
                                <label class="segmented-opt">
                                    <input type="radio" name="type" value="{{ $typeOption }}" @checked(old('type', $property->type) === $typeOption)>
                                    <span>{{ $typeOption }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label for="address">Endereço</label>
                    <input id="address" name="address" type="text" class="input" required value="{{ old('address', $property->address) }}">
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="neighborhood">Bairro</label>
                        <input id="neighborhood" name="neighborhood" type="text" class="input" value="{{ old('neighborhood', $property->neighborhood) }}">
                    </div>
                    <div class="field">
                        <label for="city">Cidade</label>
                        <input id="city" name="city" type="text" class="input" required value="{{ old('city', $property->city) }}">
                    </div>
                </div>

                <div class="field" style="max-width:160px;">
                    <label for="state">UF</label>
                    <div class="combo combo--full"
                         x-data="selectCombobox(@js(collect($states)->map(fn ($uf) => ['value' => $uf, 'label' => $uf])->values()->all()), @js(old('state', $property->state)))"
                         @click.outside="close()"
                         @keydown.escape.window="if (open) close()">
                        <input type="hidden" name="state" :value="value">
                        <button type="button"
                                id="state"
                                class="combo-trigger"
                                aria-haspopup="listbox"
                                :aria-expanded="String(open)"
                                :aria-label="'UF: ' + currentLabel"
                                @click="toggle()">
                            <span x-text="currentLabel"></span>
                            <span class="combo-chev" aria-hidden="true">▾</span>
                        </button>
                        <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="UF">
                            <input type="search" class="combo-search" x-ref="search" x-model="query" placeholder="Filtrar UF…" aria-label="Filtrar UF">
                            <div class="combo-list">
                                <template x-for="opt in filtered" :key="opt.value">
                                    <button type="button"
                                            role="option"
                                            class="combo-option"
                                            :class="{ 'is-active': String(opt.value) === String(value) }"
                                            :aria-selected="String(String(opt.value) === String(value))"
                                            @click="choose(opt.value)">
                                        <span x-text="opt.label"></span>
                                        <span class="combo-meta" x-show="String(opt.value) === String(value)">✓</span>
                                    </button>
                                </template>
                                <div class="combo-empty" x-show="filtered.length === 0">Nenhuma UF encontrada.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label for="notes">Observações (opcional)</label>
                    <textarea id="notes" name="notes" class="input">{{ old('notes', $property->notes) }}</textarea>
                </div>

                <div class="row-between mt-2">
                    <a href="{{ route('properties.index') }}" class="btn btn-sec">Cancelar</a>
                    <button type="submit" class="btn">Salvar alterações</button>
                </div>
            </form>
        </div>
    @else
        <div class="wizard" x-data="{
            step: {{ $errors->hasAny(['tenant_name', 'tenant_document', 'monthly_rent_brl', 'due_day', 'starts_on']) ? 2 : 1 }},
            nickname: @js(old('nickname', '')),
            type: @js(old('type', 'Casa residencial')),
            address: @js(old('address', '')),
            neighborhood: @js(old('neighborhood', '')),
            city: @js(old('city', '')),
            state: @js(old('state', 'MG')),
            tenantName: @js(old('tenant_name', '')),
            monthlyRent: @js(old('monthly_rent_brl', '')),
            dueDay: @js(old('due_day', '')),
            startsOn: @js(old('starts_on', now('America/Sao_Paulo')->toDateString())),
            titles: ['Imóvel', 'Inquilino e contrato (opcional)', 'Revisão']
        }">
            <div class="eyebrow">Novo imóvel</div>
            <h1 style="font-size:18px;" x-text="titles[step - 1]">Imóvel</h1>
            <p class="page-lead">Cadastre o imóvel e, se já estiver alugado, amarre o contrato no mesmo fluxo.</p>

            <div class="wizard-steps mt-4" aria-hidden="true">
                <span class="ws" :class="{ 'feito': step > 1, 'atual': step === 1 }"><i></i></span>
                <span class="ws" :class="{ 'feito': step > 2, 'atual': step === 2 }"><i></i></span>
                <span class="ws" :class="{ 'atual': step === 3 }"><i></i></span>
            </div>

            <form method="POST" action="{{ route('properties.store') }}" class="card card-pad">
                @csrf

                <div x-show="step === 1" class="stack" style="gap:14px;">
                    <div class="form-grid">
                        <div class="field">
                            <label for="nickname">Apelido do imóvel</label>
                            <input id="nickname" name="nickname" type="text" class="input" x-model="nickname" required placeholder="Ex.: Apto. 501">
                        </div>
                        <div class="field">
                            <span class="label">Tipo</span>
                            <div class="segmented" role="group" aria-label="Tipo">
                                @foreach (\App\Models\Property::TYPES as $typeOption)
                                    <label class="segmented-opt">
                                        <input type="radio" name="type" value="{{ $typeOption }}" x-model="type">
                                        <span>{{ $typeOption }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="field">
                        <label for="address">Endereço</label>
                        <input id="address" name="address" type="text" class="input" x-model="address" required placeholder="Rua, número, complemento">
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="neighborhood">Bairro (opcional)</label>
                            <input id="neighborhood" name="neighborhood" type="text" class="input" x-model="neighborhood" placeholder="Ex.: Savassi">
                        </div>
                        <div class="field">
                            <label for="city">Cidade</label>
                            <input id="city" name="city" type="text" class="input" x-model="city" required placeholder="Ex.: Belo Horizonte">
                        </div>
                    </div>

                    <div class="field" style="max-width:160px;" @combo-change="state = $event.detail.value">
                        <label for="state">UF</label>
                        <div class="combo combo--full"
                             x-data="selectCombobox(@js(collect($states)->map(fn ($uf) => ['value' => $uf, 'label' => $uf])->values()->all()), state)"
                             @click.outside="close()"
                             @keydown.escape.window="if (open) close()">
                            <input type="hidden" name="state" :value="value">
                            <button type="button"
                                    id="state"
                                    class="combo-trigger"
                                    aria-haspopup="listbox"
                                    :aria-expanded="String(open)"
                                    :aria-label="'UF: ' + currentLabel"
                                    @click="toggle()">
                                <span x-text="currentLabel"></span>
                                <span class="combo-chev" aria-hidden="true">▾</span>
                            </button>
                            <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="UF">
                                <input type="search" class="combo-search" x-ref="search" x-model="query" placeholder="Filtrar UF…" aria-label="Filtrar UF">
                                <div class="combo-list">
                                    <template x-for="opt in filtered" :key="opt.value">
                                        <button type="button"
                                                role="option"
                                                class="combo-option"
                                                :class="{ 'is-active': String(opt.value) === String(value) }"
                                                :aria-selected="String(String(opt.value) === String(value))"
                                                @click="choose(opt.value)">
                                            <span x-text="opt.label"></span>
                                            <span class="combo-meta" x-show="String(opt.value) === String(value)">✓</span>
                                        </button>
                                    </template>
                                    <div class="combo-empty" x-show="filtered.length === 0">Nenhuma UF encontrada.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="field">
                        <label for="notes">Observações (opcional)</label>
                        <textarea id="notes" name="notes" class="input" placeholder="Notas sobre garagem, IPTU, condomínio…">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div x-show="step === 2" x-cloak class="stack" style="gap:14px;">
                    <div class="field">
                        <label for="tenant_name">Nome do inquilino (opcional)</label>
                        <input id="tenant_name" name="tenant_name" type="text" class="input" x-model="tenantName" placeholder="Nome completo ou razão social">
                    </div>

                    <div class="field" x-data="documentField(@js(route('cnpj.show', ['cnpj' => '__CNPJ__'])), @js(old('tenant_document', '')))">
                        <label for="tenant_document">CPF ou CNPJ do inquilino (opcional)</label>
                        <div class="row">
                            <input id="tenant_document" name="tenant_document" type="text" class="input" style="flex:1;" inputmode="numeric" x-model="value" @input="mask()" placeholder="000.000.000-00 ou 00.000.000/0001-00">
                            <button type="button" class="btn btn-sec" x-show="isCnpj()" x-cloak :disabled="loading" @click="lookup()">
                                <span x-text="loading ? 'Buscando…' : 'Buscar CNPJ'">Buscar CNPJ</span>
                            </button>
                        </div>
                        <p id="tenant_document_status" class="hint" x-show="status" x-text="status"></p>
                    </div>

                    <div class="field">
                        <label for="tenant_phone">WhatsApp do inquilino (opcional)</label>
                        <input id="tenant_phone" name="tenant_phone" type="text" class="input" value="{{ old('tenant_phone') }}" inputmode="tel" placeholder="Ex.: 31999990000">
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="monthly_rent_brl">Aluguel mensal (R$)</label>
                            <input id="monthly_rent_brl" name="monthly_rent_brl" type="text" inputmode="numeric" class="input" x-model="monthlyRent" @input="monthlyRent = window.zeloMasks.brl($event.target.value)" placeholder="R$ 1.500,00">
                        </div>
                        <div class="field">
                            <label for="due_day">Dia do vencimento (1–28)</label>
                            <input id="due_day" name="due_day" type="number" min="1" max="28" class="input" x-model="dueDay" placeholder="5">
                        </div>
                    </div>

                    <div class="field">
                        <label for="starts_on">Início do contrato</label>
                        <input id="starts_on" name="starts_on" type="date" class="input" x-model="startsOn">
                    </div>
                </div>

                <div x-show="step === 3" x-cloak class="stack" style="gap:14px;">
                    <div>
                        <div class="resumo-linha"><span>Imóvel</span><b x-text="`${nickname || '—'} (${type})`">—</b></div>
                        <div class="resumo-linha"><span>Endereço</span><b x-text="`${address || '—'}${neighborhood ? ' · ' + neighborhood : ''} · ${city || '—'}/${state}`">—</b></div>
                        <div class="resumo-linha"><span>Inquilino</span><b x-text="tenantName || 'Cadastrar depois (imóvel vago)'">—</b></div>
                        <template x-if="tenantName && monthlyRent">
                            <div>
                                <div class="resumo-linha"><span>Aluguel mensal</span><b class="tnum" x-text="monthlyRent"></b></div>
                                <div class="resumo-linha"><span>Vencimento</span><b x-text="`Todo dia ${dueDay || '—'}`"></b></div>
                                <div class="resumo-linha"><span>Início do contrato</span><b x-text="startsOn"></b></div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="row-between mt-4">
                    <div class="row">
                        <a href="{{ route('properties.index') }}" class="btn btn-ghost" x-show="step === 1">Cancelar</a>
                        <button type="button" class="btn btn-sec" x-show="step > 1" x-cloak @click="step = Math.max(1, step - 1)">← Voltar</button>
                    </div>
                    <div class="row">
                        <button type="button" class="btn btn-sec" x-show="step === 1" @click="step = 2">Adicionar contrato →</button>
                        <button type="submit" class="btn" x-show="step === 1">Salvar imóvel</button>
                        <button type="button" class="btn" x-show="step === 2" x-cloak @click="step = 3">Revisar →</button>
                        <button type="submit" class="btn" x-show="step === 3" x-cloak>Cadastrar imóvel</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
@endsection
