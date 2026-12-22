# Notas legais e limites

O Kemora é uma ferramenta simples para controle de aluguéis e emissão de recibos por locadores pessoa física.

## O que o Kemora não é

- Não é sistema bancário, cobrança, boleto ou meio de pagamento.
- Não confirma Pix, transferência ou qualquer pagamento junto ao banco: o registro é manual ou vem de um sistema do próprio usuário pelo webhook assinado.
- Não é contrato de locação, garantia locatícia, vistoria ou assessoria jurídica.
- Não é sistema de imobiliária.
- Não calcula imposto oficial, multa ou juros. A estimativa de carnê-leão e a simulação de reajuste (IPCA, IGP-M, INPC) são referências a conferir.
- Não substitui contador, advogado ou documento fiscal.

## Recibo

O recibo emitido pelo Kemora é um recibo simples de aluguel. Ele não substitui documento fiscal nem contrato. O usuário é responsável por conferir os dados do locador, do inquilino, do imóvel, do valor e da competência antes de emitir e compartilhar.

## Recebimento parcial e parcelado

O recebimento pode ser registrado como integral, parcial (com saldo restante na competência) ou em parcelas mensais de aluguéis atrasados (2 a 12 parcelas). Cada pagamento confirmado pode ter um recibo numerado próprio, e pagamentos podem ser estornados individualmente, o que cancela o recibo daquele pagamento.

## Dados

Os dados cadastrados são de responsabilidade do usuário. Ficam no banco da própria instalação, podem ser exportados (CSV e JSON) e apagados em **Conta**. Os dados de exemplo para desenvolvimento são fictícios.

## Contrato de prestação de serviços

O módulo **Serviços** (`/servicos/contratos`) gera um **modelo educacional**
de contrato de prestação de serviços para PJ/autônomo, embutido no Kemora
(decisão registrada em 14/12/2026; produto separado só se houver nova
orientação). Não é contrato de locação, não é proposta comercial e não
cria vínculo empregatício entre as partes do modelo.

- As cláusulas são textos curtos e genéricos, versionados em `clauses/*.md`,
  com interpolação dos dados preenchidos (partes, objeto, valor com
  parcelamento/metade, vigência e foro).
- **Não é aconselhamento jurídico** e não substitui a revisão de um
  advogado antes da assinatura. O aviso aparece na tela, no preview e no
  PDF gerado.
- Sem assinatura eletrônica qualificada (ICP-Brasil) nesta versão: a
  assinatura é manual, nas vias impressas ou no PDF baixado.
- Campo opcional vazio aparece como "não informado" no texto, para nenhum
  trecho sumir silenciosamente do contrato.
- Os dados das partes são de responsabilidade de quem preenche; exemplos
  de teste usam CNPJ/CPF fictícios.
