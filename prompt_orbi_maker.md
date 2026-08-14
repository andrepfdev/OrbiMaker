# Prompt de Desenvolvimento Front-End / CSS / HTML - Infográfico Orbi Maker

Abaixo está o guia detalhado no formato de prompt estruturado para ser enviado ao **Claude Code** (ou utilizá-lo como especificação técnica) para recriar o infográfico visual da **Orbi Maker** utilizando HTML5, CSS3/CSS Paged Media, com posterior exportação para PDF.

---

## 🚀 Prompt para o Claude Code

```markdown
Você é um desenvolvedor Web especialista em HTML, CSS3 avançado (layouts para impressão/PDF, CSS Grid e Flexbox) e Design de Interfaces Educacionais.

Sua tarefa é criar um documento HTML completo e estilizado via CSS interno (tag <style>) que replique fielmente o design visual, a hierarquia de conteúdo, as cores, os cards, a tipografia e o conceito de gamificação do infográfico "ORBI MAKER - ROBÓTICA EDUCACIONAL E COMPUTAÇÃO PLUGADA".

---

### 1. Especificações Técnicas e de Página (PDF)

* **Formato de saída:** PDF / A4 Horizontal (Landscape).
* **Dimensões do CSS:** 
  ```css
  @page {
    size: A4 landscape;
    margin: 10mm;
    background-color: #f4f6fc; /* Tom lilás/azul muito suave no fundo */
  }
  body {
    margin: 0;
    padding: 0;
    font-family: 'Poppins', 'Inter', 'Segoe UI', sans-serif;
    color: #1e1e38;
    background-color: #f4f6fc;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  ```

---

### 2. Paleta de Cores do Projeto (Design Tokens CSS)

Defina e utilize as seguintes variáveis no `:root`:

```css
:root {
  /* Cores Principais / Brand */
  --color-primary-dark: #1b1b4b;   /* Azul Marinho Profundo */
  --color-purple: #6a42c2;         /* Roxo Principal Orbi */
  --color-purple-light: #ece6ff;   /* Lilás Claro para Cards */
  --color-cyan: #00bcd4;           /* Ciano / Azul Claro Vibrant */
  --color-teal: #00a896;           /* Verde Água / Teal */
  --color-orange: #ff6f3c;         /* Laranja Vibrante */
  --color-yellow: #ffc107;         /* Amarelo Estrela */
  --color-pink: #e91e63;           /* Rosa / Magenta */

  /* Cores Neutras */
  --bg-main: #f4f6fc;
  --bg-card-white: #ffffff;
  --text-dark: #222542;
  --text-muted: #5a607f;
  --border-light: #e2e8f0;

  /* Gamificação - Ilhas/Planeta Orbis */
  --tag-farm: #8bc34a;      /* Verde Alimentação */
  --tag-water: #03a9f4;     /* Azul Água */
  --tag-factory: #ff9800;   /* Laranja Indústria */
  --tag-station: #00bcd4;   /* Ciano Mobilidade */
  --tag-control: #3f51b5;   /* Azul Logística */
  --tag-home: #e91e63;      /* Rosa Cotidiano */
  --tag-lab: #9c27b0;       /* Roxo Ciência */
  --tag-city: #fbc02d;      /* Amarelo Energia */
}
```

---

### 3. Estrutura do Layout (Grid Principal)

O layout é composto por **4 Seções/Linhas Principais**:

1. **Header Hero Section (Topo - 2 Colunas):**
   * **Esquerda:** Logo "ORBI MAKER" (ORBI em azul escuro, MAKER em degrade roxo/ciano), subtítulo "ROBÓTICA EDUCACIONAL E COMPUTAÇÃO PLUGADA", frase de impacto com "criar o futuro" destacado em laranja, e texto explicativo sobre a jornada gamificada alinhada à BNCC Computação.
   * **Direita:** Imagem/Foto de crianças aprendendo juntas com kits de robótica e um Card Roxo de Destaque ("Para quem") no canto direito sobreposto com ícone de robozinho e estrela amarela.

2. **Seção Central de Gamificação & Metodologia (2 Colunas Flexíveis):**
   * **Coluna Esquerda (Planeta Orbis - Gamificação):**
     * Título: "Bem-vindo ao planeta Orbis!"
     * Descrição explicativa sobre a missão de reconstruir os sistemas essenciais.
     * Ilustração centralizada do **Planeta Orbis** com ilhas 3D flutuantes contendo tags com os nomes das regiões:
       * *OrbiCity* (Energia e Iluminação)
       * *OrbiWater* (Água e Sustentabilidade)
       * *OrbiFactory* (Produção e Automação)
       * *OrbiStation* (Transporte e Mobilidade)
       * *OrbiControl* (Sistemas e Lógica)
       * *OrbiHome* (Tecnologia no Cotidiano)
       * *OrbiLab* (Ciência e Inovação)
       * *OrbiFarm* (Alimentação e Agricultura)
     * Box Destaque no Rodapé da ilha: "Cada conquista aproxima a comunidade de Orbis de um futuro melhor!"
   * **Coluna Direita (Passo a Passo da Aprendizagem & BNCC):**
     * **Topo:** "Aprender fazendo. Ensinar transformando."
     * Subtexto: "No Orbi Maker, o professor vive na prática o que depois vai aplicar com seus alunos."
     * **Fluxo de 5 Passos (Ícones circulares conectados por linhas pontilhadas):**
       1. DESCOBRIR (Lupa - Ciano) -> "Exploramos o desafio."
       2. PLANEJAR (Lâmpada - Laranja) -> "Pensamos e criamos soluções."
       3. CONSTRUIR (Código `</>` - Verde) -> "Montamos, programamos e damos vida às ideias."
       4. TESTAR (Engrenagem - Roxo) -> "Testamos, observamos e aprendemos com os erros."
       5. COMPARTILHAR (Foguete - Rosa) -> "Apresentamos e inspiramos a comunidade."
     * **Box BNCC Computação (Abaixo do Fluxo):**
       * Título: "Tudo isso com base na BNCC Computação" (Os três eixos):
         * Pensamento Computacional (Ícone Cérebro/Circuitos)
         * Mundo Digital (Ícone Monitor/Laptop)
         * Cultura Digital (Ícone Pessoas Conectadas)
       * Card Circular à Direita: Badge Verde de Formação com Ícone de Certificado/Selo.

3. **Seção Inferior de Pilares, Produto e Resultados (3 Cards em Grid Horizontal):**
   * **Card 1 (Metodologia Orbi Maker - Esquerda):**
     * Personagem/Mascote no canto superior.
     * Título: "Metodologia Orbi Maker" - "Uma jornada ativa, colaborativa e significativa."
     * 5 Pilares Circulares:
       * Trabalho em equipe (Pessoas - Azul)
       * Comunicação e criatividade (Balão de fala - Laranja)
       * Resolução de problemas (Alvo - Roxo)
       * Projetos com propósito (Quebra-cabeça - Verde)
       * Gamificação e motivação (Medalha/Estrela - Rosa)
   * **Card 2 (Kits Físicos & Investimento - Centro):**
     * Título: "Kits para explorar, criar e ensinar"
     * Subtítulo: "Kits completos e acessíveis para grupos de até 3 professores."
     * Foto do produto: Caixa "ORBI MAKER KIT 01 EXPLORAÇÃO" + componentes eletrônicos (Arduino, leds, protoboard, sensores).
     * Tag de Preço Amarela em Destaque: **R$ 250** (cada kit).
   * **Card 3 (Resultados e Validação - Direita):**
     * Título: "Resultados que se veem"
     * Lista com marcadores de verificação (Checkmarks Verdes):
       * ✓ Professores mais confiantes e preparados.
       * ✓ Aulas mais envolventes e significativas.
       * ✓ Alunos protagonistas e criativos.
       * ✓ Escola alinhada à BNCC e pronta para o futuro.
     * Elementos decorativos de fundo: Estrelas e Telescópio no canto inferior.

4. **Footer Banner (Rodapé - Full Width Dark):**
   * Cor de Fundo: `#1b1b4b` (Azul Escuro).
   * Esquerda: Logo "ORBIHUB SISTEMAS LTDA".
   * Centro: Foguete + texto "ORBI MAKER – FORMAÇÃO DE PROFESSORES MAKERS".
   * Direita: Website `www.orbihub.com.br` e ícones de redes sociais (Instagram, Facebook, YouTube).

---

### 4. Guia Detalhado de Estilização CSS e Espaçamento

* **Bordas Arredondadas:** Todos os cards brancos devem possuir `border-radius: 16px;`, sombra suave `box-shadow: 0 8px 24px rgba(0,0,0,0.05);` e `padding: 20px;`.
* **Conectores do Fluxo:** Utilize SVG ou `border-bottom: 2px dashed #a0aec0;` para criar as linhas pontilhadas de conexão entre os 5 passos metodológicos.
* **Badges/Tags de Ilhas:**
  * Estilo pílula: `border-radius: 20px; padding: 4px 12px; font-weight: bold; font-size: 11px; text-transform: uppercase;`.
  * Exemplo OrbiFarm: background branco, texto e borda na cor `#8bc34a`.
* **Destaques em Laranja/Amarelo:**
  * O badge de preço ("R$ 250") deve ser um selo arredondado amarelo/laranja com texto escuro e fonte em negrito extra grande.

---

### 5. Requisitos de Código HTML/CSS

1. Gere um arquivo único estritamente em **HTML5 e CSS3** limpo, sem framework CSS externo (Bootstrap/Tailwind) para garantir renderização exata via WeasyPrint ou motor de conversão PDF Chrome Headless.
2. Utilize SVG inline para os ícones principais (lupa, lâmpada, código, engrenagem, foguete, cérebro, monitor, redes sociais, estrelas).
3. Utilize referências de imagem via placeholder ou estrutura SVG/CSS caso as fotos reais não estejam disponíveis.
4. Estruture as tags de forma semântica (`<header>`, `<main>`, `<section>`, `<footer>`, `<article>`).

Construa o código HTML e CSS completo com base nestas instruções!
```
