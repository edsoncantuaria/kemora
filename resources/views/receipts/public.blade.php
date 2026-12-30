@extends('layouts.app', ['title' => __('Recibo :number', ['number' => $receipt->number])])

@section('content')
    <div class="page page-narrow stack">
        <div>
            <h1>{{ __('Recibo :number', ['number' => $receipt->number]) }}</h1>
            <p class="issuer">{{ __('Link enviado por :name pela Kemora.', ['name' => $receipt->landlord_name]) }} {{ __('Link válido até :date. Quem tem o link vê apenas este recibo.', ['date' => $validUntil->format('d/m/Y')]) }}</p>
        </div>

        @include('receipts._paper', ['receipt' => $receipt])

        <div class="row no-print">
            <a href="{{ $pdfUrl }}" class="btn btn-primary"><x-icon name="file-down" :size="16" />{{ __('Baixar PDF') }}</a>
            <button type="button" class="btn" data-print-page>{{ __('Imprimir') }}</button>
        </div>
        <p class="muted small">{{ __('O recibo registra o recebimento do valor na data indicada. Em caso de divergência, fale com o locador.') }}</p>
    </div>
@endsection
