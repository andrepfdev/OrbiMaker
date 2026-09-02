import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '@/services/api'

// ── Tipos ──────────────────────────────────────────────────────────────────

export interface Arquivo {
  nome: string
  tipo: 'pdf' | 'docx'
  url: string
  tamanho: string
}

export interface Aula {
  hash: string
  titulo: string
  tipo: 'video' | 'texto' | 'arquivo' | 'misto'
  duracao?: string
  videoUrl?: string
  conteudoHtml?: string
  url?: string
  arquivos?: Arquivo[]
  concluida: boolean
}

export type ModuloFormData = {
  titulo: string
  descricao?: string
  objetivo?: string | null
  bnccCodigos?: string[]
  xp?: number
}

/** As respostas do CRUD de módulo vêm em snake_case (diferente de `show`). */
function bnccStrToArr(v: unknown): string[] {
  return String(v ?? '').split(',').map((s) => s.trim()).filter(Boolean)
}

export type AulaFormData = {
  titulo: string
  tipo: 'video' | 'texto' | 'arquivo' | 'misto'
  url?: string
  conteudo_html?: string
  duracao?: string
  descricao?: string
}

export interface AvaliacaoResumo {
  hash: string
  titulo: string
  descricao?: string
  nota_minima: number
  tentativas_max: number
  tipo: 'quiz' | 'prova'
  total_questoes: number
}

export interface Modulo {
  hash: string
  titulo: string
  descricao: string
  objetivo?: string | null
  bnccCodigos?: string[]
  xp?: number
  concluido?: boolean
  aulas: Aula[]
  avaliacao?: AvaliacaoResumo | null
}

export interface Trilha {
  hash: string
  slug: string
  titulo: string
  descricao: string
  regiao?: string | null
  nivel?: string | null
  area: string
  areaColor: string
  etapa: string
  formador: string
  formadorHash: string
  duracao: string
  publicada: boolean
  restrita: boolean
  capa?: string
  totalModulos?: number
  totalAulas?: number
  progresso?: number
  modulos: Modulo[]
}

// ── Store ──────────────────────────────────────────────────────────────────

export const useTrilhasStore = defineStore('trilhas', () => {
  const trilhas = ref<Trilha[]>([])
  const trilhasDoFormador = ref<Trilha[]>([])
  const trilhasHome = ref<Trilha[]>([])
  const carregando = ref(false)
  const carregandoHome = ref(false)
  const erro = ref<string | null>(null)

  const progressoMap = ref<Record<string, number>>({})

  const trilhasPublicadas = computed(() => trilhas.value.filter((t) => t.publicada))

  function getTrilhaBySlug(slug: string): Trilha | undefined {
    return trilhas.value.find((t) => t.slug === slug)
  }

  function getTrilhasDoFormador(formadorHash: string): Trilha[] {
    return trilhas.value.filter((t) => t.formadorHash === formadorHash)
  }

  function getProgresso(trilhaHash: string): number {
    return progressoMap.value[trilhaHash] ?? 0
  }

  function getTotalAulas(trilha: Trilha): number {
    if (trilha.modulos.length > 0) return trilha.modulos.reduce((acc, m) => acc + m.aulas.length, 0)
    return trilha.totalAulas ?? 0
  }

  async function carregarTrilhasHome(params: { per_page: number; etapa?: string; termo?: string }) {
    carregandoHome.value = true
    try {
      const qs = new URLSearchParams({ per_page: String(params.per_page) })
      if (params.etapa) qs.set('etapa', params.etapa)
      if (params.termo)  qs.set('termo',  params.termo)
      trilhasHome.value = await api.get<Trilha[]>(`/trilhas?${qs}`)
    } catch {
      trilhasHome.value = []
    } finally {
      carregandoHome.value = false
    }
  }

  async function carregarTrilhas(params: { regiao?: string } = {}) {
    carregando.value = true
    erro.value = null
    try {
      const qs = params.regiao ? `?regiao=${encodeURIComponent(params.regiao)}` : ''
      const lista = await api.get<Trilha[]>(`/trilhas${qs}`)
      // Popula progressoMap com o progresso vindo da API (quando autenticado)
      for (const t of lista) {
        if (t.progresso !== undefined) progressoMap.value[t.hash] = t.progresso
      }
      // Mescla com trilhas já carregadas (detalhes completos)
      for (const t of lista) {
        const idx = trilhas.value.findIndex((x) => x.hash === t.hash)
        if (idx >= 0) {
          trilhas.value[idx] = { ...t, modulos: trilhas.value[idx]!.modulos }
        } else {
          trilhas.value.push(t)
        }
      }
      // Descarta cópias obsoletas: mesma trilha (slug) com hash antigo — acontece
      // quando o backend recria a trilha (reseed) e o hash muda.
      const hashPorSlug = new Map(lista.filter(t => t.slug).map(t => [t.slug, t.hash]))
      trilhas.value = trilhas.value.filter((t) => {
        const atual = hashPorSlug.get(t.slug)
        return !atual || atual === t.hash
      })
      // Reordena para manter a ordem da API (mais recentes primeiro)
      const listaHashes = lista.map(t => t.hash)
      trilhas.value.sort((a, b) => {
        const ai = listaHashes.indexOf(a.hash)
        const bi = listaHashes.indexOf(b.hash)
        if (ai === -1 && bi === -1) return 0
        if (ai === -1) return 1
        if (bi === -1) return -1
        return ai - bi
      })
    } catch {
      erro.value = 'Não foi possível carregar as trilhas.'
    } finally {
      carregando.value = false
    }
  }

  async function carregarMinhasTrilhas() {
    try {
      const lista = await api.get<Trilha[]>('/minhas-trilhas')
      trilhasDoFormador.value = lista
      for (const t of lista) {
        const idx = trilhas.value.findIndex((x) => x.hash === t.hash)
        if (idx >= 0) trilhas.value[idx] = { ...t, modulos: trilhas.value[idx]!.modulos }
        else trilhas.value.push(t)
      }
    } catch {
      // Silencioso
    }
  }

  async function carregarTrilha(hash: string) {
    carregando.value = true
    erro.value = null
    try {
      const data = await api.get<Trilha>(`/trilhas/${hash}`)
      // Calcula progresso inicial com base nas aulas concluídas (backend retorna por aula)
      const total = data.modulos.reduce((acc, m) => acc + m.aulas.length, 0)
      const concluidas = data.modulos.reduce(
        (acc, m) => acc + m.aulas.filter((a) => a.concluida).length,
        0,
      )
      if (total > 0) progressoMap.value[data.hash] = Math.round((concluidas / total) * 100)

      const idx = trilhas.value.findIndex((t) => t.hash === data.hash)
      if (idx >= 0) trilhas.value[idx] = data
      else trilhas.value.push(data)
    } catch {
      erro.value = 'Não foi possível carregar a trilha.'
    } finally {
      carregando.value = false
    }
  }

  async function ingressarTrilha(trilhaHash: string) {
    try {
      await api.post(`/trilhas/${trilhaHash}/ingressar`)
    } catch {
      // Silencioso — falha não impede uso da trilha
    }
  }

  async function concluirModulo(moduloHash: string, trilhaHash: string) {
    try {
      const res = await api.post<{ percentual_conclusao: number }>(`/modulos/${moduloHash}/concluir`)
      progressoMap.value[trilhaHash] = res.percentual_conclusao
    } catch {
      // Silencioso — progresso local já foi atualizado
    }
  }

  function marcarAulaConcluida(trilhaSlug: string, aulaHash: string) {
    const trilha = getTrilhaBySlug(trilhaSlug)
    if (!trilha) return
    for (const modulo of trilha.modulos) {
      const aula = modulo.aulas.find((a) => a.hash === aulaHash)
      if (aula) {
        aula.concluida = true
        const total = getTotalAulas(trilha)
        const concluidas = trilha.modulos.reduce(
          (acc, m) => acc + m.aulas.filter((a) => a.concluida).length,
          0,
        )
        progressoMap.value[trilha.hash] = Math.round((concluidas / total) * 100)
        // Persiste no backend e atualiza progressoMap com valor do banco
        api.post<{ percentual_conclusao: number }>(`/aulas/${aulaHash}/concluir`)
          .then((res) => { progressoMap.value[trilha.hash] = res.percentual_conclusao })
          .catch(() => {})
        break
      }
    }
  }

  // ── Helpers ──────────────────────────────────────────────────────────────

  function mapMaterialToAula(m: any, concluida = false): Aula {
    return {
      hash: m.hash,
      titulo: m.titulo,
      tipo: m.tipo,
      duracao: m.duracao ?? undefined,
      videoUrl: m.tipo === 'video' ? (m.url ?? undefined) : undefined,
      conteudoHtml: m.conteudo_html ?? undefined,
      url: m.url ?? undefined,
      arquivos: [],
      concluida,
    }
  }

  function encontrarTrilha(trilhaHash: string) {
    return trilhas.value.find((t) => t.hash === trilhaHash)
  }

  function encontrarModulo(trilhaHash: string, moduloHash: string) {
    return encontrarTrilha(trilhaHash)?.modulos.find((m) => m.hash === moduloHash)
  }

  // ── CRUD Módulos (formador) ──────────────────────────────────────────────

  async function adicionarModulo(trilhaHash: string, dados: ModuloFormData): Promise<Modulo> {
    const res = await api.post<any>(`/trilhas/${trilhaHash}/modulos`, dados)
    const modulo: Modulo = {
      hash: res.hash,
      titulo: res.titulo,
      descricao: res.descricao ?? '',
      objetivo: res.objetivo ?? null,
      bnccCodigos: bnccStrToArr(res.bncc_codigos),
      xp: res.xp ?? 3,
      aulas: [],
    }
    const t = encontrarTrilha(trilhaHash)
    if (t) t.modulos.push(modulo)
    return modulo
  }

  async function atualizarModulo(moduloHash: string, dados: ModuloFormData): Promise<void> {
    const res = await api.put<any>(`/modulos/${moduloHash}`, dados)
    for (const t of trilhas.value) {
      const m = t.modulos.find((m) => m.hash === moduloHash)
      if (m) {
        m.titulo = res.titulo
        m.descricao = res.descricao ?? ''
        m.objetivo = res.objetivo ?? null
        m.bnccCodigos = bnccStrToArr(res.bncc_codigos)
        m.xp = res.xp ?? m.xp
        break
      }
    }
  }

  async function removerModulo(moduloHash: string, trilhaHash: string): Promise<void> {
    await api.delete(`/modulos/${moduloHash}`)
    const t = encontrarTrilha(trilhaHash)
    if (t) t.modulos = t.modulos.filter((m) => m.hash !== moduloHash)
  }

  // ── CRUD Aulas / Materiais (formador) ────────────────────────────────────

  async function adicionarAula(moduloHash: string, dados: AulaFormData, trilhaHash: string): Promise<Aula> {
    const res = await api.post<any>(`/modulos/${moduloHash}/materiais`, dados)
    const aula = mapMaterialToAula(res)
    const modulo = encontrarModulo(trilhaHash, moduloHash)
    if (modulo) modulo.aulas.push(aula)
    return aula
  }

  async function atualizarAula(aulaHash: string, dados: AulaFormData): Promise<Aula> {
    const res = await api.put<any>(`/materiais/${aulaHash}`, dados)
    const aula = mapMaterialToAula(res)
    for (const t of trilhas.value) {
      for (const m of t.modulos) {
        const idx = m.aulas.findIndex((a) => a.hash === aulaHash)
        if (idx !== -1) {
          m.aulas[idx] = { ...m.aulas[idx], ...aula }
          return m.aulas[idx]
        }
      }
    }
    return aula
  }

  async function removerAula(aulaHash: string, moduloHash: string, trilhaHash: string): Promise<void> {
    await api.delete(`/materiais/${aulaHash}`)
    const modulo = encontrarModulo(trilhaHash, moduloHash)
    if (modulo) modulo.aulas = modulo.aulas.filter((a) => a.hash !== aulaHash)
  }

  async function uploadArquivoAula(aulaHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('arquivo', arquivo)
    const res = await api.upload<{ url: string }>(`/materiais/${aulaHash}/arquivo`, formData)
    for (const t of trilhas.value) {
      for (const m of t.modulos) {
        const aula = m.aulas.find((a) => a.hash === aulaHash)
        if (aula) { aula.url = res.url; break }
      }
    }
    return res.url
  }

  async function removerCapa(trilhaHash: string): Promise<void> {
    await api.delete(`/trilhas/${trilhaHash}/capa`)
    for (const t of trilhas.value) {
      if (t.hash === trilhaHash) { t.capa = undefined; break }
    }
    const tf = trilhasDoFormador.value.find((t) => t.hash === trilhaHash)
    if (tf) tf.capa = undefined
  }

  async function uploadCapa(trilhaHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('capa', arquivo)
    const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(
      `/trilhas/${trilhaHash}/capa`,
      formData,
    )
    const url = res.capa_url_publica || `/uploads/trilhas/${res.capa_url}`
    for (const t of trilhas.value) {
      if (t.hash === trilhaHash) { t.capa = url; break }
    }
    const tf = trilhasDoFormador.value.find((t) => t.hash === trilhaHash)
    if (tf) tf.capa = url
    return url
  }

  async function atualizarTrilha(hash: string, dados: Partial<Trilha>): Promise<void> {
    await api.put(`/trilhas/${hash}`, dados)
    const idx = trilhas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) trilhas.value[idx] = { ...trilhas.value[idx]!, ...dados } as Trilha
    const tf = trilhasDoFormador.value.find((t) => t.hash === hash)
    if (tf) Object.assign(tf, dados)
  }

  async function criarTrilha(dados: {
    titulo: string
    descricao?: string
    areaHash?: string | null
    etapaHash?: string | null
    publicada?: boolean
    restrita?: boolean
  }): Promise<Trilha> {
    const res = await api.post<{ hash: string }>('/trilhas', dados)
    await carregarTrilha(res.hash)
    return trilhas.value.find(t => t.hash === res.hash)!
  }

  function salvarTrilha(trilha: Partial<Trilha> & { hash?: string }) {
    if (trilha.hash) {
      const idx = trilhas.value.findIndex((t) => t.hash === trilha.hash)
      if (idx !== -1) {
        trilhas.value[idx] = { ...trilhas.value[idx], ...trilha } as Trilha
      }
    } else {
      const novaHash = Array.from({ length: 20 }, () => 'abcdefghijklmnopqrstuvwxyz0123456789'[Math.floor(Math.random() * 36)]).join('')
      const slug = (trilha.titulo ?? 'nova-trilha')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/\s+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
      trilhas.value.push({
        hash: novaHash,
        slug,
        titulo: '',
        descricao: '',
        area: '',
        areaColor: 'blue',
        etapa: '',
        formador: '',
        formadorHash: '',
        duracao: '0min',
        publicada: false,
        restrita: true,
        modulos: [],
        ...trilha,
      } as Trilha)
    }
  }

  return {
    trilhas,
    trilhasDoFormador,
    carregando,
    erro,
    trilhasPublicadas,
    progressoMap,
    getTrilhaBySlug,
    getTrilhasDoFormador,
    getProgresso,
    getTotalAulas,
    trilhasHome,
    carregandoHome,
    carregarTrilhasHome,
    carregarTrilhas,
    carregarMinhasTrilhas,
    carregarTrilha,
    ingressarTrilha,
    concluirModulo,
    marcarAulaConcluida,
    criarTrilha,
    salvarTrilha,
    adicionarModulo,
    atualizarModulo,
    removerModulo,
    adicionarAula,
    atualizarAula,
    removerAula,
    uploadArquivoAula,
    removerCapa,
    uploadCapa,
    atualizarTrilha,
  }
})
