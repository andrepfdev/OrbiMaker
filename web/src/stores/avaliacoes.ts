import { defineStore, acceptHMRUpdate } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface Alternativa {
  hash: string
  texto: string
  ordem_exibicao: number
}

export interface AlternativaComCorreta extends Alternativa {
  correta: boolean
}

export interface Questao {
  hash: string
  avaliacaoHash: string
  enunciado: string
  tipo: 'multipla_escolha' | 'verdadeiro_falso'
  ordem_exibicao: number
  alternativas: Alternativa[]
}

export interface QuestaoComCorreta extends Omit<Questao, 'alternativas'> {
  alternativas: AlternativaComCorreta[]
}

export interface AvaliacaoCompleta {
  hash: string
  missaoHash: string
  titulo: string
  descricao?: string
  nota_minima: number
  tentativas_max: number
  tipo: 'quiz' | 'prova'
  total_questoes: number
  questoes: Questao[]
}

export interface RespostaInput {
  questaoHash: string
  alternativaHash: string
}

export interface ResultadoResposta {
  questaoHash: string
  alternativaHash: string
  correta: boolean
}

export interface ResultadoTentativa {
  tentativa_hash: string
  nota_obtida: number
  nota_minima: number
  aprovado: boolean
  acertos: number
  total: number
  respostas: ResultadoResposta[]
}

export interface AvaliacaoFormData {
  titulo: string
  descricao?: string
  nota_minima: number
  tentativas_max: number
  tipo: 'quiz' | 'prova'
}

export interface QuestaoFormData {
  enunciado: string
  tipo: 'multipla_escolha' | 'verdadeiro_falso'
  alternativas: { texto: string; correta: boolean }[]
}

export const useAvaliacoesStore = defineStore('avaliacoes', () => {
  const avaliacao = ref<AvaliacaoCompleta | null>(null)
  const carregando = ref(false)
  const erro = ref<string | null>(null)

  async function carregarAvaliacao(hash: string): Promise<AvaliacaoCompleta | null> {
    carregando.value = true
    erro.value = null
    try {
      const data = await api.get<{ avaliacao: AvaliacaoCompleta }>(`/avaliacoes/${hash}`)
      avaliacao.value = data.avaliacao
      return data.avaliacao
    } catch (e: any) {
      erro.value = e.message
      return null
    } finally {
      carregando.value = false
    }
  }

  async function carregarAvaliacaoParaEditar(hash: string): Promise<AvaliacaoCompleta | null> {
    try {
      const data = await api.get<{ avaliacao: AvaliacaoCompleta }>(`/avaliacoes/${hash}/editar`)
      return data.avaliacao ?? null
    } catch {
      return null
    }
  }

  async function iniciarTentativa(avaliacaoHash: string): Promise<{ tentativa_hash: string; tentativa_numero: number; tentativas_max: number }> {
    const data = await api.post<{ tentativa_hash: string; tentativa_numero: number; tentativas_max: number }>(
      `/avaliacoes/${avaliacaoHash}/iniciar`
    )
    return data
  }

  async function submeterRespostas(
    avaliacaoHash: string,
    tentativaHash: string,
    respostas: RespostaInput[]
  ): Promise<ResultadoTentativa> {
    const data = await api.post<ResultadoTentativa>(`/avaliacoes/${avaliacaoHash}/submeter`, {
      tentativa_hash: tentativaHash,
      respostas,
    })
    return data
  }

  async function buscarResultado(avaliacaoHash: string): Promise<{ tentativa: (ResultadoTentativa & { data_fim: string }) | null }> {
    return api.get(`/avaliacoes/${avaliacaoHash}/resultado`)
  }

  // ── Formador: CRUD ─────────────────────────────────────────────────────

  async function criar(missaoHash: string, dados: AvaliacaoFormData & { questoes?: QuestaoFormData[] }): Promise<AvaliacaoCompleta> {
    const data = await api.post<{ avaliacao: AvaliacaoCompleta }>(`/missoes/${missaoHash}/avaliacoes`, dados)
    return data.avaliacao
  }

  async function atualizar(hash: string, dados: Partial<AvaliacaoFormData>): Promise<void> {
    await api.put(`/avaliacoes/${hash}`, dados)
    if (avaliacao.value?.hash === hash) {
      Object.assign(avaliacao.value, dados)
    }
  }

  async function remover(hash: string): Promise<void> {
    await api.delete(`/avaliacoes/${hash}`)
    if (avaliacao.value?.hash === hash) {
      avaliacao.value = null
    }
  }

  async function adicionarQuestao(avaliacaoHash: string, dados: QuestaoFormData): Promise<Questao> {
    const data = await api.post<{ questao: QuestaoComCorreta }>(`/avaliacoes/${avaliacaoHash}/questoes`, dados)
    if (avaliacao.value?.hash === avaliacaoHash) {
      avaliacao.value.questoes.push(data.questao as unknown as Questao)
      avaliacao.value.total_questoes++
    }
    return data.questao
  }

  async function atualizarQuestao(questaoHash: string, dados: Partial<QuestaoFormData>): Promise<void> {
    await api.put(`/questoes/${questaoHash}`, dados)
    if (avaliacao.value) {
      const q = avaliacao.value.questoes.find(q => q.hash === questaoHash)
      if (q) Object.assign(q, dados)
    }
  }

  async function removerQuestao(questaoHash: string): Promise<void> {
    await api.delete(`/questoes/${questaoHash}`)
    if (avaliacao.value) {
      avaliacao.value.questoes = avaliacao.value.questoes.filter(q => q.hash !== questaoHash)
      avaliacao.value.total_questoes = avaliacao.value.questoes.length
    }
  }

  async function adicionarAlternativa(questaoHash: string, dados: { texto: string; correta: boolean }): Promise<AlternativaComCorreta> {
    const data = await api.post<{ alternativa: AlternativaComCorreta }>(`/questoes/${questaoHash}/alternativas`, dados)
    if (avaliacao.value) {
      const q = avaliacao.value.questoes.find(q => q.hash === questaoHash)
      if (q) q.alternativas.push(data.alternativa as unknown as Alternativa)
    }
    return data.alternativa
  }

  async function atualizarAlternativa(altHash: string, dados: { texto?: string; correta?: boolean; ordem_exibicao?: number }): Promise<void> {
    await api.put(`/alternativas/${altHash}`, dados)
  }

  async function removerAlternativa(altHash: string, questaoHash: string): Promise<void> {
    await api.delete(`/alternativas/${altHash}`)
    if (avaliacao.value) {
      const q = avaliacao.value.questoes.find(q => q.hash === questaoHash)
      if (q) q.alternativas = q.alternativas.filter(a => a.hash !== altHash)
    }
  }

  return {
    avaliacao,
    carregando,
    erro,
    carregarAvaliacao,
    carregarAvaliacaoParaEditar,
    iniciarTentativa,
    submeterRespostas,
    buscarResultado,
    criar,
    atualizar,
    remover,
    adicionarQuestao,
    atualizarQuestao,
    removerQuestao,
    adicionarAlternativa,
    atualizarAlternativa,
    removerAlternativa,
  }
})

if (import.meta.hot) import.meta.hot.accept(acceptHMRUpdate(useAvaliacoesStore, import.meta.hot))
