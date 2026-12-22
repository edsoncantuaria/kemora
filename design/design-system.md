# Kemora — sistema visual

Mesa de trabalho sóbria para acompanhar aluguéis: densa, legível e sem metáfora.

## Cor

| Token                                    | Claro                                         | Uso                               |
| ---------------------------------------- | --------------------------------------------- | --------------------------------- |
| campo                                    | `#ECEDEA`                                     | fundo do app e da landing         |
| superfície                               | `#FBFBF9`                                     | fichas, tabelas e diálogos        |
| rail                                     | `#1F2428`                                     | somente navegação                 |
| tinta                                    | `#1B1E20`                                     | texto                             |
| acento                                   | `#B3185C`                                     | ação primária e foco              |
| recebido / a vencer / parcial / atrasado | `#1E6B4F` / `#8A5A12` / `#2F5876` / `#A62B1F` | estado, sempre com ícone e rótulo |

Os valores vigentes, inclusive do tema escuro, são as variáveis em `resources/css/app.css`.

## Tipografia

Literata (títulos, valores e recibo, números tabulares) e DM Sans (interface), embutidas.

## Forma

Raio de 4 a 6px, filete lateral de 3px para estado, sem sombra decorativa e sem pílulas.

## Navegação

Rail de 76px com ícone e rótulo, carteira ao lado, comando rápido, um CTA primário no cabeçalho.
No celular: barra inferior com quatro destinos e "Mais".

## Movimento

220ms para abrir e 150ms para fechar (modal de transitions.dev). Somente `transform` e `opacity`;
desligado com `prefers-reduced-motion`.

## Controles e ícones

Controles próprios (combo, data, confirmação, toast). Ícones do pacote Lucide, embutidos.
Marca: `key-round` em selo framboesa com canto cortado.
