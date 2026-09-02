/**
 * As 8 regiões do planeta Orbis.
 *
 * `pos` é a posição do hotspot em % sobre a arte `planeta_orbis.png`
 * (0,0 = canto superior esquerdo; 100,100 = canto inferior direito).
 * `destino` é a rota aberta ao "entrar" na região — hoje o AVA normal,
 * opcionalmente com a query `?regiao=` para filtrar as jornadas.
 */
export interface Regiao {
  slug: string
  nome: string
  area: string
  /** token de cor: var(--regiao-<cor>) */
  cor: string
  corVar: string
  tagline: string
  pos: { x: number; y: number }
  destino: string
  /** arte isométrica da ilha (em /public/orbi/regioes/) */
  imagem: string
  /** teaser dos desafios da região (2–3 frases) */
  narrativa: string
  /**
   * `true` quando a região já tem jornada publicada. Regiões sem conteúdo
   * aparecem como "Em breve" no mapa e não prometem uma viagem que termina
   * em catálogo vazio. Manter em sincronia com o que está publicado —
   * idealmente trocar por um resumo vindo da API (`/api/regioes/resumo`).
   */
  disponivel: boolean
}

export const regioes: Regiao[] = [
  {
    slug: 'orbicity',
    nome: 'OrbiCity',
    area: 'Energia e iluminação',
    cor: 'city',
    corVar: 'var(--regiao-city)',
    tagline: 'A cidade ficou no escuro. Reacenda Orbis.',
    pos: { x: 25, y: 17 },
    destino: '/ava/jornadas?regiao=orbicity',
    imagem: '/orbi/regioes/orbicity.png',
    narrativa: 'A rede de energia caiu e OrbiCity ficou no escuro. Aqui você acende os primeiros LEDs, cria semáforos lógicos e chega a uma iluminação inteligente que reage sozinha ao ambiente.',
    disponivel: true,
  },
  {
    slug: 'orbiwater',
    nome: 'OrbiWater',
    area: 'Água e sustentabilidade',
    cor: 'water',
    corVar: 'var(--regiao-water)',
    tagline: 'As comportas travaram. Faça a água voltar a correr.',
    pos: { x: 66, y: 16 },
    destino: '/ava/jornadas?regiao=orbiwater',
    imagem: '/orbi/regioes/orbiwater.png',
    narrativa: 'As comportas de Orbis travaram e o rio parou. Nas missões desta região você mede o nível da água, controla bombas e automatiza a distribuição com sensores.',
    disponivel: false,
  },
  {
    slug: 'orbifactory',
    nome: 'OrbiFactory',
    area: 'Produção e automação',
    cor: 'factory',
    corVar: 'var(--regiao-factory)',
    tagline: 'A linha de montagem parou. Automatize a fábrica.',
    pos: { x: 83, y: 40 },
    destino: '/ava/jornadas?regiao=orbifactory',
    imagem: '/orbi/regioes/orbifactory.png',
    narrativa: 'A linha de montagem de OrbiFactory parou. Você vai programar esteiras, contadores e braços mecânicos para a fábrica voltar a produzir sozinha.',
    disponivel: false,
  },
  {
    slug: 'orbicontrol',
    nome: 'OrbiControl',
    area: 'Sistemas e lógica',
    cor: 'control',
    corVar: 'var(--regiao-control)',
    tagline: 'O centro de comando perdeu a lógica. Reprograme o núcleo.',
    pos: { x: 57, y: 40 },
    destino: '/ava/jornadas?regiao=orbicontrol',
    imagem: '/orbi/regioes/orbicontrol.png',
    narrativa: 'O centro de comando de Orbis perdeu a lógica. Estas missões são sobre condições, estados e automações que decidem sozinhas o que fazer.',
    disponivel: false,
  },
  {
    slug: 'orbilab',
    nome: 'OrbiLab',
    area: 'Ciência e inovação',
    cor: 'lab',
    corVar: 'var(--regiao-lab)',
    tagline: 'Os experimentos falharam. Teste, erre e descubra.',
    pos: { x: 35, y: 44 },
    destino: '/ava/jornadas?regiao=orbilab',
    imagem: '/orbi/regioes/orbilab.png',
    narrativa: 'Os experimentos de OrbiLab falharam. Aqui a missão é testar hipóteses, coletar dados com sensores e transformar erro em descoberta.',
    disponivel: false,
  },
  {
    slug: 'orbistation',
    nome: 'OrbiStation',
    area: 'Transporte e mobilidade',
    cor: 'station',
    corVar: 'var(--regiao-station)',
    tagline: 'As rotas se perderam. Coloque Orbis em movimento.',
    pos: { x: 75, y: 70 },
    destino: '/ava/jornadas?regiao=orbistation',
    imagem: '/orbi/regioes/orbistation.png',
    narrativa: 'As rotas de Orbis se perderam. Você constrói sistemas de trânsito, controla trens de mesa e sinaliza estações com sensores de presença.',
    disponivel: false,
  },
  {
    slug: 'orbihome',
    nome: 'OrbiHome',
    area: 'Tecnologia no cotidiano',
    cor: 'home',
    corVar: 'var(--regiao-home)',
    tagline: 'As casas ficaram sem automação. Traga a tecnologia para o dia a dia.',
    pos: { x: 16, y: 70 },
    destino: '/ava/jornadas?regiao=orbihome',
    imagem: '/orbi/regioes/orbihome.png',
    narrativa: 'As casas de Orbis ficaram sem automação. Você vai criar luzes que acendem ao entrar, alarmes e pequenos assistentes para o dia a dia.',
    disponivel: false,
  },
  {
    slug: 'orbifarm',
    nome: 'OrbiFarm',
    area: 'Alimentação e agricultura',
    cor: 'farm',
    corVar: 'var(--regiao-farm)',
    tagline: 'A colheita parou. Cultive soluções com sensores e dados.',
    pos: { x: 46, y: 78 },
    destino: '/ava/jornadas?regiao=orbifarm',
    imagem: '/orbi/regioes/orbifarm.png',
    narrativa: 'A colheita de Orbis parou. Nas missões desta região você monitora umidade e temperatura, controla irrigação e cria uma estufa que se cuida sozinha.',
    disponivel: true,
  },
]

export function getRegiao(slug: string): Regiao | undefined {
  return regioes.find((r) => r.slug === slug)
}
