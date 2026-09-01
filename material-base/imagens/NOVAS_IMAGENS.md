# Briefing das novas imagens (fundo transparente)

## O problema nas atuais

As imagens usadas hoje nas páginas 4, 7, 8, 10, 11, 12, 13 e 14 (as que vieram da pasta
`img/` original, ainda em JPG) têm um **painel de fundo próprio** — um retângulo com
degradê cinza-lavanda/menta ou glow radial, já "pintado" dentro do arquivo. Como esse
painel não é a mesma cor do fundo branco da página, ele aparece como uma caixa, por mais
que eu remova a borda/sombra do CSS. Isso é o que está incomodando.

A correção não é CSS — é a imagem em si precisar ter **transparência real** (canal alfa)
ao redor do assunto, do jeito que já são `planeta_orbis.png`, `kit_orbi_maker.png`,
`code_robot.png` e `criancas_arduino.png`. Essas quatro já funcionam perfeitamente porque
não têm nenhum painel/vinheta desenhado atrás — só o objeto/cena, com sombra suave própria,
e nada mais.

## Especificação técnica (vale para todas as novas imagens)

- **Formato:** PNG com canal alfa (transparência real fora do assunto — não branco sólido,
  não um degradê de fundo, não uma "placa" atrás da cena).
- **Sem moldura embutida:** nada de retângulo, glow radial de fundo, vinheta ou painel
  atrás do objeto/cena. Se houver brilho, que seja um glow pontual saindo do próprio
  objeto (como o brilho ciano por baixo do planeta ou da caixa do kit), nunca um painel
  cobrindo toda a área.
- **Estilo consistente com o que já funciona:** ilustração 3D isométrica, paleta
  roxo `#6a42c2` / ciano `#00bcd4` / navy `#1b1b4b`, com acentos em laranja/rosa quando fizer
  sentido — mesmo "clima" de `planeta_orbis.png` e `kit_orbi_maker.png`.
  Personagens no mesmo estilo 3D "cartoon realista" já usado em `criancas_arduino.png`,
  `menino.png` e `robo.png` (a mesma família visual — não misturar com um estilo de ícone
  plano, por exemplo).
- **Enquadramento com respiro:** o assunto centralizado, com uma margem generosa de espaço
  vazio (transparente) ao redor — assim eu consigo redimensionar sem cortar nada.
- **Resolução:** pelo menos 1400px no lado maior.

## Por página

### Página 4 — Formação de professores
Grupo de 4–5 professores adultos (diversos), em pé, ao redor de uma pequena ilha
holográfica flutuante (uma mini "OrbiCity" ou "OrbiFarm" em miniatura, projetada como
holograma), olhando/interagindo com tablets. Mesmo clima 3D isométrico do planeta.
**Sem** o painel/quarto com paredes roxas e ciano ao fundo — só o grupo + a ilha
holográfica + o próprio glow do holograma, tudo flutuando no transparente.

### Página 7 — Aplicação em sala
Uma cena isométrica de sala de aula: fileiras de carteiras, alunos montando pequenos
robôs de mesa em grupos, professor à frente. Pode manter um pequeno holograma/tela de
código flutuando como elemento de destaque. Sem parede/painel de fundo — a "sala" pode
ser sugerida só pelas carteiras e pelas pessoas, sem caixa delimitando a cena.

**Importante nesta versão:** pelo menos um aluno do grupo deve aparecer programando/
controlando o robô **pelo celular** (segurando o smartphone, com um app ou tela de blocos
de código na telinha), em vez de todos estarem num computador de mesa — isso reforça
visualmente a mensagem de que não é preciso um laboratório de informática para aplicar o
Orbi Maker.

### Página 8 — BNCC Computação
O conceito das 3 torres (cérebro / monitor / pessoas) já está ótimo — só precisa ser
regerado **sem** o painel arredondado cinza-lavanda atrás. Mesma composição, só tirando
o "cartão" de fundo.

### Página 10 — O que a escola recebe
**Sugestão: dispensar imagem nesta página.** A lista de 5 itens (Formação, Metodologia,
Kit, Gamificação, Apoio) já se explica sozinha com ícone + texto, no mesmo formato que já
funciona bem na página 2 ("O desafio"). Prefiro redesenhar como uma grade de cards
enxutos (ícone colorido + título + descrição) e não gastar uma nova imagem aqui — menos
trabalho para você e fica mais consistente com o resto do deck.

### Página 11 — Resultados
**Sugestão: dispensar a ilustração central.** Vira um checklist de duas colunas
("Para o professor" / "Para a escola") mais respirado, sem imagem — só mantendo o
`telescopio.png` (que já é transparente e já funciona bem) como acento decorativo no
canto, como já está.

### Página 12 — Como funciona (fases)
Trilha circular com 4 estações numeradas (1 a 4), cada uma com uma cena miniatura
isométrica (kit → sala de aula → apresentação/expo), mascote robô caminhando ao lado.
Mesmo conceito de hoje, só **sem** o painel retangular cinza atrás da trilha — a trilha e
as pessoas flutuam direto no transparente.

### Página 13 — Planos comerciais
As 3 colunas/pedestais com os rótulos "PLANO ESSENCIAL / AVANÇADO / PREMIUM" — mesmo
conceito de hoje (do mais simples/ciano ao mais completo/roxo com planeta no topo), só
**sem** o painel de fundo. Os rótulos de texto podem continuar desenhados na própria
imagem (ficaram bons), só a "caixa" atrás precisa sumir.

### Página 14 — Contato
Cena "agendar conversa": pai e filho apontando para uma tela/hologram com o botão
"AGENDAR CONVERSA", ícones de calendário e navegação ao redor. Mesmo conceito de hoje,
**sem** o painel de fundo — só a cena + o próprio glow do holograma.

## Resumo rápido

| Página | Precisa de nova imagem? | O que muda |
|---|---|---|
| 4 — Formação de professores | Sim | Mesma cena, sem painel de fundo |
| 7 — Aplicação em sala | Sim | Mesma cena, sem painel de fundo |
| 8 — BNCC | Sim | Mesma composição, só remover o painel |
| 10 — O que a escola recebe | **Não** | Vira grade de ícone + texto, sem imagem |
| 11 — Resultados | **Não** | Vira checklist limpo, sem imagem (mantém telescópio) |
| 12 — Como funciona | Sim | Mesma trilha, sem painel de fundo |
| 13 — Planos | Sim | Mesma composição, sem painel de fundo |
| 14 — Contato | Sim | Mesma cena, sem painel de fundo |
