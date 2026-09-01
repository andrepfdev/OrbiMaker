<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink, useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import { useEventosStore } from '@/stores/eventos'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const confirm = useConfirm()
const store = useEventosStore()
const auth = useAuthStore()

const eventoId = computed(() => route.params.hash as string)
const carregando = ref(true)
const inscrevendo = ref(false)
const cancelando = ref(false)
const menuAberto = ref(false)

onMounted(async () => {
  try {
    await store.carregarEvento(eventoId.value)
  } catch {
    router.replace('/eventos')
  } finally {
    carregando.value = false
  }
})

const evento = computed(() => store.eventoAtual)
const estaInscrito = computed(() => evento.value?.inscrito ?? false)
const vagasEsgotadas = computed(() => {
  if (!evento.value?.vagas) return false
  return (evento.value.inscritos ?? 0) >= evento.value.vagas
})
const eventoPassado = computed(() => {
  if (!evento.value?.data_fim) return false
  return new Date(evento.value.data_fim) < new Date()
})

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  const str = new Date(dt).toLocaleDateString('pt-BR', {
    weekday: 'long', day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit',
  })
  return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase()
}

async function inscrever() {
  if (!auth.isAuthenticated) {
    router.push(`/login?redirect=/eventos/${eventoId.value}`)
    return
  }
  inscrevendo.value = true
  try {
    await store.inscrever(eventoId.value)
    toast.add({ severity: 'success', summary: 'Inscrição confirmada!', detail: 'Você está inscrito neste evento.', life: 4000 })
  } catch (err: any) {
    toast.add({ severity: 'error', summary: 'Erro', detail: err?.message ?? 'Não foi possível realizar a inscrição.', life: 4000 })
  } finally {
    inscrevendo.value = false
  }
}

async function executarCancelamento() {
  cancelando.value = true
  try {
    await store.cancelarInscricao(eventoId.value)
    toast.add({ severity: 'warn', summary: 'Inscrição cancelada', detail: 'Sua inscrição foi cancelada.', life: 4000 })
  } catch (err: any) {
    toast.add({ severity: 'error', summary: 'Erro', detail: err?.message ?? 'Não foi possível cancelar a inscrição.', life: 4000 })
  } finally {
    cancelando.value = false
  }
}

function cancelarInscricao() {
  if (eventoPassado.value) {
    confirm.require({
      message: 'Este evento já foi encerrado. Ao cancelar sua inscrição, não será possível se inscrever novamente. Deseja continuar?',
      header: 'Cancelar inscrição',
      icon: 'pi pi-exclamation-triangle',
      acceptLabel: 'Sim, cancelar',
      rejectLabel: 'Manter inscrição',
      accept: () => executarCancelamento(),
    })
    return
  }
  executarCancelamento()
}

const modalidadeConfig: Record<string, { label: string; color: string; bg: string }> = {
  presencial: { label: 'Presencial', color: '#065F46', bg: '#D1FAE5' },
  online:     { label: 'Online',     color: '#1D4ED8', bg: '#EFF6FF' },
  hibrido:    { label: 'Híbrido',    color: '#92400E', bg: '#FEF3C7' },
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">
    <Toast position="top-right" />
    <ConfirmDialog />

    <!-- HEADER -->
    <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
      <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
        <RouterLink to="/" class="flex items-center gap-2 text-white font-semibold text-lg no-underline" aria-label="Portal da Educação de Grajaú – página inicial">
          <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
        </RouterLink>

        <nav class="hidden md:flex gap-0.5" role="navigation" aria-label="Menu principal">
          <RouterLink to="/trilhas" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Trilhas</RouterLink>
          <RouterLink to="/eventos" class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Eventos</RouterLink>
          <RouterLink to="/noticias" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Notícias</RouterLink>
          <RouterLink to="/formadores" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
        </nav>

        <div class="hidden md:block">
          <UserMenu v-if="auth.isAuthenticated" />
          <RouterLink v-else to="/login" class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
            Entrar
          </RouterLink>
        </div>

        <button class="md:hidden flex border border-white/20 rounded px-2.5 py-1.5 text-white/80 text-sm" :aria-expanded="menuAberto" aria-label="Abrir menu" @click="menuAberto = !menuAberto">☰</button>
      </div>

      <div v-if="menuAberto" class="md:hidden bg-[#1A1B1E] border-t border-white/8 px-6 py-4 flex flex-col gap-1">
        <RouterLink to="/trilhas" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Trilhas</RouterLink>
        <RouterLink to="/eventos" class="text-white text-sm py-2.5 border-b border-white/8 font-medium" @click="menuAberto = false">Eventos</RouterLink>
        <RouterLink to="/noticias" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Notícias</RouterLink>
        <RouterLink to="/formadores" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Formadores</RouterLink>
        <RouterLink v-if="auth.isAuthenticated" to="/ava" class="mt-3 bg-[#02643A] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#024d2d] transition-colors" @click="menuAberto = false">
          Ir para o AVA
        </RouterLink>
        <RouterLink v-else to="/login" class="mt-3 bg-[#F48024] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#DA6B0F] transition-colors" @click="menuAberto = false">
          Entrar
        </RouterLink>
      </div>
    </header>

    <!-- Loading -->
    <div v-if="carregando" class="flex justify-center py-24 flex-1">
      <i class="pi pi-spin pi-spinner text-3xl text-[#E3E6E8]" />
    </div>

    <template v-else-if="evento">

      <!-- Hero (capa como background quando disponível) -->
      <div
        class="bg-gradient-to-br from-[#7C2D12] to-[#C2410C] relative overflow-hidden"
        :style="evento.capa_url_publica
          ? `background-image: url('${evento.capa_url_publica}'); background-size: cover; background-position: center;`
          : ''"
      >
        <div v-if="evento.capa_url_publica" class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/65 to-black/30" />
        <div v-if="evento.capa_url_publica" class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent" />
        <div class="max-w-[960px] mx-auto px-7 py-10 relative z-10">

          <!-- Voltar -->
          <RouterLink
            to="/eventos"
            class="inline-flex items-center gap-1.5 text-white/60 hover:text-white text-[13px] font-medium mb-5 no-underline transition-colors"
          >
            <i class="pi pi-arrow-left" /> Voltar para eventos
          </RouterLink>

          <!-- Badges -->
          <div class="flex items-center gap-2 flex-wrap mb-4">
            <span
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold bg-white/15 text-white"
            >
              {{ modalidadeConfig[evento.modalidade]?.label ?? evento.modalidade }}
            </span>
            <span v-if="evento.carga_horaria" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold bg-white/15 text-white/80">
              <i class="pi pi-clock" /> {{ evento.carga_horaria }}h de formação
            </span>
            <span v-if="evento.certificado" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold bg-amber-400/20 text-amber-200">
              <i class="pi pi-star" /> Certificado
            </span>
          </div>

          <h1 class="text-[28px] md:text-[34px] font-extrabold text-white leading-tight m-0">{{ evento.titulo }}</h1>

          <!-- Status vagas -->
          <div class="flex items-center gap-3 mt-4 flex-wrap">
            <span v-if="vagasEsgotadas" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-500/20 text-red-200 text-[13px] font-semibold">
              <i class="pi pi-times-circle" /> Vagas esgotadas
            </span>
            <span v-else-if="evento.vagas" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/80 text-[13px] font-semibold">
              <i class="pi pi-users" /> {{ evento.inscritos ?? 0 }} / {{ evento.vagas }} inscritos
            </span>
            <span v-else class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/80 text-[13px] font-semibold">
              <i class="pi pi-users" /> {{ evento.inscritos ?? 0 }} inscritos · vagas ilimitadas
            </span>
            <span v-if="eventoPassado" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/60 text-[13px]">
              <i class="pi pi-history" /> Evento encerrado
            </span>
          </div>
        </div>
      </div>

      <!-- Conteúdo principal -->
      <div class="max-w-[960px] mx-auto px-7 py-8 grid gap-6 flex-1" style="grid-template-columns: minmax(0, 1fr) 300px;">

        <!-- Coluna esquerda -->
        <div class="flex flex-col gap-6">

          <!-- Descrição -->
          <div v-if="evento.descricao" class="bg-white rounded-2xl border border-[#E3E6E8] p-6">
            <h2 class="text-[15px] font-bold text-[#3C3F41] mb-3 flex items-center gap-2">
              <i class="pi pi-align-left text-[#9199A1]" /> Sobre o evento
            </h2>
            <p class="text-[14px] text-[#6A737C] leading-relaxed whitespace-pre-line m-0">{{ evento.descricao }}</p>
          </div>

          <!-- Detalhes -->
          <div class="bg-white rounded-2xl border border-[#E3E6E8] p-6">
            <h2 class="text-[15px] font-bold text-[#3C3F41] mb-4 flex items-center gap-2">
              <i class="pi pi-info-circle text-[#9199A1]" /> Detalhes
            </h2>
            <ul class="list-none m-0 p-0 flex flex-col gap-4">
              <li v-if="evento.data_inicio" class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#F3F4F6] flex items-center justify-center text-[#C2410C] text-[14px] shrink-0">
                  <i class="pi pi-calendar" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-[#9199A1] uppercase tracking-wide m-0 mb-0.5">Início</p>
                  <p class="text-[14px] text-[#3C3F41] m-0">{{ formatarData(evento.data_inicio) }}</p>
                </div>
              </li>
              <li v-if="evento.data_fim" class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#F3F4F6] flex items-center justify-center text-[#C2410C] text-[14px] shrink-0">
                  <i class="pi pi-calendar-times" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-[#9199A1] uppercase tracking-wide m-0 mb-0.5">Término</p>
                  <p class="text-[14px] text-[#3C3F41] m-0">{{ formatarData(evento.data_fim) }}</p>
                </div>
              </li>
              <li v-if="evento.local" class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#F3F4F6] flex items-center justify-center text-[#C2410C] text-[14px] shrink-0">
                  <i class="pi pi-map-marker" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-[#9199A1] uppercase tracking-wide m-0 mb-0.5">Local / Link</p>
                  <a
                    v-if="evento.local?.startsWith('http')"
                    :href="evento.local"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-[14px] text-[#C2410C] hover:underline break-all m-0 flex items-center gap-1"
                  >
                    {{ evento.local }}
                    <i class="pi pi-external-link text-[11px] shrink-0" />
                  </a>
                  <p v-else class="text-[14px] text-[#3C3F41] m-0 break-all">{{ evento.local }}</p>
                </div>
              </li>
              <li v-if="evento.carga_horaria" class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#F3F4F6] flex items-center justify-center text-[#C2410C] text-[14px] shrink-0">
                  <i class="pi pi-clock" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-[#9199A1] uppercase tracking-wide m-0 mb-0.5">Carga horária</p>
                  <p class="text-[14px] text-[#3C3F41] m-0">{{ evento.carga_horaria }} hora{{ evento.carga_horaria !== 1 ? 's' : '' }}</p>
                </div>
              </li>
              <li class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#F3F4F6] flex items-center justify-center text-[#C2410C] text-[14px] shrink-0">
                  <i class="pi pi-star" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-[#9199A1] uppercase tracking-wide m-0 mb-0.5">Certificado</p>
                  <p class="text-[14px] text-[#3C3F41] m-0">{{ evento.certificado ? 'Sim — emitido ao término' : 'Não' }}</p>
                </div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Coluna direita: card de inscrição -->
        <div class="flex flex-col gap-4">
          <div class="bg-white rounded-2xl border border-[#E3E6E8] p-6 sticky top-[80px] flex flex-col gap-4">

            <!-- Já inscrito -->
            <template v-if="estaInscrito">
              <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                <div class="w-9 h-9 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700">
                  <i class="pi pi-check text-[16px]" />
                </div>
                <div>
                  <p class="text-[13px] font-bold text-emerald-800 m-0">Você está inscrito!</p>
                  <p class="text-[12px] text-emerald-600 m-0">Sua vaga está confirmada.</p>
                </div>
              </div>
              <div v-if="eventoPassado" class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-100">
                <i class="pi pi-exclamation-triangle text-amber-500 mt-0.5 shrink-0" />
                <p class="text-[12px] text-amber-700 m-0 leading-relaxed">
                  Este evento já foi encerrado. Ao cancelar, não será possível se inscrever novamente.
                </p>
              </div>
              <Button label="Cancelar inscrição" severity="secondary" outlined class="w-full" :loading="cancelando" @click="cancelarInscricao" />
            </template>

            <!-- Vagas esgotadas -->
            <template v-else-if="vagasEsgotadas">
              <div class="flex items-center gap-3 p-3 rounded-xl bg-red-50 border border-red-100">
                <div class="w-9 h-9 rounded-full bg-red-100 flex items-center justify-center text-red-600">
                  <i class="pi pi-times text-[16px]" />
                </div>
                <div>
                  <p class="text-[13px] font-bold text-red-700 m-0">Vagas esgotadas</p>
                  <p class="text-[12px] text-red-500 m-0">Não há mais vagas disponíveis.</p>
                </div>
              </div>
            </template>

            <!-- Evento encerrado -->
            <template v-else-if="eventoPassado">
              <div class="flex items-center gap-3 p-3 rounded-xl bg-[#F3F4F6] border border-[#E3E6E8]">
                <div class="w-9 h-9 rounded-full bg-[#E3E6E8] flex items-center justify-center text-[#9199A1]">
                  <i class="pi pi-history text-[16px]" />
                </div>
                <div>
                  <p class="text-[13px] font-bold text-[#3C3F41] m-0">Evento encerrado</p>
                  <p class="text-[12px] text-[#9199A1] m-0">As inscrições foram encerradas.</p>
                </div>
              </div>
            </template>

            <!-- Disponível para inscrição -->
            <template v-else>
              <div>
                <p class="text-[15px] font-bold text-[#0C0D0E] m-0">Inscreva-se</p>
                <p class="text-[13px] text-[#9199A1] mt-1 m-0">Garanta sua vaga neste evento de formação.</p>
              </div>

              <div v-if="evento.vagas" class="flex items-center justify-between text-[13px]">
                <span class="text-[#9199A1]">Vagas disponíveis</span>
                <span class="font-bold text-[#0C0D0E]">{{ Math.max(0, evento.vagas - (evento.inscritos ?? 0)) }}</span>
              </div>

              <!-- Autenticado: inscrever direto -->
              <Button
                v-if="auth.isAuthenticated"
                label="Inscrever-se"
                icon="pi pi-check"
                class="w-full"
                :loading="inscrevendo"
                @click="inscrever"
              />

              <!-- Não autenticado: redirecionar para login -->
              <template v-else>
                <Button
                  label="Entrar para se inscrever"
                  icon="pi pi-sign-in"
                  class="w-full text-sm"
                  @click="router.push(`/login?redirect=/eventos/${eventoId}`)"
                />
                <p class="text-[11px] text-center text-[#9199A1] m-0">
                  Novo aqui?
                  <RouterLink to="/register" class="text-[#F48024] font-semibold hover:underline">Crie uma conta</RouterLink>
                </p>
              </template>
            </template>

          </div>
        </div>

      </div>
    </template>

    <!-- FOOTER -->
    <footer class="bg-[#0C0D0E] text-white/55 pt-10 pb-6 mt-6 border-t border-white/5">
      <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr] gap-8 mb-8">
        <div>
          <img src="/images/logo-footer.png" alt="AVA Grajaú" class="h-32 -mb-2"/>
          <p class="text-sm leading-relaxed">
            Secretaria Municipal de Educação de Grajaú, comprometida com a formação continuada e a valorização
            dos profissionais da educação da rede pública municipal.
          </p>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Acesso rápido</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li><RouterLink to="/trilhas" class="text-white/50 text-sm hover:text-white transition-colors">Trilhas de aprendizagem</RouterLink></li>
            <li><RouterLink to="/eventos" class="text-white/50 text-sm hover:text-white transition-colors">Eventos de formação</RouterLink></li>
            <li><RouterLink to="/noticias" class="text-white/50 text-sm hover:text-white transition-colors">Notícias e avisos</RouterLink></li>
            <li><RouterLink to="/formadores" class="text-white/50 text-sm hover:text-white transition-colors">Equipe de formadores</RouterLink></li>
          </ul>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Institucional</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li><a href="https://www.grajau.ma.gov.br" target="_blank" rel="noopener noreferrer" class="text-white/50 text-sm hover:text-white transition-colors">Prefeitura de Grajaú</a></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">SEMED – Secretaria</a></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">Política de privacidade</a></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">Fale conosco</a></li>
          </ul>
        </div>
      </div>
      <div class="max-w-7xl mx-auto px-6 border-t border-white/8 pt-5 flex flex-wrap justify-between gap-4 text-xs text-white/30">
        <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
        <span>Desenvolvido para a rede municipal de ensino</span>
      </div>
    </footer>
  </div>
</template>
