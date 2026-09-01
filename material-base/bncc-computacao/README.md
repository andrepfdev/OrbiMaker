# BNCC Computação — dados extraídos

Base de dados em Markdown com as habilidades de Computação da BNCC (complemento
*Computação — Complemento à BNCC*), extraídas de
`BNCCComputaoCompletodiagramado.pdf` para alimentar o portal Orbi Maker.

Cada **código de habilidade** (ex.: `EI03CO04`, `EF05CO03`, `EM13CO12`) é a
referência primária do conteúdo — cada um vira um arquivo `.md` próprio, com
frontmatter YAML (etapa, eixo, objeto de conhecimento, competência, páginas de
origem) e o corpo com Habilidade, Explicação da Habilidade e Exemplos.

## Estrutura

- [`educacao-infantil/`](./educacao-infantil/README.md) — 11 habilidades (EI03CO01–EI03CO11)
- [`ensino-fundamental/`](./ensino-fundamental/README.md) — 1º ao 9º ano + sínteses "por etapa"
- [`ensino-medio/`](./ensino-medio/README.md) — 26 habilidades (EM13CO01–EM13CO26)

Total: **141 habilidades**.

## Frontmatter de cada habilidade

```yaml
codigo: EF05CO03
etapa: "5º Ano - Ensino Fundamental"
eixo: "PENSAMENTO COMPUTACIONAL"
objeto_de_conhecimento: "Lógica computacional"
fonte: "Computação — Complemento à BNCC"
pagina_codigo: 32   # página do PDF onde está a tabela EIXO/OBJETO/HABILIDADE
pagina_detalhe: 33  # página do PDF com EXPLICAÇÃO DA HABILIDADE / EXEMPLOS
```

## Observações sobre a extração

- O PDF é um documento tabular (colunas Eixo, Objeto de Conhecimento,
  Habilidade, Explicação da Habilidade, Exemplos); os dados foram extraídos
  por posição (coordenadas de texto), não por leitura visual, para preservar
  fidelidade ao conteúdo original.
- Pequenas inconsistências do próprio PDF fonte foram preservadas quando
  fazem parte do conteúdo (ex.: o texto da competência de `EM13CO12`–`EM13CO15`
  na tabela difere ligeiramente do resumo da página de abertura do Ensino
  Médio) e corrigidas apenas quando eram claramente erros de diagramação
  (palavra quebrada por quebra de linha, um código com dígito duplicado).
