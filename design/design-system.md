# Kemora — sistema visual

Livro de recibos claro: folhas retas, filetes e a faixa de recibos numerados como peça memorável.

## Cor

| Token                                    | Claro                                         | Uso                               |
| ---------------------------------------- | --------------------------------------------- | --------------------------------- |
| fundo                                    | `#F6F4EF`                                     | app e landing                     |
| superfície                               | `#FFFFFF`                                     | barra, folhas, tabelas e diálogos |
| superfície sutil                         | `#EBE7DF`                                     | faixa de recibos e realces        |
| tinta / tinta secundária                 | `#1C1917` / `#57534E`                         | texto                             |
| acento / forte / suave                   | `#0F766E` / `#115E59` / `#DCEFEB`             | ação, marca e foco                |
| recebido / a vencer / parcial / atrasado | `#2F6330` / `#7A4F0E` / `#2A5270` / `#9C281D` | estado, sempre com ícone e rótulo |

No tema escuro o texto de acento é `#5EEAD4`. Os valores vigentes são as variáveis em `resources/css/app.css`.

## Tipografia

Newsreader (títulos), Public Sans (interface) e IBM Plex Mono (números de recibo e valores),
via Fontsource, embutidas no build.

## Forma

Raio de 3px nos controles e 4px nos painéis, filetes de 1px, sem sombra decorativa e sem pílulas.

## Navegação

Barra superior com Mês, Imóveis, Recibos, Serviços e Relatórios; filete de 2px no item ativo e avatar
à direita. Carteira recolhível à direita como painel de contexto. No celular, barra inferior com as
cinco áreas.

## Movimento

220ms para abrir e 150ms para fechar; o carimbo assenta no recibo mais recente. Somente `transform`
e `opacity`; desligado com `prefers-reduced-motion`.

## Controles e ícones

Controles próprios (combo, data, confirmação, toast). Ícones Phosphor (regular), SVG embutido.
Marca: chave em selo quadrado turquesa.
