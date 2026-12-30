@extends('layouts.app', ['description' => __('Acompanhe o que foi recebido, o que está atrasado e o que vence. Emita recibos numerados em PDF.')])

@section('content')
    @php
        $cta = auth()->check() ? [route('dashboard'), __('Abrir o mês')] : [route('register'), __('Criar conta')];
        $receipts = [
            ['no' => 1, 'name' => 'Casa do Cedro', 'amount' => 'R$ 1.800,00', 'status' => 'recebido'],
            ['no' => 2, 'name' => 'Apto. 302', 'amount' => 'R$ 2.400,00', 'status' => 'recebido'],
            ['no' => 3, 'name' => 'Loja da Praça', 'amount' => 'R$ 750,00', 'status' => 'parcial'],
            ['no' => 4, 'name' => 'Kitnet Centro', 'amount' => 'R$ 1.100,00', 'status' => 'cancelado'],
            ['no' => 5, 'name' => 'Kitnet Centro', 'amount' => 'R$ 1.100,00', 'status' => 'recebido'],
        ];
        $latest = ['no' => 6, 'name' => 'Casa do Cedro', 'amount' => 'R$ 1.800,00', 'status' => 'recebido'];
    @endphp

    <div class="landing">
        <section class="landing-hero">
            <h1>{{ __('Cada aluguel do mês, do vencimento ao recibo.') }}</h1>
            <p>{{ __('Para quem aluga de 1 a 10 imóveis: veja o que entrou, o que atrasou e o que vence, registre o recebimento e entregue o recibo numerado em PDF.') }}</p>
            <a class="btn btn-primary btn-lg" href="{{ $cta[0] }}">{{ $cta[1] }}</a>
        </section>
    </div>

    <figure class="receipts-strip">
        <ol class="receipts-track" tabindex="0" aria-label="{{ __('Exemplo de recibos numerados') }}">
            @foreach ([...$receipts, $latest] as $receipt)
                <li class="stub {{ $receipt['status'] === 'cancelado' ? 'is-cancelled' : '' }} {{ $loop->last ? 'is-latest' : '' }}">
                    <span class="stub-head">
                        <span class="receipt-no">KM-{{ str_pad((string) $receipt['no'], 6, '0', STR_PAD_LEFT) }}</span>
                        @if ($loop->last)
                            <span class="stamp" aria-hidden="true">{{ __('Novo') }}</span>
                        @endif
                    </span>
                    <b class="money">{{ $receipt['amount'] }}</b>
                    <span class="stub-name">{{ $receipt['name'] }}</span>
                    <x-status :key="$receipt['status']" />
                </li>
            @endforeach
        </ol>
        <figcaption class="strip-caption">{{ __('Exemplo com dados fictícios. A numeração segue mesmo quando um recibo é cancelado.') }}</figcaption>
    </figure>

    <div class="landing">
        <ol class="moments">
            <li>
                <h2><x-icon name="calendar-days" />{{ __('Vencimento') }}</h2>
                <p>{{ __('Imóvel, inquilino, valor e dia do vencimento cadastrados uma vez. As competências de cada mês aparecem sozinhas, com o que está atrasado em destaque.') }}</p>
            </li>
            <li>
                <h2><x-icon name="hand-coins" />{{ __('Recebimento') }}</h2>
                <p>{{ __('Integral, parcial ou parcelado em até 12 vezes, com Pix copia e cola do saldo. O registro é manual: o app não movimenta dinheiro.') }}</p>
            </li>
            <li>
                <h2><x-icon name="receipt-text" />{{ __('Recibo') }}</h2>
                <p>{{ __('Número em sequência, valor por extenso, PDF e link assinado para o inquilino, com confirmação de identidade.') }}</p>
            </li>
        </ol>

        <div class="landing-end">
            <h2>{{ __('Monte o mês com o primeiro imóvel.') }}</h2>
            <a class="btn btn-primary btn-lg" href="{{ $cta[0] }}">{{ $cta[1] }}</a>
        </div>
    </div>

    <footer class="public-foot">
        <span>Kemora · {{ __('Gestão de aluguéis para pessoa física') }}</span>
        <x-language-switcher />
    </footer>
@endsection
