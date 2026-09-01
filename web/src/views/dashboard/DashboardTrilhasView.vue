<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import { useAdminTrilhasStore } from '@/stores/adminTrilhas'
import { useCatalogosStore } from '@/stores/catalogos'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const store = useAdminTrilhasStore()
const catalogos = useCatalogosStore()

const busca = ref('')
const filtroArea = ref<string | 'todas'>('todas')
const filtroStatus = ref<'todas' | 'publicadas' | 'rascunhos'>('todas')
const paginaAtual = ref(1)
const POR_PAGINA = 8

const opcoesStatus = [
  { label: 'Todos os status', value: 'todas' },
  { label: 'Publicadas', value: 'publicadas' },
  { label: 'Rascunhos', value: 'rascunhos' },
]

const opcoesArea = computed(() => [
  { label: 'Todas as áreas', value: 'todas' },
  ...catalogos.areasAtivas().map((a) => ({ label: a.label, value: a.label })),
])

const listaFiltrada = computed(() =>
  store.trilhas.filter((t) => {
    const q = busca.value.toLowerCase()
    const matchBusca = !q || t.titulo.toLowerCase().includes(q)
    const matchArea = filtroArea.value === 'todas' || t.area === filtroArea.value
    const pub = Boolean(t.publicada)
    const matchStatus =
      filtroStatus.value === 'todas' ||
      (filtroStatus.value === 'publicadas' && pub) ||
      (filtroStatus.value === 'rascunhos' && !pub)
    return matchBusca && matchArea && matchStatus
  }),
)

const paginado = computed(() => {
  const i = (paginaAtual.value - 1) * POR_PAGINA
  return listaFiltrada.value.slice(i, i + POR_PAGINA)
})

const totais = computed(() => ({
  total: store.trilhas.length,
  publicadas: store.trilhas.filter((t) => Boolean(t.publicada)).length,
}))

function resetarPagina() {
  paginaAtual.value = 1
}

function corDaArea(color: string | null) {
  const mapa: Record<string, { bg: string; text: string }> = {
    red:    { bg: '#FEE2E2', text: '#991B1B' },
    orange: { bg: '#FFEDD5', text: '#9A3412' },
    amber:  { bg: '#FEF3C7', text: '#92400E' },
    yellow: { bg: '#FEF9C3', text: '#854D0E' },
    green:  { bg: '#D1FAE5', text: '#065F46' },
    teal:   { bg: '#CCFBF1', text: '#134E4A' },
    blue:   { bg: '#DBEAFE', text: '#1E40AF' },
    violet: { bg: '#EDE9FE', text: '#4C1D95' },
    purple: { bg: '#F3E8FF', text: '#6B21A8' },
    pink:   { bg: '#FCE7F3', text: '#9D174D' },
    slate:  { bg: '#F1F5F9', text: '#334155' },
  }
  return mapa[color ?? 'slate'] ?? mapa['slate']
}

async function confirmarRemover(hash: string, titulo: string) {
  confirm.require({
    group: 'headless',
    message: `Deseja remover permanentemente "${titulo}"? Esta ação não pode ser desfeita.`,
    header: 'Remover trilha',
    icon: 'pi pi-trash',
    acceptLabel: 'Remover',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.remover(hash)
        toast.add({ severity: 'success', summary: 'Removida', detail: `"${titulo}" foi removida.`, life: 3000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a trilha.', life: 3000 })
      }
    },
  })
}

async function togglePublicada(hash: string, titulo: string, publicada: boolean) {
  try {
    await store.togglePublicada(hash)
    toast.add({
      severity: publicada ? 'warn' : 'success',
      summary: publicada ? 'Despublicada' : 'Publicada',
      detail: `"${titulo}" foi ${publicada ? 'movida para rascunho' : 'publicada'}.`,
      life: 3000,
    })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível alterar o status.', life: 3000 })
  }
}

onMounted(async () => {
  await Promise.all([
    store.carregarTrilhas(),
    catalogos.areas.length === 0 ? catalogos.carregarAreas() : Promise.resolve(),
    catalogos.etapas.length === 0 ? catalogos.carregarEtapas() : Promise.resolve(),
  ])
})
</script>

<template>
  <div class="trilhas">
    <!-- Header -->
    <div class="trilhas__header">
      <div>
        <h1 class="trilhas__title">Trilhas de Formação</h1>
        <p class="trilhas__subtitle">
          {{ totais.total }} trilha{{ totais.total !== 1 ? 's' : '' }} ·
          {{ totais.publicadas }} publicada{{ totais.publicadas !== 1 ? 's' : '' }}
        </p>
      </div>
      <Button
        label="Nova trilha"
        icon="pi pi-plus"
        @click="router.push('/dashboard/trilhas/nova')"
      />
    </div>

    <!-- Filtros -->
    <div class="trilhas__filtros">
      <div class="trilhas__search">
        <i class="pi pi-search trilhas__search-icon" />
        <InputText
          v-model="busca"
          placeholder="Buscar por título..."
          class="trilhas__search-input"
          @input="resetarPagina"
        />
      </div>
      <Select
        v-model="filtroArea"
        :options="opcoesArea"
        optionLabel="label"
        optionValue="value"
        class="trilhas__select"
        @change="resetarPagina"
      />
      <Select
        v-model="filtroStatus"
        :options="opcoesStatus"
        optionLabel="label"
        optionValue="value"
        class="trilhas__select"
        @change="resetarPagina"
      />
    </div>

    <!-- Loading -->
    <div v-if="store.loading" class="trilhas__loading">
      <i class="pi pi-spin pi-spinner" />
      <span>Carregando trilhas...</span>
    </div>

    <!-- Tabela -->
    <div v-else class="trilhas__table-wrap">
      <table class="trilhas__table">
        <thead>
          <tr>
            <th>Capa</th>
            <th>Título</th>
            <th>Área</th>
            <th>Etapa</th>
            <th>Módulos</th>
            <th>Duração</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="paginado.length === 0">
            <td colspan="8" class="trilhas__empty">
              <i class="pi pi-bookmark" />
              <span>Nenhuma trilha encontrada</span>
            </td>
          </tr>
          <tr v-for="t in paginado" :key="t.hash">
            <!-- Capa -->
            <td>
              <div class="trilhas__capa">
                <img
                  v-if="t.capa_url"
                  :src="t.capa_url"
                  :alt="t.titulo"
                  class="trilhas__capa-img"
                />
                <div v-else class="trilhas__capa-placeholder">
                  <i class="pi pi-image" />
                </div>
              </div>
            </td>

            <!-- Título -->
            <td>
              <p class="trilhas__titulo" :title="t.titulo">{{ t.titulo }}</p>
              <p v-if="t.descricao" class="trilhas__desc" :title="t.descricao">{{ t.descricao.substring(0, 60) }}{{ t.descricao.length > 60 ? '…' : '' }}</p>
            </td>

            <!-- Área -->
            <td>
              <template v-if="t.area">
                <span
                  class="trilhas__badge"
                  :style="{
                    background: corDaArea(t.areaColor ?? null)!.bg,
                    color: corDaArea(t.areaColor ?? null)!.text,
                  }"
                >
                  {{ t.area }}
                </span>
              </template>
              <span v-else class="trilhas__sem-dado">—</span>
            </td>

            <!-- Etapa -->
            <td class="trilhas__meta">
              {{ t.etapa || '—' }}
            </td>

            <!-- Módulos -->
            <td class="trilhas__num">
              {{ t.totalModulos ?? 0 }}
            </td>

            <!-- Duração -->
            <td class="trilhas__meta">
              {{ t.duracao ?? '—' }}
            </td>

            <!-- Status -->
            <td>
              <span :class="['trilhas__status', Boolean(t.publicada) ? 'is-publicada' : 'is-rascunho']">
                {{ Boolean(t.publicada) ? 'Publicada' : 'Rascunho' }}
              </span>
            </td>

            <!-- Ações -->
            <td>
              <div class="trilhas__acoes">
                <Button
                  v-tooltip.top="'Editar trilha'"
                  icon="pi pi-pencil"
                  text rounded severity="secondary"
                  @click="router.push(`/dashboard/trilhas/${t.hash}/editar`)"
                />
                <Button
                  v-tooltip.top="Boolean(t.publicada) ? 'Despublicar' : 'Publicar'"
                  :icon="Boolean(t.publicada) ? 'pi pi-eye' : 'pi pi-eye-slash'"
                  text rounded
                  :severity="Boolean(t.publicada) ? 'success' : 'warn'"
                  @click="togglePublicada(t.hash, t.titulo, Boolean(t.publicada))"
                />
                <Button
                  v-tooltip.top="'Remover trilha'"
                  icon="pi pi-trash"
                  text rounded severity="danger"
                  @click="confirmarRemover(t.hash, t.titulo)"
                />
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Paginação -->
    <Paginator
      v-if="listaFiltrada.length > POR_PAGINA"
      :rows="POR_PAGINA"
      :totalRecords="listaFiltrada.length"
      :first="(paginaAtual - 1) * POR_PAGINA"
      @page="paginaAtual = $event.page + 1"
      class="trilhas__paginacao"
    />
  </div>
</template>

<style scoped>
.trilhas {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.trilhas__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.trilhas__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.trilhas__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

.trilhas__filtros {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.trilhas__search {
  position: relative;
  flex: 1;
  min-width: 240px;
}

.trilhas__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.trilhas__search-input {
  width: 100%;
  padding-left: 36px !important;
}

.trilhas__select {
  min-width: 180px;
}

.trilhas__loading {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #6B7280;
  padding: 48px;
  justify-content: center;
  font-size: 14px;
}

.trilhas__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.trilhas__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.trilhas__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.trilhas__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.trilhas__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.trilhas__table tbody tr:last-child { border-bottom: none; }
.trilhas__table tbody tr:hover { background: #F9FAFB; }

.trilhas__table td {
  padding: 12px 16px;
  color: #374151;
  vertical-align: middle;
}

.trilhas__capa {
  width: 48px;
  height: 36px;
  border-radius: 6px;
  overflow: hidden;
  flex-shrink: 0;
}

.trilhas__capa-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.trilhas__capa-placeholder {
  width: 100%;
  height: 100%;
  background: #F3F4F6;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #D1D5DB;
  font-size: 16px;
}

.trilhas__titulo {
  font-weight: 600;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 320px;
}

.trilhas__desc {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 320px;
}

.trilhas__badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.trilhas__meta {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
}

.trilhas__num {
  text-align: center;
  font-weight: 600;
  color: #374151;
}

.trilhas__sem-dado {
  color: #D1D5DB;
}

.trilhas__status {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.trilhas__status.is-publicada { background: #D1FAE5; color: #065F46; }
.trilhas__status.is-rascunho  { background: #F3F4F6; color: #9CA3AF; }

.trilhas__acoes {
  display: flex;
  align-items: center;
  gap: 2px;
}

.trilhas__paginacao {
  background: transparent;
  border: none;
  padding: 0;
}

.trilhas__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.trilhas__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}
</style>
