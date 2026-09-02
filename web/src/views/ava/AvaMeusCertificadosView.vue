<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import { useToast } from 'primevue/usetoast'
import { useCertificadosStore, type Certificado } from '@/stores/certificados'

const certStore = useCertificadosStore()
const toast = useToast()

const baixando = ref<string | null>(null)
const busca = ref('')
const filtroTipo = ref('todos')

const opcoesTipo = [
  { label: 'Todos', value: 'todos' },
  { label: 'Eventos', value: 'evento' },
  { label: 'Jornadas', value: 'jornada' },
]

const certificadosFiltrados = computed(() => {
  return certStore.meusCertificados.filter((cert) => {
    const termoBusca = busca.value.toLowerCase()
    const matchBusca = !termoBusca || (cert.titulo ?? '').toLowerCase().includes(termoBusca)
    const matchTipo = filtroTipo.value === 'todos' || cert.tipo === filtroTipo.value
    return matchBusca && matchTipo
  })
})

function formatarData(dt: string): string {
  const meses = [
    'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
  ]
  const d = new Date(dt)
  return `${d.getDate()} de ${meses[d.getMonth()]} de ${d.getFullYear()}`
}

async function baixarCertificado(cert: Certificado) {
  baixando.value = cert.codigo_certificado
  try {
    await certStore.downloadCertificado(cert.codigo_certificado, cert.titulo ?? 'certificado')
  } catch (e) {
    const msg = e instanceof Error ? e.message : 'Não foi possível baixar o certificado.'
    toast.add({ severity: 'error', summary: 'Certificado', detail: msg, life: 4000 })
  } finally {
    baixando.value = null
  }
}

onMounted(() => certStore.carregarMeusCertificados())
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <!-- Hero -->
    <div
      class="h-[280px] bg-gradient-to-br from-[#064f54] to-[#487e82] relative overflow-hidden flex flex-col justify-end pb-8 px-7"
    >
      <div
        class="absolute inset-0"
        style="
          background-image: url('/orbi/pattern-orbit.svg');
          background-size: cover;
          background-position: center;
          -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.15) 60%, rgba(0,0,0,0.4) 100%);
          mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.15) 60%, rgba(0,0,0,0.4) 100%);
        "
      />
      <div class="relative z-10 max-w-[1100px] mx-auto w-full">
        <p class="text-[12px] text-white/60 font-medium uppercase tracking-widest m-0 mb-2">
          AVA · Meus Certificados
        </p>
        <h1 class="text-[28px] md:text-[34px] font-bold text-white m-0 leading-tight">
          Meus Certificados
        </h1>
        <p class="text-[14px] text-white/70 m-0 mt-2">
          Histórico de certificados emitidos para você.
        </p>
      </div>
    </div>

    <!-- Barra de filtros -->
    <div class="sticky top-[58px] z-20 bg-white border-b border-gray-100 shadow-sm">
      <div class="max-w-[1100px] mx-auto px-7 py-3 flex items-center gap-3 flex-wrap">
        <div class="relative flex-1 min-w-[200px]">
          <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-[13px]" />
          <InputText
            v-model="busca"
            placeholder="Buscar por título..."
            class="w-full pl-9 text-[13px] h-9"
            style="padding-left: 2.25rem;"
          />
        </div>
        <Select
          v-model="filtroTipo"
          :options="opcoesTipo"
          option-label="label"
          option-value="value"
          class="text-[13px] h-9 min-w-[140px]"
        />
        <span class="text-[13px] text-gray-400 ml-auto whitespace-nowrap">
          {{ certificadosFiltrados.length }} certificado{{ certificadosFiltrados.length !== 1 ? 's' : '' }}
        </span>
      </div>
    </div>

    <!-- Conteúdo -->
    <div class="max-w-[1100px] mx-auto px-7 py-8">
      <!-- Carregando -->
      <div v-if="certStore.emitindo" class="flex flex-col items-center justify-center py-24 gap-3 text-gray-300">
        <i class="pi pi-spin pi-spinner text-3xl" />
        <span class="text-[13px]">Carregando certificados...</span>
      </div>

      <!-- Lista vazia (sem certificados) -->
      <div
        v-else-if="certStore.meusCertificados.length === 0"
        class="flex flex-col items-center justify-center py-24 gap-4 text-center"
      >
        <i class="pi pi-award text-5xl text-gray-200" />
        <div>
          <p class="text-[15px] font-semibold text-gray-500 m-0">Nenhum certificado ainda</p>
          <p class="text-[13px] text-gray-400 m-0 mt-1">
            Conclua jornadas ou participe de eventos para receber certificados.
          </p>
        </div>
        <div class="flex gap-3 mt-2">
          <RouterLink
            to="/ava/jornadas"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#1B1B4B] text-white text-[13px] font-medium no-underline hover:bg-[#014d2c] transition-colors"
          >
            <i class="pi pi-bookmark" />
            Ver Jornadas
          </RouterLink>
          <RouterLink
            to="/ava/eventos"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white border border-gray-200 text-gray-700 text-[13px] font-medium no-underline hover:bg-gray-50 transition-colors"
          >
            <i class="pi pi-calendar" />
            Ver Eventos
          </RouterLink>
        </div>
      </div>

      <!-- Lista filtrada vazia -->
      <div
        v-else-if="certificadosFiltrados.length === 0"
        class="flex flex-col items-center justify-center py-24 gap-4 text-center"
      >
        <i class="pi pi-search text-4xl text-gray-200" />
        <div>
          <p class="text-[15px] font-semibold text-gray-500 m-0">Nenhum certificado encontrado</p>
          <p class="text-[13px] text-gray-400 m-0 mt-1">Tente ajustar os filtros de busca.</p>
        </div>
        <button
          class="px-4 py-2 rounded-lg bg-white border border-gray-200 text-gray-700 text-[13px] font-medium hover:bg-gray-50 cursor-pointer transition-colors border-solid"
          @click="busca = ''; filtroTipo = 'todos'"
        >
          Limpar filtros
        </button>
      </div>

      <!-- Grid de certificados -->
      <div
        v-else
        class="grid gap-5"
        style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr))"
      >
        <article
          v-for="cert in certificadosFiltrados"
          :key="cert.codigo_certificado"
          class="bg-white rounded-2xl border border-[#EAECF0] overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col"
        >
          <!-- Cabeçalho colorido por tipo -->
          <div
            class="h-[100px] flex items-center justify-center"
            :class="cert.tipo === 'evento' ? 'bg-blue-50' : 'bg-emerald-50'"
          >
            <i
              class="text-[40px]"
              :class="[
                cert.tipo === 'evento' ? 'pi pi-calendar text-blue-300' : 'pi pi-bookmark text-emerald-300',
              ]"
            />
          </div>

          <!-- Corpo -->
          <div class="p-5 flex flex-col gap-3 flex-1">
            <!-- Badges -->
            <div class="flex items-center gap-2 flex-wrap">
              <span
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold"
                :class="cert.tipo === 'evento' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'"
              >
                <i :class="cert.tipo === 'evento' ? 'pi pi-calendar' : 'pi pi-bookmark'" />
                {{ cert.tipo === 'evento' ? 'Evento' : 'Jornada' }}
              </span>
              <span
                v-if="cert.carga_horaria"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-50 text-gray-500"
              >
                <i class="pi pi-clock" />
                {{ cert.carga_horaria }}h
              </span>
            </div>

            <!-- Título -->
            <p class="text-[15px] font-bold text-gray-900 m-0 line-clamp-2 leading-snug">
              {{ cert.titulo ?? 'Sem título' }}
            </p>

            <!-- Data de emissão -->
            <div class="flex items-center gap-1.5 text-[12px] text-gray-500">
              <i class="pi pi-verified text-amber-500" />
              Emitido em {{ formatarData(cert.data_emissao) }}
            </div>

            <!-- Código -->
            <p class="text-[11px] text-gray-400 font-mono m-0 truncate" :title="cert.codigo_certificado">
              {{ cert.codigo_certificado }}
            </p>

            <!-- Rodapé -->
            <div class="pt-3 border-t border-gray-100 flex gap-2 mt-auto">
              <button
                class="flex-1 flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-[13px] font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 border-solid cursor-pointer transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="baixando === cert.codigo_certificado"
                @click="baixarCertificado(cert)"
              >
                <i :class="baixando === cert.codigo_certificado ? 'pi pi-spin pi-spinner' : 'pi pi-download'" />
                {{ baixando === cert.codigo_certificado ? 'Baixando...' : 'Baixar PDF' }}
              </button>
            </div>
          </div>
        </article>
      </div>
    </div>
  </div>
</template>
