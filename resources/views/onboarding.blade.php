@extends('layouts.app', ['title' => 'Primeiros passos'])

@section('content')
    @php
        $user = auth()->user();
        $states = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
    @endphp
    <div class="wizard" x-data="{
        step: {{ $errors->hasAny(['nickname', 'address', 'property_city', 'state']) ? 2 : 1 }},
        name: @js(old('name', $user?->name ?? '')),
        cpf: @js(old('cpf', $user?->cpf ?? '')),
        landlordCity: @js(old('landlord_city', $user?->city ?? '')),
        pixKey: @js(old('pix_key', $user?->pix_key ?? '')),
        nickname: @js(old('nickname', '')),
        type: @js(old('type', 'Casa residencial')),
        address: @js(old('address', '')),
        neighborhood: @js(old('neighborhood', '')),
        propertyCity: @js(old('property_city', $user?->city ?? '')),
        state: @js(old('state', 'MG')),
        tenantName: @js(old('tenant_name', '')),
        rent: @js(old('monthly_rent_brl', '')),
        dueDay: @js(old('due_day', '10')),
        titles: ['Você', 'Seu primeiro imóvel', 'Revisão'],
        subs: [
            'Quem recebe os aluguéis e onde o dinheiro cai.',
            'Imóvel, endereço e (opcional) o primeiro contrato.',
            'Confira tudo antes de abrir o quadro do mês.'
        ]
    }">
        <div class="eyebrow">Primeiros passos</div>
        <h1 style="font-size:30px;" x-text="titles[step - 1]">Você</h1>
        <p class="page-lead" x-text="subs[step - 1]">Quem recebe os aluguéis e onde o dinheiro cai.</p>

        <div class="wizard-steps mt-4" aria-hidden="true">
            <span class="ws" :class="{ 'feito': step > 1, 'atual': step === 1 }"><i></i></span>
            <span class="ws" :class="{ 'feito': step > 2, 'atual': step === 2 }"><i></i></span>
            <span class="ws" :class="{ 'atual': step === 3 }"><i></i></span>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}" class="card card-pad">
            @csrf

            <div x-show="step === 1" class="stack" style="gap:14px;">
                <div class="field">
                    <label for="ob-name">Seu nome</label>
                    <input id="ob-name" name="name" type="text" class="input" x-model="name" required placeholder="Ex.: Marina Costa">
                    @error('name') <span class="input-err">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="ob-cpf">CPF (opcional, validado se preenchido)</label>
                    <input id="ob-cpf" name="cpf" type="text" class="input" inputmode="numeric" x-model="cpf" @input="cpf = window.zeloMasks.cpf($event.target.value)" placeholder="000.000.000-00">
                    @error('cpf') <span class="input-err">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="ob-city">Sua cidade</label>
                    <input id="ob-city" name="landlord_city" type="text" class="input" x-model="landlordCity" placeholder="Ex.: Belo Horizonte">
                </div>
                <div class="field">
                    <label for="ob-pix">Chave Pix para receber (opcional)</label>
                    <input id="ob-pix" name="pix_key" type="text" class="input" x-model="pixKey" placeholder="E-mail, CPF, telefone ou chave aleatória">
                </div>
            </div>

            <div x-show="step === 2" x-cloak class="stack" style="gap:14px;">
                <div class="form-grid">
                    <div class="field">
                        <label for="ob-nickname">Apelido do imóvel</label>
                        <input id="ob-nickname" name="nickname" type="text" class="input" x-model="nickname" required placeholder="Ex.: Casa do Cedro">
                        @error('nickname') <span class="input-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="ob-type">Tipo</label>
                        <select id="ob-type" name="type" class="input" x-model="type">
                            @foreach (\App\Models\Property::TYPES as $typeOption)
                                <option value="{{ $typeOption }}">{{ $typeOption }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="ob-address">Endereço</label>
                    <input id="ob-address" name="address" type="text" class="input" x-model="address" required placeholder="Rua, número, complemento">
                    @error('address') <span class="input-err">{{ $message }}</span> @enderror
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="ob-neighborhood">Bairro (opcional)</label>
                        <input id="ob-neighborhood" name="neighborhood" type="text" class="input" x-model="neighborhood" placeholder="Ex.: Santo Antônio">
                    </div>
                    <div class="field">
                        <label for="ob-prop-city">Cidade</label>
                        <input id="ob-prop-city" name="property_city" type="text" class="input" x-model="propertyCity" required placeholder="Ex.: Belo Horizonte">
                        @error('property_city') <span class="input-err">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="ob-state">UF</label>
                        <select id="ob-state" name="state" class="input" x-model="state" required>
                            @foreach ($states as $uf)
                                <option value="{{ $uf }}">{{ $uf }}</option>
                            @endforeach
                        </select>
                        @error('state') <span class="input-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="ob-tenant">Inquilino (opcional)</label>
                        <input id="ob-tenant" name="tenant_name" type="text" class="input" x-model="tenantName" placeholder="Ex.: João Ribeiro">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="ob-rent">Aluguel mensal (opcional)</label>
                        <input id="ob-rent" name="monthly_rent_brl" type="text" inputmode="numeric" class="input" x-model="rent" @input="rent = window.zeloMasks.brl($event.target.value)" placeholder="R$ 1.800,00">
                    </div>
                    <div class="field">
                        <label for="ob-due-day">Dia do vencimento (1–28)</label>
                        <input id="ob-due-day" name="due_day" type="number" min="1" max="28" class="input" x-model="dueDay">
                    </div>
                </div>
            </div>

            <div x-show="step === 3" x-cloak class="stack" style="gap:14px;">
                <div>
                    <div class="resumo-linha"><span>Locador(a)</span><b x-text="name || '—'">—</b></div>
                    <div class="resumo-linha"><span>Cidade</span><b x-text="landlordCity || '—'">—</b></div>
                    <div class="resumo-linha"><span>Chave Pix</span><b x-text="pixKey || 'Não informada'">—</b></div>
                    <div class="resumo-linha"><span>Imóvel</span><b x-text="nickname || '—'">—</b></div>
                    <div class="resumo-linha"><span>Endereço</span><b x-text="`${address || '—'} · ${propertyCity || '—'}/${state}`">—</b></div>
                    <template x-if="tenantName">
                        <div class="resumo-linha"><span>Inquilino</span><b x-text="`${tenantName}${rent ? ' · ' + rent : ''} · dia ${dueDay}`"></b></div>
                    </template>
                </div>
            </div>

            <div class="row-between mt-4">
                <button type="button" class="btn btn-sec" x-show="step > 1" @click="step = Math.max(1, step - 1)">← Voltar</button>
                <button type="button" class="btn" style="margin-left:auto;" x-show="step < 3" @click="step = Math.min(3, step + 1)">Continuar →</button>
                <button type="submit" class="btn" style="margin-left:auto;" x-show="step === 3" x-cloak>Abrir meu quadro</button>
            </div>
        </form>
    </div>
@endsection
