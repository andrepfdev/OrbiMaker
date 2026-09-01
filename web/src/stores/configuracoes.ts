import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface Configuracoes {
  municipio_nome: string
  municipio_uf: string
  smtp_host: string
  smtp_porta: string
  smtp_usuario: string
  smtp_senha: string
  smtp_senha_configurada: boolean
  smtp_de_nome: string
  smtp_de_email: string
  smtp_criptografia: string
  whatsapp_api_url: string
  whatsapp_api_key: string
  whatsapp_api_key_configurada: boolean
  whatsapp_admin_token: string
  whatsapp_admin_token_configurada: boolean
  whatsapp_instancia_id: string
}

const vazio: Configuracoes = {
  municipio_nome: '',
  municipio_uf: '',
  smtp_host: '',
  smtp_porta: '587',
  smtp_usuario: '',
  smtp_senha: '',
  smtp_senha_configurada: false,
  smtp_de_nome: '',
  smtp_de_email: '',
  smtp_criptografia: 'tls',
  whatsapp_api_url: '',
  whatsapp_api_key: '',
  whatsapp_api_key_configurada: false,
  whatsapp_admin_token: '',
  whatsapp_admin_token_configurada: false,
  whatsapp_instancia_id: '',
}

export const useConfiguracoesStore = defineStore('configuracoes', () => {
  const configuracoes = ref<Configuracoes>({ ...vazio })
  const carregando = ref(false)
  const salvando = ref(false)
  const erro = ref<string | null>(null)

  async function carregarConfiguracoes() {
    carregando.value = true
    erro.value = null
    try {
      const data = await api.get<Record<string, unknown>>('/admin/configuracoes')
      configuracoes.value = { ...vazio, ...data } as Configuracoes
    } catch {
      erro.value = 'Não foi possível carregar as configurações.'
    } finally {
      carregando.value = false
    }
  }

  async function salvarConfiguracoes(dados: Partial<Configuracoes>) {
    salvando.value = true
    erro.value = null
    try {
      await api.put('/admin/configuracoes', dados)
    } catch {
      erro.value = 'Não foi possível salvar as configurações.'
      throw new Error(erro.value)
    } finally {
      salvando.value = false
    }
  }

  async function testarConexaoWhatsapp(): Promise<{ status: string; detalhe?: string }> {
    return await api.get<{ status: string; detalhe?: string }>('/admin/configuracoes/whatsapp/status')
  }

  async function testarEnvioEmail(): Promise<{ status: string; email?: string; detalhe?: string }> {
    return await api.post<{ status: string; email?: string; detalhe?: string }>('/admin/configuracoes/email/teste')
  }

  async function carregarPublico() {
    try {
      const data = await api.get<{ municipio_nome: string; municipio_uf: string }>('/configuracoes')
      configuracoes.value.municipio_nome = data.municipio_nome
      configuracoes.value.municipio_uf = data.municipio_uf
    } catch {
      // silencia — fallback fica vazio, sem quebrar a tela
    }
  }

  return { configuracoes, carregando, salvando, erro, carregarConfiguracoes, carregarPublico, salvarConfiguracoes, testarConexaoWhatsapp, testarEnvioEmail }
})
