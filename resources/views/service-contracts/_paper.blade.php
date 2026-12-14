<article class="contrato-folha" aria-label="Texto do contrato de prestação de serviços">
    <p class="contrato-aviso">{{ $warning }}</p>
    <h2 class="contrato-titulo">Contrato de prestação de serviços</h2>
    <p class="contrato-sub">{{ $contract->contractor_name }} × {{ $contract->provider_name }} · {{ $contract->formattedAmount() }} · {{ $contract->paymentModeLabel() }}</p>

    @foreach ($clauses as $index => $clause)
        <section class="contrato-clausula">
            <h3>Cláusula {{ $index + 1 }}ª — {{ $clause['title'] }}</h3>
            @foreach ($clause['paragraphs'] as $paragraph)
                <p>{!! $paragraph !!}</p>
            @endforeach
        </section>
    @endforeach

    <div class="contrato-assinaturas">
        <div>
            <span class="contrato-linha"></span>
            <strong>{{ $contract->contractor_name }}</strong>
            <small>CONTRATANTE · {{ \App\Models\ServiceContract::documentKind($contract->contractor_document) }} {{ \App\Models\ServiceContract::formatDocument($contract->contractor_document) }}</small>
        </div>
        <div>
            <span class="contrato-linha"></span>
            <strong>{{ $contract->provider_name }}</strong>
            <small>CONTRATADO(A) · {{ \App\Models\ServiceContract::documentKind($contract->provider_document) }} {{ \App\Models\ServiceContract::formatDocument($contract->provider_document) }}</small>
        </div>
    </div>

    <p class="contrato-aviso">{{ $warning }}</p>
</article>
