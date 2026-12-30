@php
    $methods = collect(\App\Models\Competency::PAYMENT_METHODS)->map(fn ($method) => [
        'value' => $method,
        'label' => ['pix' => __('Pix'), 'transferencia' => __('Transferência'), 'dinheiro' => __('Dinheiro'), 'outro' => __('Outro')][$method],
    ]);
    $installmentOptions = collect(range(2, 12))->map(fn ($n) => ['value' => $n, 'label' => $n.'x']);
    $today = now('America/Sao_Paulo')->toDateString();
@endphp

{{-- Escolha do que receber --}}
<div x-data="receivePicker(@js($quickReceiveItems ?? []), {{ request()->boolean('receber') ? 'true' : 'false' }})" @kemora-picker.window="open($event.detail?.trigger)">
    <x-modal id="picker-title" :title="__('Registrar recebimento')">
        <x-slot:sub><p>{{ __('Escolha a competência em aberto.') }}</p></x-slot:sub>
        <template x-if="items.length === 0">
            <div class="empty">
                <x-icon name="check" :size="32" />
                @php
                    $context = collect($contextProperties ?? []);
                    $vacant = $context->first(fn ($entry) => $entry['contract'] === null);
                @endphp
                @if ($context->isEmpty())
                    <p>{{ __('Nenhum imóvel cadastrado.') }}</p>
                    <a class="btn btn-primary" href="{{ route('properties.create') }}">{{ __('Cadastrar imóvel') }}</a>
                @elseif ($vacant && $context->every(fn ($entry) => $entry['contract'] === null))
                    <p>{{ __('Nenhum contrato cadastrado.') }}</p>
                    <a class="btn btn-primary" href="{{ route('contracts.create', $vacant['property']) }}">{{ __('Criar contrato') }}</a>
                @else
                    <p>{{ __('Nada em aberto no momento.') }}</p>
                    <a class="btn" href="{{ route('properties.index') }}">{{ __('Ver imóveis') }}</a>
                @endif
            </div>
        </template>
        <template x-if="items.length > 0">
            <div class="stack-sm">
                <input type="text" class="input" x-model="query" placeholder="{{ __('Filtrar por imóvel ou inquilino…') }}" aria-label="{{ __('Filtrar competências') }}" data-autofocus>
                <ul class="palette-list">
                    <template x-for="item in filtered" :key="item.action">
                        <li>
                            <button type="button" class="combo-option" @click="pick(item)">
                                <span><b x-text="item.label"></b><br><small class="muted" x-text="item.subtitle"></small></span>
                                <span class="money" x-text="money(item.remainingCents)"></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </template>
    </x-modal>
</div>

{{-- Recebimento integral, parcial ou baixa de parcela --}}
<div x-data="receiveDialog" @kemora-receive.window="openWith($event.detail)">
    <x-modal id="receive-title" :title="__('Registrar recebimento')">
        <x-slot:sub><p><b x-text="data.label"></b> · <span x-text="data.subtitle"></span></p></x-slot:sub>
        <template x-for="key in [formKey]" :key="key">
            <form method="POST" :action="data.action" class="stack-sm" novalidate>
                @csrf
                <template x-if="!data.fixedAmount">
                    <div class="field">
                        <label for="receive-amount">{{ __('Valor recebido') }}</label>
                        <div class="segmented" role="group" aria-label="{{ __('Atalhos de valor') }}">
                            <button type="button" class="seg" :aria-pressed="String(mode === 'all')" @click="shortcut('all')">{{ __('Integral') }}</button>
                            <button type="button" class="seg" :aria-pressed="String(mode === 'half')" @click="shortcut('half')">{{ __('Metade') }}</button>
                            <button type="button" class="seg" :aria-pressed="String(mode === 'other')" @click="shortcut('other')">{{ __('Outro valor') }}</button>
                        </div>
                        <input id="receive-amount" name="amount_brl" type="text" inputmode="numeric" class="input tnum" x-ref="amount" :value="amount" @input="typed($event.target.value)" data-required data-money data-autofocus>
                        <p class="hint" x-show="!invalid && after > 0">{{ __('Resto a receber:') }} <b class="tnum" x-text="money(after)"></b></p>
                        <p class="hint" x-show="!invalid && after === 0">{{ __('Quita o saldo desta competência.') }}</p>
                        <p class="field-error" x-show="invalid">{{ __('Informe um valor até') }} <b class="tnum" x-text="money(data.remainingCents)"></b></p>
                    </div>
                </template>
                <template x-if="data.fixedAmount">
                    <div class="def"><span>{{ __('Valor da parcela') }}</span><b class="money" x-text="money(data.remainingCents)"></b></div>
                </template>
                <div class="form-grid">
                    <x-field :label="__('Data do recebimento')" for="receive-date">
                        <x-date id="receive-date" name="received_at" :label="__('Data do recebimento')" bind="data.receivedAt" required />
                    </x-field>
                    <x-field :label="__('Forma de recebimento')" for="receive-method">
                        <x-combo id="receive-method" name="payment_method" :options="$methods" :label="__('Forma de recebimento')" bind="data.paymentMethod" />
                    </x-field>
                </div>
                <x-check name="emit_receipt" :checked="true" :label="__('Emitir recibo numerado agora')" />
                <template x-if="data.pixPayload">
                    <div class="pix">
                        <div class="pix-qr" x-html="data.pixQrSvg"></div>
                        <div class="pix-body">
                            <b>{{ __('Pix copia e cola para cobrar o inquilino') }}</b>
                            <div class="pix-code" tabindex="0" aria-label="{{ __('Código Pix copia e cola') }}" x-text="data.pixPayload"></div>
                            <button type="button" class="btn btn-sm" @click="window.kemoraCopy(data.pixPayload)"><x-icon name="copy" :size="14" />{{ __('Copiar Pix') }}</button>
                        </div>
                    </div>
                </template>
                <div class="modal-foot">
                    <button type="button" class="btn" @click="hide()">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary" :disabled="invalid">{{ __('Confirmar recebimento') }}</button>
                </div>
            </form>
        </template>
    </x-modal>
</div>

{{-- Parcelamento do atrasado --}}
<div x-data="installmentDialog" @kemora-installment.window="openWith($event.detail)">
    <x-modal id="installment-title" :title="__('Parcelar atrasado')">
        <x-slot:sub><p><b x-text="data.label"></b> · <span x-text="data.subtitle"></span></p></x-slot:sub>
        <template x-for="key in [formKey]" :key="key">
            <form method="POST" :action="data.action" class="stack-sm" novalidate>
                @csrf
                <div class="form-grid">
                    <x-field :label="__('Número de parcelas')" for="installment-count">
                        <x-combo id="installment-count" name="installments" :options="$installmentOptions" :label="__('Número de parcelas')" bind="'3'" @combo-change="count = $event.detail.value" />
                    </x-field>
                    <x-field :label="__('Primeiro vencimento')" for="installment-first">
                        <x-date id="installment-first" name="first_due_on" :label="__('Primeiro vencimento')" bind="data.firstDueOn" required @date-change="firstDue = $event.detail.value" />
                    </x-field>
                </div>
                <div class="plan" style="margin:0;">
                    <div class="plan-head"><b>{{ __('Previsão das parcelas') }}</b></div>
                    <template x-for="row in rows" :key="row.no">
                        <div class="plan-row"><span><b x-text="row.no"></b> · <span class="tnum" x-text="row.due"></span></span><b class="money" x-text="row.amount"></b></div>
                    </template>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn" @click="hide()">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Criar parcelamento') }}</button>
                </div>
            </form>
        </template>
    </x-modal>
</div>

{{-- Pagamentos de uma competência --}}
<div x-data="historyDialog" @kemora-payments.window="openWith($event.detail)">
    <x-modal id="history-title" :title="__('Pagamentos registrados')">
        <x-slot:sub><p><b x-text="data.label"></b> · <span x-text="data.subtitle"></span></p></x-slot:sub>
        <ul class="ledger">
            <template x-for="p in data.payments" :key="p.id">
                <li class="plan-row">
                    <span><b class="money" x-text="p.amount_formatted"></b><br><small class="muted" x-text="`${p.kind_label} · ${p.paid_on} · ${p.method}`"></small></span>
                    <span class="row">
                        <template x-if="p.receipt_url"><a class="btn btn-sm" :href="p.receipt_url" x-text="p.receipt_number"></a></template>
                        <template x-if="!p.receipt_url && p.emit_receipt_url">
                            <form method="POST" :action="p.emit_receipt_url">
                                @csrf
                                <input type="hidden" name="payment_id" :value="p.id">
                                <button type="submit" class="btn btn-sm">{{ __('Emitir recibo') }}</button>
                            </form>
                        </template>
                        <button type="button" class="btn btn-sm btn-danger"
                                @click="hide(); $dispatch('kemora-confirm', { title: @js(__('Estornar pagamento?')), message: `${p.amount_formatted} — ${p.paid_on}. ` + @js(__('O recibo vinculado é cancelado e o saldo volta a ficar em aberto.')), confirmLabel: @js(__('Estornar')), danger: true, action: p.refund_url })">{{ __('Estornar') }}</button>
                    </span>
                </li>
            </template>
        </ul>
        <div class="modal-foot"><button type="button" class="btn" @click="hide()">{{ __('Fechar') }}</button></div>
    </x-modal>
</div>

{{-- Ajuste de valor --}}
<div x-data="adjustDialog" @kemora-adjust.window="openWith($event.detail)">
    <x-modal id="adjust-title" :title="__('Ajustar valor da competência')">
        <x-slot:sub><p x-text="data.label"></p></x-slot:sub>
        <form method="POST" :action="data.action" class="stack-sm" novalidate>
            @csrf
            <x-field :label="__('Novo valor (R$)')" for="adjust-amount">
                <input id="adjust-amount" name="amount_brl" type="text" inputmode="numeric" class="input tnum" :value="amount" @input="typed($event.target.value)" data-required data-money data-autofocus>
            </x-field>
            <x-field :label="__('Motivo do ajuste (opcional)')" for="adjust-note">
                <input id="adjust-note" name="adjust_note" type="text" class="input" x-model="note" placeholder="{{ __('Ex.: abatimento de reparo combinado') }}">
            </x-field>
            <input type="hidden" name="apply_forward" value="1" :disabled="!forward">
            <button type="button" role="checkbox" class="check" :aria-checked="String(forward)" @click="forward = !forward">
                <span class="check-box" aria-hidden="true"><x-icon name="check" :size="13" /></span>
                <span>{{ __('Aplicar este valor às próximas competências não recebidas') }}</span>
            </button>
            <div class="modal-foot">
                <button type="button" class="btn" @click="hide()">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('Salvar ajuste') }}</button>
            </div>
        </form>
    </x-modal>
</div>

{{-- Confirmação --}}
<div x-data="confirmDialog" @kemora-confirm.window="openWith($event.detail)">
    <dialog x-ref="dialog" class="modal" role="alertdialog" aria-labelledby="confirm-title" aria-describedby="confirm-message" @cancel.prevent="hide()" @click="if ($event.target === $el) hide()">
        <div class="modal-box">
            <div class="modal-head">
                <h2 id="confirm-title" x-text="title"></h2>
                <button type="button" class="btn btn-quiet btn-icon" @click="hide()" aria-label="{{ __('Fechar') }}"><x-icon name="x" :size="18" /></button>
            </div>
            <p id="confirm-message" x-text="message"></p>
            <form method="POST" :action="action" novalidate>
                @csrf
                <template x-if="method !== 'POST'"><input type="hidden" name="_method" :value="method"></template>
                <template x-for="(value, key) in fields" :key="key"><input type="hidden" :name="key" :value="value"></template>
                <div class="modal-foot">
                    <button type="button" class="btn" @click="hide()" data-autofocus>{{ __('Voltar') }}</button>
                    <button type="submit" class="btn" :class="danger ? 'btn-danger' : 'btn-primary'" x-text="confirmLabel"></button>
                </div>
            </form>
        </div>
    </dialog>
</div>

{{-- Comando rápido --}}
<div x-data="palette(@js(route('quick-search')))" @kemora-palette.window="open($event.detail?.trigger)" @keydown.window="if ($event.key.toLowerCase() === 'k' && ($event.ctrlKey || $event.metaKey)) { $event.preventDefault(); $refs.dialog.open ? hide() : open() }">
    <dialog x-ref="dialog" class="modal palette" aria-label="{{ __('Comando rápido') }}" @cancel.prevent="hide()" @click="if ($event.target === $el) hide()">
        <div class="modal-box palette-box">
            <input type="text" class="input" x-model="query" @input.debounce.120ms="search()" data-autofocus
                   @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()"
                   role="combobox" aria-expanded="true" aria-controls="palette-list" :aria-activedescendant="items.length ? 'palette-' + highlight : null"
                   placeholder="{{ __('Imóvel, inquilino, recibo ou ação…') }}" aria-label="{{ __('Buscar ou ir para…') }}">
            <ul class="palette-list" id="palette-list" role="listbox">
                <template x-for="(item, index) in items" :key="item.url + item.label">
                    <li role="option" :id="'palette-' + index" :aria-selected="String(index === highlight)" class="palette-item" @mousemove="highlight = index" @click="go()">
                        <span><b x-text="item.label"></b><small x-text="item.sub"></small></span>
                    </li>
                </template>
            </ul>
            <p class="muted" role="status" x-show="loading">{{ __('Carregando…') }}</p>
            <p class="muted" x-show="!loading && !failed && items.length === 0">{{ __('Nada encontrado.') }}</p>
            <div class="row" role="alert" x-show="failed" x-cloak>
                <p>{{ __('A busca falhou.') }}</p>
                <button type="button" class="btn btn-sm" @click="search()">{{ __('Tentar de novo') }}</button>
            </div>
        </div>
    </dialog>
</div>

{{-- Carteira no celular --}}
<div x-data="drawer" @kemora-wallet.window="show($event.detail?.trigger)">
    <dialog x-ref="dialog" class="drawer" aria-label="{{ __('Carteira') }}" @cancel.prevent="hide()" @click="if ($event.target === $el) hide()">
        <div class="drawer-body">
            <div class="row-between">
                <h2>{{ __('Carteira') }}</h2>
                <button type="button" class="btn btn-quiet btn-icon" @click="hide()" aria-label="{{ __('Fechar') }}"><x-icon name="x" :size="18" /></button>
            </div>
            @include('partials.wallet-list')
        </div>
    </dialog>
</div>
