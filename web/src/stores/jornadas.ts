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

export type MissaoFormData = {
  titulo: string
  descricao?: string
  objetivo?: string | null
  bnccCodigos?: string[]
  xp?: number
}

/** As respostas do CRUD de missão vêm em snake_case (diferente de `show`). */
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

export interface Missao {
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

export interface Jornada {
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
  totalMissoes?: number
  totalAulas?: number
  progresso?: number
  missoes: Missao[]
}

// ── Store ──────────────────────────────────────────────────────────────────

export const useJornadasStore = defineStore('jornadas', () => {
  const jornadas = ref<Jornada[]>([])
  const jornadasDoFormador = ref<Jornada[]>([])
  const jornadasHome = ref<Jornada[]>([])
  const carregando = ref(false)
  const carregandoHome = ref(false)
  const erro = ref<string | null>(null)

  const progressoMap = ref<Record<string, number>>({})

  const jornadasPublicadas = computed(() => jornadas.value.filter((t) => t.publicada))

  function getJornadaBySlug(slug: string): Jornada | undefined {
    return jornadas.value.find((t) => t.slug === slug)
  }

  function getJornadasDoFormador(formadorHash: string): Jornada[] {
    return jornadas.value.filter((t) => t.formadorHash === formadorHash)
  }

  function getProgresso(jornadaHash: string): number {
    return progressoMap.value[jornadaHash] ?? 0
  }

  function getTotalAulas(jornada: Jornada): number {
    if (jornada.missoes.length > 0) return jornada.missoes.reduce((acc, m) => acc + m.aulas.length, 0)
    return jornada.totalAulas ?? 0
  }

  async function carregarJornadasHome(params: { per_page: number; etapa?: string; termo?: string }) {
    carregandoHome.value = true
    try {
      const qs = new URLSearchParams({ per_page: String(params.per_page) })
      if (params.etapa) qs.set('etapa', params.etapa)
      if (params.termo)  qs.set('termo',  params.termo)
      jornadasHome.value = await api.get<Jornada[]>(`/jornadas?${qs}`)
    } catch {
      jornadasHome.value = []
    } finally {
      carregandoHome.value = false
    }
  }

  async function carregarJornadas(params: { regiao?: string } = {}) {
    carregando.value = true
    erro.value = null
    try {
      const qs = params.regiao ? `?regiao=${encodeURIComponent(params.regiao)}` : ''
      const lista = await api.get<Jornada[]>(`/jornadas${qs}`)
      // Popula progressoMap com o progresso vindo da API (quando autenticado)
      for (const t of lista) {
        if (t.progresso !== undefined) progressoMap.value[t.hash] = t.progresso
      }
      // Mescla com jornadas já carregadas (detalhes completos)
      for (const t of lista) {
        const idx = jornadas.value.findIndex((x) => x.hash === t.hash)
        if (idx >= 0) {
          jornadas.value[idx] = { ...t, missoes: jornadas.value[idx]!.missoes }
        } else {
          jornadas.value.push(t)
        }
      }
      // Descarta cópias obsoletas: mesma jornada (slug) com hash antigo — acontece
      // quando o backend recria a jornada (reseed) e o hash muda.
      const hashPorSlug = new Map(lista.filter(t => t.slug).map(t => [t.slug, t.hash]))
      jornadas.value = jornadas.value.filter((t) => {
        const atual = hashPorSlug.get(t.slug)
        return !atual || atual === t.hash
      })
      // Reordena para manter a ordem da API (mais recentes primeiro)
      const listaHashes = lista.map(t => t.hash)
      jornadas.value.sort((a, b) => {
        const ai = listaHashes.indexOf(a.hash)
        const bi = listaHashes.indexOf(b.hash)
        if (ai === -1 && bi === -1) return 0
        if (ai === -1) return 1
        if (bi === -1) return -1
        return ai - bi
      })
    } catch {
      erro.value = 'Não foi possível carregar as jornadas.'
    } finally {
      carregando.value = false
    }
  }

  async function carregarMinhasJornadas() {
    try {
      const lista = await api.get<Jornada[]>('/minhas-jornadas')
      jornadasDoFormador.value = lista
      for (const t of lista) {
        const idx = jornadas.value.findIndex((x) => x.hash === t.hash)
        if (idx >= 0) jornadas.value[idx] = { ...t, missoes: jornadas.value[idx]!.missoes }
        else jornadas.value.push(t)
      }
    } catch {
      // Silencioso
    }
  }

  async function carregarJornada(hash: string) {
    carregando.value = true
    erro.value = null
    try {
      const data = await api.get<Jornada>(`/jornadas/${hash}`)
      // Calcula progresso inicial com base nas aulas concluídas (backend retorna por aula)
      const total = data.missoes.reduce((acc, m) => acc + m.aulas.length, 0)
      const concluidas = data.missoes.reduce(
        (acc, m) => acc + m.aulas.filter((a) => a.concluida).length,
        0,
      )
      if (total > 0) progressoMap.value[data.hash] = Math.round((concluidas / total) * 100)

      const idx = jornadas.value.findIndex((t) => t.hash === data.hash)
      if (idx >= 0) jornadas.value[idx] = data
      else jornadas.value.push(data)
    } catch {
      erro.value = 'Não foi possível carregar a jornada.'
    } finally {
      carregando.value = false
    }
  }

  async function ingressarJornada(jornadaHash: string) {
    try {
      await api.post(`/jornadas/${jornadaHash}/ingressar`)
    } catch {
      // Silencioso — falha não impede uso da jornada
    }
  }

  async function concluirMissao(missaoHash: string, jornadaHash: string) {
    try {
      const res = await api.post<{ percentual_conclusao: number }>(`/missoes/${missaoHash}/concluir`)
      progressoMap.value[jornadaHash] = res.percentual_conclusao
    } catch {
      // Silencioso — progresso local já foi atualizado
    }
  }

  function marcarAulaConcluida(jornadaSlug: string, aulaHash: string) {
    const jornada = getJornadaBySlug(jornadaSlug)
    if (!jornada) return
    for (const missao of jornada.missoes) {
      const aula = missao.aulas.find((a) => a.hash === aulaHash)
      if (aula) {
        aula.concluida = true
        const total = getTotalAulas(jornada)
        const concluidas = jornada.missoes.reduce(
          (acc, m) => acc + m.aulas.filter((a) => a.concluida).length,
          0,
        )
        progressoMap.value[jornada.hash] = Math.round((concluidas / total) * 100)
        // Persiste no backend e atualiza progressoMap com valor do banco
        api.post<{ percentual_conclusao: number }>(`/aulas/${aulaHash}/concluir`)
          .then((res) => { progressoMap.value[jornada.hash] = res.percentual_conclusao })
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

  function encontrarJornada(jornadaHash: string) {
    return jornadas.value.find((t) => t.hash === jornadaHash)
  }

  function encontrarMissao(jornadaHash: string, missaoHash: string) {
    return encontrarJornada(jornadaHash)?.missoes.find((m) => m.hash === missaoHash)
  }

  // ── CRUD Missões (formador) ──────────────────────────────────────────────

  async function adicionarMissao(jornadaHash: string, dados: MissaoFormData): Promise<Missao> {
    const res = await api.post<any>(`/jornadas/${jornadaHash}/missoes`, dados)
    const missao: Missao = {
      hash: res.hash,
      titulo: res.titulo,
      descricao: res.descricao ?? '',
      objetivo: res.objetivo ?? null,
      bnccCodigos: bnccStrToArr(res.bncc_codigos),
      xp: res.xp ?? 3,
      aulas: [],
    }
    const t = encontrarJornada(jornadaHash)
    if (t) t.missoes.push(missao)
    return missao
  }

  async function atualizarMissao(missaoHash: string, dados: MissaoFormData): Promise<void> {
    const res = await api.put<any>(`/missoes/${missaoHash}`, dados)
    for (const t of jornadas.value) {
      const m = t.missoes.find((m) => m.hash === missaoHash)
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

  async function removerMissao(missaoHash: string, jornadaHash: string): Promise<void> {
    await api.delete(`/missoes/${missaoHash}`)
    const t = encontrarJornada(jornadaHash)
    if (t) t.missoes = t.missoes.filter((m) => m.hash !== missaoHash)
  }

  // ── CRUD Aulas / Materiais (formador) ────────────────────────────────────

  async function adicionarAula(missaoHash: string, dados: AulaFormData, jornadaHash: string): Promise<Aula> {
    const res = await api.post<any>(`/missoes/${missaoHash}/materiais`, dados)
    const aula = mapMaterialToAula(res)
    const missao = encontrarMissao(jornadaHash, missaoHash)
    if (missao) missao.aulas.push(aula)
    return aula
  }

  async function atualizarAula(aulaHash: string, dados: AulaFormData): Promise<Aula> {
    const res = await api.put<any>(`/materiais/${aulaHash}`, dados)
    const aula = mapMaterialToAula(res)
    for (const t of jornadas.value) {
      for (const m of t.missoes) {
        const idx = m.aulas.findIndex((a) => a.hash === aulaHash)
        if (idx !== -1) {
          m.aulas[idx] = { ...m.aulas[idx], ...aula }
          return m.aulas[idx]
        }
      }
    }
    return aula
  }

  async function removerAula(aulaHash: string, missaoHash: string, jornadaHash: string): Promise<void> {
    await api.delete(`/materiais/${aulaHash}`)
    const missao = encontrarMissao(jornadaHash, missaoHash)
    if (missao) missao.aulas = missao.aulas.filter((a) => a.hash !== aulaHash)
  }

  async function uploadArquivoAula(aulaHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('arquivo', arquivo)
    const res = await api.upload<{ url: string }>(`/materiais/${aulaHash}/arquivo`, formData)
    for (const t of jornadas.value) {
      for (const m of t.missoes) {
        const aula = m.aulas.find((a) => a.hash === aulaHash)
        if (aula) { aula.url = res.url; break }
      }
    }
    return res.url
  }

  async function removerCapa(jornadaHash: string): Promise<void> {
    await api.delete(`/jornadas/${jornadaHash}/capa`)
    for (const t of jornadas.value) {
      if (t.hash === jornadaHash) { t.capa = undefined; break }
    }
    const tf = jornadasDoFormador.value.find((t) => t.hash === jornadaHash)
    if (tf) tf.capa = undefined
  }

  async function uploadCapa(jornadaHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('capa', arquivo)
    const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(
      `/jornadas/${jornadaHash}/capa`,
      formData,
    )
    const url = res.capa_url_publica || `/uploads/jornadas/${res.capa_url}`
    for (const t of jornadas.value) {
      if (t.hash === jornadaHash) { t.capa = url; break }
    }
    const tf = jornadasDoFormador.value.find((t) => t.hash === jornadaHash)
    if (tf) tf.capa = url
    return url
  }

  async function atualizarJornada(hash: string, dados: Partial<Jornada>): Promise<void> {
    await api.put(`/jornadas/${hash}`, dados)
    const idx = jornadas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) jornadas.value[idx] = { ...jornadas.value[idx]!, ...dados } as Jornada
    const tf = jornadasDoFormador.value.find((t) => t.hash === hash)
    if (tf) Object.assign(tf, dados)
  }

  async function criarJornada(dados: {
    titulo: string
    descricao?: string
    areaHash?: string | null
    etapaHash?: string | null
    publicada?: boolean
    restrita?: boolean
  }): Promise<Jornada> {
    const res = await api.post<{ hash: string }>('/jornadas', dados)
    await carregarJornada(res.hash)
    return jornadas.value.find(t => t.hash === res.hash)!
  }

  function salvarJornada(jornada: Partial<Jornada> & { hash?: string }) {
    if (jornada.hash) {
      const idx = jornadas.value.findIndex((t) => t.hash === jornada.hash)
      if (idx !== -1) {
        jornadas.value[idx] = { ...jornadas.value[idx], ...jornada } as Jornada
      }
    } else {
      const novaHash = Array.from({ length: 20 }, () => 'abcdefghijklmnopqrstuvwxyz0123456789'[Math.floor(Math.random() * 36)]).join('')
      const slug = (jornada.titulo ?? 'nova-jornada')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/\s+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
      jornadas.value.push({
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
        missoes: [],
        ...jornada,
      } as Jornada)
    }
  }

  return {
    jornadas,
    jornadasDoFormador,
    carregando,
    erro,
    jornadasPublicadas,
    progressoMap,
    getJornadaBySlug,
    getJornadasDoFormador,
    getProgresso,
    getTotalAulas,
    jornadasHome,
    carregandoHome,
    carregarJornadasHome,
    carregarJornadas,
    carregarMinhasJornadas,
    carregarJornada,
    ingressarJornada,
    concluirMissao,
    marcarAulaConcluida,
    criarJornada,
    salvarJornada,
    adicionarMissao,
    atualizarMissao,
    removerMissao,
    adicionarAula,
    atualizarAula,
    removerAula,
    uploadArquivoAula,
    removerCapa,
    uploadCapa,
    atualizarJornada,
  }
})
