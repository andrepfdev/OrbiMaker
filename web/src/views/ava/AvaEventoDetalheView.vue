<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import { useEventosStore } from '@/stores/eventos'
import { useAuthStore } from '@/stores/auth'
import { useCertificadosStore } from '@/stores/certificados'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const confirm = useConfirm()
const store = useEventosStore()
const authStore = useAuthStore()
const certStore = useCertificadosStore()

const eventoId = computed(() => route.params.hash as string)
const carregando = ref(true)
const inscrevendo = ref(false)
const cancelando = ref(false)
const baixandoCertificado = ref(false)

async function emitirEBaixarCertificado() {
  if (!evento.value) return
  baixandoCertificado.value = true
  try {
    const cert = await certStore.emitirCertificadoEvento(evento.value.hash)
    await certStore.downloadCertificado(cert.codigo_certificado, evento.value.titulo)
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Não foi possível gerar o certificado.'
    toast.add({ severity: 'error', summary: 'Certificado', detail: msg, life: 4000 })
  } finally {
    baixandoCertificado.value = false
  }
}

onMounted(async () => {
  try {
    await store.carregarEvento(eventoId.value)
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Evento não encontrado.', life: 3000 })
    router.replace('/ava/eventos')
  } finally {
    carregando.value = false
  }
})

const evento = computed(() => store.eventoAtual)

const estaInscrito = computed(() => evento.value?.inscrito ?? false)
const estaAutenticado = computed(() => authStore.isAuthenticated)

const vagasEsgotadas = computed(() => {
  if (!evento.value?.vagas) return false
  return (evento.value.inscritos ?? 0) >= evento.value.vagas
})

const eventoPassado = computed(() => {
  if (!evento.value?.data_fim) return false
  return new Date(evento.value.data_fim) < new Date()
})

const podeInscrever = computed(
  () => estaAutenticado.value && !estaInscrito.value && !vagasEsgotadas.value && !eventoPassado.value,
)

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  const str = new Date(dt).toLocaleDateString('pt-BR', {
    weekday: 'long',
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
  return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase()
}

async function inscrever() {
  if (!estaAutenticado.value) {
    router.push('/login')
    return
  }
  inscrevendo.value = true
  try {
    await store.inscrever(eventoId.value)
    toast.add({
      severity: 'success',
      summary: 'Inscrição confirmada!',
      detail: 'Você está inscrito neste evento.',
      life: 4000,
    })
  } catch (err: any) {
    toast.add({
      severity: 'error',
      summary: 'Erro',
      detail: err?.message ?? 'Não foi possível realizar a inscrição.',
      life: 4000,
    })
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

const modalidadeConfig: Record<string, { label: string; icon: string; color: string; bg: string }> = {
  presencial: { label: 'Presencial', icon: 'pi pi-map-marker', color: '#065F46', bg: '#D1FAE5' },
  online: { label: 'Online', icon: 'pi pi-video', color: '#1D4ED8', bg: '#EFF6FF' },
  hibrido: { label: 'Híbrido', icon: 'pi pi-desktop', color: '#92400E', bg: '#FEF3C7' },
}
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Loading -->
    <div v-if="carregando" class="flex justify-center py-24">
      <i class="pi pi-spin pi-spinner text-3xl text-gray-300" />
    </div>

    <template v-else-if="evento">

      <!-- Hero do evento (capa como background quando disponível) -->
      <div class="bg-gradient-to-br from-[#1B1B4B] to-[#014d2c] relative overflow-hidden" :style="evento.capa_url_publica
        ? `background-image: url('${evento.capa_url_publica}'); background-size: cover; background-position: center;`
        : ''">
        <div v-if="evento.capa_url_publica"
          class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/65 to-black/30" />
        <div v-if="evento.capa_url_publica" class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent" />
        <div class="max-w-[900px] mx-auto px-4 sm:px-7 py-8 sm:py-10 relative z-10">

          <!-- Botão voltar -->
          <button
            class="inline-flex items-center gap-1.5 text-white/60 hover:text-white text-[13px] font-medium bg-transparent border-none cursor-pointer p-0 mb-5 transition-colors"
            @click="router.push('/ava/eventos')">
            <i class="pi pi-arrow-left" />
            Voltar para eventos
          </button>

          <!-- Badges -->
          <div class="flex items-center gap-2 flex-wrap mb-4">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold" :style="{
              color: modalidadeConfig[evento.modalidade]?.color,
              background: '#FFFFF0',
            }">
              <i :class="modalidadeConfig[evento.modalidade]?.icon" />
              {{ modalidadeConfig[evento.modalidade]?.label ?? evento.modalidade }}
            </span>
            <span v-if="evento.carga_horaria"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold bg-white/15 text-white/80">
              <i class="pi pi-clock" />
              {{ evento.carga_horaria }}h de formação
            </span>
            <span v-if="evento.certificado"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-bold bg-amber-400/20 text-amber-200">
              <i class="pi pi-star" />
              Certificado
            </span>
          </div>

          <h1 class="text-[26px] md:text-[32px] font-extrabold text-white leading-tight m-0">
            {{ evento.titulo }}
          </h1>

          <!-- Status de vagas -->
          <div class="flex items-center gap-3 mt-4 flex-wrap">
            <span v-if="vagasEsgotadas"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-500/20 text-red-200 text-[13px] font-semibold">
              <i class="pi pi-times-circle" /> Vagas esgotadas
            </span>
            <span v-else-if="evento.vagas"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/80 text-[13px] font-semibold">
              <i class="pi pi-users" />
              {{ evento.inscritos ?? 0 }} / {{ evento.vagas }} inscritos
            </span>
            <span v-else
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/80 text-[13px] font-semibold">
              <i class="pi pi-users" />
              {{ evento.inscritos ?? 0 }} inscritos · vagas ilimitadas
            </span>
            <span v-if="eventoPassado"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 text-white/60 text-[13px]">
              <i class="pi pi-history" /> Evento encerrado
            </span>
          </div>
        </div>
      </div>

      <!-- Conteúdo principal -->
      <div
        class="max-w-[900px] mx-auto px-4 sm:px-7 py-6 sm:py-8 grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_320px] gap-6">

        <!-- Coluna esquerda -->
        <div class="flex flex-col gap-6">

          <!-- Descrição -->
          <div v-if="evento.descricao" class="bg-white rounded-2xl border border-[#EAECF0] p-6">
            <h2 class="text-[15px] font-bold text-gray-800 mb-3 flex items-center gap-2">
              <i class="pi pi-align-left text-gray-400" /> Sobre o evento
            </h2>
            <p class="text-[14px] text-gray-600 leading-relaxed whitespace-pre-line m-0">
              {{ evento.descricao }}
            </p>
          </div>

          <!-- Informações detalhadas -->
          <div class="bg-white rounded-2xl border border-[#EAECF0] p-6">
            <h2 class="text-[15px] font-bold text-gray-800 mb-4 flex items-center gap-2">
              <i class="pi pi-info-circle text-gray-400" /> Detalhes
            </h2>
            <ul class="list-none m-0 p-0 flex flex-col gap-4">
              <li v-if="evento.data_inicio" class="flex items-start gap-3">
                <div
                  class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-[#1B1B4B] text-[14px] shrink-0">
                  <i class="pi pi-calendar" />
                </div>
                <div>
                  <p class="text-[12px] font-bold text-gray-400 uppercase tracking-wide m-0 mb-0.5">Início</p>
                  <p class="text-[14px] text-gray-700 m-0">{{ formatarData(evento.data_inicio) }}</p>
                </div>
              </li>
              <li v-if="evento.data_fim" class="flex items-start gap-3">
                <div
                  class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-[#1B1B4B] text-[14px] shrink-0">
                  <i class="pi pi-calendar-times" />
                </div>
                <div>
                  <p class="text-[12px] font-bold text-gray-400 uppercase tracking-wide m-0 mb-0.5">Término</p>
                  <p class="text-[14px] text-gray-700 m-0">{{ formatarData(evento.data_fim) }}</p>
                </div>
              </li>
              <li v-if="evento.local" class="flex items-start gap-3">
                <div
                  class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-[#1B1B4B] text-[14px] shrink-0">
                  <i class="pi pi-map-marker" />
                </div>
                <div>
                  <p class="text-[12px] font-bold text-gray-400 uppercase tracking-wide m-0 mb-0.5">Local / Link</p>
                  <a v-if="evento.local?.startsWith('http')" :href="evento.local" target="_blank"
                    rel="noopener noreferrer"
                    class="text-[14px] text-[#1B1B4B] hover:underline break-all m-0 flex items-center gap-1">
                    {{ evento.local }}
                    <i class="pi pi-external-link text-[11px] shrink-0" />
                  </a>
                  <p v-else class="text-[14px] text-gray-700 m-0 break-all">{{ evento.local }}</p>
                </div>
              </li>
              <li v-if="evento.carga_horaria" class="flex items-start gap-3">
                <div
                  class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-[#1B1B4B] text-[14px] shrink-0">
                  <i class="pi pi-clock" />
                </div>
                <div>
                  <p class="text-[12px] font-bold text-gray-400 uppercase tracking-wide m-0 mb-0.5">Carga horária</p>
                  <p class="text-[14px] text-gray-700 m-0">{{ evento.carga_horaria }} hora{{ evento.carga_horaria !== 1
                    ? 's' : '' }}</p>
                </div>
              </li>
              <li class="flex items-start gap-3">
                <div
                  class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-[#1B1B4B] text-[14px] shrink-0">
                  <i class="pi pi-star" />
                </div>
                <div>
                  <p class="text-[12px] font-bold text-gray-400 uppercase tracking-wide m-0 mb-0.5">Certificado</p>
                  <p class="text-[14px] text-gray-700 m-0">
                    {{ evento.certificado ? 'Sim — emitido ao término' : 'Não' }}
                  </p>
                </div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Coluna direita: card de inscrição -->
        <div class="flex flex-col gap-4 order-first md:order-last">
          <div class="bg-white rounded-2xl border border-[#EAECF0] p-6 md:sticky md:top-[80px] flex flex-col gap-4">

            <!-- Inscrito -->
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

              <div v-if="eventoPassado"
                class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-100">
                <i class="pi pi-exclamation-triangle text-amber-500 mt-0.5 shrink-0" />
                <p class="text-[12px] text-amber-700 m-0 leading-relaxed">
                  Este evento já foi encerrado. Ao cancelar, não será possível se inscrever novamente.
                </p>
              </div>

              <Button label="Cancelar inscrição" severity="secondary" outlined class="w-full" :loading="cancelando"
                @click="cancelarInscricao" />

              <!-- Certificado disponível -->
              <div v-if="eventoPassado && evento?.certificado && evento?.presente"
                class="flex flex-col gap-2 p-3 rounded-xl bg-amber-50 border border-amber-200">
                <div class="flex items-center gap-2">
                  <i class="pi pi-file-pdf text-amber-600 text-[15px]" />
                  <p class="text-[13px] font-bold text-amber-800 m-0">Certificado disponível</p>
                </div>
                <p class="text-[12px] text-amber-700 m-0">
                  Seu certificado de participação está pronto para download.
                </p>
                <Button
                  label="Baixar certificado"
                  icon="pi pi-download"
                  severity="warning"
                  class="w-full"
                  :loading="baixandoCertificado"
                  @click="emitirEBaixarCertificado"
                />
              </div>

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
              <div class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-gray-500">
                  <i class="pi pi-history text-[16px]" />
                </div>
                <div>
                  <p class="text-[13px] font-bold text-gray-700 m-0">Evento encerrado</p>
                  <p class="text-[12px] text-gray-400 m-0">As inscrições foram encerradas.</p>
                </div>
              </div>
            </template>

            <!-- Disponível para inscrição -->
            <template v-else>
              <div>
                <p class="text-[15px] font-bold text-gray-900 m-0">Inscreva-se</p>
                <p class="text-[13px] text-gray-500 mt-1 m-0">
                  Garanta sua vaga neste evento de formação.
                </p>
              </div>

              <div v-if="evento.vagas" class="flex items-center justify-between text-[13px]">
                <span class="text-gray-500">Vagas disponíveis</span>
                <span class="font-bold text-gray-900">
                  {{ Math.max(0, evento.vagas - (evento.inscritos ?? 0)) }}
                </span>
              </div>

              <Button label="Inscrever-se" icon="pi pi-check" class="w-full" :loading="inscrevendo"
                :disabled="!podeInscrever" @click="inscrever" />

              <p v-if="!estaAutenticado" class="text-[12px] text-center text-gray-400 m-0">
                <button class="text-[#1B1B4B] font-semibold bg-transparent border-none cursor-pointer"
                  @click="router.push('/login')">
                  Faça login
                </button>
                para se inscrever.
              </p>
            </template>

          </div>
        </div>

      </div>
    </template>
  </div>
</template>
