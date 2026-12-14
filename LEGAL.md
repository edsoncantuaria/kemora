# Notas legais e limites

O Zelo é uma ferramenta simples para controle de aluguéis e emissão de recibos por locadores pessoa física.

## O que o Zelo não é

- Não é sistema bancário, cobrança, boleto ou meio de pagamento.
- Não confirma Pix, transferência ou qualquer pagamento automaticamente.
- Não é contrato de locação, garantia locatícia, vistoria ou assessoria jurídica.
- Não é sistema de imobiliária.
- Não calcula imposto de renda, carnê-leão, multa, juros, correção, IPCA ou IGPM.
- Não substitui contador, advogado ou documento fiscal.

## Recibo

O recibo emitido pelo Zelo é um recibo simples de aluguel. Ele não substitui documento fiscal nem contrato. O usuário é responsável por conferir os dados do locador, do inquilino, do imóvel, do valor e da competência antes de emitir e compartilhar.

## Recebimento parcial e parcelado

O recebimento pode ser registrado como integral, parcial (com saldo restante na competência) ou em parcelas mensais de aluguéis atrasados (2 a 12 parcelas). Cada pagamento confirmado pode ter um recibo numerado próprio, e pagamentos podem ser estornados individualmente, o que cancela o recibo daquele pagamento.

## Dados

Os dados cadastrados são de responsabilidade do usuário. A demonstração local usa apenas dados fictícios.

## Contrato de prestação de serviços

O módulo **Serviços** (`/servicos/contratos`) gera um **modelo educacional**
de contrato de prestação de serviços para PJ/autônomo, embutido no Zelo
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
