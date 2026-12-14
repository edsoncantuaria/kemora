<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="description" content="{{ $description ?? 'Zelo: controle de aluguéis para locador pessoa física. O mês como um fluxo, com recibos numerados em PDF.' }}">
    <meta property="og:title" content="{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — Seu aluguel na conta' }}">
    <meta property="og:description" content="{{ $description ?? 'Controle seus aluguéis, marque o recebido com um toque e emita recibos numerados em PDF.' }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ url('/og.png') }}">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : 'Seu aluguel na conta — '.config('app.name') }}</title>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        (function () {
            try {
                var stored = localStorage.getItem('zelo-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#141619' : '#FFFFFF');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $isPublicReceipt = request()->routeIs('receipts.public');
    $isAuthPage = request()->routeIs('login', 'register', 'password.*');
    $isLanding = request()->routeIs('home');
    $showAppNav = $user && ! $isPublicReceipt && ! $isAuthPage && ! $isLanding && ! request()->routeIs('onboarding');
    $currentMonth = now('America/Sao_Paulo')->format('Y-m');
@endphp
<body x-data>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

    <header class="topbar no-print">
        <a href="{{ $user && $showAppNav ? route('dashboard') : route('home') }}" class="brand">
            <svg class="brand-mark" viewBox="0 0 36 36" aria-hidden="true">
                <rect x="1" y="1" width="34" height="34" rx="6" fill="#FFFFFF" stroke="#E3E6EA"/>
                <path d="M8 13c5-4 9 4 14 0s6 3 6 3M8 20c5-4 9 4 14 0s6 3 6 3M8 27c5-4 9 4 14 0" fill="none" stroke="#1F5C3D" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span class="brand-name">Zelo</span>
            <span class="brand-tag" aria-hidden="true">aluguéis</span>
        </a>

        @if ($showAppNav)
            <nav class="topnav" aria-label="Navegação principal">
                <a href="{{ route('dashboard', ['mes' => $currentMonth]) }}" @if(request()->routeIs('dashboard')) class="ativo" aria-current="page" @endif>Painel</a>
                <a href="{{ route('properties.index') }}" @if(request()->routeIs('properties.*', 'contracts.*', 'portal.*')) class="ativo" aria-current="page" @endif>Imóveis</a>
                <a href="{{ route('receipts.index') }}" @if(request()->routeIs('receipts.index', 'receipts.show')) class="ativo" aria-current="page" @endif>Recibos</a>
                <a href="{{ route('service-contracts.index') }}" @if(request()->routeIs('service-contracts.*')) class="ativo" aria-current="page" @endif>Serviços</a>
                <a href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) class="ativo" aria-current="page" @endif>Relatórios</a>
                <a href="{{ route('account.show') }}" @if(request()->routeIs('account.*')) class="ativo" aria-current="page" @endif>Conta</a>
            </nav>
        @endif

        <div class="top-actions">
            <button type="button" class="theme-btn" @click="$store.theme.toggle()" :aria-pressed="String($store.theme.value === 'dark')" :aria-label="$store.theme.label()">
                <span aria-hidden="true">◐</span>
                <span class="theme-btn-text" x-text="$store.theme.shortLabel()">Escuro</span>
            </button>

            @if ($showAppNav)
                <a class="avatar" href="{{ route('account.show') }}" title="Conta de {{ $user->name }}">
                    <span aria-hidden="true">{{ $user->initials() }}</span>
                    <span class="sr-only">Conta de {{ $user->name }}</span>
                </a>
            @elseif ($user && ! $isPublicReceipt)
                <a class="btn btn-sm" href="{{ route('dashboard') }}">Ir ao painel</a>
            @else
                <a class="btn btn-sec btn-sm" href="{{ route('login') }}">Entrar</a>
                <a class="btn btn-sm" href="{{ route('register') }}">Começar grátis</a>
            @endif
        </div>
    </header>

    <main id="conteudo" class="page wrap" tabindex="-1">
        @if (session('status'))
            <div class="flash-toast" role="status" aria-live="polite" x-data="{ open: true }" x-show="open">
                <span>{{ session('status') }}</span>
                <button type="button" class="flash-toast-close" @click="open = false" aria-label="Fechar aviso">×</button>
            </div>
        @endif
        @if ($errors->any() && !isset($hideGlobalErrors))
            <div class="alert alert-error" role="alert" aria-live="assertive">
                <p style="font-weight:600;">Revise os campos abaixo.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @if ($showAppNav)
        <nav class="tabbar no-print" aria-label="Navegação mobile">
            <a href="{{ route('dashboard', ['mes' => $currentMonth]) }}" @if(request()->routeIs('dashboard')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M3 12c3-3 5 3 8 0s5 3 8 0"/><path d="M3 17c3-3 5 3 8 0s5 3 8 0"/><path d="M3 7c3-3 5 3 8 0s5 3 8 0"/></svg>
                Painel
            </a>
            <a href="{{ route('properties.index') }}" @if(request()->routeIs('properties.*', 'contracts.*', 'portal.*')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/></svg>
                Imóveis
            </a>
            <a href="{{ route('receipts.index') }}" @if(request()->routeIs('receipts.index', 'receipts.show')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                Recibos
            </a>
            <a href="{{ route('service-contracts.index') }}" @if(request()->routeIs('service-contracts.*')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
                Serviços
            </a>
            <a href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                Relatórios
            </a>
            <a href="{{ route('account.show') }}" @if(request()->routeIs('account.*')) class="ativo" aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5"/></svg>
                Conta
            </a>
        </nav>
    @endif

    {{-- Modal de confirmação acessível --}}
    <div x-data="confirmDialog()"
         @zelo-confirm.window="openDialog($event.detail)"
         @keydown.escape.window="if (open) closeDialog()">
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="confirm-title">
            <div class="modal-backdrop" @click.self="closeDialog()">
                <div class="modal-box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
                    <div class="modal-head">
                        <h2 id="confirm-title" x-text="title"></h2>
                        <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">×</button>
                    </div>
                    <p id="confirm-message" style="font-size:14.5px;" x-text="message"></p>
                    <form :action="action" method="POST">
                        @csrf
                        <template x-if="method !== 'POST'">
                            <input type="hidden" name="_method" :value="method">
                        </template>
                        <template x-for="(value, key) in fields" :key="key">
                            <input type="hidden" :name="key" :value="value">
                        </template>
                        <div class="modal-foot">
                            <button type="button" class="btn btn-sec" @click="closeDialog()" x-text="cancelLabel"></button>
                            <button type="submit" class="btn" :class="danger ? 'btn-danger' : ''" data-autofocus x-text="confirmLabel"></button>
                        </div>
                    </form>
                </div>
            </div>
        </dialog>
    </div>

    {{-- Sheet de marcar recebido (integral, parcial ou baixa de parcela) --}}
    <div x-data="receiveDialog()"
         @zelo-receive.window="openReceive($event.detail)"
         @keydown.escape.window="if (open) closeDialog()">
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="receive-title">
            <div class="modal-backdrop is-sheet" @click.self="closeDialog()">
                <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="receive-title">
                    <div class="modal-head">
                        <div>
                            <div class="eyebrow" style="margin-bottom:4px;">Registrar recebimento</div>
                            <h2 id="receive-title" x-text="label"></h2>
                            <p class="muted" style="font-size:13.5px;margin-top:2px;" x-text="subtitle" x-show="subtitle"></p>
                            <p class="muted" style="font-size:12.5px;margin-top:2px;">Integral, parcial ou parcelamento de atrasados em até 12x, com recibo numerado por pagamento.</p>
                        </div>
                        <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">×</button>
                    </div>
                    <form :action="action" method="POST" class="stack" style="gap:14px;">
                        @csrf
                        <template x-if="!fixedAmount && remainingCents > 0">
                            <div class="field">
                                <label for="receive-amount">Valor recebido</label>
                                <div class="amount-shortcuts" role="group" aria-label="Atalhos de valor">
                                    <button type="button" class="chip" :class="{ 'ativo': amountMode === 'integral' }" @click="setShortcut('integral')">Integral</button>
                                    <button type="button" class="chip" :class="{ 'ativo': amountMode === 'metade' }" @click="setShortcut('metade')">Metade</button>
                                    <button type="button" class="chip" :class="{ 'ativo': amountMode === 'outro' }" @click="setShortcut('outro')">Outro valor</button>
                                </div>
                                <input class="input tnum" id="receive-amount" name="amount_brl" type="text" inputmode="numeric" required x-ref="amountInput" x-model="amountBrl" @input="onAmountInput($event)" placeholder="R$ 0,00">
                                <div class="amount-preview" :class="{ 'is-error': amountInvalid }">
                                    <template x-if="amountInvalid">
                                        <span>Informe um valor entre R$ 0,01 e <b class="tnum" x-text="formatBRL(remainingCents)"></b>.</span>
                                    </template>
                                    <template x-if="!amountInvalid && remainingAfterCents > 0">
                                        <span>Resto a receber: <b class="tnum" x-text="formatBRL(remainingAfterCents)"></b></span>
                                    </template>
                                    <template x-if="!amountInvalid && remainingAfterCents === 0">
                                        <span>Quita o saldo desta competência.</span>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="fixedAmount && remainingCents > 0">
                            <div class="resumo-linha" style="padding:8px 12px;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--surface-2);">
                                <span>Valor da parcela</span>
                                <b class="tnum" x-text="formatBRL(remainingCents)"></b>
                            </div>
                        </template>
                        <div class="field">
                            <label for="receive-date">Data do recebimento</label>
                            <input class="input" id="receive-date" name="received_at" type="date" required x-ref="receivedAt" x-model="receivedAt">
                        </div>
                        <div class="field" @combo-change="paymentMethod = $event.detail.value">
                            <label for="receive-method">Forma de pagamento</label>
                            <template x-if="open">
                                <div class="combo combo--full"
                                     x-data="selectCombobox(@js([['value' => 'pix', 'label' => 'Pix'], ['value' => 'transferencia', 'label' => 'Transferência bancária'], ['value' => 'dinheiro', 'label' => 'Dinheiro'], ['value' => 'outro', 'label' => 'Outro']]), paymentMethod)"
                                     @click.outside="close()"
                                     @keydown.escape.window="if (open) close()">
                                    <input type="hidden" name="payment_method" :value="value">
                                    <button type="button"
                                            id="receive-method"
                                            class="combo-trigger"
                                            aria-haspopup="listbox"
                                            :aria-expanded="String(open)"
                                            :aria-label="'Forma de pagamento: ' + currentLabel"
                                            @click="toggle()">
                                        <span x-text="currentLabel"></span>
                                        <span class="combo-chev" aria-hidden="true">▾</span>
                                    </button>
                                    <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Forma de pagamento">
                                        <div class="combo-list">
                                            <template x-for="opt in options" :key="opt.value">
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
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <label class="check-item">
                            <input type="checkbox" name="emit_receipt" value="1" x-model="emitReceipt">
                            <span>Emitir recibo numerado agora</span>
                        </label>
                        <template x-if="pixPayload">
                            <div>
                                <div class="muted" style="font-size:11px;letter-spacing:0.06em;font-weight:600;margin-bottom:6px;">COBRANÇA MANUAL VIA PIX (SE O INQUILINO AINDA FOR PAGAR)</div>
                                <div class="pix-box">
                                    <div class="pix-qr" x-html="pixQrSvg"></div>
                                    <div style="min-width:0;flex:1;">
                                        <strong style="font-size:13px;">Pix copia e cola (estático)</strong>
                                        <div class="pix-code" tabindex="0" aria-label="Código Pix copia e cola" x-text="pixPayload"></div>
                                        <button type="button" class="btn btn-sec btn-sm mt-2" @click="copyPix()">Copiar Pix</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div class="modal-foot" style="margin-top:4px;">
                            <button type="button" class="btn btn-sec" @click="closeDialog()">Cancelar</button>
                            <button type="submit" class="btn" :disabled="amountInvalid">Confirmar recebimento</button>
                        </div>
                    </form>
                </div>
            </div>
        </dialog>
    </div>

    {{-- Sheet de parcelar atrasado --}}
    <div x-data="installmentDialog()"
         @zelo-installment.window="openInstallment($event.detail)"
         @keydown.escape.window="if (open) closeDialog()">
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="installment-title">
            <div class="modal-backdrop is-sheet" @click.self="closeDialog()">
                <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="installment-title">
                    <div class="modal-head">
                        <div>
                            <div class="eyebrow" style="margin-bottom:4px;">Parcelar atrasado</div>
                            <h2 id="installment-title" x-text="label"></h2>
                            <p class="muted" style="font-size:13.5px;margin-top:2px;" x-text="subtitle" x-show="subtitle"></p>
                        </div>
                        <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">×</button>
                    </div>
                    <form :action="action" method="POST" class="stack" style="gap:14px;">
                        @csrf
                        <div class="form-grid">
                            <div class="field" @combo-change="installments = $event.detail.value">
                                <label for="installment-count">Número de parcelas</label>
                                <template x-if="open">
                                    <div class="combo combo--full"
                                         x-data="selectCombobox(@js(collect(range(2, 12))->map(fn ($n) => ['value' => $n, 'label' => $n.'x'])->values()->all()), installments)"
                                         @click.outside="close()"
                                         @keydown.escape.window="if (open) close()">
                                        <input type="hidden" name="installments" :value="value">
                                        <button type="button"
                                                id="installment-count"
                                                class="combo-trigger"
                                                aria-haspopup="listbox"
                                                :aria-expanded="String(open)"
                                                :aria-label="'Número de parcelas: ' + currentLabel"
                                                @click="toggle()">
                                            <span x-text="currentLabel"></span>
                                            <span class="combo-chev" aria-hidden="true">▾</span>
                                        </button>
                                        <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Número de parcelas">
                                            <div class="combo-list">
                                                <template x-for="opt in options" :key="opt.value">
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
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="field">
                                <label for="installment-first-due">Primeiro vencimento</label>
                                <input class="input" id="installment-first-due" name="first_due_on" type="date" required x-model="firstDueOn">
                            </div>
                        </div>
                        <div>
                            <div class="muted" style="font-size:11.5px;letter-spacing:0.06em;font-weight:600;margin-bottom:6px;">PREVISÃO DAS PARCELAS (RESTO NA ÚLTIMA)</div>
                            <div class="parcelas-preview">
                                <template x-for="row in previewRows" :key="row.no">
                                    <div class="parcelas-preview-row">
                                        <span>Parcela <b x-text="`${row.no}/${row.total}`"></b> · vence <span class="tnum" x-text="row.due"></span></span>
                                        <b class="tnum" x-text="row.amount"></b>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="modal-foot" style="margin-top:4px;">
                            <button type="button" class="btn btn-sec" @click="closeDialog()">Cancelar</button>
                            <button type="submit" class="btn">Criar parcelamento</button>
                        </div>
                    </form>
                </div>
            </div>
        </dialog>
    </div>

    {{-- Sheet de histórico de pagamentos com estorno por pagamento --}}
    <div x-data="paymentsHistoryDialog()"
         @zelo-payments.window="openHistory($event.detail)"
         @keydown.escape.window="if (open) closeDialog()">
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="payments-history-title">
            <div class="modal-backdrop is-sheet" @click.self="closeDialog()">
                <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="payments-history-title">
                    <div class="modal-head">
                        <div>
                            <div class="eyebrow" style="margin-bottom:4px;">Histórico de pagamentos</div>
                            <h2 id="payments-history-title" x-text="label"></h2>
                            <p class="muted" style="font-size:13.5px;margin-top:2px;" x-text="subtitle" x-show="subtitle"></p>
                        </div>
                        <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">×</button>
                    </div>
                    <div class="pagamentos-lista">
                        <template x-if="payments.length === 0">
                            <p class="muted" style="font-size:14px;">Nenhum pagamento confirmado nesta competência.</p>
                        </template>
                        <template x-for="p in payments" :key="p.id">
                            <div class="pagamento-item">
                                <div class="pagamento-meta">
                                    <b class="tnum" x-text="p.amount_formatted"></b>
                                    <span class="muted" x-text="`${p.kind_label} · ${p.paid_on} · ${p.method}`"></span>
                                </div>
                                <div class="pagamento-acoes">
                                    <template x-if="p.receipt_url">
                                        <a class="btn btn-sec btn-sm" :href="p.receipt_url" x-text="`Recibo ${p.receipt_number}`"></a>
                                    </template>
                                    <template x-if="!p.receipt_url && p.emit_receipt_url">
                                        <form :action="p.emit_receipt_url" method="POST" style="display:inline;">
                                            @csrf
                                            <input type="hidden" name="payment_id" :value="p.id">
                                            <button type="submit" class="btn btn-sec btn-sm">Emitir recibo</button>
                                        </form>
                                    </template>
                                    <form :action="p.refund_url" method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm">Estornar</button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-sec" @click="closeDialog()">Fechar</button>
                    </div>
                </div>
            </div>
        </dialog>
    </div>

    {{-- Modal de ajustar valor da competência --}}
    <div x-data="adjustDialog()"
         @zelo-adjust.window="openAdjust($event.detail)"
         @keydown.escape.window="if (open) closeDialog()">
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="adjust-title">
            <div class="modal-backdrop" @click.self="closeDialog()">
                <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="adjust-title">
                    <div class="modal-head">
                        <h2 id="adjust-title" x-text="label"></h2>
                        <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">×</button>
                    </div>
                    <form :action="action" method="POST" class="stack" style="gap:14px;">
                        @csrf
                        <div class="field">
                            <label for="adjust-amount">Novo valor desta competência (R$)</label>
                            <input class="input" id="adjust-amount" name="amount_brl" type="text" inputmode="numeric" required x-ref="amountBrl" x-model="amountBrl" @input="onAmountInput($event)" placeholder="R$ 0,00">
                        </div>
                        <div class="field">
                            <label for="adjust-note">Motivo do ajuste (opcional)</label>
                            <input class="input" id="adjust-note" name="adjust_note" type="text" x-model="adjustNote" placeholder="Ex.: Abatimento de reparo acordado">
                        </div>
                        <label class="check-item">
                            <input type="checkbox" name="apply_forward" value="1" x-model="applyForward">
                            <span>Aplicar este valor às próximas competências não recebidas</span>
                        </label>
                        <div class="modal-foot" style="margin-top:4px;">
                            <button type="button" class="btn btn-sec" @click="closeDialog()">Cancelar</button>
                            <button type="submit" class="btn">Salvar ajuste</button>
                        </div>
                    </form>
                </div>
            </div>
        </dialog>
    </div>
</body>
</html>
