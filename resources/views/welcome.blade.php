@extends('layouts.app', [
    'title' => 'Seu aluguel na conta',
    'description' => 'O Zelo mostra o mês como um fluxo: o que já entrou, o que está a caminho e o recibo pronto no fim.',
])

@section('content')
    <section class="hero reveal is-visible">
        <div class="hero-grid">
            <div>
                <div class="eyebrow">Controle de aluguéis · para locador pessoa física</div>
                <h1>Seu aluguel na conta. <span class="flow-word">Sem planilha.</span></h1>
                <p class="hero-sub">O Zelo mostra o mês como um fluxo: o que já entrou, o que está a caminho e o recibo pronto no fim. Um toque para marcar recebido.</p>
                <div class="hero-cta">
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn btn-lg">{{ auth()->check() ? 'Abrir painel do mês' : 'Criar conta grátis' }}</a>
                    <a href="{{ auth()->check() ? route('properties.create') : route('login') }}" class="btn btn-ghost btn-lg">{{ auth()->check() ? 'Cadastrar imóvel' : 'Entrar na demonstração' }}</a>
                </div>
                <div class="hero-proof">
                    <div class="hp">
                        <b class="tnum">R$ {{ number_format($stats['received_year_cents'] / 100, 0, ',', '.') }}</b>
                        <span>recebidos em {{ $stats['year'] }}</span>
                    </div>
                    <div class="hp">
                        <b class="tnum">{{ $stats['receipts_count'] }}</b>
                        <span>recibos numerados</span>
                    </div>
                    <div class="hp">
                        <b class="tnum">{{ $stats['skipped_count'] }}</b>
                        <span>números pulados</span>
                    </div>
                    <div class="hp">
                        <b class="tnum">{{ $stats['properties_count'] }}</b>
                        <span>imóveis no fluxo</span>
                    </div>
                </div>
            </div>

            <div class="hero-board"
                 aria-label="Demonstração ao vivo do quadro do mês"
                 x-data="heroLiveBoard(@js($heroItems), {{ $stats['next_receipt_int'] }}, @js($stats['month_label']), @js($today->format('d/m/Y')))">
                <div class="hero-board-head">
                    <b>{{ $stats['month_label'] }} · ao vivo</b>
                    <span class="pill" :class="hasLate ? 'p-vencido' : 'p-recebido'" x-text="hasLate ? '! ATRASADO' : '✓ EM DIA'">! ATRASADO</span>
                </div>

                <div class="hero-keys">
                    <template x-for="item in items" :key="item.id">
                        <button type="button"
                                class="hero-key"
                                :class="{ 'selecionada': selectedId === item.id }"
                                :aria-pressed="String(selectedId === item.id)"
                                @click="select(item.id)">
                            <span class="hk-info">
                                <span class="hk-nome" x-text="item.nickname"></span>
                                <span class="hk-sub" x-text="`${item.tenant} · vence dia ${item.due_day}`"></span>
                            </span>
                            <span class="hk-valor tnum" x-text="formatBRL(item.amount_cents)"></span>
                            <span class="hk-status pill" :class="item.pill_class" x-text="item.label"></span>
                        </button>
                    </template>
                </div>

                <div class="hero-receipt" :class="{ 'nascer': animating }">
                    <template x-if="selected && selected.receipt_number">
                        <div>
                            <div class="row-between">
                                <span class="hr-num" x-text="`RECIBO ${selected.receipt_number} · EMITIDO ${selected.receipt_issued_on}`"></span>
                                <span class="pill p-recebido">✓ RECEBIDO</span>
                            </div>
                            <div class="hr-valor tnum" x-text="formatBRL(selected.amount_cents)"></div>
                            <div class="hr-extenso" x-text="selected.receipt_words"></div>
                            <div class="row mt-3">
                                <a class="btn btn-sec btn-sm" href="{{ auth()->check() ? route('receipts.index') : route('login') }}">Abrir o recibo</a>
                                <span class="muted" style="font-size:12.5px;">Link público assinado · válido por 30 dias</span>
                            </div>
                        </div>
                    </template>

                    <template x-if="selected && !selected.receipt_number">
                        <div>
                            <div class="row-between">
                                <span class="hr-num" x-text="`PRÓXIMO RECIBO: ${nextReceiptLabel}`"></span>
                                <span class="pill" :class="selected.pill_class" x-text="selected.label"></span>
                            </div>
                            <div class="hr-valor tnum" x-text="formatBRL(selected.amount_cents)"></div>
                            <div class="hr-extenso" x-text="`${selected.nickname} · ${selected.tenant} · ${monthLabel.toLowerCase()}`"></div>
                            <p class="muted mt-2" style="font-size:13.5px;">Simule o registro do pagamento em Pix: o recibo nasce numerado, com o valor por extenso.</p>
                            <button type="button" class="btn mt-3" @click="markReceived()">Marcar recebido agora (Pix)</button>
                        </div>
                    </template>
                </div>

                <div class="muted" style="padding:10px 18px;background:var(--surface);border-top:1px solid var(--line);font-size:12.5px;"
                     x-text="`{{ $stats['month_short'] }} · Recebido ${formatBRL(receivedTotal)} · A receber ${formatBRL(openTotal)}`">
                    {{ $stats['month_short'] }}
                </div>
            </div>
        </div>
    </section>

    <section class="secao reveal">
        <h2>Como funciona</h2>
        <p class="secao-sub">Três passos e o mês inteiro cabe numa tela.</p>
        <div class="passos">
            <article class="card passo">
                <div class="n">01 · CADASTRE</div>
                <h3>Imóvel, inquilino e valor</h3>
                <p>Apelido, endereço, dia de vencimento e o valor do aluguel. O contrato fica amarrado ao fluxo do mês.</p>
            </article>
            <article class="card passo">
                <div class="n">02 · ACOMPANHE O FLUXO</div>
                <h3>O dinheiro entrando</h3>
                <p>A linha do mês mostra cada vencimento como um nó: o que entrou, o que atrasou e o que ainda vem.</p>
            </article>
            <article class="card passo">
                <div class="n">03 · RECIBO PRONTO</div>
                <h3>Numerado, com valor por extenso</h3>
                <p>Ao marcar recebido, nasce o recibo ZL-000028… com link público assinado, PDF e envio por WhatsApp.</p>
            </article>
        </div>
    </section>

    <section class="secao reveal">
        <h2>O que o Zelo não faz</h2>
        <p class="secao-sub">Sem prometer o que não entrega. O resto fica com o banco e o contador.</p>
        <div class="card mt-5">
            <ul class="nao-faz">
                <li><span class="x" aria-hidden="true">✕</span><span><b>Não emite boleto</b> nem cobrança bancária — a cobrança é manual, via Pix copia e cola.</span></li>
                <li><span class="x" aria-hidden="true">✕</span><span><b>Não confirma Pix sozinho</b> — quem marca recebido é você, com um toque.</span></li>
                <li><span class="x" aria-hidden="true">✕</span><span><b>Não calcula multa nem juros</b> — o valor do mês é o do contrato, com ajuste manual quando combinado.</span></li>
                <li><span class="x" aria-hidden="true">✕</span><span><b>Não faz contrato nem garantia</b> — e não declara IR por você: só estima o carnê-leão para organizar com o contador.</span></li>
                <li><span class="x" aria-hidden="true">✕</span><span><b>Não é sistema de imobiliária</b> — é para locador pessoa física, de 1 a 10 imóveis.</span></li>
            </ul>
        </div>
    </section>

    <section class="secao reveal">
        <h2>Feito para quem recebe aluguel todo mês</h2>
        <p class="secao-sub">Marina Costa, Belo Horizonte, 4 imóveis — é a conta de demonstração. Entre e acompanhe o fluxo de dezembro.</p>
        <div class="hero-cta">
            <a href="{{ route('login') }}" class="btn btn-sec btn-lg">Entrar na demonstração →</a>
            <span class="muted" style="font-size:13.5px;">demo@zelo.example · senha-demo-1234</span>
        </div>
    </section>

    <footer class="footer-landing">
        <span><b style="font-family:var(--font-display);color:var(--ink);">Zelo</b> · controle de aluguéis para locador pessoa física</span>
        <span>Sem boleto, sem Pix automático, sem cobrança bancária</span>
    </footer>
@endsection
