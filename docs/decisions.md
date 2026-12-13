# Decisões

## Referência de estrutura (laravel/laravel) + disciplina de vitrine (thor)

A tabela abaixo registra o que foi espelhado do esqueleto oficial `laravel/laravel` (estrutura/disciplina) e o que foi adaptado no Zelo. O repositório `thor` foi usado só como referência de documentação/CI.

| Referência (repo) | O que espelhei | Onde no nosso código | Divergência e por quê |
|---|---|---|---|
| laravel/laravel `composer.json` scripts (`setup`, `dev`, `test`) | Scripts `setup` (install, .env, key:generate, migrate, npm install/build), `dev` e `test` (`config:clear` + `artisan test`) | `composer.json` (`scripts.setup`, `scripts.dev`, `scripts.test`) | Adicionei `check` (`config:clear` + pint --test + phpstan + test) porque o padrão do portfólio exige um comando único de CI; mantive os scripts do skeleton intactos. |
| laravel/laravel `require-dev` (pint, phpunit, collision; sem estilo próprio) | Pint em `require-dev`, sem pacote de estilo próprio; PHPStan/Larastan para análise estática | `composer.json` (`require-dev.laravel/pint`, `larastan/larastan`), `phpstan.neon` | O skeleton não traz Larastan; incluí Larastan nível 5 para cumprir o gate de análise estática do padrão sem inventar regra de estilo paralela. |
| laravel/laravel `phpunit.xml` (suites Unit/Feature, SQLite :memory:, cache/queue/mail array) | Suites `Unit` e `Feature`, `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array` | `phpunit.xml` | Mantive os mesmos drivers de teste; preservei variáveis extras já úteis ao projeto (`BROADCAST_CONNECTION=null`, Pulse/Telescope/Nightwatch desabilitados). |
| laravel/laravel `tests/` (`TestCase.php`, `Feature/`, `Unit/`) | Base `Tests\TestCase` e separação `tests/Feature` + `tests/Unit` (Domínio/Regras) | `tests/TestCase.php`, `tests/Feature/*`, `tests/Unit/Domain/*`, `tests/Unit/Rules/*` | Adicionei testes de Feature por fluxo (auth, recibo, autorização, headers) e Unit por regra de domínio; o skeleton traz apenas o exemplo. |
| laravel/laravel `.env.example` comentado e completo | `.env.example` com blocos comentados (app, log, DB, sessão, mail) e valores seguros padrão | `.env.example` | Mantive SQLite como padrão (produto local-first) e documentei `ZELO_RATE_LIMIT`/CNPJ API porque são configs reais do Zelo. |
| laravel/laravel `.editorconfig` | `.editorconfig` na raiz com LF, UTF-8, indent 4 e exceção para YAML | `.editorconfig` | Sem divergência relevante; mesmo formato do skeleton. |
| laravel/laravel estrutura `app/Http/Controllers`, `Requests`, `Models`, `Services` | Controllers finos; validação em Form Requests; regras de negócio em `app/Domain`/`Services`; autorização em Policies | `app/Http/Controllers/*`, `app/Http/Requests/*`, `app/Domain/*`, `app/Services/*`, `app/Policies/*` | Adicionei `app/Domain/` (CPF/CNPJ, competências, valor por extenso) para manter regra pura testável; o skeleton não precisa dessa camada, o Zelo sim. |
| laravel/laravel nomes/pastas padrão do framework | Rotas nomeadas, controllers por recurso, policies por modelo, migrations/factories/seeders padrão | `routes/web.php`, `app/Models/*`, `database/migrations/*`, `database/factories/*`, `database/seeders/*` | Nomes de rotas/Views em pt-BR onde faz sentido para a UI brasileira (`/painel`, `/imoveis`, `/recibos`), mantendo convenções internas do Laravel. |
| thor `CONTRIBUTING/SECURITY/CODE_OF_CONDUCT/CI` | Estrutura de governança e CI com o mesmo comando de verificação (`composer check`) | `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, `.github/workflows/ci.yml`, `.github/ISSUE_TEMPLATE/*`, `.github/PULL_REQUEST_TEMPLATE.md` | Conteúdo reescrito para o contexto do Zelo (PHP/Laravel/SQLite, sem Tauri/desktop); CI usa PHP+Node e publica artefato de logs em falha. |

## Decisões do produto

- **SQLite por padrão**: controle local, zero infraestrutura e backup simples para 1–10 imóveis.
- **Dinheiro em centavos inteiros** (`*_cents`): evita erro de ponto flutuante.
- **Recibo imutável após emissão**: cancelamento registra motivo; não apaga o registro.
- **Sem cobrança/Pix automático**: escopo deliberado para manter operação e compliance simples.
- **Consulta CNPJ opcional**: usa BrasilAPI só quando o usuário pede; falha de rede não bloqueia o cadastro.
- **Pagamentos em tabela própria (`payments`)**: cada recebimento (integral, parcial ou parcela de atrasado) é registrado em `payments` com recibo individual (`receipts.payment_id`). `Competency.received_at` e `payment_method` seguem sincronizados como marcadores de quitação, enquanto painel, relatórios (regime de caixa) e portal derivam os valores reais de `payments`.

- **Interface enterprise (13/12/2026)**: fundo neutro, topbar branca, Inter 13px e acento verde escuro fino; regras de negócio, textos e valores intactos.
