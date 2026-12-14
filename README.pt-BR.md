<a id="readme-top"></a>

<div align="center">

# Zelo

**Seu aluguel na conta. Sem planilha.**

Controle de aluguéis para locadores pessoa física (1 a 10 imóveis): o mês como uma linha do tempo, o dinheiro entrando no fluxo, lucro real por imóvel e recibo numerado pronto em PDF.

[Quickstart](#quickstart) · [O que é](#o-que-é) · [Instalar](#instalar) · [Testes](#como-testar) · [Licença](#licença)

**[English](README.md) · [Português (Brasil)](README.pt-BR.md)**

![CI](https://github.com/edsoncantuaria/zelo/actions/workflows/ci.yml/badge.svg)
![Licença](https://img.shields.io/badge/licen%C3%A7a-MIT-0A1E33)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-D9480F)

</div>

> [!IMPORTANT]
> O Zelo é uma aplicação local-first para controle de recebimentos e recibos. Não processa pagamentos, não emite cobrança bancária, não confirma Pix automaticamente e não substitui orientação contábil, jurídica ou fiscal. Não use dados reais na demonstração pública.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Fluxo do Zelo: landing ao vivo, login, painel do mês, sheet de recebimento com Pix, relatórios e recibos" width="760">
</p>

## Links rápidos

- [Sistema visual](design/design-system.md)
- [Documentação de decisões](docs/decisions.md)
- [Especificação](docs/ESPECIFICACAO.md)
- [Revisão / nota](docs/revisao.md)
- [Termos e privacidade](LEGAL.md)
- [Changelog](CHANGELOG.md)

## O que é

O Zelo é um aplicativo web em Laravel 13 + SQLite voltado para locadores pessoa física. Na interface neutra (fundo `#F7F8FA`, superfície e barra superior brancas, borda `#E3E6EA`, Inter 13px auto-hospedada e acento verde escuro fino), o mês ganha forma de **linha do tempo horizontal** com uma **barra segmentada** (recebido / atrasado / a vencer) e **recibos numerados**.

O foco é o dia a dia sem planilha: saber quem pagou, cobrar manualmente via Pix copia e cola, registrar recebimentos integrais, parciais ou parcelamentos de atrasados (2–12x), emitir recibos sequenciais em PDF por pagamento, lançar despesas por imóvel para ver o lucro real, simular e agendar reajustes e acompanhar a estimativa mensal do carnê-leão.

## O que não faz

- **Não emite boleto** nem cobrança bancária — a cobrança é manual, via Pix copia e cola.
- **Não confirma Pix sozinho** — quem marca recebido é o locador, com um toque.
- **Não calcula multa nem juros** — o valor do mês é o do contrato, com ajuste manual quando combinado.
- **Não faz contrato de locação nem garantia locatícia** — e não declara IR por você (apenas estima o carnê-leão para organização com o contador). O módulo Serviços gera apenas um modelo educacional de contrato de prestação de serviços, sem aconselhamento jurídico (ver [`LEGAL.md`](LEGAL.md)).
- **Não é sistema de imobiliária** nem integração bancária.

## Quickstart

```bash
composer run setup
php artisan db:seed
php artisan serve
```

Saída esperada:

```text
INFO  Server running on [http://127.0.0.1:8000].
Press Ctrl+C to stop the server
```

Abra `http://127.0.0.1:8000`.

Demonstração local (criada pelo `DemoSeeder`):
- E-mail: `demo@zelo.example`
- Senha: `senha-demo-1234`
- Locadora fictícia: **Marina Costa** (Belo Horizonte/MG, chave Pix `marina.costa@zelo.example`), **4 imóveis** (Casa do Cedro, Apto. 302, Loja da Praça, Kitnet Centro), **27 recibos sequenciais** (`ZL-000001`…`ZL-000027`, com `ZL-000016` cancelado e `ZL-000017` ativo ajustado), **8 despesas** (R$ 1.195,00 em 2026), **R$ 77.050,00** recebidos e **R$ 75.855,00** de lucro real no ano.

## Recursos

| Recurso | Onde |
|---|---|
| Landing com quadro de dezembro ao vivo | `/` |
| Quadro do mês: trilho de 12 meses, rio segmentado, linha do tempo, filtros e lembrete de reajuste | `/painel` |
| Sheet "Marcar recebido" (data + forma + Pix copia e cola + emitir recibo na hora) | botão **Marcar recebido** no painel |
| Imóveis com mini-rio do mês, despesas e lucro real | `/imoveis` |
| Cadastro de imóvel + contrato em 3 passos com consulta CNPJ | `/imoveis/novo` |
| Contrato: "O ano em uma linha" (12 nós), checklist de documentos e **simulador + agendamento de reajuste** (IPCA, IGP-M, INPC ou valor fixo) | `/contratos/{contract}` |
| Recibos sequenciais (`ZL-000001…`) com comprovante de fluxo, linha de vida, PDF A4, link público assinado (30 dias), WhatsApp (`wa.me`) e cancelamento com motivo | `/recibos` e `/recibos/{receipt}` |
| Relatórios: KPIs do ano, barras mensais, lucro real por imóvel, **despesas por imóvel** e **carnê-leão estimado** | `/relatorios` |
| **Portal do inquilino**: próximo aluguel, Pix copia e cola (BR Code EMV), histórico mês a mês e 2ª via PDF | `/portal/{contract}` |
| **Contratos de serviço** (PJ/autônomo): partes com CPF/CNPJ validado, objeto, valor à vista/metade na entrada/parcelado, vigência, foro, cláusulas versionadas em `clauses/*.md`, preview em folha e PDF com aviso de modelo educacional | `/servicos/contratos` |
| Conta (perfil, chave Pix, senha, exportar CSV, backup JSON com despesas e exclusão) | `/conta` |

## O que valida

| Validação | Comportamento | Teste |
|---|---|---|
| CPF do locador/inquilino | Rejeita CPF com dígitos verificadores inválidos; aceita CPF válido | [`tests/Unit/Rules/CpfTest.php`](tests/Unit/Rules/CpfTest.php) |
| CNPJ do inquilino | Rejeita CNPJ inválido; aceita CNPJ válido e formata | [`tests/Unit/Domain/Document/CnpjTest.php`](tests/Unit/Domain/Document/CnpjTest.php) |
| Dia de vencimento 1–28 | Recusa dia 0/29+; gera vencimentos válidos no mês | [`tests/Unit/Domain/Rent/CompetenciesTest.php`](tests/Unit/Domain/Rent/CompetenciesTest.php) |
| Valor do aluguel > 0 | Valor zerado/negativo é recusado (form request e domínio) | [`tests/Unit/Domain/Rent/CompetenciesTest.php`](tests/Unit/Domain/Rent/CompetenciesTest.php) |
| Datas do contrato | Fim não pode ser anterior ao início; competências respeitam o fim | [`tests/Unit/Domain/Rent/CompetenciesTest.php`](tests/Unit/Domain/Rent/CompetenciesTest.php) |
| Competências e reajuste agendado | Sincronizador aplica reajuste futuro sem sobrescrever ajuste manual | [`tests/Feature/CorrentezaFeaturesTest.php`](tests/Feature/CorrentezaFeaturesTest.php) |
| Recibo duplicado bloqueado | Competência com recibo ativo não gera outro recibo | [`tests/Feature/CompetencyAndReceiptTest.php`](tests/Feature/CompetencyAndReceiptTest.php) |
| Valor por extenso | Converte centavos para reais/centavos por extenso (pt-BR) | [`tests/Unit/Domain/Money/AmountInWordsTest.php`](tests/Unit/Domain/Money/AmountInWordsTest.php) |
| URL assinada do recibo | Link público válido abre; assinatura inválida é rejeitada | [`tests/Feature/CompetencyAndReceiptTest.php`](tests/Feature/CompetencyAndReceiptTest.php) |
| Despesas, carnê-leão e Pix BR Code | Validação de despesa, estimativa `base × 27,5% − 896`, payload EMV Pix no portal | [`tests/Feature/CorrentezaFeaturesTest.php`](tests/Feature/CorrentezaFeaturesTest.php) |
| Contrato de serviço | Plano à vista/metade/parcelado fecha o total, interpolação de todos os campos nas cláusulas, campo opcional vazio vira "não informado", PDF com aviso legal, isolamento por dono | [`tests/Unit/Domain/ServiceContract/ServicePaymentPlanTest.php`](tests/Unit/Domain/ServiceContract/ServicePaymentPlanTest.php), [`tests/Feature/ServiceContractTest.php`](tests/Feature/ServiceContractTest.php) |
| Autorização por dono | Usuário não acessa/atua em imóveis, contratos, despesas, portal ou recibos de outro usuário | [`tests/Feature/AuthorizationTest.php`](tests/Feature/AuthorizationTest.php) |
| Autenticação e segurança | Login, registro, recuperação de senha, CSP com nonce e cabeçalhos de segurança | [`tests/Feature/AuthTest.php`](tests/Feature/AuthTest.php), [`tests/Feature/SecurityHeadersTest.php`](tests/Feature/SecurityHeadersTest.php) |

## Capturas

| Tela | Claro | Escuro |
|---|---|---|
| Landing | ![Landing claro](docs/screenshots/landing-light.png) | ![Landing escuro](docs/screenshots/landing-dark.png) |
| Painel (fluxo do mês) | ![Painel claro](docs/screenshots/painel-light.png) | ![Painel escuro](docs/screenshots/painel-dark.png) |
| Imóveis | ![Imóveis claro](docs/screenshots/imoveis-light.png) | ![Imóveis escuro](docs/screenshots/imoveis-dark.png) |
| Contrato e reajuste | ![Contrato claro](docs/screenshots/contrato-light.png) | ![Contrato escuro](docs/screenshots/contrato-dark.png) |
| Recibos | ![Recibos claro](docs/screenshots/recibos-light.png) | ![Recibos escuro](docs/screenshots/recibos-dark.png) |
| Comprovante de fluxo | ![Recibo claro](docs/screenshots/recibo-light.png) | ![Recibo escuro](docs/screenshots/recibo-dark.png) |
| Relatórios e carnê-leão | ![Relatórios claro](docs/screenshots/relatorios-light.png) | ![Relatórios escuro](docs/screenshots/relatorios-dark.png) |
| Portal do inquilino | ![Portal claro](docs/screenshots/portal-light.png) | ![Portal escuro](docs/screenshots/portal-dark.png) |
| Conta | ![Conta claro](docs/screenshots/conta-light.png) | ![Conta escuro](docs/screenshots/conta-dark.png) |
| Login | ![Login claro](docs/screenshots/login-light.png) | ![Login escuro](docs/screenshots/login-dark.png) |

Capturas mobile (390 px): [landing](docs/screenshots/landing-mobile.png) · [painel](docs/screenshots/painel-mobile.png) · [imóveis](docs/screenshots/imoveis-mobile.png) · [contrato](docs/screenshots/contrato-mobile.png) · [recibos](docs/screenshots/recibos-mobile.png) · [recibo](docs/screenshots/recibo-mobile.png) · [relatórios](docs/screenshots/relatorios-mobile.png) · [portal](docs/screenshots/portal-mobile.png) · [conta](docs/screenshots/conta-mobile.png).

## Requisitos

- PHP 8.3+ (testado com PHP 8.4) com extensões: sqlite, mbstring, xml, curl, gd, dom
- Composer
- Node.js 20+

## Instalar

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
```

## Como testar

```bash
composer check
npm run test:e2e
npm run screenshots
```

- `composer check` executa Pint (`--test`), PHPStan/Larastan (nível 5) e PHPUnit.
- `npm run test:e2e` sobe o servidor na porta `18030` com banco isolado (`database/e2e.sqlite`) e valida fluxos, acessibilidade (Axe), contraste, zero overflow e zero erros de console.
- `npm run screenshots` gera todas as capturas em 1440 (claro/escuro), 390 (mobile), `og.png` e `docs/assets/preview.gif`.

## Estrutura

| Pasta | Responsabilidade |
|---|---|
| `app/Domain/` | Regras puras (CPF/CNPJ, valor por extenso, competências, Pix BR Code, Carnê-Leão estimado, simulador de reajuste) |
| `app/Http/Controllers/` | Controladores HTTP finos |
| `app/Http/Requests/` | Validação de entrada |
| `app/Models/` | Modelos Eloquent (`User`, `Property`, `Contract`, `Competency`, `Receipt`, `Expense`) |
| `app/Policies/` | Contrato de serviço | Plano à vista/metade/parcelado fecha o total, interpolação de todos os campos nas cláusulas, campo opcional vazio vira "não informado", PDF com aviso legal, isolamento por dono | [`tests/Unit/Domain/ServiceContract/ServicePaymentPlanTest.php`](tests/Unit/Domain/ServiceContract/ServicePaymentPlanTest.php), [`tests/Feature/ServiceContractTest.php`](tests/Feature/ServiceContractTest.php) |
| Autorização por dono |
| `app/Services/` | Sincronização de competências com reajuste agendado e consulta CNPJ |
| `resources/views/` | Views Blade + PDF A4 |
| `tests/Unit`, `tests/Feature` | Testes PHPUnit |
| `e2e/` | Testes Playwright (fluxos, UI, acessibilidade) |

## Licença

[MIT](LICENSE) © Edson Cantuaria.

---

Feito por [Edson Cantuaria](https://edsondev.com.br).
