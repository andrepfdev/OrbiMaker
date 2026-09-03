import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface Autor {
  hash: string | null
  nome: string
  personagem: string | null
}

export interface Resposta {
  hash: string
  corpo: string
  papelAutor: string
  criadoEm: string
  autor: Autor
  podeExcluir: boolean
}

export interface Comentario {
  hash: string
  corpo: string
  papelAutor: string
  criadoEm: string
  editadoEm: string | null
  respondido: boolean
  totalRespostas: number
  autor: Autor
  podeEditar: boolean
  podeExcluir: boolean
  podeResponder: boolean
  respostas: Resposta[]
}

export interface Paginacao {
  currentPage: number
  perPage: number
  total: number
  lastPage: number
}

export type OrdenarThread = 'recentes' | 'nao_respondidos'

interface ContextoLeve {
  hash: string
  titulo: string
}

export interface ComentarioPainel {
  hash: string
  corpo: string
  criadoEm: string
  respondido: boolean
  totalRespostas: number
  ultimaRespostaEm: string | null
  aluno: { hash: string; nome: string; anoEscolar: string | null; escolaNome: string | null }
  aula: ContextoLeve
  missao: ContextoLeve
  jornada: ContextoLeve
}

export interface ComentarioPainelDetalhe extends Comentario {
  aluno: { hash: string; nome: string; anoEscolar: string | null; escolaNome: string | null }
  aula: ContextoLeve
  missao: ContextoLeve
  jornada: ContextoLeve
}

export interface FiltrosPainel {
  jornada?: string
  missao?: string
  ano?: string
  aluno?: string
  status?: '' | 'pendente' | 'respondido'
  de?: string
  ate?: string
  page?: number
  per_page?: number
}

/* ---- mapeamento snake_case → camelCase ---- */

interface AutorApi { hash: string | null; nome: string; personagem: string | null }
interface RespostaApi { hash: string; corpo: string; papel_autor: string; criado_em: string; autor: AutorApi; pode_excluir: boolean }
interface ComentarioApi {
  hash: string
  corpo: string
  papel_autor: string
  criado_em: string
  editado_em: string | null
  respondido: boolean
  total_respostas: number
  autor: AutorApi
  pode_editar: boolean
  pode_excluir: boolean
  pode_responder: boolean
  respostas: RespostaApi[]
}

function mapResposta(r: RespostaApi): Resposta {
  return {
    hash: r.hash,
    corpo: r.corpo,
    papelAutor: r.papel_autor,
    criadoEm: r.criado_em,
    autor: r.autor,
    podeExcluir: r.pode_excluir,
  }
}

function mapComentario(c: ComentarioApi): Comentario {
  return {
    hash: c.hash,
    corpo: c.corpo,
    papelAutor: c.papel_autor,
    criadoEm: c.criado_em,
    editadoEm: c.editado_em,
    respondido: c.respondido,
    totalRespostas: c.total_respostas,
    autor: c.autor,
    podeEditar: c.pode_editar,
    podeExcluir: c.pode_excluir,
    podeResponder: c.pode_responder,
    respostas: (c.respostas ?? []).map(mapResposta),
  }
}

interface MetaApi { current_page: number; per_page: number; total: number; last_page: number }
function mapMeta(m: MetaApi): Paginacao {
  return { currentPage: m.current_page, perPage: m.per_page, total: m.total, lastPage: m.last_page }
}

interface PainelLinhaApi {
  hash: string
  corpo: string
  criado_em: string
  respondido: boolean
  total_respostas: number
  ultima_resposta_em: string | null
  aluno: { hash: string; nome: string; ano_escolar: string | null; escola_nome: string | null }
  aula: ContextoLeve
  missao: ContextoLeve
  jornada: ContextoLeve
}

function mapPainel(r: PainelLinhaApi): ComentarioPainel {
  return {
    hash: r.hash,
    corpo: r.corpo,
    criadoEm: r.criado_em,
    respondido: r.respondido,
    totalRespostas: r.total_respostas,
    ultimaRespostaEm: r.ultima_resposta_em,
    aluno: {
      hash: r.aluno.hash,
      nome: r.aluno.nome,
      anoEscolar: r.aluno.ano_escolar,
      escolaNome: r.aluno.escola_nome,
    },
    aula: r.aula,
    missao: r.missao,
    jornada: r.jornada,
  }
}

export const useComentariosStore = defineStore('comentarios', {
  state: () => ({
    porAula: {} as Record<string, Comentario[]>,
    metaPorAula: {} as Record<string, Paginacao>,
    carregando: false,
    erro: '',
    // painel do professor
    painel: [] as ComentarioPainel[],
    painelMeta: null as Paginacao | null,
    painelCarregando: false,
    painelErro: '',
  }),

  actions: {
    async carregarThread(aulaHash: string, opts: { page?: number; ordenar?: OrdenarThread } = {}) {
      this.carregando = true
      this.erro = ''
      try {
        const qs = new URLSearchParams()
        qs.set('page', String(opts.page ?? 1))
        qs.set('per_page', '20')
        if (opts.ordenar) qs.set('ordenar', opts.ordenar)
        const r = await api.get<{ data: ComentarioApi[]; meta: MetaApi }>(`/aulas/${aulaHash}/comentarios?${qs}`)
        this.porAula[aulaHash] = r.data.map(mapComentario)
        this.metaPorAula[aulaHash] = mapMeta(r.meta)
      } catch (e: unknown) {
        this.erro = (e as { message?: string })?.message ?? 'Não foi possível carregar os comentários.'
        this.porAula[aulaHash] = []
      } finally {
        this.carregando = false
      }
    },

    async comentar(aulaHash: string, corpo: string) {
      const r = await api.post<{ comentario: ComentarioApi }>(`/aulas/${aulaHash}/comentarios`, { corpo })
      const novo = mapComentario(r.comentario)
      ;(this.porAula[aulaHash] ??= []).unshift(novo)
      return novo
    },

    async responder(comentarioHash: string, corpo: string, aulaHash: string) {
      const r = await api.post<{ resposta: RespostaApi }>(`/comentarios/${comentarioHash}/respostas`, { corpo })
      const resposta = mapResposta(r.resposta)
      const alvo = this.porAula[aulaHash]?.find((c) => c.hash === comentarioHash)
      if (alvo) {
        alvo.respostas.push(resposta)
        alvo.respondido = true
        alvo.totalRespostas = alvo.respostas.length
      }
      return resposta
    },

    async editar(comentarioHash: string, corpo: string, aulaHash: string) {
      const r = await api.put<{ comentario: ComentarioApi }>(`/comentarios/${comentarioHash}`, { corpo })
      const atualizado = mapComentario(r.comentario)
      const lista = this.porAula[aulaHash]
      const i = lista?.findIndex((c) => c.hash === comentarioHash) ?? -1
      if (lista && i >= 0) lista[i] = atualizado
      return atualizado
    },

    async excluir(comentarioHash: string, aulaHash: string) {
      await api.delete(`/comentarios/${comentarioHash}`)
      const lista = this.porAula[aulaHash]
      if (!lista) return
      // é um comentário de topo?
      const idxTopo = lista.findIndex((c) => c.hash === comentarioHash)
      if (idxTopo >= 0) {
        lista.splice(idxTopo, 1)
        return
      }
      // é uma resposta
      for (const c of lista) {
        const j = c.respostas.findIndex((r) => r.hash === comentarioHash)
        if (j >= 0) {
          c.respostas.splice(j, 1)
          c.totalRespostas = c.respostas.length
          c.respondido = c.respostas.length > 0
          break
        }
      }
    },

    /* ---------------- painel do professor ---------------- */

    async carregarPainel(filtros: FiltrosPainel = {}) {
      this.painelCarregando = true
      this.painelErro = ''
      try {
        const qs = new URLSearchParams()
        for (const [k, v] of Object.entries(filtros)) {
          if (v !== undefined && v !== null && v !== '') qs.set(k, String(v))
        }
        const r = await api.get<{ data: PainelLinhaApi[]; meta: MetaApi }>(`/comentarios?${qs}`)
        this.painel = r.data.map(mapPainel)
        this.painelMeta = mapMeta(r.meta)
      } catch (e: unknown) {
        this.painelErro = (e as { message?: string })?.message ?? 'Não foi possível carregar os comentários.'
        this.painel = []
      } finally {
        this.painelCarregando = false
      }
    },

    async carregarThreadPainel(comentarioHash: string): Promise<ComentarioPainelDetalhe> {
      const r = await api.get<{
        comentario: ComentarioApi & {
          aluno: { hash: string; nome: string; ano_escolar: string | null; escola_nome: string | null }
          aula: ContextoLeve
          missao: ContextoLeve
          jornada: ContextoLeve
        }
      }>(`/comentarios/${comentarioHash}`)
      const c = r.comentario
      return {
        ...mapComentario(c),
        aluno: {
          hash: c.aluno.hash,
          nome: c.aluno.nome,
          anoEscolar: c.aluno.ano_escolar,
          escolaNome: c.aluno.escola_nome,
        },
        aula: c.aula,
        missao: c.missao,
        jornada: c.jornada,
      }
    },

    async responderPainel(comentarioHash: string, corpo: string) {
      await api.post(`/comentarios/${comentarioHash}/respostas`, { corpo })
      const linha = this.painel.find((c) => c.hash === comentarioHash)
      if (linha) {
        linha.respondido = true
        linha.totalRespostas += 1
        linha.ultimaRespostaEm = new Date().toISOString()
      }
    },
  },
})
