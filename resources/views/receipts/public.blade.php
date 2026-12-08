@extends('layouts.app', ['title' => 'Recibo '.$receipt->number])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Link público assinado · sem login</div>
            <h1>Recibo {{ $receipt->number }}</h1>
            <p class="page-lead">Este link vale por 30 dias a partir da emissão. Qualquer pessoa com o link vê o recibo — sem ver o resto da conta.</p>
        </div>
    </div>

    <div class="stack">
        @include('receipts._paper', ['receipt' => $receipt])

        <section class="card card-pad no-print">
            <div class="card-head">
                <h2>Validade e cópia</h2>
            </div>
            <div class="resumo-linha">
                <span>Link válido até</span>
                <b class="tnum">{{ $validUntil->format('d/m/Y') }}</b>
            </div>
            <div class="resumo-linha">
                <span>Emitido por</span>
                <b>{{ $receipt->landlord_name }}@if($receipt->landlord_city) · {{ $receipt->landlord_city }}@endif</b>
            </div>
            <div class="resumo-linha">
                <span>Documento</span>
                <b>Recibo de aluguel · competência {{ mb_strtolower($receipt->period_label) }}</b>
            </div>
            <div class="row mt-4">
                <a href="{{ $pdfUrl }}" class="btn">Baixar PDF</a>
                <button type="button" class="btn btn-sec" data-print-page>Imprimir</button>
            </div>
            <p class="muted mt-3" style="font-size:13px;">Aviso legal: este recibo comprova o recebimento do valor acima na data indicada. Em caso de divergência, fale com o locador antes de considerar o documento.</p>
        </section>
    </div>
@endsection
