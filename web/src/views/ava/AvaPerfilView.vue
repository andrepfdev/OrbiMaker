<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useEscolasStore } from '@/stores/escolas'
import { api } from '@/services/api'
import Select from 'primevue/select'
import { avatares, getAvatarPreset } from '@/data/avatares'
import { anosEscolares, labelAno } from '@/data/anosEscolares'

const authStore = useAuthStore()
const escolasStore = useEscolasStore()

const saving = ref(false)
const savingPassword = ref(false)
const successMsg = ref('')
const errorMsg = ref('')
const successPassword = ref('')
const errorPassword = ref('')

const isFormador = computed(() => authStore.user?.role === 'formador')
const isAluno = computed(() => authStore.user?.role === 'aluno')
const anoEscolarLabel = computed(() =>
  authStore.user?.anoEscolar ? labelAno(authStore.user.anoEscolar) : null,
)
const municipioNome = computed(() => authStore.user?.municipioNome ?? null)

// Ano / série — self-service do aluno (grava via PUT /me)
const anoEscolar = ref<string | null>(null)
const savingAno = ref(false)
const successAno = ref('')
const errorAno = ref('')
const anoAlterado = computed(() => (anoEscolar.value ?? null) !== (authStore.user?.anoEscolar ?? null))

// Campos reais do banco: name, email, matricula, whatsapp, schoolHash
const perfil = ref({
  name: '',
  email: '',
  matricula: '',
  whatsapp: '',
  schoolHash: null as string | null,
  avatarPreset: '' as string,
})

// Personagem escolhido (users.avatar_preset — separado da foto de perfil)
const savingPersonagem = ref(false)
const successPersonagem = ref('')
const errorPersonagem = ref('')
const personagemAtual = computed(() => getAvatarPreset(perfil.value.avatarPreset))

// Perfil de formador
const perfilFormador = ref({
  formacao: '',
  instituicao: '',
  bio: '',
})
const especialidades = ref<string[]>([])
const tagInput = ref('')
const savingFormador = ref(false)
const successFormador = ref('')
const errorFormador = ref('')

function mascaraWhatsApp(e: Event) {
  const el = e.target as HTMLInputElement
  let v = el.value.replace(/\D/g, '').slice(0, 11)
  if (v.length > 7) v = `(${v.slice(0,2)}) ${v.slice(2,7)}-${v.slice(7)}`
  else if (v.length > 2) v = `(${v.slice(0,2)}) ${v.slice(2)}`
  else if (v.length > 0) v = `(${v}`
  el.value = v
  perfil.value.whatsapp = v
}

function adicionarTag() {
  const val = tagInput.value.trim().replace(/,$/, '')
  if (val && !especialidades.value.includes(val)) {
    especialidades.value.push(val)
  }
  tagInput.value = ''
}

function removerTag(idx: number) {
  especialidades.value.splice(idx, 1)
}

function onTagKeydown(e: KeyboardEvent) {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault()
    adicionarTag()
  } else if (e.key === 'Backspace' && tagInput.value === '' && especialidades.value.length) {
    especialidades.value.pop()
  }
}

async function salvarPerfilFormador() {
  savingFormador.value = true
  successFormador.value = ''
  errorFormador.value = ''
  try {
    await api.put('/formadores/perfil', {
      ...perfilFormador.value,
      especialidades: especialidades.value,
    })
    successFormador.value = 'Perfil de formador atualizado com sucesso!'
  } catch {
    errorFormador.value = 'Erro ao atualizar perfil de formador.'
  } finally {
    savingFormador.value = false
  }
}

const senha = ref({
  current: '',
  new: '',
  confirm: '',
})

const carregando = ref(true)
const erroCarregar = ref('')

onMounted(async () => {
  try {
    // Carrega escolas para o select
    await escolasStore.carregarOpcoes()

    // Carrega dados completos do usuário do backend
    const user = await api.get<{
      hash: string
      name: string
      email: string
      matricula: string | null
      whatsapp: string | null
      schoolHash: string | null
      avatar_preset?: string | null
      formacao?: string | null
      instituicao?: string | null
      bio?: string | null
      especialidades?: string | null
    }>(`/users/${authStore.user?.hash}`)

    perfil.value.name = user.name
    perfil.value.email = user.email
    perfil.value.matricula = user.matricula ?? ''
    perfil.value.whatsapp = user.whatsapp ?? ''
    perfil.value.schoolHash = user.schoolHash
    perfil.value.avatarPreset = user.avatar_preset ?? ''
    anoEscolar.value = authStore.user?.anoEscolar ?? null

    if (isFormador.value) {
      perfilFormador.value.formacao = user.formacao ?? ''
      perfilFormador.value.instituicao = user.instituicao ?? ''
      perfilFormador.value.bio = user.bio ?? ''
      especialidades.value = user.especialidades
        ? JSON.parse(user.especialidades)
        : []
    }
  } catch {
    erroCarregar.value = 'Não foi possível carregar seus dados. Tente novamente.'
  } finally {
    carregando.value = false
  }
})

async function salvarPerfil() {
  saving.value = true
  successMsg.value = ''
  errorMsg.value = ''
  try {
    const payload = {
      name: perfil.value.name,
      email: perfil.value.email,
      matricula: perfil.value.matricula || null,
      whatsapp: perfil.value.whatsapp.trim() || null,
      schoolHash: perfil.value.schoolHash,
    }
    const updated = await api.put<{ user: { name: string; email: string; matricula: string | null; schoolHash: string | null } }>(
      `/users/${authStore.user?.hash}`,
      payload
    )
    authStore.user = {
      ...authStore.user!,
      name: updated.user.name,
      email: updated.user.email,
      matricula: updated.user.matricula,
      schoolHash: updated.user.schoolHash,
    }
    successMsg.value = 'Perfil atualizado com sucesso!'
  } catch (err: any) {
    errorMsg.value = err?.errors ? Object.values(err.errors).join(', ') : 'Erro ao atualizar perfil.'
  } finally {
    saving.value = false
  }
}

async function salvarPersonagem() {
  savingPersonagem.value = true
  successPersonagem.value = ''
  errorPersonagem.value = ''
  try {
    await api.put('/me', { avatar_preset: perfil.value.avatarPreset || null })
    successPersonagem.value = 'Personagem salvo!'
  } catch (err: any) {
    errorPersonagem.value = err?.errors
      ? Object.values(err.errors).join(', ')
      : 'Não foi possível salvar o personagem.'
  } finally {
    savingPersonagem.value = false
  }
}

async function salvarAno() {
  savingAno.value = true
  successAno.value = ''
  errorAno.value = ''
  try {
    const res = await api.put<{ ano_escolar: string | null }>('/me', {
      ano_escolar: anoEscolar.value ?? null,
    })
    if (authStore.user) authStore.user.anoEscolar = res.ano_escolar ?? null
    successAno.value = 'Ano / série atualizado!'
  } catch (err: any) {
    errorAno.value = err?.errors
      ? Object.values(err.errors).join(', ')
      : 'Não foi possível salvar o ano / série.'
  } finally {
    savingAno.value = false
  }
}

async function salvarSenha() {
  savingPassword.value = true
  successPassword.value = ''
  errorPassword.value = ''

  if (senha.value.new !== senha.value.confirm) {
    errorPassword.value = 'As senhas não coincidem.'
    savingPassword.value = false
    return
  }
  if (senha.value.new.length < 8) {
    errorPassword.value = 'A nova senha deve ter pelo menos 8 caracteres.'
    savingPassword.value = false
    return
  }

  try {
    await api.put(`/users/${authStore.user?.hash}/password`, {
      current_password: senha.value.current,
      new_password: senha.value.new,
    })
    successPassword.value = 'Senha alterada com sucesso!'
    senha.value = { current: '', new: '', confirm: '' }
  } catch (err: any) {
    errorPassword.value = err?.error ?? 'Erro ao alterar senha. Verifique a senha atual.'
  } finally {
    savingPassword.value = false
  }
}

const iniciais = computed(() =>
  perfil.value.name.split(' ').filter(Boolean).map(n => n[0]).slice(0, 2).join('').toUpperCase() || '?'
)

const escolaAtual = computed(() =>
  perfil.value.schoolHash ? escolasStore.opcoes.find(e => e.hash === perfil.value.schoolHash) ?? null : null
)

const opcoesEscolas = computed(() => [
  { label: '— Nenhuma —', value: null },
  ...escolasStore.opcoes.map(e => ({ label: e.nome, value: e.hash })),
])

const forcaSenha = computed(() => {
  const s = senha.value.new
  if (!s) return 0
  let score = 0
  if (s.length >= 6) score += 1
  if (s.length >= 8) score += 1
  if (/[A-Z]/.test(s)) score += 1
  if (/[0-9]/.test(s)) score += 1
  if (/[^A-Za-z0-9]/.test(s)) score += 1
  return score
})

const senhaFraca = computed(() => forcaSenha.value < 2)
const senhaMedia = computed(() => forcaSenha.value >= 2 && forcaSenha.value < 4)
const senhaForte = computed(() => forcaSenha.value >= 4)
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Hero -->
    <section class="h-[240px] bg-gradient-to-br from-[#eff6ff] to-[#dbeafe] px-0 py-10 relative overflow-hidden">
      <!-- Background image -->
      <div class="absolute right-0 top-0 bottom-0 w-full md:w-1/3 opacity-10 md:opacity-30 mix-blend-multiply pointer-events-none" style="background-image: url('/orbi/pattern-orbit.svg'); background-size: cover; background-position: center; -webkit-mask-image: linear-gradient(to right, transparent, black);"></div>

      <div class="max-w-[1100px] mx-auto py-7 px-4 md:px-7 relative z-10">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 mb-4 overflow-x-auto">
          <RouterLink to="/ava" class="text-[12px] text-[#6A737C] no-underline hover:text-[#6A42C2] transition-colors whitespace-nowrap">AVA</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-[#BABFC4] shrink-0" />
          <span class="text-[12px] text-[#3C3F41] font-medium whitespace-nowrap">Meu Perfil</span>
        </nav>

        <h1 class="text-[28px] font-extrabold text-gray-700 mb-1.5">Meu Perfil</h1>
        <p class="text-base text-black/50 max-w-lg">Gerencie suas informações pessoais e senha.</p>
      </div>
    </section>

    <!-- Conteúdo -->
    <main class="max-w-[900px] mx-auto px-4 md:px-7 py-8 pb-16">

      <div v-if="carregando" class="flex items-center justify-center py-20">
        <i class="pi pi-spinner pi-spin text-3xl text-[#6A42C2]" />
      </div>

      <div v-else-if="erroCarregar" class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-5 text-center">
        <p class="font-semibold">{{ erroCarregar }}</p>
      </div>

      <div v-else class="flex flex-col gap-6">

        <!-- Card de resumo do usuário -->
        <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 md:p-6">
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 md:gap-5">
            <!-- Avatar -->
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white text-[20px] sm:text-[24px] font-bold shrink-0 shadow-lg shadow-violet-200">
              <img v-if="personagemAtual" :src="personagemAtual.thumb" :alt="personagemAtual.label" class="w-full h-full object-cover" />
              <template v-else>{{ iniciais }}</template>
            </div>
            <!-- Info -->
            <div class="flex-1 text-center sm:text-left">
              <h2 class="text-[18px] md:text-[20px] font-bold text-[#0C0D0E]">{{ perfil.name }}</h2>
              <p class="text-[13px] md:text-[14px] text-[#9199A1]">{{ perfil.email }}</p>
              
              <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                <!-- Badge de perfil -->
                <span
                  class="text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wide"
                  :class="isFormador ? 'bg-violet-50 text-violet-600 border border-violet-200'
                    : isAluno ? 'bg-rose-50 text-rose-600 border border-rose-200'
                    : 'bg-blue-50 text-blue-600 border border-blue-200'"
                >
                  {{ isFormador ? 'Formador' : isAluno ? 'Aluno' : 'Professor' }}
                </span>

                <!-- Badge de município -->
                <span v-if="municipioNome" class="text-[11px] text-[#6A737C] bg-gray-50 border border-[#E3E6E8] px-3 py-1 rounded-full flex items-center gap-1.5">
                  <i class="pi pi-map-marker text-[10px]" />
                  {{ municipioNome }}
                </span>

                <!-- Badge de escola -->
                <span v-if="escolaAtual" class="text-[11px] text-[#6A737C] bg-gray-50 border border-[#E3E6E8] px-3 py-1 rounded-full flex items-center gap-1.5">
                  <i class="pi pi-building text-[10px]" />
                  {{ escolaAtual.nome }}
                </span>

                <!-- Badge de ano / série (aluno) -->
                <span v-if="isAluno && anoEscolarLabel" class="text-[11px] text-[#6A737C] bg-gray-50 border border-[#E3E6E8] px-3 py-1 rounded-full flex items-center gap-1.5">
                  <i class="pi pi-bookmark text-[10px]" />
                  {{ anoEscolarLabel }}
                </span>

                <!-- Badge de matrícula -->
                <span v-if="perfil.matricula" class="text-[11px] text-[#9199A1] bg-gray-50 border border-[#E3E6E8] px-3 py-1 rounded-full">
                  Matrícula: {{ perfil.matricula }}
                </span>
              </div>

              <!-- Prévia pública do perfil de formador -->
              <div v-if="isFormador && (perfilFormador.bio || perfilFormador.formacao || perfilFormador.instituicao || especialidades.length)"
                   class="mt-4 pt-4 border-t border-[#F0F2F3] text-left w-full">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#9199A1] mb-3 flex items-center gap-1.5">
                  <i class="pi pi-eye text-[10px]" />
                  Como aparece no diretório de formadores
                </p>
                <p v-if="perfilFormador.bio" class="text-[13px] text-[#3C3F41] leading-relaxed mb-3">{{ perfilFormador.bio }}</p>
                <div v-if="perfilFormador.formacao || perfilFormador.instituicao" class="flex flex-wrap gap-4 mb-3">
                  <div v-if="perfilFormador.formacao" class="flex items-start gap-1.5">
                    <i class="pi pi-book text-[#1B1B4B] text-[12px] mt-0.5 shrink-0" />
                    <div>
                      <p class="text-[10px] font-semibold text-[#9199A1] uppercase tracking-wide m-0">Formação</p>
                      <p class="text-[13px] text-[#0C0D0E] font-medium m-0">{{ perfilFormador.formacao }}</p>
                    </div>
                  </div>
                  <div v-if="perfilFormador.instituicao" class="flex items-start gap-1.5">
                    <i class="pi pi-building text-[#1B1B4B] text-[12px] mt-0.5 shrink-0" />
                    <div>
                      <p class="text-[10px] font-semibold text-[#9199A1] uppercase tracking-wide m-0">Instituição</p>
                      <p class="text-[13px] text-[#0C0D0E] font-medium m-0">{{ perfilFormador.instituicao }}</p>
                    </div>
                  </div>
                </div>
                <div v-if="especialidades.length" class="flex flex-wrap gap-1.5">
                  <span v-for="esp in especialidades" :key="esp"
                        class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-[#1B1B4B]/10 text-[#1B1B4B] border border-[#1B1B4B]/15">
                    {{ esp }}
                  </span>
                </div>
              </div>

              <!-- Formador sem dados ainda -->
              <div v-else-if="isFormador" class="mt-4 pt-4 border-t border-[#F0F2F3] w-full">
                <p class="text-[12px] text-[#BABFC4] italic flex items-center gap-1.5">
                  <i class="pi pi-info-circle text-[12px]" />
                  Preencha seu perfil abaixo para aparecer no diretório de formadores.
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Dados pessoais -->
        <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 md:p-6">
          <h3 class="text-[16px] font-bold text-[#0C0D0E] mb-5 flex items-center gap-2">
            <i class="pi pi-user-edit text-[#6A42C2]" />
            Dados Pessoais
          </h3>

          <div v-if="successMsg" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-3 text-sm mb-4">
            {{ successMsg }}
          </div>
          <div v-if="errorMsg" class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-4">
            {{ errorMsg }}
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Nome completo</label>
              <input
                v-model="perfil.name"
                type="text"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">E-mail</label>
              <input
                v-model="perfil.email"
                type="email"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">WhatsApp</label>
              <input
                :value="perfil.whatsapp"
                type="text"
                placeholder="(98) 99999-0000"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
                @input="mascaraWhatsApp"
              />
              <p class="text-[11px] text-[#9199A1] mt-1.5">Usado para notificações de eventos.</p>
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Matrícula</label>
              <input
                v-model="perfil.matricula"
                type="text"
                placeholder="Ex: 20240001"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Escola</label>
              <Select
                v-model="perfil.schoolHash"
                :options="opcoesEscolas"
                option-label="label"
                option-value="value"
                filter
                filter-placeholder="Buscar escola..."
                placeholder="— Nenhuma —"
                class="w-full"
                overlayClass="escola-select-overlay"
                pt:root:class="!w-full !h-11 !border-[#E3E6E8] !rounded-lg !bg-[#F8F9F9] !text-[14px] !text-[#3C3F41] focus-within:!border-[#6A42C2] focus-within:!bg-white !transition-colors"
              />
            </div>

            <!-- Ano / série (aluno) — grava separadamente via /me -->
            <div v-if="isAluno">
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Ano / série</label>
              <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                <Select
                  v-model="anoEscolar"
                  :options="anosEscolares"
                  option-label="label"
                  option-value="code"
                  placeholder="Selecione o ano / série"
                  class="w-full"
                  pt:root:class="!w-full !h-11 !border-[#E3E6E8] !rounded-lg !bg-[#F8F9F9] !text-[14px] !text-[#3C3F41] focus-within:!border-[#6A42C2] focus-within:!bg-white !transition-colors"
                />
                <button
                  v-if="anoAlterado"
                  :disabled="savingAno"
                  class="shrink-0 inline-flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-4 h-11 rounded-lg transition-colors cursor-pointer border-none"
                  @click="salvarAno"
                >
                  <i class="pi pi-check" />
                  {{ savingAno ? 'Salvando...' : 'Salvar' }}
                </button>
              </div>
              <p v-if="successAno" class="text-[12px] text-emerald-600 mt-1.5">{{ successAno }}</p>
              <p v-if="errorAno" class="text-[12px] text-rose-600 mt-1.5">{{ errorAno }}</p>
              <p v-else class="text-[11px] text-[#9199A1] mt-1.5">Atualize no início de cada ano letivo.</p>
            </div>
          </div>

          <div class="mt-6 flex justify-end">
            <button
              :disabled="saving"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-5 py-2.5 rounded-lg transition-colors cursor-pointer border-none"
              @click="salvarPerfil"
            >
              <i class="pi pi-check" />
              {{ saving ? 'Salvando...' : 'Salvar Alterações' }}
            </button>
          </div>
        </div>

        <!-- Seu personagem -->
        <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 md:p-6">
          <h3 class="text-[16px] font-bold text-[#0C0D0E] mb-1 flex items-center gap-2">
            <i class="pi pi-sparkles text-[#6A42C2]" />
            Seu personagem
          </h3>
          <p class="text-[13px] text-[#6A737C] mb-4">Escolha quem representa você — aparece no seu certificado e em outros lugares do AVA.</p>

          <div v-if="successPersonagem" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-3 text-sm mb-4">
            {{ successPersonagem }}
          </div>
          <div v-if="errorPersonagem" class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-4">
            {{ errorPersonagem }}
          </div>

          <div class="flex flex-wrap gap-3">
            <button
              v-for="a in avatares"
              :key="a.id"
              type="button"
              class="flex flex-col items-center gap-1.5 p-2 rounded-xl border-2 transition-colors cursor-pointer bg-white"
              :class="perfil.avatarPreset === a.id
                ? 'border-[#6A42C2] bg-violet-50'
                : 'border-transparent hover:border-[#E3E6E8]'"
              :aria-pressed="perfil.avatarPreset === a.id"
              @click="perfil.avatarPreset = a.id"
            >
              <span class="w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden bg-[#F4F6FC] block">
                <img :src="a.thumb" :alt="a.label" class="w-full h-full object-cover" />
              </span>
              <span class="text-[12px] font-semibold text-[#3C3F41]">{{ a.label }}</span>
            </button>

            <button
              type="button"
              class="flex flex-col items-center justify-center gap-1.5 p-2 w-[88px] sm:w-[104px] rounded-xl border-2 transition-colors cursor-pointer bg-white"
              :class="!perfil.avatarPreset
                ? 'border-[#6A42C2] bg-violet-50'
                : 'border-transparent hover:border-[#E3E6E8]'"
              :aria-pressed="!perfil.avatarPreset"
              @click="perfil.avatarPreset = ''"
            >
              <span class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-[#F4F6FC] flex items-center justify-center text-[#9199A1]">
                <i class="pi pi-ban text-[20px]" />
              </span>
              <span class="text-[12px] font-semibold text-[#6A737C]">Nenhum</span>
            </button>
          </div>

          <div class="mt-6 flex justify-end">
            <button
              :disabled="savingPersonagem"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-5 py-2.5 rounded-lg transition-colors cursor-pointer border-none"
              @click="salvarPersonagem"
            >
              <i class="pi pi-check" />
              {{ savingPersonagem ? 'Salvando...' : 'Salvar personagem' }}
            </button>
          </div>
        </div>

        <!-- Perfil de Formador -->
        <div v-if="isFormador" class="bg-white border border-[#E3E6E8] rounded-xl p-5 md:p-6">
          <h3 class="text-[16px] font-bold text-[#0C0D0E] mb-5 flex items-center gap-2">
            <i class="pi pi-id-card text-[#6A42C2]" />
            Perfil de Formador
          </h3>

          <div v-if="successFormador" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-3 text-sm mb-4">
            {{ successFormador }}
          </div>
          <div v-if="errorFormador" class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-4">
            {{ errorFormador }}
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Formação acadêmica</label>
              <input
                v-model="perfilFormador.formacao"
                type="text"
                placeholder="Ex: Mestrado em Ciências da Educação"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Instituição</label>
              <input
                v-model="perfilFormador.instituicao"
                type="text"
                placeholder="Ex: Universidade Federal do Maranhão"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div class="md:col-span-2">
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Apresentação / Bio</label>
              <textarea
                v-model="perfilFormador.bio"
                rows="3"
                placeholder="Descreva sua trajetória e experiência profissional..."
                class="w-full px-3.5 py-2.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors resize-none"
              />
            </div>
            <div class="md:col-span-2">
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Especialidades</label>
              <div class="min-h-[44px] flex flex-wrap gap-1.5 items-center px-3 py-2 border border-[#E3E6E8] rounded-lg bg-[#F8F9F9] focus-within:border-[#6A42C2] focus-within:bg-white transition-colors">
                <span
                  v-for="(tag, i) in especialidades" :key="tag"
                  class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-full bg-[#1B1B4B]/10 text-[#1B1B4B] border border-[#1B1B4B]/15"
                >
                  {{ tag }}
                  <button type="button" class="text-[#1B1B4B]/60 hover:text-[#1B1B4B] leading-none border-none bg-transparent cursor-pointer p-0" @click="removerTag(i)">×</button>
                </span>
                <input
                  v-model="tagInput"
                  type="text"
                  placeholder="Digite e pressione Enter..."
                  class="flex-1 min-w-[120px] text-[13px] bg-transparent outline-none border-none text-[#3C3F41] placeholder:text-[#BABFC4]"
                  @keydown="onTagKeydown"
                  @blur="adicionarTag"
                />
              </div>
              <p class="text-[11px] text-[#9199A1] mt-1.5">Pressione Enter ou vírgula para adicionar cada especialidade.</p>
            </div>
          </div>

          <div class="mt-6 flex justify-end">
            <button
              :disabled="savingFormador"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-5 py-2.5 rounded-lg transition-colors cursor-pointer border-none"
              @click="salvarPerfilFormador"
            >
              <i class="pi pi-check" />
              {{ savingFormador ? 'Salvando...' : 'Salvar Perfil de Formador' }}
            </button>
          </div>
        </div>

        <!-- Alterar senha -->
        <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 md:p-6">
          <h3 class="text-[16px] font-bold text-[#0C0D0E] mb-5 flex items-center gap-2">
            <i class="pi pi-lock text-[#6A42C2]" />
            Alterar Senha
          </h3>

          <div v-if="successPassword" class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-3 text-sm mb-4">
            {{ successPassword }}
          </div>
          <div v-if="errorPassword" class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-4">
            {{ errorPassword }}
          </div>

          <div class="grid grid-cols-1 gap-4">
            <div>
              <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Senha atual</label>
              <input
                v-model="senha.current"
                type="password"
                placeholder="••••••••"
                class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
              />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Nova senha</label>
                <input
                  v-model="senha.new"
                  type="password"
                  placeholder="Mínimo 8 caracteres"
                  class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
                />
                <!-- Indicador de força da senha -->
                <div v-if="senha.new" class="mt-2">
                  <div class="flex gap-1 h-1 mb-1.5">
                    <div class="flex-1 rounded-full" :class="forcaSenha >= 1 ? (senhaFraca ? 'bg-red-400' : senhaMedia ? 'bg-yellow-400' : 'bg-emerald-400') : 'bg-gray-200'" />
                    <div class="flex-1 rounded-full" :class="forcaSenha >= 2 ? (senhaFraca ? 'bg-red-400' : senhaMedia ? 'bg-yellow-400' : 'bg-emerald-400') : 'bg-gray-200'" />
                    <div class="flex-1 rounded-full" :class="forcaSenha >= 3 ? (senhaMedia ? 'bg-yellow-400' : 'bg-emerald-400') : 'bg-gray-200'" />
                    <div class="flex-1 rounded-full" :class="forcaSenha >= 4 ? 'bg-emerald-400' : 'bg-gray-200'" />
                    <div class="flex-1 rounded-full" :class="forcaSenha >= 5 ? 'bg-emerald-500' : 'bg-gray-200'" />
                  </div>
                  <p class="text-[11px] text-[#9199A1]">
                    <span v-if="senhaFraca" class="text-red-500">Senha fraca</span>
                    <span v-else-if="senhaMedia" class="text-yellow-600">Senha média</span>
                    <span v-else class="text-emerald-600">Senha forte</span>
                  </p>
                </div>
              </div>
              <div>
                <label class="block text-[13px] font-semibold text-[#6A737C] mb-2">Confirmar nova senha</label>
                <input
                  v-model="senha.confirm"
                  type="password"
                  placeholder="Repita a senha"
                  class="w-full h-11 px-3.5 border border-[#E3E6E8] rounded-lg text-[14px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
                />
                <p v-if="senha.confirm && senha.new !== senha.confirm" class="text-[11px] text-red-500 mt-1.5">
                  As senhas não coincidem
                </p>
                <p v-else-if="senha.confirm && senha.new === senha.confirm" class="text-[11px] text-emerald-600 mt-1.5">
                  <i class="pi pi-check text-[10px]" /> Senhas coincidem
                </p>
              </div>
            </div>
          </div>

          <div class="mt-6 flex justify-end">
            <button
              :disabled="savingPassword || !senha.current || !senha.new || !senha.confirm || senha.new !== senha.confirm"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 disabled:cursor-not-allowed text-white text-[13px] font-semibold px-5 py-2.5 rounded-lg transition-colors cursor-pointer border-none"
              @click="salvarSenha"
            >
              <i class="pi pi-lock" />
              {{ savingPassword ? 'Salvando...' : 'Alterar Senha' }}
            </button>
          </div>
        </div>

      </div>
    </main>
  </div>
</template>
