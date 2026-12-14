# Zelo — diferenciação visual (13/12/2026)

Conceito: o carnê do mês na correnteza — papel pautado quente #F6EEDD,
faixa-rio verde-correnteza #1F5C3D em curva atravessando a landing,
vencimentos como carimbos sobre o rio (dia, imóvel, valor, estado com ícone
+ rótulo) e a folha do recibo numerado assentando no fim do rio com picote
e carimbo. IBM Plex Sans + IBM Plex Mono (locais) no lugar de Inter. App
logado: papel quente, rio do painel do mês, carimbos de estado e recibo com
picote; modo escuro em verde profundo. Mobile 390: correnteza vertical com
carimbos em coluna.

Divergência resolvida: design-system declarava neutro enterprise com verde
fino, colidindo com o Alvra (planta baixa em petróleo) e com os demais; a
correnteza original foi promovida a estrutura. Alvra × Zelo lado a lado:
planta técnica escura geométrica × carnê claro pautado com rio — sem
confusão pela troca de logo.

Referências (princípio, sem copiar visual/copy/preço): Kitnô
https://www.kitno.com.br/ (fila do dia e recibo discriminado); Aluguel em
Dia, App Store (mês a mês por imóvel e reajuste por índice oficial).

Verificação: npm run build verde; php artisan test 68 passed (359
assertions); npm run screenshots regenerou capturas (0 erros de console, 0
overflow; landing/painel/mobile olhados); npm run test:e2e 11/11 (inclui
axe de acessibilidade). npm run lint não rodou: eslint ausente do
node_modules deste checkout (sh: 1: eslint: not found), pré-existente.

Régua de beleza (autoavaliação): 8,8/10. Refinos: escala do rio corrigida,
rodapé do carnê com picote, contraste do carimbo recebido e nome acessível
dos nós. Portão Gemini: pendente (acesso bloqueado).

Atualização 14/12/2026 (fingerprint): o movimento de carimbo saiu — vencimento
vira marca de nível na margem (régua que sobe ao entrar e ao marcar recebido,
selos retos sem inclinação, selo do recibo enchendo de baixo para cima);
recibo mantém o picote. Reduced-motion: nível no estado final direto.
