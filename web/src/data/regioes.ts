/**
 * As 8 regiões do planeta Orbis.
 *
 * `pos` é a posição do hotspot em % sobre a arte `planeta_orbis.png`
 * (0,0 = canto superior esquerdo; 100,100 = canto inferior direito).
 * `destino` é a rota aberta ao "entrar" na região — hoje o AVA normal,
 * opcionalmente com a query `?regiao=` para filtrar as trilhas.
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
    destino: '/ava/trilhas?regiao=orbicity',
    imagem: '/orbi/regioes/orbicity.png',
  },
  {
    slug: 'orbiwater',
    nome: 'OrbiWater',
    area: 'Água e sustentabilidade',
    cor: 'water',
    corVar: 'var(--regiao-water)',
    tagline: 'As comportas travaram. Faça a água voltar a correr.',
    pos: { x: 66, y: 16 },
    destino: '/ava/trilhas?regiao=orbiwater',
    imagem: '/orbi/regioes/orbiwater.png',
  },
  {
    slug: 'orbifactory',
    nome: 'OrbiFactory',
    area: 'Produção e automação',
    cor: 'factory',
    corVar: 'var(--regiao-factory)',
    tagline: 'A linha de montagem parou. Automatize a fábrica.',
    pos: { x: 83, y: 40 },
    destino: '/ava/trilhas?regiao=orbifactory',
    imagem: '/orbi/regioes/orbifactory.png',
  },
  {
    slug: 'orbicontrol',
    nome: 'OrbiControl',
    area: 'Sistemas e lógica',
    cor: 'control',
    corVar: 'var(--regiao-control)',
    tagline: 'O centro de comando perdeu a lógica. Reprograme o núcleo.',
    pos: { x: 57, y: 40 },
    destino: '/ava/trilhas?regiao=orbicontrol',
    imagem: '/orbi/regioes/orbicontrol.png',
  },
  {
    slug: 'orbilab',
    nome: 'OrbiLab',
    area: 'Ciência e inovação',
    cor: 'lab',
    corVar: 'var(--regiao-lab)',
    tagline: 'Os experimentos falharam. Teste, erre e descubra.',
    pos: { x: 35, y: 44 },
    destino: '/ava/trilhas?regiao=orbilab',
    imagem: '/orbi/regioes/orbilab.png',
  },
  {
    slug: 'orbistation',
    nome: 'OrbiStation',
    area: 'Transporte e mobilidade',
    cor: 'station',
    corVar: 'var(--regiao-station)',
    tagline: 'As rotas se perderam. Coloque Orbis em movimento.',
    pos: { x: 75, y: 70 },
    destino: '/ava/trilhas?regiao=orbistation',
    imagem: '/orbi/regioes/orbistation.png',
  },
  {
    slug: 'orbihome',
    nome: 'OrbiHome',
    area: 'Tecnologia no cotidiano',
    cor: 'home',
    corVar: 'var(--regiao-home)',
    tagline: 'As casas ficaram sem automação. Traga a tecnologia para o dia a dia.',
    pos: { x: 16, y: 70 },
    destino: '/ava/trilhas?regiao=orbihome',
    imagem: '/orbi/regioes/orbihome.png',
  },
  {
    slug: 'orbifarm',
    nome: 'OrbiFarm',
    area: 'Alimentação e agricultura',
    cor: 'farm',
    corVar: 'var(--regiao-farm)',
    tagline: 'A colheita parou. Cultive soluções com sensores e dados.',
    pos: { x: 46, y: 78 },
    destino: '/ava/trilhas?regiao=orbifarm',
    imagem: '/orbi/regioes/orbifarm.png',
  },
]

export function getRegiao(slug: string): Regiao | undefined {
  return regioes.find((r) => r.slug === slug)
}
