<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import InputText from 'primevue/inputtext'
import InputOtp from 'primevue/inputotp'
import Password from 'primevue/password'
import Button from 'primevue/button'
import Message from 'primevue/message'
import { api } from '@/services/api'

const router = useRouter()

// Etapas: 'email' → 'codigo' → 'nova-senha' → 'sucesso'
type Etapa = 'email' | 'codigo' | 'nova-senha' | 'sucesso'
const etapa = ref<Etapa>('email')

const email = ref('')
const emailEnviado = ref('')   // guarda o e-mail para exibir mascarado
const codigo = ref('')
const novaSenha = ref('')
const confirmarSenha = ref('')

const carregando = ref(false)
const erro = ref('')
const tempoReenvio = ref(0)    // countdown para reenvio

// E-mail mascarado: ana***@semed.gov.br
const emailMascarado = computed(() => {
  const [local, dominio] = emailEnviado.value.split('@')
  if (!local || !dominio) return emailEnviado.value
  const visivel = local.slice(0, 3)
  return `${visivel}${'*'.repeat(Math.max(3, local.length - 3))}@${dominio}`
})

function iniciarContador() {
  tempoReenvio.value = 60
  const t = setInterval(() => {
    tempoReenvio.value--
    if (tempoReenvio.value <= 0) clearInterval(t)
  }, 1000)
}

// Etapa 1: solicitar envio do código
async function solicitarCodigo() {
  erro.value = ''
  if (!email.value.trim()) { erro.value = 'Informe seu e-mail.'; return }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
    erro.value = 'E-mail inválido.'
    return
  }
  carregando.value = true
  try {
    await api.post('/auth/recuperar-senha', { email: email.value.trim() })
    emailEnviado.value = email.value.trim()
    etapa.value = 'codigo'
    iniciarContador()
  } catch (e: unknown) {
    erro.value = e instanceof Error ? e.message : 'Erro ao enviar código. Tente novamente.'
  } finally {
    carregando.value = false
  }
}

// Etapa 2: reenviar código
async function reenviarCodigo() {
  if (tempoReenvio.value > 0) return
  carregando.value = true
  try {
    await api.post('/auth/recuperar-senha', { email: emailEnviado.value })
    iniciarContador()
  } catch {
    // Falha silenciosa — a mensagem do backend é genérica por segurança
  } finally {
    carregando.value = false
  }
}

// Etapa 2: validar código OTP
async function validarCodigo() {
  erro.value = ''
  if (codigo.value.length < 6) { erro.value = 'Digite o código de 6 dígitos.'; return }
  carregando.value = true
  try {
    await api.post('/auth/validar-token', { token: codigo.value })
    etapa.value = 'nova-senha'
  } catch (e: unknown) {
    erro.value = e instanceof Error ? e.message : 'Código inválido ou expirado.'
    codigo.value = ''
  } finally {
    carregando.value = false
  }
}

// Etapa 3: redefinir senha
async function redefinirSenha() {
  erro.value = ''
  if (!novaSenha.value) { erro.value = 'Digite a nova senha.'; return }
  if (novaSenha.value.length < 8) { erro.value = 'A senha deve ter ao menos 8 caracteres.'; return }
  if (novaSenha.value !== confirmarSenha.value) { erro.value = 'As senhas não coincidem.'; return }
  carregando.value = true
  try {
    await api.put('/auth/redefinir-senha', { token: codigo.value, password: novaSenha.value })
    etapa.value = 'sucesso'
  } catch (e: unknown) {
    erro.value = e instanceof Error ? e.message : 'Erro ao redefinir senha. Tente novamente.'
  } finally {
    carregando.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] flex flex-col">

    <!-- Header com logo -->
    <header class="bg-[#14532D] px-6 h-[60px] flex items-center">
      <RouterLink
        to="/"
        class="flex items-center gap-2 text-white font-semibold text-lg no-underline"
        aria-label="Voltar à página inicial"
      >
        <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
      </RouterLink>
    </header>

    <!-- Conteúdo central -->
    <main class="flex-1 flex items-center justify-center px-4 py-12">
      <div class="w-full max-w-[420px]">

        <!-- ── Etapa 1: Informe o e-mail ── -->
        <div v-if="etapa === 'email'" class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10 flex flex-col gap-6">
          <div class="text-center flex flex-col gap-2">
            <div class="w-12 h-12 rounded-full bg-orange-50 flex items-center justify-center mx-auto">
              <i class="pi pi-lock text-[#F48024] text-xl" />
            </div>
            <h1 class="font-bold text-[22px] text-[#0C0D0E] m-0">Recuperar senha</h1>
            <p class="text-[14px] text-[#6A737C] m-0">
              Informe o e-mail da sua conta. Enviaremos um código de verificação.
            </p>
          </div>

          <Message v-if="erro" severity="error" :closable="false" class="w-full">{{ erro }}</Message>

          <form class="flex flex-col gap-4" @submit.prevent="solicitarCodigo">
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">E-mail</label>
              <InputText
                v-model="email"
                type="email"
                placeholder="seu@email.com"
                autocomplete="email"
                :invalid="!!erro"
                class="w-full"
              />
            </div>
            <Button
              type="submit"
              label="Enviar código"
              icon="pi pi-send"
              :loading="carregando"
              class="w-full"
            />
          </form>

          <div class="text-center">
            <RouterLink to="/login" class="text-[13px] text-[#6A737C] hover:text-[#0C0D0E] inline-flex items-center gap-1 no-underline transition-colors">
              <i class="pi pi-arrow-left text-[11px]" />
              Voltar para o login
            </RouterLink>
          </div>
        </div>

        <!-- ── Etapa 2: Digite o código ── -->
        <div v-else-if="etapa === 'codigo'" class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10 flex flex-col gap-6">
          <div class="text-center flex flex-col gap-2">
            <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center mx-auto">
              <i class="pi pi-key text-blue-600 text-xl" />
            </div>
            <h1 class="font-bold text-[22px] text-[#0C0D0E] m-0">Verifique seu e-mail</h1>
            <p class="text-[14px] text-[#6A737C] m-0">
              Enviamos um código de 6 dígitos para
            </p>
            <span class="inline-block bg-gray-100 text-[#334155] text-[13px] font-medium rounded-full px-4 py-1.5">
              {{ emailMascarado }}
            </span>
          </div>

          <Message v-if="erro" severity="error" :closable="false" class="w-full">{{ erro }}</Message>

          <form class="flex flex-col items-center gap-5" @submit.prevent="validarCodigo">
            <InputOtp
              v-model="codigo"
              :length="6"
              class="gap-2 justify-center"
            />
            <Button
              type="submit"
              label="Verificar código"
              icon="pi pi-check"
              :loading="carregando"
              :disabled="codigo.length < 6"
              class="w-full"
            />
          </form>

          <div class="text-center flex flex-col gap-2">
            <p class="text-[13px] text-[#6A737C] m-0">Não recebeu?</p>
            <button
              class="text-[13px] font-semibold bg-transparent border-none cursor-pointer p-0 transition-colors"
              :class="tempoReenvio > 0 ? 'text-gray-400 cursor-not-allowed' : 'text-[#F48024] hover:text-[#DA6B0F]'"
              :disabled="tempoReenvio > 0 || carregando"
              @click="reenviarCodigo"
            >
              {{ tempoReenvio > 0 ? `Reenviar em ${tempoReenvio}s` : 'Reenviar código' }}
            </button>
            <button
              class="text-[13px] text-[#6A737C] hover:text-[#0C0D0E] bg-transparent border-none cursor-pointer p-0 inline-flex items-center justify-center gap-1 transition-colors"
              @click="etapa = 'email'; codigo = ''; erro = ''"
            >
              <i class="pi pi-arrow-left text-[11px]" />
              Usar outro e-mail
            </button>
          </div>
        </div>

        <!-- ── Etapa 3: Nova senha ── -->
        <div v-else-if="etapa === 'nova-senha'" class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10 flex flex-col gap-6">
          <div class="text-center flex flex-col gap-2">
            <div class="w-12 h-12 rounded-full bg-emerald-50 flex items-center justify-center mx-auto">
              <i class="pi pi-key text-emerald-600 text-xl" />
            </div>
            <h1 class="font-bold text-[22px] text-[#0C0D0E] m-0">Nova senha</h1>
            <p class="text-[14px] text-[#6A737C] m-0">
              Escolha uma senha segura com ao menos 8 caracteres.
            </p>
          </div>

          <Message v-if="erro" severity="error" :closable="false" class="w-full">{{ erro }}</Message>

          <form class="flex flex-col gap-4" @submit.prevent="redefinirSenha">
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">Nova senha</label>
              <Password
                v-model="novaSenha"
                placeholder="Mínimo 8 caracteres"
                toggle-mask
                :feedback="true"
                input-class="w-full"
                class="w-full"
                :invalid="!!erro && !novaSenha"
                promptLabel="Digite uma senha"
                weakLabel="Fraca"
                mediumLabel="Média"
                strongLabel="Forte"
              />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-[#3C3F41]">Confirmar senha</label>
              <Password
                v-model="confirmarSenha"
                placeholder="Repita a senha"
                toggle-mask
                :feedback="false"
                input-class="w-full"
                class="w-full"
                :invalid="!!erro && novaSenha !== confirmarSenha"
              />
            </div>
            <Button
              type="submit"
              label="Redefinir senha"
              icon="pi pi-check"
              :loading="carregando"
              class="w-full mt-1"
            />
          </form>
        </div>

        <!-- ── Etapa 4: Sucesso ── -->
        <div v-else-if="etapa === 'sucesso'" class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-12 flex flex-col items-center gap-5 text-center">
          <div class="w-16 h-16 rounded-full bg-emerald-50 flex items-center justify-center">
            <i class="pi pi-check-circle text-emerald-500 text-3xl" />
          </div>
          <div class="flex flex-col gap-2">
            <h1 class="font-bold text-[22px] text-[#0C0D0E] m-0">Senha redefinida!</h1>
            <p class="text-[14px] text-[#6A737C] m-0">
              Sua senha foi alterada com sucesso. Acesse o sistema com suas novas credenciais.
            </p>
          </div>
          <Button
            label="Ir para o login"
            icon="pi pi-sign-in"
            class="w-full"
            @click="router.push('/login')"
          />
        </div>

        <!-- Indicador de etapas -->
        <div v-if="etapa !== 'sucesso'" class="flex items-center justify-center gap-2 mt-6">
          <span
            v-for="(e, i) in (['email', 'codigo', 'nova-senha'] as const)"
            :key="e"
            class="h-1.5 rounded-full transition-all duration-300"
            :class="[
              etapa === e ? 'w-6 bg-[#F48024]' :
              (['email', 'codigo', 'nova-senha'].indexOf(etapa) > i) ? 'w-4 bg-[#F48024] opacity-40' :
              'w-4 bg-gray-200'
            ]"
          />
        </div>

      </div>
    </main>

    <footer class="text-center text-xs text-[#9199A1] py-5 border-t border-[#E3E6E8]">
      © {{ new Date().getFullYear() }} Secretaria Municipal de Educação de Grajaú (MA)
    </footer>
  </div>
</template>
