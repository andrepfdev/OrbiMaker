# EF07CO05 — Testar, depurar e comparar soluções

- **Habilidade BNCC:** (EF07CO05) Criar algoritmos fazendo uso da decomposição e do reúso no processo de solução de forma colaborativa e cooperativa e automatizá-los usando uma linguagem de programação.
- **Código:** EF07CO05
- **Etapa:** 7º Ano - Ensino Fundamental
- **Eixo:** PENSAMENTO COMPUTACIONAL
- **Tema:** Estratégias de solução de problemas
- **Objeto de conhecimento:** Reúso
- **Ano/turma:** 7º ano do Ensino Fundamental
- **Duração:** 1 aula de ~50 min
- **Modalidade:** Plugada e desplugada
- **Fonte:** [`EF07CO05.md`](../../../../7-ano/EF07CO05.md)

## Objetivos
- **Geral:** Aprofundar a habilidade EF07CO05 analisando soluções: detectar erros, comparar estratégias e avaliar eficiência.
- Específicos:
  - Executar uma solução passo a passo e localizar onde ela falha.
  - Propor correções e verificar o efeito.
  - Comparar duas soluções para o mesmo problema segundo critérios (passos, clareza, reuso).

## Ancoragem no exemplo oficial (Complemento à BNCC)
> Criar um algoritmo para organizar um baralho por naipe e numeração, seguindo as etapas: (1) Coletivamente, dividir o problema em separar os naipes, ordenar as cartas de cada um dos naipes e juntar os naipes ordenados. (2) Identificar que o subproblema de ordenar é comum aos 4 naipes. (3) Estabelecer a seguinte forma de interação entre os subproblemas (interfaces): (a) o subproblema de separar os naipes tem como entrada o baralho inteiro (vetor de 52 posições) e como resultado quatro montes (vetores de 13 posições) do baralho, um para cada naipe; (b) os subproblemas de ordenar os naipes recebem como entrada um monte de cartas do mesmo naipe e retorna como saída esse monte ordenado; (c) o subproblema de juntar nos naipes ordenados tem como entrada 4 montes de cartas e como saída o baralho organizado. (4) Dividir a equipe em três grupos menores, atribuindo a cada uma um dos subproblemas distintos (separação dos naipes, ordenação de um monte do mesmo naipe e junção dos montes). (5) Coletivamente, compor as soluções dos subproblemas de modo a obter o baralho organizado.

## Competências da Educação Básica
- Competência 2 (Pensamento científico, crítico e criativo), Competência 4 (Comunicação) e Competência 5 (Cultura digital) da BNCC.

## Materiais e recursos gratuitos
- [CS Unplugged (pt-BR)](https://www.csunplugged.org/pt-br/) — atividades desplugadas de algoritmos, dados e redes
- [Projeto Computar — LIFES/UFSCar](https://lifes.dc.ufscar.br/computar/)
- [OBI — provas anteriores da modalidade Iniciação](https://olimpiada.ic.unicamp.br/passadas/) como banco de desafios de lógica
- [Scratch](https://scratch.mit.edu/) para blocos; [Portugol Webstudio](https://portugol-webstudio.cubos.io/) para pseudocódigo
- [Python no Google Colab](https://colab.research.google.com/) ou [Trinket](https://trinket.io/)
- [MIT App Inventor](https://appinventor.mit.edu/) para aplicativos
- Curadoria completa: [`README.md`](../../../README.md)

## Desenvolvimento
| Momento | Tempo | O que acontece |
|---|---|---|
| Mobilização | 8 min | Apresentação de uma solução com um erro proposital ligada ao exemplo oficial. |
| Construção do conhecimento | 12 min | Discussão de estratégias de teste e depuração (rastreio, casos de teste). |
| Mão na massa | 25 min | Em duplas: encontrar e corrigir os erros; depois comparar com a solução de outra dupla. |
| Síntese e compartilhamento | 5 min | Quadro coletivo: tipos de erro encontrados e o que caracteriza uma boa solução. |

## Estratégias de inclusão e dificuldades esperadas
- Formar duplas mistas (um estudante mais seguro com outro em desenvolvimento).
- Oferecer o desafio em níveis (básico/desafio) e material concreto de apoio.
- Prever alternativa 100% desplugada quando faltar equipamento ou internet.
- Sem kit físico, usar o simulador (Tinkercad/Wokwi) — nenhuma compra é necessária.

## Avaliação
- **Critérios:** Participação na atividade; aplicação correta do conceito da habilidade EF07CO05; clareza ao comunicar e registrar as etapas da solução.
- **Instrumentos:** Observação direta com ficha de acompanhamento; análise da produção (cartaz, código, circuito ou texto); autoavaliação breve.

## Referências
- BRASIL. Ministério da Educação. **Computação — Complemento à BNCC** (7º Ano - Ensino Fundamental), habilidade EF07CO05.
- Índice da habilidade: [`README.md`](./README.md) · Curadoria: [`README.md`](../../../README.md)
