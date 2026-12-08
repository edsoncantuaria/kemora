@extends('layouts.app', ['title' => $property ? 'Editar imóvel' : 'Novo imóvel'])

@section('content')
    @php
        $isEdit = $property !== null;
        $states = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
    @endphp

    @if ($isEdit)
        <div class="wizard">
            <div class="eyebrow">Editar imóvel</div>
            <h1 style="font-size:30px;">{{ $property->nickname }}</h1>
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
                        <label for="type">Tipo</label>
                        <select id="type" name="type" class="input">
                            @foreach (\App\Models\Property::TYPES as $typeOption)
                                <option value="{{ $typeOption }}" @selected(old('type', $property->type) === $typeOption)>{{ $typeOption }}</option>
                            @endforeach
                        </select>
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
                    <select id="state" name="state" class="input" required>
                        @foreach ($states as $uf)
                            <option value="{{ $uf }}" @selected(old('state', $property->state) === $uf)>{{ $uf }}</option>
                        @endforeach
                    </select>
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
            <h1 style="font-size:30px;" x-text="titles[step - 1]">Imóvel</h1>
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
                            <label for="type">Tipo</label>
                            <select id="type" name="type" class="input" x-model="type">
                                @foreach (\App\Models\Property::TYPES as $typeOption)
                                    <option value="{{ $typeOption }}">{{ $typeOption }}</option>
                                @endforeach
                            </select>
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

                    <div class="field" style="max-width:160px;">
                        <label for="state">UF</label>
                        <select id="state" name="state" class="input" x-model="state" required>
                            @foreach ($states as $uf)
                                <option value="{{ $uf }}">{{ $uf }}</option>
                            @endforeach
                        </select>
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
