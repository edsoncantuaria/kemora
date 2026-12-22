@extends('layouts.app', ['description' => __('Acompanhe o que foi recebido, o que está atrasado e o que vence. Emita recibos numerados em PDF.')])

@section('content')
    @php
        $monthName = \Illuminate\Support\Str::ucfirst($month->locale(app()->getLocale())->translatedFormat('F Y'));
        $short = $month->locale(app()->getLocale())->translatedFormat('M');
        $cta = auth()->check() ? [route('dashboard'), __('Abrir o mês')] : [route('register'), __('Criar conta')];
        $rows = [
            ['day' => '03', 'name' => 'Kitnet Centro', 'tenant' => 'Ana Souza', 'amount' => 'R$ 1.100,00', 'state' => 'late'],
            ['day' => '05', 'name' => 'Apto. 302', 'tenant' => 'Clara Mendes', 'amount' => 'R$ 2.400,00', 'state' => 'paid'],
            ['day' => '10', 'name' => 'Casa do Cedro', 'tenant' => 'João Ribeiro', 'amount' => 'R$ 1.800,00', 'state' => 'settles'],
            ['day' => '15', 'name' => 'Loja da Praça', 'tenant' => 'Paulo Araújo', 'amount' => 'R$ 1.500,00', 'state' => 'due'],
        ];
    @endphp

    <div class="landing">
        <section class="landing-hero">
            <h1>{{ __('Cada aluguel do mês, do vencimento ao recibo.') }}</h1>
            <p>{{ __('Para quem aluga de 1 a 10 imóveis: veja o que entrou, o que atrasou e o que vence, registre o recebimento e entregue o recibo numerado em PDF.') }}</p>
            <div><a class="btn btn-primary btn-lg" href="{{ $cta[0] }}">{{ $cta[1] }}</a></div>
        </section>

        <figure class="proof" style="margin:0" aria-label="{{ __('Exemplo do painel do mês: um recebimento é registrado e o recibo é emitido.') }}">
            <div class="proof-window" aria-hidden="true">
                <div class="proof-bar">
                    <b>{{ $monthName }}</b>
                    <span class="btn btn-primary btn-sm"><x-icon name="hand-coins" :size="15" />{{ __('Registrar recebimento') }}</span>
                </div>
                <div class="proof-body">
                    <div class="proof-rail">
                        <span><x-icon name="calendar-days" :size="18" />{{ __('Mês') }}</span>
                        <span><x-icon name="building-2" :size="18" />{{ __('Imóveis') }}</span>
                        <span><x-icon name="receipt-text" :size="18" />{{ __('Recibos') }}</span>
                        <span><x-icon name="chart-column" :size="18" />{{ __('Relatórios') }}</span>
                    </div>
                    <ul class="proof-rows">
                        @foreach ($rows as $row)
                            <li class="proof-row {{ $row['state'] === 'paid' ? 'is-paid' : ($row['state'] === 'late' ? 'is-late' : ($row['state'] === 'settles' ? 'settles' : '')) }}">
                                <div class="day"><b>{{ $row['day'] }}</b><span>{{ $short }}</span></div>
                                <div class="who"><b>{{ $row['name'] }}</b><span>{{ $row['tenant'] }}</span></div>
                                <b class="money" style="text-align:right">{{ $row['amount'] }}</b>
                                @if ($row['state'] === 'settles')
                                    <span class="swap"><span class="before"><x-status key="aberto" /></span><span class="after"><x-status key="recebido" /></span></span>
                                @else
                                    <span><x-status :key="['paid' => 'recebido', 'late' => 'atrasado', 'due' => 'aberto'][$row['state']]" /></span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="slip proof-slip" aria-hidden="true">
                <div class="slip-top">
                    <div>
                        <div class="slip-num">{{ __('Recibo') }} KM-000028</div>
                        <b class="slip-value money">R$ 1.800,00</b>
                        <div class="slip-words" lang="pt-BR">mil e oitocentos reais</div>
                    </div>
                </div>
                <div class="slip-foot">
                    <span>Casa do Cedro · João Ribeiro</span>
                    <span class="slip-note">{{ __('PDF, link assinado e WhatsApp') }}</span>
                </div>
            </div>
            <figcaption class="proof-caption">{{ __('Tela de exemplo com dados fictícios.') }}</figcaption>
        </figure>

        <ol class="steps">
            <li>
                <h2><x-icon name="building-2" />{{ __('Cadastre o imóvel') }}</h2>
                <p>{{ __('Com foto, inquilino, valor e dia do vencimento. As competências de cada mês aparecem sozinhas.') }}</p>
            </li>
            <li>
                <h2><x-icon name="hand-coins" />{{ __('Registre o recebimento') }}</h2>
                <p>{{ __('Integral, parcial ou parcelado em até 12 vezes, com Pix copia e cola do saldo e recibo numerado.') }}</p>
            </li>
            <li>
                <h2><x-icon name="chart-column" />{{ __('Acompanhe o ano') }}</h2>
                <p>{{ __('Lucro real por imóvel, despesas, reajuste por IPCA, IGP-M ou INPC, CSV, backup e estimativa de carnê-leão.') }}</p>
            </li>
        </ol>

        <section class="limits">
            <div>
                <h2>{{ __('O que faz') }}</h2>
                <ul>
                    <li><x-icon name="check" :size="16" />{{ __('Portal com saldo, Pix e 2ª via do recibo.') }}</li>
                    <li><x-icon name="check" :size="16" />{{ __('E-mail de recibo e lembrete pelo servidor SMTP configurado.') }}</li>
                    <li><x-icon name="check" :size="16" />{{ __('Contrato de prestação de serviços em PDF.') }}</li>
                </ul>
            </div>
            <div>
                <h2>{{ __('O que não faz') }}</h2>
                <ul>
                    <li><x-icon name="x" :size="16" />{{ __('Não movimenta dinheiro nem confirma o Pix no banco: o recebimento é registrado manualmente.') }}</li>
                    <li><x-icon name="x" :size="16" />{{ __('Não emite documento fiscal nem calcula imposto oficial.') }}</li>
                    <li><x-icon name="x" :size="16" />{{ __('Não substitui contrato de locação nem orientação jurídica.') }}</li>
                </ul>
            </div>
        </section>

        <div class="landing-end">
            <h2>{{ __('Monte o mês com o primeiro imóvel.') }}</h2>
            <a class="btn btn-primary btn-lg" href="{{ $cta[0] }}">{{ $cta[1] }}</a>
        </div>
    </div>

    <footer class="public-foot">Kemora · {{ __('Gestão de aluguéis para pessoa física') }}</footer>
@endsection
