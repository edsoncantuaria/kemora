@extends('layouts.app', ['title' => __('Recibo :number', ['number' => $receipt->number])])

@section('content')
    <div class="page-head no-print">
        <div>
            <a class="crumb" href="{{ route('receipts.index') }}"><x-icon name="chevron-left" :size="14" />{{ __('Todos os recibos') }}</a>
            <h1>{{ __('Recibo :number', ['number' => $receipt->number]) }}</h1>
        </div>
        <div class="head-actions">
            <a href="{{ route('receipts.pdf', $receipt) }}" class="btn btn-primary"><x-icon name="file-down" :size="16" />{{ __('Baixar PDF') }}</a>
        </div>
    </div>

    <div class="stack">
        @include('receipts._paper', ['receipt' => $receipt])

        <section class="sheet sheet-pad no-print" x-data="modal({{ $errors->has('cancel_reason') ? 'true' : 'false' }})">
            <div class="sheet-head"><h2>{{ __('Compartilhar') }}</h2></div>
            <p class="small muted">{{ __('Link público assinado, válido até :date.', ['date' => $signedUntil->format('d/m/Y')]) }}</p>
            @include('partials.share-identity', ['contract' => $receipt->competency->contract])
            <div class="pix-code" tabindex="0" aria-label="{{ __('Link público do recibo') }}">{{ $signedUrl }}</div>
            <div class="row" style="margin-top:12px;">
                <button type="button" class="btn" data-copy-text="{{ $signedUrl }}" data-copy-msg="{{ __('Link público copiado.') }}"><x-icon name="copy" :size="16" />{{ __('Copiar link') }}</button>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn"><x-icon name="send" :size="16" />{{ __('Enviar por WhatsApp') }}</a>
                <form method="POST" action="{{ route('receipts.email', $receipt) }}">
                    @csrf
                    <button type="submit" class="btn"><x-icon name="mail" :size="16" />{{ __('Enviar por e-mail') }}</button>
                </form>
                @unless ($receipt->isCancelled())
                    <span class="spacer"></span>
                    <button type="button" class="btn btn-danger" @click="show($el)">{{ __('Cancelar recibo') }}</button>
                @endunless
            </div>

            @unless ($receipt->isCancelled())
                <x-modal id="cancel-title" :title="__('Cancelar este recibo?')" alert>
                    <form method="POST" action="{{ route('receipts.cancel', $receipt) }}" class="stack-sm" novalidate>
                        @csrf
                        <x-field :label="__('Motivo do cancelamento')" for="cancel_reason" name="cancel_reason">
                            <textarea id="cancel_reason" name="cancel_reason" class="input" rows="3" data-required data-autofocus placeholder="{{ __('Ex.: valor emitido antes do abatimento combinado.') }}">{{ old('cancel_reason') }}</textarea>
                        </x-field>
                        <p class="muted small">{{ __('O número continua na sequência como cancelado. Um novo recibo recebe o próximo número.') }}</p>
                        <div class="modal-foot">
                            <button type="button" class="btn" @click="hide()">{{ __('Manter recibo') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('Cancelar recibo') }}</button>
                        </div>
                    </form>
                </x-modal>
            @endunless
        </section>
    </div>
@endsection
