# Zelo — especificação

Produto: app web brasileiro (somente PT-BR) para o locador pessoa física (1 a 10 imóveis) controlar aluguéis, marcar recebido e emitir recibo em PDF.
Vendável a um usuário final real. Issue de origem: edsoncantuaria/edsoncantuaria#57. Stack: Laravel 13, PHP 8.5, SQLite, Blade + Alpine + Tailwind 4 (Vite), dompdf (barryvdh/laravel-dompdf), PHPUnit, Playwright + axe, Pint, Larastan.
Nome: Zelo (funciona em PT; é só BR). Não publicar; demo local.

## Domínio
- Imóvel (apelido, endereço, cidade/UF, observações). Contrato (imóvel, inquilino nome + CPF opcional validado, valor mensal em centavos, dia de vencimento 1–28, início, fim opcional, rótulo de reajuste: "reajuste anual; o usuário informa o novo valor" — SEM fórmula de IPCA/IGP-M, e o mês de aniversário do contrato gera um lembrete).
- Competência (contract_id, mês YYYY-MM, valor devido em centavos, vencimento): geradas por função pura `App\Domain\Rent\Competencies::forContract(...)`, incluindo contrato iniciado no meio do mês (primeira competência proporcional? NÃO: sem pró-rata; a primeira competência é o mês do início, valor cheio, o usuário pode ajustar o valor daquela competência), mudança de valor (reajuste informado vale a partir de uma competência), fim de contrato, dia 29–31 não permitido (limitar a 28).
- Estado derivado: aguardando (antes do vencimento), atrasado (depois, sem recebimento), parcial (recebido parte do valor, com saldo restante) e recebido (quitado, com data e forma: Pix, dinheiro, transferência, outro). Aceita recebimento integral, parcial e parcelamento de atrasados (2–12 parcelas), com estorno individual por pagamento e recibo numerado por pagamento.
- Recibo: número sequencial por locador (ZL-000001), locador (nome, CPF opcional, cidade), inquilino, imóvel, competência/período, valor recebido e valor por extenso em português (função própria e testada, até milhões, centavos), data, forma, local e data de emissão. PDF A4 (dompdf) e HTML público de visualização por link assinado (URL assinada do Laravel, expira em 30 dias, sem login para o inquilino). Aviso no rodapé: "Recibo simples de aluguel. Não substitui documento fiscal nem contrato." Reimpressão registrada (contador por recibo) e cancelamento de recibo com motivo (recibo cancelado continua listado).
- Não faz: boleto, Pix real, garantia locatícia, cálculo de IR/carnê-leão, integração bancária, imobiliária. Declarar em LEGAL.md e na landing.

## Telas (PT-BR)
1. Landing própria (conceito: parede/quadro de chaves interativo), sem esqueleto genérico, sem dados inventados, com "o que o Zelo não faz".
2. Registro, login, recuperação de senha REAL (link de uso único, e-mail, teste provando), telas próprias; senha mínima 10; rate limit configurável via config/zelo.php (ZELO_RATE_LIMIT, padrão 5/min; NUNCA afrouxar por APP_ENV).
3. Onboarding: dados do locador (nome, CPF opcional, cidade) e primeiro imóvel.
4. Quadro do mês (home): seletor de mês, etiquetas de chave por contrato com estado, valor, vencimento, ação "marcar recebido" (modal do sistema: data, forma) e "emitir recibo"; resumo do mês (a receber, recebido, atrasado) e lembrete de reajuste.
5. Imóveis e contratos: lista, criar/editar, encerrar contrato (modal), histórico de competências, ajustar valor de competência (modal).
6. Recibos: lista com busca, visualizar, baixar PDF, copiar link assinado, cancelar (modal de perigo).
7. Exportar CSV (competências do ano) e backup JSON; conta (alterar senha, apagar conta com modal de perigo); 403/404/419/429/500/503 próprios.
8. Todas as confirmações = modal do sistema acessível (alertdialog, foco preso, Esc); nunca alert/confirm/prompt.
9. PWA básico, logo simples e marcante (SVG claro/escuro: etiqueta de chave com "Z"), favicon, OG.

## Qualidade exigida
- Políticas: o usuário só acessa seus próprios dados (testar IDOR em todas as rotas). Form Requests, rate limit, cabeçalhos de segurança, CSRF, URL assinada para recibo público.
- Testes: PHPUnit (competências em casos de borda, valor por extenso, numeração de recibo sem repetição sob concorrência simples, estados com Carbon::setTestNow, políticas, recuperação de senha, PDF gerado com conteúdo esperado) + Playwright com axe (landing, login, registro, recuperação, quadro, imóveis, recibos, modal) em 1440/768/360, claro/escuro, sem overflow horizontal; banco do e2e isolado (database/e2e.sqlite); o teste de recuperação usa usuário próprio.
- Pint e Larastan limpos. Demo seeder: locador fictício com 3 imóveis e histórico pago até o mês retrasado (credencial só no README/seed).
- README.md PT-BR, LEGAL.md, CHANGELOG.md, LICENSE MIT, docs/revisao.md com nota HONESTA e medições reais, Dockerfile enxuto (não construir), docs/screenshots reais.
- Sem emojis, sem "slop", sem dados reais, sem mencionar nenhuma ferramenta de IA.
