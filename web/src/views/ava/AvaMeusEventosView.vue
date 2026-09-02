<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import { useToast } from 'primevue/usetoast'
import { useEventosStore } from '@/stores/eventos'
import { useCertificadosStore } from '@/stores/certificados'

const router = useRouter()
const toast  = useToast()
const store  = useEventosStore()
const certStore = useCertificadosStore()

const baixandoCertificado = ref<string | null>(null)

function eventoPassado(evento: { data_fim: string | null }): boolean {
  return !!evento.data_fim && new Date(evento.data_fim) < new Date()
}

async function emitirEBaixarCertificado(evento: { hash: string; titulo: string }) {
  baixandoCertificado.value = evento.hash
  try {
    const cert = await certStore.emitirCertificadoEvento(evento.hash)
    await certStore.downloadCertificado(cert.codigo_certificado, evento.titulo)
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Não foi possível gerar o certificado.'
    toast.add({ severity: 'error', summary: 'Certificado', detail: msg, life: 4000 })
  } finally {
    baixandoCertificado.value = null
  }
}

const busca = ref('')
const filtroPeriodo = ref('todos')

const opcoesPeriodo = [
  { label: 'Todos os períodos', value: 'todos' },
  { label: 'Próximos', value: 'proximos' },
  { label: 'Passados', value: 'passados' },
]

const modalidadeConfig: Record<string, { label: string; icon: string; color: string; bg: string }> = {
  presencial: { label: 'Presencial', icon: 'pi pi-map-marker', color: '#065F46', bg: '#D1FAE5' },
  online: { label: 'Online', icon: 'pi pi-video', color: '#1D4ED8', bg: '#EFF6FF' },
  hibrido: { label: 'Híbrido', icon: 'pi pi-desktop', color: '#92400E', bg: '#FEF3C7' },
}

onMounted(async () => {
  await store.carregarMinhasInscricoes()
})

const eventosFiltrados = computed(() => {
  const q = busca.value.toLowerCase().trim()
  const agora = new Date()

  return store.minhasInscricoes.filter((e) => {
    const matchBusca =
      !q ||
      e.titulo.toLowerCase().includes(q) ||
      (e.local ?? '').toLowerCase().includes(q) ||
      (e.descricao ?? '').toLowerCase().includes(q)

    let matchPeriodo = true
    if (filtroPeriodo.value === 'proximos') {
      matchPeriodo = !e.data_inicio || new Date(e.data_inicio) >= agora
    } else if (filtroPeriodo.value === 'passados') {
      matchPeriodo = !!e.data_fim && new Date(e.data_fim) < agora
    }

    return matchBusca && matchPeriodo
  })
})

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  return new Date(dt).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  })
}

function vagasRestantes(e: { vagas: number | null; inscritos?: number }): string {
  if (!e.vagas) return 'Vagas ilimitadas'
  const restantes = e.vagas - (e.inscritos ?? 0)
  if (restantes <= 0) return 'Vagas esgotadas'
  return `${restantes} vaga${restantes !== 1 ? 's' : ''} disponível`
}

function estaEsgotado(e: { vagas: number | null; inscritos?: number }): boolean {
  if (!e.vagas) return false
  return (e.inscritos ?? 0) >= e.vagas
}
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Hero -->
    <div class="h-[280px] bg-gradient-to-br from-[#064f54] to-[#487e82] px-0 py-10 relative overflow-hidden">
      <div
        class="absolute right-0 top-0 bottom-0 w-full md:w-1/3 opacity-10 md:opacity-30 mix-blend-multiply pointer-events-none"
        style="background-image: url('/orbi/pattern-orbit.svg'); background-size: cover; background-position: center; -webkit-mask-image: linear-gradient(to right, transparent, black);"
      />
      <div class="max-w-[1100px] mx-auto py-7 px-7 flex items-end justify-between gap-5 flex-wrap relative z-10">
        <div>
          <p class="flex items-center gap-1.5 text-[11px] font-bold text-[#FFF7] uppercase tracking-widest mb-1.5">
            <i class="pi pi-calendar" />
            Minhas Inscrições
          </p>
          <h1 class="text-[28px] font-extrabold text-white mb-1.5">Meus Eventos</h1>
          <p class="text-base text-white/60 max-w-lg">
            Eventos em que você está inscrito.
          </p>
        </div>
      </div>
    </div>

    <!-- Filtros sticky -->
    <div class="sticky top-[58px] z-20 bg-white border-b border-gray-100 shadow-sm">
      <div class="max-w-[1100px] mx-auto px-7 py-3 flex items-center gap-3 flex-wrap">
        <div class="relative flex-1 min-w-[220px]">
          <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-[13px] pointer-events-none" />
          <InputText
            v-model="busca"
            placeholder="Buscar evento..."
            class="w-full pl-9"
            style="padding-left: 2.25rem;"
          />
        </div>
        <Select
          v-model="filtroPeriodo"
          :options="opcoesPeriodo"
          optionLabel="label"
          optionValue="value"
          class="min-w-[180px]"
        />
        <span class="text-[13px] text-gray-400 ml-auto whitespace-nowrap">
          {{ eventosFiltrados.length }} evento{{ eventosFiltrados.length !== 1 ? 's' : '' }}
        </span>
      </div>
    </div>

    <!-- Grid de eventos -->
    <div class="max-w-[1100px] mx-auto px-7 py-8">

      <!-- Loading -->
      <div v-if="store.carregando" class="flex justify-center py-16">
        <i class="pi pi-spin pi-spinner text-3xl text-gray-300" />
      </div>

      <!-- Empty state -->
      <div v-else-if="store.minhasInscricoes.length === 0" class="flex flex-col items-center justify-center py-16 gap-3">
        <i class="pi pi-calendar text-5xl text-gray-200" />
        <p class="text-gray-400 text-[15px]">Você ainda não está inscrito em nenhum evento.</p>
        <button
          class="text-[13px] text-[#1B1B4B] font-semibold bg-transparent border-none cursor-pointer"
          @click="router.push('/ava/eventos')"
        >
          Ver eventos disponíveis →
        </button>
      </div>

      <!-- Empty state por filtro -->
      <div v-else-if="eventosFiltrados.length === 0" class="flex flex-col items-center justify-center py-16 gap-3">
        <i class="pi pi-calendar text-5xl text-gray-200" />
        <p class="text-gray-400 text-[15px]">Nenhum evento encontrado com esses filtros.</p>
        <button
          class="text-[13px] text-[#1B1B4B] font-semibold bg-transparent border-none cursor-pointer"
          @click="busca = ''; filtroPeriodo = 'todos'"
        >
          Limpar filtros
        </button>
      </div>

      <!-- Cards -->
      <div
        v-else
        class="grid gap-5"
        style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));"
      >
        <article
          v-for="evento in eventosFiltrados"
          :key="evento.hash"
          class="bg-white rounded-2xl border border-[#EAECF0] overflow-hidden shadow-sm hover:shadow-md transition-shadow cursor-pointer flex flex-col"
          @click="router.push(`/ava/eventos/${evento.hash}`)"
        >
          <!-- Capa do evento ou placeholder colorido -->
          <img
            v-if="evento.capa_url_publica"
            :src="evento.capa_url_publica"
            :alt="evento.titulo"
            class="w-full h-[160px] object-cover block"
          />
          <div
            v-else
            class="h-[140px] flex items-center justify-center"
            :style="{
              background: modalidadeConfig[evento.modalidade]?.bg ?? '#F3F4F6',
            }"
          >
            <i
              class="pi pi-calendar text-[40px] opacity-25"
              :style="{ color: modalidadeConfig[evento.modalidade]?.color ?? '#6B7280' }"
            />
          </div>

          <div class="p-5 flex flex-col gap-3 flex-1">
            <!-- Badges -->
            <div class="flex items-center gap-2 flex-wrap">
              <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold"
                :style="{
                  color: modalidadeConfig[evento.modalidade]?.color ?? '#6B7280',
                  background: modalidadeConfig[evento.modalidade]?.bg ?? '#F3F4F6',
                }"
              >
                <i :class="modalidadeConfig[evento.modalidade]?.icon ?? 'pi pi-calendar'" />
                {{ modalidadeConfig[evento.modalidade]?.label ?? evento.modalidade }}
              </span>
              <span
                v-if="evento.carga_horaria"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-50 text-gray-500"
              >
                <i class="pi pi-clock" />
                {{ evento.carga_horaria }}h
              </span>
              <span
                v-if="evento.certificado"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700"
              >
                <i class="pi pi-star" />
                Certificado
              </span>
              <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 ml-auto"
              >
                <i class="pi pi-check" />
                Inscrito
              </span>
            </div>

            <!-- Título e descrição -->
            <div class="flex-1">
              <h3 class="text-[15px] font-bold text-gray-900 leading-snug m-0 line-clamp-2">
                {{ evento.titulo }}
              </h3>
              <p
                v-if="evento.descricao"
                class="text-[13px] text-gray-500 mt-1.5 m-0 line-clamp-2"
              >
                {{ evento.descricao }}
              </p>
            </div>

            <!-- Info -->
            <div class="flex flex-col gap-1.5 text-[12px] text-gray-500">
              <div v-if="evento.data_inicio" class="flex items-center gap-1.5">
                <i class="pi pi-calendar text-gray-400" />
                {{ formatarData(evento.data_inicio) }}
              </div>
              <div v-if="evento.local" class="flex items-center gap-1.5">
                <i class="pi pi-map-marker text-gray-400" />
                {{ evento.local }}
              </div>
            </div>

            <!-- Vagas + botões -->
            <div class="flex items-center justify-between pt-3 border-t border-gray-100 gap-2 flex-wrap">
              <span
                :class="[
                  'text-[12px] font-semibold',
                  estaEsgotado(evento) ? 'text-red-500' : 'text-gray-500',
                ]"
              >
                {{ vagasRestantes(evento) }}
              </span>
              <div class="flex gap-2">
                <button
                  v-if="evento.certificado && eventoPassado(evento) && evento.presente"
                  class="px-3 py-1.5 rounded-lg text-[12px] font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 transition-colors border border-amber-200 cursor-pointer flex items-center gap-1.5 disabled:opacity-60"
                  :disabled="baixandoCertificado === evento.hash"
                  @click.stop="emitirEBaixarCertificado(evento)"
                >
                  <i :class="baixandoCertificado === evento.hash ? 'pi pi-spin pi-spinner' : 'pi pi-download'" />
                  Certificado
                </button>
                <button
                  class="px-4 py-1.5 rounded-lg text-[13px] font-semibold bg-[#1B1B4B] text-white hover:bg-[#014d2c] transition-colors border-none cursor-pointer"
                  @click.stop="router.push(`/ava/eventos/${evento.hash}`)"
                >
                  Ver detalhes
                </button>
              </div>
            </div>
          </div>
        </article>
      </div>
    </div>

  </div>
</template>
