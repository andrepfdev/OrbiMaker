# EF07CO05 — Abordagem plugada com programação e Arduino

- **Habilidade BNCC:** (EF07CO05) Criar algoritmos fazendo uso da decomposição e do reúso no processo de solução de forma colaborativa e cooperativa e automatizá-los usando uma linguagem de programação.
- **Código:** EF07CO05
- **Etapa:** 7º Ano - Ensino Fundamental
- **Eixo:** PENSAMENTO COMPUTACIONAL
- **Tema:** Estratégias de solução de problemas
- **Objeto de conhecimento:** Reúso
- **Ano/turma:** 7º ano do Ensino Fundamental
- **Duração:** 1 aula de ~50 min
- **Modalidade:** Plugada (laboratório, notebooks, tablets ou celulares)
- **Fonte:** [`EF07CO05.md`](../../../../7-ano/EF07CO05.md)

## Objetivos
- **Geral:** Aplicar a habilidade EF07CO05 em ambiente digital, usando linguagem de blocos/texto e, quando possível, um circuito no simulador **Tinkercad Circuits** ou **Wokwi** (Arduino), a partir do que foi vivenciado de forma desplugada.
- Específicos:
  - Traduzir a solução de **reúso** para uma ferramenta digital.
  - Testar, observar o resultado e ajustar (primeira noção de depuração).
  - Salvar/compartilhar a produção digital.

## Ancoragem no exemplo oficial (Complemento à BNCC)
> Criar um algoritmo para organizar um baralho por naipe e numeração, seguindo as etapas: (1) Coletivamente, dividir o problema em separar os naipes, ordenar as cartas de cada um dos naipes e juntar os naipes ordenados. (2) Identificar que o subproblema de ordenar é comum aos 4 naipes. (3) Estabelecer a seguinte forma de interação entre os subproblemas (interfaces): (a) o subproblema de separar os naipes tem como entrada o baralho inteiro (vetor de 52 posições) e como resultado quatro montes (vetores de 13 posições) do baralho, um para cada naipe; (b) os subproblemas de ordenar os naipes recebem como entrada um monte de cartas do mesmo naipe e retorna como saída esse monte ordenado; (c) o subproblema de juntar nos naipes ordenados tem como entrada 4 montes de cartas e como saída o baralho organizado. (4) Dividir a equipe em três grupos menores, atribuindo a cada uma um dos subproblemas distintos (separação dos naipes, ordenação de um monte do mesmo naipe e junção dos montes). (5) Coletivamente, compor as soluções dos subproblemas de modo a obter o baralho organizado.

## Competências da Educação Básica
- Competência 2 (Pensamento científico, crítico e criativo), Competência 4 (Comunicação) e Competência 5 (Cultura digital) da BNCC.

## Materiais e recursos gratuitos
- [Tinkercad Circuits](https://www.tinkercad.com/circuits) — simulador de Arduino gratuito, sem hardware
- [Wokwi](https://wokwi.com/) — simulador de Arduino/ESP no navegador
- [mBlock](https://mblock.makeblock.com/) / Ardublock — Arduino por blocos
- [Arduino IDE](https://www.arduino.cc/en/software) e [Fritzing](https://fritzing.org/) (open source) quando houver kit físico
- [Scratch](https://scratch.mit.edu/) para blocos; [Portugol Webstudio](https://portugol-webstudio.cubos.io/) para pseudocódigo
- [Python no Google Colab](https://colab.research.google.com/) ou [Trinket](https://trinket.io/)
- Curadoria completa: [`README.md`](../../../README.md)

## Desenvolvimento
| Momento | Tempo | O que acontece |
|---|---|---|
| Mobilização | 8 min | Retomada da atividade desplugada equivalente; combinado de uso dos equipamentos. |
| Construção do conhecimento | 12 min | Demonstração guiada da ferramenta (linguagem de blocos/texto e, quando possível, um circuito no simulador **Tinkercad Circuits** ou **Wokwi** (Arduino)) resolvendo um caso simples ligado ao exemplo oficial. |
| Mão na massa | 25 min | Em duplas, estudantes constroem/editam a solução digital para o desafio proposto; rodízio de máquinas se necessário. |
| Síntese e compartilhamento | 5 min | Compartilhamento das telas/circuitos; correção coletiva e registro do conceito-chave. |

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
