@php
    // Curva do rio (mesma fórmula usada no JS: base 85, amplitude 22, fase -0.6, viewBox 1200x170)
    $rioPoints = [];
    for ($x = -30; $x <= 1230; $x += 30) {
        $rioPoints[] = $x.','.round(85 + 22 * sin((2 * M_PI * $x) / 1200 - 0.6), 1);
    }
    $rioPath = 'M '.implode(' L ', $rioPoints);
    $rioDays = $today->daysInMonth;
    $rioHojePct = round((($today->day - 1) / max($rioDays - 1, 1)) * 100, 2);
@endphp

@extends('layouts.app', [
    'title' => 'Seu aluguel na conta',
    'description' => 'O Zelo mostra o mês como um rio: o que já entrou, o que está a caminho e o recibo pronto no fim.',
])

@section('content')
    <section class="hero reveal is-visible">
        <div class="hero-copy">
            <div class="eyebrow">O carnê do mês na correnteza · para locador pessoa física</div>
            <h1>Seu aluguel na conta. <span class="flow-word">Sem planilha.</span></h1>
            <p class="hero-sub">O mês corre como um rio: cada vencimento marca o nível na margem, o recebido enche a marca e o recibo sai numerado no fim.</p>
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

        {{-- O rio do mês: faixa verde em curva, vencimentos como marcas de nível na margem, recibo no fim --}}
        <div class="rio-mes"
             role="group"
             aria-label="Carnê do mês ao vivo: vencimentos de dia 1 a dia {{ $rioDays }}"
             x-data="heroLiveBoard(@js($heroItems), {{ $stats['next_receipt_int'] }}, @js($stats['month_label']), @js($today->format('d/m/Y')), {{ $rioDays }}, {{ $today->day }})">
            <div class="rio-head">
                <b>{{ $stats['month_label'] }} · ao vivo</b>
                <span class="pill" :class="hasLate ? 'p-vencido' : 'p-recebido'" x-text="hasLate ? '! ATRASADO' : '✓ EM DIA'">! ATRASADO</span>
            </div>

            <div class="rio-pista">
                <svg class="rio-curva" viewBox="0 0 1200 170" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <path class="rio-banda" d="{{ $rioPath }}"/>
                    <path class="rio-fluxo" d="{{ $rioPath }}"/>
                </svg>

                <template x-for="(item, idx) in items" :key="item.id">
                    <button type="button"
                            class="rio-no"
                            :class="noClass(item)"
                            :style="`left:${rioLeftPct(idx)}%; top:${rioYpct(item)}%; --ordem:${idx};`"
                            :aria-pressed="String(selectedId === item.id)"
                            @click="select(item.id)">
                        <span class="rn-margem" aria-hidden="true"><i></i></span>
                        <span class="rn-dia">dia <b x-text="item.due_day"></b></span>
                        <span class="rn-nome" x-text="item.nickname"></span>
                        <span class="rn-valor tnum" x-text="formatBRL(item.amount_cents)"></span>
                        <span class="rn-estado" x-text="item.label"></span>
                    </button>
                </template>
            </div>

            <div class="rio-escala" aria-hidden="true">
                <span>dia 1</span>
                <span class="rio-hoje" :style="`left:${hojePct}%;`">HOJE · {{ $today->day }}</span>
                <span>dia {{ $rioDays }}</span>
            </div>

            {{-- Fim do rio: a folha do recibo com picote e marca de nível --}}
            <div class="carne-folha">
                <span class="carne-rot">Fim do rio · o recibo nasce aqui</span>
                <div class="hero-receipt" :class="{ 'nascer': animating }">
                    <template x-if="selected && selected.receipt_number">
                        <div>
                            <div class="row-between">
                                <span class="hr-num" x-text="`RECIBO ${selected.receipt_number} · EMITIDO ${selected.receipt_issued_on}`"></span>
                                <span class="pill p-recebido nivel-recebido" :class="{ 'subiu': animating }"><span class="nr-txt">✓ RECEBIDO</span></span>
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
            </div>

            <div class="rio-foot tnum"
                 x-text="`{{ $stats['month_short'] }} · Recebido ${formatBRL(receivedTotal)} · A receber ${formatBRL(openTotal)}`">
                {{ $stats['month_short'] }}
            </div>
        </div>
    </section>

    <section class="secao reveal">
        <h2>Como funciona</h2>
        <p class="secao-sub">Três passos e o mês inteiro cabe numa tela.</p>
        <div class="passos">
            <article class="passo">
                <div class="n">01 · CADASTRE</div>
                <h3>Imóvel, inquilino e valor</h3>
                <p>Apelido, endereço, dia de vencimento e o valor do aluguel. O contrato fica amarrado ao fluxo do mês.</p>
            </article>
            <article class="passo">
                <div class="n">02 · ACOMPANHE O FLUXO</div>
                <h3>O dinheiro entrando</h3>
                <p>A faixa do mês mostra o nível de cada vencimento na margem: o que entrou, o que atrasou e o que ainda vem.</p>
            </article>
            <article class="passo">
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
