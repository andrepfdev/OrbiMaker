<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useToast } from 'primevue/usetoast'
import InputText from 'primevue/inputtext'
import Password from 'primevue/password'
import Select from 'primevue/select'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'
import { useConfiguracoesStore } from '@/stores/configuracoes'

const toast = useToast()
const store = useConfiguracoesStore()

// ── Município ────────────────────────────────────────────────────────────────

const municipio = reactive({ nome: '', uf: '' })

async function salvarMunicipio() {
  if (!municipio.nome.trim()) {
    toast.add({ severity: 'warn', summary: 'Atenção', detail: 'Nome do município é obrigatório.', life: 3000 })
    return
  }
  try {
    await store.salvarConfiguracoes({ municipio_nome: municipio.nome.trim(), municipio_uf: municipio.uf.toUpperCase() })
    toast.add({ severity: 'success', summary: 'Salvo', detail: 'Dados do município atualizados.', life: 3000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível salvar.', life: 4000 })
  }
}

// ── SMTP ─────────────────────────────────────────────────────────────────────

const smtp = reactive({
  host: '', porta: '587', usuario: '', de_nome: '', de_email: '', criptografia: 'tls',
  senha: '', senhaConfigurada: false, alterarSenha: false,
})

const opcoesCriptografia = [
  { label: 'TLS', value: 'tls' },
  { label: 'SSL', value: 'ssl' },
  { label: 'Nenhuma', value: 'none' },
]

const testandoEmail = ref(false)

async function testarEmail() {
  testandoEmail.value = true
  try {
    const res = await store.testarEnvioEmail()
    if (res.status === 'ok') {
      toast.add({ severity: 'success', summary: 'Enviado', detail: `E-mail de teste enviado para ${res.email ?? 'seu e-mail'}.`, life: 4000 })
    } else if (res.status === 'nao_configurado') {
      toast.add({ severity: 'warn', summary: 'Atenção', detail: 'Configure e salve o SMTP antes de testar.', life: 4000 })
    } else {
      toast.add({ severity: 'error', summary: 'Erro', detail: res.detalhe || 'Falha no envio.', life: 5000 })
    }
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível testar o envio.', life: 4000 })
  } finally {
    testandoEmail.value = false
  }
}

async function salvarSmtp() {
  const dados: Record<string, string> = {
    smtp_host: smtp.host,
    smtp_porta: smtp.porta,
    smtp_usuario: smtp.usuario,
    smtp_de_nome: smtp.de_nome,
    smtp_de_email: smtp.de_email,
    smtp_criptografia: smtp.criptografia,
  }
  if (smtp.alterarSenha) {
    dados.smtp_senha = smtp.senha
  }
  try {
    await store.salvarConfiguracoes(dados)
    smtp.senhaConfigurada = smtp.senhaConfigurada || smtp.senha !== ''
    smtp.alterarSenha = false
    smtp.senha = ''
    toast.add({ severity: 'success', summary: 'Salvo', detail: 'Configurações de e-mail atualizadas.', life: 3000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível salvar.', life: 4000 })
  }
}

// ── WhatsApp ──────────────────────────────────────────────────────────────────

const whatsapp = reactive({
  api_url: '', instancia_id: '',
  api_key: '', apiKeyConfigurada: false, alterarApiKey: false,
  admin_token: '', adminTokenConfigurado: false, alterarAdminToken: false,
})

const testando = ref(false)
const statusConexao = ref<string | null>(null)
const detalheConexao = ref('')

async function salvarWhatsapp() {
  const dados: Record<string, string> = {
    whatsapp_api_url: whatsapp.api_url,
    whatsapp_instancia_id: whatsapp.instancia_id,
  }
  if (whatsapp.alterarApiKey) {
    dados.whatsapp_api_key = whatsapp.api_key
  }
  if (whatsapp.alterarAdminToken) {
    dados.whatsapp_admin_token = whatsapp.admin_token
  }
  try {
    await store.salvarConfiguracoes(dados)
    if (whatsapp.api_key) { whatsapp.apiKeyConfigurada = true; whatsapp.alterarApiKey = false; whatsapp.api_key = '' }
    if (whatsapp.admin_token) { whatsapp.adminTokenConfigurado = true; whatsapp.alterarAdminToken = false; whatsapp.admin_token = '' }
    statusConexao.value = null
    toast.add({ severity: 'success', summary: 'Salvo', detail: 'Configurações do WhatsApp atualizadas.', life: 3000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível salvar.', life: 4000 })
  }
}

async function testarConexao() {
  testando.value = true
  statusConexao.value = null
  try {
    const res = await store.testarConexaoWhatsapp()
    statusConexao.value = res.status
    detalheConexao.value = res.detalhe ?? ''
  } catch {
    statusConexao.value = 'erro'
    detalheConexao.value = 'Falha na requisição'
  } finally {
    testando.value = false
  }
}

// ── Carregamento ──────────────────────────────────────────────────────────────

onMounted(async () => {
  await store.carregarConfiguracoes()
  const c = store.configuracoes

  municipio.nome = c.municipio_nome
  municipio.uf   = c.municipio_uf

  smtp.host           = c.smtp_host
  smtp.porta          = c.smtp_porta
  smtp.usuario        = c.smtp_usuario
  smtp.de_nome        = c.smtp_de_nome
  smtp.de_email       = c.smtp_de_email
  smtp.criptografia   = c.smtp_criptografia
  smtp.senhaConfigurada = c.smtp_senha_configurada

  whatsapp.api_url             = c.whatsapp_api_url
  whatsapp.instancia_id        = c.whatsapp_instancia_id
  whatsapp.apiKeyConfigurada   = c.whatsapp_api_key_configurada
  whatsapp.adminTokenConfigurado = c.whatsapp_admin_token_configurada
})
</script>

<template>
  <div class="p-6 max-w-3xl mx-auto space-y-6">
    <h1 class="text-[22px] font-bold text-[#0C0D0E] mb-1">Configurações</h1>
    <p class="text-[14px] text-[#6C757D] mb-6">Personalize as informações do município e integrações externas.</p>

    <!-- ── Município ── -->
    <section class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden">
      <div class="px-6 py-4 border-b border-[#E3E6E8] flex items-center gap-2">
        <i class="pi pi-building text-[#02643A]" />
        <h2 class="text-[15px] font-semibold text-[#0C0D0E] m-0">Município</h2>
      </div>
      <div class="px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_120px] gap-4">
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">Nome do município <span class="text-red-500">*</span></label>
            <InputText v-model="municipio.nome" placeholder="Ex: Nome da Cidade" class="w-full" />
          </div>
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">UF</label>
            <InputText
              v-model="municipio.uf"
              placeholder="MA"
              :maxlength="2"
              class="w-full uppercase"
              @input="municipio.uf = municipio.uf.toUpperCase()"
            />
          </div>
        </div>
        <div class="flex justify-end pt-1">
          <Button label="Salvar município" icon="pi pi-check" size="small" :loading="store.salvando" @click="salvarMunicipio" />
        </div>
      </div>
    </section>

    <!-- ── SMTP ── -->
    <section class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden">
      <div class="px-6 py-4 border-b border-[#E3E6E8] flex items-center gap-2">
        <i class="pi pi-envelope text-[#02643A]" />
        <h2 class="text-[15px] font-semibold text-[#0C0D0E] m-0">E-mail (SMTP)</h2>
      </div>
      <div class="px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_140px] gap-4">
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">Host SMTP</label>
            <InputText v-model="smtp.host" placeholder="smtp-relay.brevo.com" class="w-full" />
          </div>
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">Porta</label>
            <InputText v-model="smtp.porta" placeholder="587" class="w-full" />
          </div>
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">Usuário / Login</label>
          <InputText v-model="smtp.usuario" placeholder="seuemail@dominio.com" class="w-full" autocomplete="off" />
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">Senha</label>
          <template v-if="smtp.senhaConfigurada && !smtp.alterarSenha">
            <div class="flex items-center gap-3">
              <InputText value="••••••••" disabled class="w-full" />
              <Button label="Alterar" size="small" severity="secondary" @click="smtp.alterarSenha = true" />
            </div>
          </template>
          <template v-else>
            <div class="flex items-center gap-3">
              <Password v-model="smtp.senha" :feedback="false" toggleMask class="w-full" inputClass="w-full" placeholder="Nova senha SMTP" autocomplete="new-password" />
              <Button v-if="smtp.senhaConfigurada" label="Cancelar" size="small" severity="secondary" @click="smtp.alterarSenha = false; smtp.senha = ''" />
            </div>
          </template>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">Nome do remetente</label>
            <InputText v-model="smtp.de_nome" placeholder="AVA SEMED" class="w-full" />
          </div>
          <div class="flex flex-col gap-1">
            <label class="text-[13px] font-medium text-[#3C3F41]">E-mail do remetente</label>
            <InputText v-model="smtp.de_email" placeholder="noreply@semedgrajau.ma.gov.br" class="w-full" />
          </div>
        </div>
        <div class="flex flex-col gap-1 max-w-[200px]">
          <label class="text-[13px] font-medium text-[#3C3F41]">Criptografia</label>
          <Select v-model="smtp.criptografia" :options="opcoesCriptografia" optionLabel="label" optionValue="value" class="w-full" />
        </div>
        <p class="text-[12px] text-[#6C757D] bg-blue-50 border border-blue-100 rounded-md px-3 py-2">
          <i class="pi pi-info-circle text-[11px] mr-1" />
          Brevo (SMTP relay): host <strong>smtp-relay.brevo.com</strong>, porta <strong>587</strong>, criptografia <strong>TLS</strong>. Use o login e a chave SMTP da Brevo (não a API key).
        </p>
        <div class="flex items-center justify-end gap-2 pt-1">
          <Button label="Enviar e-mail de teste" icon="pi pi-send" severity="secondary" size="small" :loading="testandoEmail" @click="testarEmail" />
          <Button label="Salvar e-mail" icon="pi pi-check" size="small" :loading="store.salvando" @click="salvarSmtp" />
        </div>
      </div>
    </section>

    <!-- ── WhatsApp ── -->
    <section class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden">
      <div class="px-6 py-4 border-b border-[#E3E6E8] flex items-center gap-2">
        <i class="pi pi-whatsapp text-[#02643A]" />
        <h2 class="text-[15px] font-semibold text-[#0C0D0E] m-0">WhatsApp</h2>
      </div>
      <div class="px-6 py-5 space-y-4">
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">URL da API</label>
          <InputText v-model="whatsapp.api_url" placeholder="https://api.uaizap.com.br" class="w-full" />
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">Sessão <span class="text-[11px] text-[#6C757D] font-normal">(session)</span></label>
          <InputText v-model="whatsapp.instancia_id" placeholder="semed-grajau" class="w-full" />
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">Token da instância</label>
          <template v-if="whatsapp.apiKeyConfigurada && !whatsapp.alterarApiKey">
            <div class="flex items-center gap-3">
              <InputText value="••••••••" disabled class="w-full" />
              <Button label="Alterar" size="small" severity="secondary" @click="whatsapp.alterarApiKey = true" />
            </div>
          </template>
          <template v-else>
            <div class="flex items-center gap-3">
              <Password v-model="whatsapp.api_key" :feedback="false" toggleMask class="w-full" inputClass="w-full" placeholder="Token fornecido pela UAZAPI" autocomplete="new-password" />
              <Button v-if="whatsapp.apiKeyConfigurada" label="Cancelar" size="small" severity="secondary" @click="whatsapp.alterarApiKey = false; whatsapp.api_key = ''" />
            </div>
          </template>
        </div>
        <div class="flex flex-col gap-1">
          <label class="text-[13px] font-medium text-[#3C3F41]">Admin Token</label>
          <template v-if="whatsapp.adminTokenConfigurado && !whatsapp.alterarAdminToken">
            <div class="flex items-center gap-3">
              <InputText value="••••••••" disabled class="w-full" />
              <Button label="Alterar" size="small" severity="secondary" @click="whatsapp.alterarAdminToken = true" />
            </div>
          </template>
          <template v-else>
            <div class="flex items-center gap-3">
              <Password v-model="whatsapp.admin_token" :feedback="false" toggleMask class="w-full" inputClass="w-full" placeholder="Admin token fornecido pela UAZAPI" autocomplete="new-password" />
              <Button v-if="whatsapp.adminTokenConfigurado" label="Cancelar" size="small" severity="secondary" @click="whatsapp.alterarAdminToken = false; whatsapp.admin_token = ''" />
            </div>
          </template>
        </div>
        <div class="flex items-center justify-between pt-1 flex-wrap gap-3">
          <div class="flex items-center gap-2">
            <Button label="Testar conexão" icon="pi pi-wifi" severity="secondary" size="small" :loading="testando" @click="testarConexao" />
            <span v-if="statusConexao === 'conectado'" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full">
              <i class="pi pi-check-circle text-[11px]" /> Conectado
            </span>
            <span v-else-if="statusConexao === 'desconectado'" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-full">
              <i class="pi pi-exclamation-circle text-[11px]" /> Desconectado
            </span>
            <span v-else-if="statusConexao === 'nao_configurado'" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#6C757D] bg-gray-100 px-2.5 py-1 rounded-full">
              <i class="pi pi-info-circle text-[11px]" /> Não configurado
            </span>
            <span v-else-if="statusConexao === 'erro'" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-red-700 bg-red-50 px-2.5 py-1 rounded-full" :title="detalheConexao">
              <i class="pi pi-times-circle text-[11px]" /> Erro
            </span>
          </div>
          <Button label="Salvar WhatsApp" icon="pi pi-check" size="small" :loading="store.salvando" @click="salvarWhatsapp" />
        </div>
      </div>
    </section>
  </div>
</template>
