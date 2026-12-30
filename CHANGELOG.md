# Changelog

## Não publicado

- **Identidade:** papel claro com acento turquesa, Newsreader, Public Sans e IBM Plex Mono; ícones Phosphor; marca, favicon, PWA, PDFs e e-mails atualizados.
- **Navegação:** barra superior com rótulos e conta no avatar; carteira recolhível à direita; barra inferior com as cinco áreas no celular.
- **Landing:** abertura em uma coluna, faixa de recibos numerados, três momentos e chamada final.
- **Links de cliente:** portal e recibo públicos mostram quem enviou e pedem confirmação (CPF/CNPJ, telefone ou e-mail do contrato) antes de exibir dados, com limite de tentativas. Contratos sem nenhum desses dados pedem um PIN de 6 dígitos, criado no compartilhamento, guardado criptografado e informado pelo locador à parte.
- **Telas:** contrato e relatórios em abas, lucro por imóvel em tabela, foto na largura do cartão, telefone formatado, atraso em duas linhas, faixa de recibos revista e seletor de idioma no topo da landing.
- **Fluxo:** máscara de telefone, atalhos de cadastro em listas vazias, estado de envio nos botões e erro com nova tentativa na busca.

## [Unreleased]

### Kemora (2026-12-21)

- **Novo nome:** Zelo passa a se chamar Kemora. Recibos usam o prefixo `KM-`; os já emitidos são migrados preservando a sequência.
- **Nova identidade e navegação:** rail lateral com rótulos, carteira ao lado do conteúdo, comando rápido (Ctrl/Cmd+K), barra inferior no celular, Literata + DM Sans, controles próprios e tema claro/escuro.
- **Idiomas:** inglês (padrão), português e espanhol.
- **Portal do inquilino acessível ao inquilino** por link assinado de 30 dias (antes exigia o login do proprietário).
- **Desfazer** a remoção de despesa e de contrato de serviço.
- **Imóvel com foto**, envio de recibo e lembrete por SMTP, API `/api/v1` com token e webhook de pagamentos assinado.
- **QR Code Pix legível:** o desenho anterior era apenas decorativo e não podia ser lido por aplicativos de banco.
- **Correções:** confirmação de senha no cadastro, diálogos centralizados, tabelas no celular.
- **Produção:** imagem com assets compilados e FrankenPHP, proxy confiável configurável, dependências atualizadas sem avisos de segurança conhecidos.
- Documentos internos sobre a identidade anterior foram removidos.

### Contrato de prestação de serviços (2026-12-14)

- **Novo módulo Serviços** (`/servicos/contratos`, navegação superior e tab bar): gerador de contrato de prestação de serviços PJ/autônomo embutido no Zelo (decisão registrada; produto separado só com nova orientação), distinto do contrato de locação e da proposta comercial.
- **Formulário completo:** contratante e contratado com CPF/CNPJ validado, endereços opcionais, objeto, valor total com **à vista, metade na entrada + parcelas ou parcelado** (2–24x, resto de centavos nas primeiras parcelas, soma fechando o total), vigência, foro cidade/UF e cláusula adicional.
- **Cláusulas versionadas** em `clauses/*.md` (partes, objeto, valor/pagamento com valor por extenso, vigência, obrigações, rescisão, foro), interpolação testada e campo opcional vazio como "não informado".
- **Preview em folha** na identidade Correnteza com plano de pagamento, **PDF A4** baixável e aviso fixo de modelo educacional (não substitui advogado) na tela, no preview e no PDF.
- Lista com busca, edição, remoção com modal de confirmação e isolamento por dono; `LEGAL.md` atualizado.

## 0.5.0 - 2026-12-08

- **Pagamentos parciais, parcelamento de atrasados e recibo por pagamento**:
    - Nova tabela `payments` (com backfill automático das competências já quitadas) e vínculo `receipts.payment_id`, fechando o ciclo mês → vencimento → recebimento (integral, parcial ou parcelado) → recibo → próximo mês.
    - **Recebimento parcial**: sheet de recebimento com campo de valor mascarado em BRL, atalhos `Integral` / `Metade` / `Outro valor`, cálculo ao vivo do saldo restante, Pix copia e cola para o valor em aberto e novo estado `◐ PARCIAL · falta R$ X` no painel e na linha do tempo.
    - **Parcelamento de atrasados (2–12x)**: criação de plano mensal com divisão igual e resto na última parcela, baixa individual por parcela (com recibo próprio e indicação de parcela atrasada) e cancelamento do plano mantendo parcelas já pagas.
    - **Estorno por pagamento**: histórico de pagamentos por competência no painel e na tela do contrato, com estorno individual que cancela automaticamente o recibo daquele pagamento e recalcula o saldo.
    - **Recibo por pagamento/parcela**: `period_label` com sufixo (`· parcial` ou `· parcela 2/6`), tipo do pagamento no papel/PDF/lista e indicação do saldo restante da competência quando houver.
    - **Relatórios em regime de caixa**: barras mensais, lucro real por imóvel e carnê-leão derivados de `payments.paid_on`, além de "A receber (restos)" e "Parcelas a vencer".
    - **Portal do inquilino, CSV e Backup JSON**: portal exibe saldo restante, próximas parcelas e Pix do próximo valor em aberto; CSV ganha colunas `recebido_centavos`, `recebido_brl`, `resto_centavos`, `resto_brl` e `recibos`; backup JSON inclui `payments` por competência.

## 0.4.0 - 2026-12-08

- **Redesign completo v2 "Correnteza"**: fundo geleira fria (`#E7ECF1`), tinta azul-noite (`#0A1E33`), laranja-sinal (`#D9480F`) como única cor de ação, tema escuro "modo noite" (`#081222` / `#FF6A1A`), tipografia auto-hospedada **Sora** + **Instrument Sans** em `public/fonts/` (sem Bricolage Grotesque e sem dependência externa).
- **Navegação superior segmentada + tab bar inferior mobile**: Painel · Imóveis · Recibos · Relatórios · Conta, sem sidebar.
- **Painel de fluxo (`/painel`)**: trilho de 12 meses, rio segmentado com correnteza animada (recebido / atrasado / a vencer), linha do tempo horizontal com nós por vencimento e marcador `HOJE`, count-up nos valores grandes, sheet "Marcar recebido" com Pix copia e cola e emissão imediata do recibo (com animação de nascimento), desfazer recebimento, ajustar valor e lembrete de aniversário de contrato.
- **Landing ao vivo (`/`)**: quadro do mês corrente interativo usando os dados reais do demo — clicar num imóvel e marcar recebido emite o recibo ali mesmo.
- **Comprovante de fluxo (Recibo + PDF)**: novo visual azul-noite com valor gigante + extenso, linha de vida (Emitido → Recebido → Compartilhado), compartilhamento por link público assinado (30 dias), botão **WhatsApp** (`wa.me`), PDF A4 atualizado (sem picote nem canhoto) e cancelamento com motivo preservando a sequência.
- **Despesas por imóvel e lucro real**: novo model `Expense` (`POST /imoveis/{property}/despesas`), exibido em Imóveis, Relatórios e incluído no backup JSON.
- **Relatórios (`/relatorios`)**: KPIs do ano, barras mensais, lucro real por imóvel, lista/lançamento de despesas e **estimativa do carnê-leão** (`base × 27,5% − R$ 896,00`, claramente identificada como estimativa).
- **Simulador e agendamento de reajuste (`/contratos/{contract}`)**: "O ano em uma linha" (12 nós), checklist editável de documentos, simulador Atual → Diferença → Novo valor (IPCA 4,68%, IGP-M 6,12%, INPC 4,85% editáveis ou valor fixo) e agendamento (`POST /contratos/{contract}/reajuste`) respeitado pelo `CompetencySynchronizer` sem sobrescrever ajustes manuais.
- **Portal do inquilino (`/portal/{contract}`)**: próximo vencimento, **Pix copia e cola** (payload EMV/BR Code gerado a partir da chave Pix do locador), histórico mês a mês e recibo atual com 2ª via em PDF.
- **Seed de demonstração v2**: 4 imóveis (incluindo Kitnet Centro para demonstrar estado atrasado), sequência intacta `ZL-000001..ZL-000027` (`ZL-000016` cancelado, `ZL-000017` ajustado) e 8 despesas de 2026.

## 0.3.0 - 2026-12-05

- Landing de venda completa (problema/solução, prova com capturas, limites, planos sob consulta, FAQ, CTAs, SEO/OG/canonical/sitemap/robots) com animação de assinatura (etiquetas de chave), reveal ao rolar e contadores reais; respeita `prefers-reduced-motion`.
- README em EN/PT-BR no padrão de vitrine, com quickstart com saída esperada, tabela "What it validates" ligada a testes e capturas por superfície/tema.
- Script determinístico de capturas (`npm run screenshots`) gerando hero/og/GIF e capturas por superfície/tema.
- Acessibilidade: erros inline com `aria-describedby`/`role="alert"`/`aria-invalid`; e2e com axe (color-contrast ativo) e teste de contraste por estilo calculado.
- Tooling: `composer check` (Pint + PHPStan/Larastan + PHPUnit), CI GitHub Actions, LICENSE, CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, templates de issue/PR, `.env.example` comentado, `docs/decisions.md`.

## 0.2.0 - 2026-12-05

- Inquilino pessoa jurídica: o campo aceita CPF ou CNPJ (validação com dígitos verificadores) e o botão "Buscar CNPJ" preenche o nome e mostra razão social, situação cadastral e cidade (BrasilAPI, dados públicos da Receita Federal; cache de 24 h; se o serviço cair, o preenchimento manual continua valendo). O recibo mostra CPF ou CNPJ conforme o caso.
- Coluna `tenant_cpf` renomeada para `tenant_document` (a 0.1.0 nunca foi publicada); exportação CSV/JSON usa `documento_inquilino`.
- Service worker agora só guarda ativos estáticos; antes servia respostas dinâmicas do cache.

## 0.1.0 - 2026-12-04

- Estrutura inicial do Zelo (Laravel 13, SQLite, Blade, Tailwind 4, Alpine).
- Cadastro de locador, imóveis e contratos.
- Geração de competências mensais por contrato (dia 1–28, sem pró-rata).
- Cálculo de valor por extenso em português.
- Marcação de recebimento e emissão de recibo (`ZL-000001` por locador).
- PDF do recibo, visualização pública por link assinado (30 dias) e cancelamento.
- Exportação CSV/JSON e ações de conta (senha, exclusão).
- Autenticação completa (registro, login, recuperação, senha, exclusão).
- PWA básico, cabeçalhos de segurança e rate limit configurável.
- Testes PHPUnit, Playwright+axe, Pint e Larastan.
