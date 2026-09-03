<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import InputText from 'primevue/inputtext'
import Password from 'primevue/password'
import Select from 'primevue/select'
import Button from 'primevue/button'
import Message from 'primevue/message'
import { api } from '@/services/api'
import { anosEscolares } from '@/data/anosEscolares'

type Papel = 'professor' | 'aluno'
interface Opcao { hash: string; nome: string }

const papel = ref<Papel>('professor')
const nome = ref('')
const email = ref('')
const matricula = ref('')
const senha = ref('')
const confirmaSenha = ref('')
const municipioHash = ref<string>('')
const escolaHash = ref<string>('')
const anoEscolar = ref<string>('')

const municipios = ref<Opcao[]>([])
const escolas = ref<Opcao[]>([])
const carregandoEscolas = ref(false)
const carregando = ref(false)
const erro = ref('')
const enviado = ref(false)

const senhasNaoBatem = computed(
  () => confirmaSenha.value.length > 0 && senha.value !== confirmaSenha.value,
)

onMounted(async () => {
  try {
    municipios.value = await api.get<Opcao[]>('/municipios')
  } catch {
    erro.value = 'Não foi possível carregar a lista de municípios.'
  }
})

watch(municipioHash, async (hash) => {
  escolaHash.value = ''
  escolas.value = []
  if (!hash) return
  carregandoEscolas.value = true
  try {
    escolas.value = await api.get<Opcao[]>(`/escolas-publicas?municipio=${hash}`)
  } catch {
    escolas.value = []
  } finally {
    carregandoEscolas.value = false
  }
})

async function cadastrar() {
  erro.value = ''
  if (!nome.value || !email.value || !senha.value || !confirmaSenha.value) {
    erro.value = 'Preencha todos os campos obrigatórios.'
    return
  }
  if (!municipioHash.value || !escolaHash.value) {
    erro.value = 'Selecione seu município e sua escola.'
    return
  }
  if (papel.value === 'aluno' && !anoEscolar.value) {
    erro.value = 'Selecione seu ano escolar.'
    return
  }
  if (senhasNaoBatem.value) {
    erro.value = 'As senhas não coincidem.'
    return
  }
  if (senha.value.length < 8) {
    erro.value = 'A senha deve ter no mínimo 8 caracteres.'
    return
  }

  carregando.value = true
  try {
    await api.post('/register', {
      name: nome.value,
      email: email.value,
      password: senha.value,
      role: papel.value,
      municipio: municipioHash.value,
      escola: escolaHash.value,
      ano_escolar: papel.value === 'aluno' ? anoEscolar.value : null,
      matricula: matricula.value.trim() || null,
    })
    enviado.value = true
  } catch (err: unknown) {
    erro.value = (err instanceof Error && err.message) || 'Não foi possível realizar o cadastro. Tente novamente.'
  } finally {
    carregando.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] flex flex-col">
    <header class="bg-[#1B1B4B] px-6 h-[60px] flex items-center">
      <RouterLink to="/" class="flex items-center gap-2 text-white font-semibold text-lg no-underline" aria-label="Voltar à página inicial">
        <img src="/images/logo-orbi-white.png" alt="Orbi Maker" class="h-8" />
      </RouterLink>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
      <div class="w-full max-w-[460px]">

        <!-- Sucesso -->
        <div v-if="enviado" class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-12 text-center">
          <div class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-5">
            <svg class="w-7 h-7 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h2 class="font-bold text-xl text-[#0C0D0E] mb-2">Cadastro concluído!</h2>
          <p class="text-sm text-[#6A737C] mb-7 leading-relaxed">
            Sua conta foi criada. Você já pode entrar e começar a explorar Orbis.
          </p>
          <RouterLink to="/login" class="text-sm font-medium text-[#6A42C2] hover:underline">Ir para o login</RouterLink>
        </div>

        <!-- Formulário -->
        <div v-else class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10">
          <div class="mb-6 text-center">
            <h1 class="font-bold text-2xl text-[#0C0D0E] mb-2">Criar conta</h1>
            <p class="text-sm text-[#6A737C]">Vincule-se ao seu município e à sua escola.</p>
          </div>

          <!-- Papel -->
          <div class="grid grid-cols-2 gap-2 mb-6">
            <button
              type="button"
              class="py-2.5 rounded-lg border-2 text-[13px] font-semibold transition-colors"
              :class="papel === 'professor' ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] text-[#6A737C] hover:border-[#BABFC4]'"
              @click="papel = 'professor'"
            >Sou professor(a)</button>
            <button
              type="button"
              class="py-2.5 rounded-lg border-2 text-[13px] font-semibold transition-colors"
              :class="papel === 'aluno' ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] text-[#6A737C] hover:border-[#BABFC4]'"
              @click="papel = 'aluno'"
            >Sou aluno(a)</button>
          </div>

          <Message v-if="erro" severity="error" :closable="false" class="mb-5 w-full">{{ erro }}</Message>

          <form @submit.prevent="cadastrar" novalidate class="flex flex-col gap-4">
            <div class="flex flex-col gap-1.5">
              <label for="nome" class="text-sm font-medium text-[#3C3F41]">Nome completo <span class="text-red-500">*</span></label>
              <InputText id="nome" v-model="nome" type="text" placeholder="Seu nome completo" autocomplete="name" class="w-full" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="email" class="text-sm font-medium text-[#3C3F41]">E-mail <span class="text-red-500">*</span></label>
              <InputText id="email" v-model="email" type="email" placeholder="seu@email.com" autocomplete="email" class="w-full" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">Município <span class="text-red-500">*</span></label>
              <Select
                v-model="municipioHash"
                :options="municipios"
                optionLabel="nome"
                optionValue="hash"
                placeholder="Selecione o município"
                filter filterPlaceholder="Buscar município..."
                class="w-full"
              >
                <template #option="{ option }">{{ option.nome }} — {{ option.uf }}</template>
              </Select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">Escola <span class="text-red-500">*</span></label>
              <Select
                v-model="escolaHash"
                :options="escolas"
                optionLabel="nome"
                optionValue="hash"
                :placeholder="municipioHash ? 'Selecione a escola' : 'Escolha o município primeiro'"
                :disabled="!municipioHash"
                :loading="carregandoEscolas"
                filter filterPlaceholder="Buscar escola..."
                overlayClass="escola-select-overlay"
                class="w-full"
              />
            </div>

            <div v-if="papel === 'aluno'" class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">Ano escolar <span class="text-red-500">*</span></label>
              <Select
                v-model="anoEscolar"
                :options="anosEscolares"
                optionLabel="label"
                optionValue="code"
                placeholder="Selecione o ano"
                class="w-full"
              />
            </div>

            <div v-if="papel === 'professor'" class="flex flex-col gap-1.5">
              <label for="matricula" class="text-sm font-medium text-[#3C3F41]">Matrícula <span class="text-[#9199A1] font-normal">(opcional)</span></label>
              <InputText id="matricula" v-model="matricula" type="text" placeholder="Ex.: 123456" class="w-full" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="senha" class="text-sm font-medium text-[#3C3F41]">Senha <span class="text-red-500">*</span></label>
              <Password id="senha" v-model="senha" placeholder="Mínimo 8 caracteres" toggle-mask :feedback="true" autocomplete="new-password" input-class="w-full" class="w-full" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="confirma-senha" class="text-sm font-medium text-[#3C3F41]">Confirmar senha <span class="text-red-500">*</span></label>
              <Password id="confirma-senha" v-model="confirmaSenha" placeholder="Repita a senha" :feedback="false" toggle-mask autocomplete="new-password" input-class="w-full" class="w-full" :invalid="senhasNaoBatem" />
              <p v-if="senhasNaoBatem" class="text-xs text-red-500">As senhas não coincidem.</p>
            </div>

            <Button
              type="submit"
              label="Criar conta"
              :loading="carregando"
              class="w-full mt-1"
              :style="{ background: '#6A42C2', borderColor: '#6A42C2' }"
            />
          </form>

          <p class="text-center text-sm text-[#6A737C] mt-6">
            Já tem conta?
            <RouterLink to="/login" class="text-[#6A42C2] font-medium hover:underline">Entrar</RouterLink>
          </p>
        </div>
      </div>
    </main>

    <footer class="text-center text-xs text-[#9199A1] py-5 border-t border-[#E3E6E8]">
      © 2025 Orbi Maker · OrbiHub Sistemas
    </footer>
  </div>
</template>
