<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import { api } from '@/services/api'

const route = useRoute()
const router = useRouter()
const toast = useToast()

const token = ref('')
const email = ref('')
const senha = ref('')
const confirmacaoSenha = ref('')
const carregando = ref(false)
const validado = ref(false)
const erros = ref<Record<string, string>>({})

onMounted(() => {
  token.value = (route.query.token as string) || ''
  validarToken()
})

async function validarToken() {
  if (!token.value) {
    toast.add({
      severity: 'error',
      summary: 'Erro',
      detail: 'Token inválido.',
      life: 3000,
    })
    setTimeout(() => router.push('/login'), 2000)
    return
  }

  carregando.value = true
  try {
    const res = await api.post<{ valid: boolean; email: string }>('/auth/validar-token', { token: token.value })
    if (res.valid) {
      validado.value = true
      email.value = res.email
    }
  } catch {
    toast.add({
      severity: 'error',
      summary: 'Token inválido ou expirado',
      detail: 'Solicite uma nova recuperação de senha.',
      life: 5000,
    })
    setTimeout(() => router.push('/login'), 3000)
  } finally {
    carregando.value = false
  }
}

function validar(): boolean {
  erros.value = {}

  if (!senha.value) {
    erros.value.senha = 'Senha é obrigatória.'
  } else if (senha.value.length < 8) {
    erros.value.senha = 'A senha deve ter pelo menos 8 caracteres.'
  }

  if (senha.value !== confirmacaoSenha.value) {
    erros.value.confirmacao = 'As senhas não conferem.'
  }

  return Object.keys(erros.value).length === 0
}

async function redefinirSenha() {
  if (!validar()) return

  carregando.value = true
  try {
    await api.put('/auth/redefinir-senha', {
      token: token.value,
      password: senha.value,
    })

    toast.add({
      severity: 'success',
      summary: 'Senha redefinida',
      detail: 'Sua senha foi alterada com sucesso. Faça login para continuar.',
      life: 4000,
    })

    setTimeout(() => router.push('/login'), 2000)
  } catch (err: any) {
    toast.add({
      severity: 'error',
      summary: 'Erro',
      detail: err.response?.data?.error || 'Não foi possível redefinir a senha.',
      life: 4000,
    })
  } finally {
    carregando.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] flex flex-col">

    <header class="bg-[#1B1B4B] px-6 h-[60px] flex items-center">
      <RouterLink to="/" class="flex items-center gap-2 text-white font-semibold text-lg no-underline">
        <img src="/images/logo-orbi-white.png" alt="Orbi Maker" class="h-8" />
      </RouterLink>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
      <div class="w-full max-w-[400px]">
        <div class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10">

          <!-- Cabeçalho -->
          <div class="mb-8 text-center">
            <h1 class="font-bold text-2xl text-[#0C0D0E] mb-2">Redefinir Senha</h1>
            <p class="text-sm text-[#6A737C]">Digite sua nova senha abaixo</p>
          </div>

          <!-- Loading -->
          <div v-if="carregando && !validado" class="py-10 text-center">
            <i class="pi pi-spin pi-spinner text-3xl text-[#1B1B4B]" />
            <p class="mt-3 text-sm text-[#6A737C]">Validando token...</p>
          </div>

          <!-- Token inválido -->
          <div v-else-if="!validado && !carregando" class="py-10 text-center">
            <i class="pi pi-exclamation-triangle text-4xl text-red-500 mb-3" />
            <p class="text-[#0C0D0E] font-medium">Token inválido ou expirado</p>
            <p class="text-[#6A737C] text-sm mt-1">Redirecionando...</p>
          </div>

          <!-- Formulário -->
          <form v-else @submit.prevent="redefinirSenha" class="flex flex-col gap-5">
            <div>
              <label class="field-label">E-mail</label>
              <InputText :model-value="email" disabled class="w-full" />
              <small class="field-hint">E-mail associado à conta</small>
            </div>

            <div>
              <label class="field-label">Nova senha <span class="text-red-500">*</span></label>
              <InputText
                v-model="senha"
                type="password"
                placeholder="Digite sua nova senha"
                :class="{ 'p-invalid': erros.senha }"
                class="w-full"
                :disabled="carregando"
              />
              <small v-if="erros.senha" class="text-red-500 text-xs mt-1 block">{{ erros.senha }}</small>
              <small v-else class="field-hint">Mínimo de 8 caracteres</small>
            </div>

            <div>
              <label class="field-label">Confirmar senha <span class="text-red-500">*</span></label>
              <InputText
                v-model="confirmacaoSenha"
                type="password"
                placeholder="Confirme sua nova senha"
                :class="{ 'p-invalid': erros.confirmacao }"
                class="w-full"
                :disabled="carregando"
              />
              <small v-if="erros.confirmacao" class="text-red-500 text-xs mt-1 block">{{ erros.confirmacao }}</small>
            </div>

            <Button
              label="Redefinir Senha"
              icon="pi pi-check"
              type="submit"
              :loading="carregando"
              :disabled="carregando"
              class="w-full mt-2"
            />
          </form>

          <div class="mt-6 pt-5 border-t border-[#E3E6E8] text-center">
            <RouterLink to="/login" class="inline-flex items-center gap-2 text-sm text-[#6A737C] hover:text-[#1B1B4B] transition-colors no-underline">
              <i class="pi pi-arrow-left text-xs" />
              Voltar para o login
            </RouterLink>
          </div>

        </div>
      </div>
    </main>

  </div>
</template>

<style scoped>
.field-label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 6px;
}

.field-hint {
  display: block;
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 4px;
}
</style>
