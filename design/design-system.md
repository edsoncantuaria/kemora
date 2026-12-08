# Zelo — Sistema Visual v2 "Correnteza"

> O mês como um fluxo: o dinheiro entrando ao longo de uma linha do tempo horizontal, com números gigantes e o recibo como um comprovante de fluxo que nasce no fim.

## Conceito

O Zelo abandona o tema de chaveiro/etiqueta/latão e assume a forma de uma **central de fluxo**: fundo frio de geleira, tinta azul-noite, uma única cor de ação laranja-sinal e números gigantes em Sora.

- **O mês como linha do tempo:** cada vencimento é um nó na linha horizontal (com marcador `HOJE · DIA DD`), acompanhado de um **rio segmentado** (recebido / atrasado / a vencer) com correnteza animada.
- **Recibo como comprovante de fluxo:** sem papel quente, sem picote, sem canhoto, sem carimbo. Topo azul-noite com valor gigante e valor por extenso, seguido da **linha de vida** (`Emitido → Recebido → Compartilhado`) e detalhes em 3 colunas.
- **Navegação:** barra superior fixa com abas segmentadas (`Painel · Imóveis · Recibos · Relatórios · Conta`) no desktop e **tab bar inferior fixa** no mobile. Sem sidebar.
- **Clareza:** uma coisa principal por tela; no máximo uma linha curta de apoio por seção; explicações longas sempre recolhidas em popover `ⓘ` acessível (fecha com clique fora ou `Esc`).

## Paleta de cores

| Token | Claro (Geleira) | Escuro (Modo noite) | Uso |
|---|---|---|---|
| `--bg` | `#E7ECF1` | `#081222` | Fundo da aplicação |
| `--surface` | `#FFFFFF` | `#0D1E33` | Cartões e superfícies principais |
| `--surface-2` | `#F4F7FA` | `#122740` | Superfícies secundárias, abas, caixas Pix |
| `--ink` | `#0A1E33` | `#E9F0F7` | Texto principal, selo recebido, barra recebida |
| `--muted` | `#506378` | `#9AB0C6` | Texto de apoio e rótulos (contraste AA garantido) |
| `--line` | `#D2DCE6` | `#1D3449` | Divisórias e bordas sutis |
| `--accent` | `#D9480F` | `#FF6A1A` | Única cor de ação (laranja-sinal), bordas de alerta, foco |
| `--accent-btn` | `#C4400B` | `#FF6A1A` | Botão primário (`#FFFFFF` no claro / `#081222` no escuro — WCAG AA ≥ 4,5:1) |
| `--accent-deep` | `#B93A08` | `#FF833D` | Hover de botão primário |
| `--accent-soft` | `#FDEADD` | `#33190A` | Fundos suaves de destaque, lembretes e selo atrasado |

## Status (palavra + forma, nunca só cor, nunca verde)

- **Recebido:** selo sólido azul-noite (`--ink`) + `✓ RECEBIDO`
- **Recebido com atraso:** selo sólido laranja (`--accent-btn`) + `✓ RECEBIDO COM ATRASO` + `+N dias`
- **Atrasado:** selo laranja suave com contorno grosso (`--accent`) + `! ATRASADO` + `há N dias` (nó pulsando na linha do tempo)
- **A receber:** selo contorno (`--line-strong`) + `A RECEBER` + `vence dia DD`
- **Cancelado:** selo contorno tracejado + `✕ CANCELADO`

## Tipografia (auto-hospedada em `public/fonts/`)

- **Sora** (variável 400–800): display, títulos, valores gigantes e cabeçalhos numéricos.
- **Instrument Sans** (variável 400–700): interface, formulários, tabelas e textos de apoio.
- Todos os valores e datas usam `font-variant-numeric: tabular-nums` (`.tnum`).
- Sem dependência de internet em tempo de execução.

## Formas, movimento e acessibilidade

- **Raios:** cartões `18px`, inputs e botões `12px`, selos e abas `999px` (pílula).
- **Animações com significado:** correnteza no segmento recebido do rio (`1.6s`), count-up dos totais (`700ms`), nascimento do recibo (`450ms`), pulso no nó atrasado (`1.8s`). `prefers-reduced-motion: reduce` desliga todas.
- **Acessibilidade:** contraste WCAG AA (verificado via Axe + estilo calculado), foco visível `2px solid var(--accent)` com `2px` de offset, alvos de toque `≥ 44px` no mobile, zero rolagem horizontal de 360px a 1440px, modais/sheets com `dialog`, foco gerenciado e fechamento via `Esc`.
