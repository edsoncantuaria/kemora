@extends('layouts.app', ['title' => 'Recibo '.$receipt->number])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Comprovante de fluxo</div>
            <h1>Recibo {{ $receipt->number }}</h1>
            <p class="page-lead">Valor por extenso, linha de vida do documento e compartilhamento.</p>
        </div>
        <div class="head-actions no-print">
            <a href="{{ route('receipts.index') }}" class="btn btn-sec btn-sm">← Todos os recibos</a>
        </div>
    </div>

    <div class="stack">
        @include('receipts._paper', ['receipt' => $receipt, 'animate' => true])

        <section class="card card-pad no-print" x-data="{ openCancel: false }">
            <div class="card-head">
                <h2>Compartilhar</h2>
            </div>

            {{-- Fix #2: .share-link-row empilha rótulo acima do link no mobile --}}
            <div class="share-link-row">
                <span>Link público assinado (válido por 30 dias)</span>
                <b>{{ \Illuminate\Support\Str::limit($signedUrl, 72) }}</b>
            </div>

            <div class="recibo-acoes">
                <a href="{{ route('receipts.pdf', $receipt) }}" class="btn">Baixar PDF</a>
                <button type="button" class="btn btn-sec" data-copy-text="{{ $signedUrl }}" data-copy-msg="Link público assinado copiado (válido por 30 dias).">
                    Copiar link público
                </button>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sec">
                    Enviar por WhatsApp
                </a>
                @unless ($receipt->isCancelled())
                    <button type="button" class="btn btn-ghost" @click="openCancel = true">Cancelar recibo…</button>
                @endunless
            </div>

            @unless ($receipt->isCancelled())
                <div x-show="openCancel" x-cloak @keydown.escape.window="openCancel = false">
                    <div class="modal-backdrop" @click.self="openCancel = false">
                        <div class="modal-box" role="alertdialog" aria-modal="true" aria-labelledby="canc-titulo">
                            <div class="modal-head">
                                <h2 id="canc-titulo">Cancelar este recibo?</h2>
                                <button type="button" class="modal-close" @click="openCancel = false" aria-label="Fechar">×</button>
                            </div>
                            <form method="POST" action="{{ route('receipts.cancel', $receipt) }}" class="stack" style="gap:14px;">
                                @csrf
                                <div class="field">
                                    <label for="cancel_reason">Motivo do cancelamento (obrigatório)</label>
                                    <textarea id="cancel_reason" name="cancel_reason" class="input" required placeholder="Ex.: Valor emitido antes do abatimento acordado.">{{ old('cancel_reason') }}</textarea>
                                </div>
                                <p class="muted" style="font-size:13.5px;">O número continua na sequência como cancelado. Um novo recibo, se preciso, nasce com o próximo número.</p>
                                <div class="modal-foot" style="margin-top:4px;">
                                    <button type="button" class="btn btn-sec" @click="openCancel = false">Manter recibo</button>
                                    <button type="submit" class="btn btn-danger">Sim, cancelar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endunless
        </section>
    </div>
@endsection
