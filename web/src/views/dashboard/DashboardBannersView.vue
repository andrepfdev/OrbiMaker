<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Tag from 'primevue/tag'
import { api } from '@/services/api'

const API_URL = import.meta.env.VITE_API_URL ?? ''
const router = useRouter()

interface Banner {
  hash: string
  badge: string
  titulo_linha1: string
  titulo_destaque: string
  titulo_linha3: string
  descricao: string
  imagem: string | null
  gradient_overlay: string
  ctas: Array<{ label: string; href: string; primary: boolean }>
  ordem: number
  ativo: boolean
}

const banners = ref<Banner[]>([])
const carregando = ref(false)
const imagensComErro = ref(new Set<string>())

function onImageError(hash: string) {
  imagensComErro.value = new Set(imagensComErro.value).add(hash)
}

const toast = useToast()
const confirm = useConfirm()

const busca = ref('')
const filtroStatus = ref<'todos' | 'ativo' | 'inativo'>('todos')

const listaFiltrada = computed(() => {
  let resultado = banners.value

  // Filtro por status
  if (filtroStatus.value !== 'todos') {
    resultado = resultado.filter((b) => b.ativo === (filtroStatus.value === 'ativo'))
  }

  // Filtro por texto
  if (!busca.value) return resultado

  const termo = busca.value.toLowerCase()
  return resultado.filter((b) =>
    b.titulo_linha1.toLowerCase().includes(termo) ||
    b.titulo_destaque.toLowerCase().includes(termo) ||
    b.titulo_linha3.toLowerCase().includes(termo) ||
    b.badge.toLowerCase().includes(termo) ||
    b.descricao.toLowerCase().includes(termo) ||
    b.ctas.some((cta) => cta.label.toLowerCase().includes(termo)),
  )
})

const contagem = computed(() => {
  const filtrados = listaFiltrada.value.length
  const total = banners.value.length
  if (filtroStatus.value !== 'todos' || busca.value) {
    return `${filtrados} de ${total} banner${total !== 1 ? 's' : ''}`
  }
  return `${total} banner${total !== 1 ? 's' : ''}`
})

function limparBusca() {
  busca.value = ''
  filtroStatus.value = 'todos'
}

async function carregarBanners() {
  carregando.value = true
  try {
    banners.value = await api.get<Banner[]>('/banners/todos')
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível carregar os banners', life: 3000 })
  } finally {
    carregando.value = false
  }
}

function novoBanner() {
  router.push('/dashboard/banners/novo')
}

function editarBanner(hash: string) {
  router.push(`/dashboard/banners/${hash}/editar`)
}

async function deletarBanner(hash: string) {
  confirm.require({
    group: 'headless',
    message: 'Tem certeza que deseja excluir este banner?',
    header: 'Excluir banner',
    icon: 'pi pi-trash',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await api.delete(`/banners/${hash}`)
        banners.value = banners.value.filter((b) => b.hash !== hash)
        toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Banner removido', life: 3000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover o banner', life: 3000 })
      }
    },
  })
}

async function toggleAtivo(hash: string) {
  const banner = banners.value.find((b) => b.hash === hash)
  if (!banner) return

  try {
    const novoStatus = !banner.ativo
    await api.put(`/banners/${hash}`, { ...banner, ativo: novoStatus })
    banner.ativo = novoStatus
    toast.add({
      severity: 'info',
      summary: banner.ativo ? 'Banner ativado' : 'Banner desativado',
      life: 2000,
    })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível alterar o status', life: 3000 })
  }
}

onMounted(() => {
  carregarBanners()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="banners-header">
      <div>
        <h1 class="banners-title">Banners</h1>
        <p class="banners-subtitle">Gerencie os slides do carrossel da página inicial.</p>
      </div>
      <Button label="Novo Banner" icon="pi pi-plus" @click="novoBanner" />
    </div>

    <!-- Search bar -->
    <div class="banners-search">
      <div class="banners-search__left">
        <span class="p-input-icon-left banners-search__field">
          <i class="pi pi-search" />
          <InputText v-model="busca" placeholder="Buscar por título, badge, descrição ou botão..." class="w-full" />
        </span>
        <button v-if="busca || filtroStatus !== 'todos'" class="banners-search__clear" title="Limpar filtros"
          @click="limparBusca">
          <i class="pi pi-times" />
        </button>
      </div>

      <div class="banners-search__right">
        <div class="status-filters">
          <button :class="['status-filter', filtroStatus === 'todos' ? 'is-active' : '']"
            @click="filtroStatus = 'todos'">
            Todos
          </button>
          <button :class="['status-filter', filtroStatus === 'ativo' ? 'is-active' : '']"
            @click="filtroStatus = 'ativo'">
            Ativos
          </button>
          <button :class="['status-filter', filtroStatus === 'inativo' ? 'is-active' : '']"
            @click="filtroStatus = 'inativo'">
            Inativos
          </button>
        </div>
        <span class="banners-search__count">{{ contagem }}</span>
      </div>
    </div>

    <!-- DataTable -->
    <div class="banners-table-card">
      <DataTable :value="listaFiltrada" :paginator="listaFiltrada.length > 10" :rows="10" :loading="carregando"
        responsive-layout="scroll" striped-rows removable-sort>
        <template #empty>
          <div class="empty-state">
            <template v-if="busca || filtroStatus !== 'todos'">
              <i class="pi pi-filter-slash empty-state__icon" />
              <p class="empty-state__text">Nenhum resultado para os filtros aplicados</p>
              <p class="empty-state__hint">Tente ajustar os filtros ou limpar a busca</p>
            </template>
            <template v-else>
              <i class="pi pi-images empty-state__icon" />
              <p class="empty-state__text">Nenhum banner cadastrado</p>
              <p class="empty-state__hint">Crie um novo banner para exibir no carrossel da home</p>
            </template>
          </div>
        </template>

        <template #loading>
          <div class="loading-state">
            <i class="pi pi-spin pi-spinner loading-state__icon" />
            <p class="loading-state__text">Carregando banners...</p>
          </div>
        </template>

        <Column field="ordem" header="Ordem" sortable style="width: 80px; text-align: center">
          <template #body="{ data }">
            <span class="cell-ordem">{{ data.ordem }}</span>
          </template>
        </Column>

        <Column field="titulo_destaque" header="Título" sortable style="min-width: 220px">
          <template #body="{ data }">
            <p class="cell-title">
              {{ data.titulo_linha1 }}
              <strong>{{ data.titulo_destaque }}</strong>
              {{ data.titulo_linha3 }}
            </p>
            <p class="cell-badge">{{ data.badge }}</p>
          </template>
        </Column>

        <Column header="Imagem" style="min-width: 80px">
          <template #body="{ data }">
            <img v-if="data.imagem && !imagensComErro.has(data.hash)" :src="`${API_URL}/uploads/banners/${data.imagem}`"
              alt="Prévia" class="cell-thumb" @error="onImageError(data.hash)" />
            <span v-else class="cell-no-img" :title="data.imagem ? 'Imagem não encontrada' : 'Sem imagem'">
              <i :class="data.imagem ? 'pi pi-image-slash' : 'pi pi-image'" />
            </span>
          </template>
        </Column>

        <Column field="ctas" header="CTAs" style="min-width: 140px">
          <template #body="{ data }">
            <span class="cell-ctas">{{ data.ctas.length }} {{ data.ctas.length === 1 ? 'botão' : 'botões' }}</span>
          </template>
        </Column>

        <Column field="ativo" header="Status" sortable style="min-width: 110px">
          <template #body="{ data }">
            <Tag :value="data.ativo ? 'Ativo' : 'Inativo'" :severity="data.ativo ? 'success' : 'secondary'"
              class="status-tag" />
          </template>
        </Column>

        <Column header="Ações" style="min-width: 140px; text-align: right">
          <template #body="{ data }">
            <div class="action-buttons">
              <Button v-tooltip.top="data.ativo ? 'Desativar' : 'Ativar'" :icon="data.ativo ? 'pi pi-eye' : 'pi pi-eye-slash'" text rounded
                :severity="data.ativo ? 'success' : 'secondary'" size="small"
                @click="toggleAtivo(data.hash)" />
              <Button v-tooltip.top="'Editar'" icon="pi pi-pencil" text rounded severity="secondary" size="small"
                @click="editarBanner(data.hash)" />
              <Button v-tooltip.top="'Excluir'" icon="pi pi-trash" text rounded severity="danger" size="small"
                @click="deletarBanner(data.hash)" />
            </div>
          </template>
        </Column>
      </DataTable>
    </div>
  </div>
</template>

<style scoped>
.banners-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.banners-title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
}

.banners-subtitle {
  font-size: 14px;
  color: #9CA3AF;
  margin-top: 4px;
}

.banners-search {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.banners-search__left {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  min-width: 280px;
  max-width: 480px;
}

.banners-search__right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.banners-search__field {
  flex: 1;
  position: relative;
}

.banners-search__field i {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  z-index: 1;
}

.banners-search__field .p-inputtext {
  padding-left: 36px;
  border-radius: 8px;
  font-size: 13px;
}

.banners-search__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border: 1px solid #E5E7EB;
  border-radius: 6px;
  background: #fff;
  color: #9CA3AF;
  cursor: pointer;
  font-size: 12px;
  transition: all 0.12s;
  flex-shrink: 0;
}

.banners-search__clear:hover {
  border-color: #D1D5DB;
  color: #6B7280;
}

.status-filters {
  display: flex;
  gap: 2px;
  background: #F3F4F6;
  border-radius: 8px;
  padding: 3px;
}

.status-filter {
  font-size: 12px;
  font-weight: 500;
  padding: 5px 12px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: #6B7280;
  cursor: pointer;
  transition: all 0.15s;
}

.status-filter:hover {
  color: #374151;
}

.status-filter.is-active {
  background: #fff;
  color: #111827;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.banners-search__count {
  font-size: 13px;
  color: #9CA3AF;
  white-space: nowrap;
}

.banners-table-card {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
}

.cell-ordem {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  background: #F3F4F6;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  color: #374151;
}

.cell-title {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  line-height: 1.4;
}

.cell-title strong {
  color: #F48024;
}

.cell-badge {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 2px;
}

.cell-thumb {
  width: 56px;
  height: 36px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid #EAECF0;
}

.cell-no-img {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 36px;
  background: #F3F4F6;
  border-radius: 6px;
  color: #D1D5DB;
  font-size: 18px;
}

.cell-ctas {
  font-size: 13px;
  color: #6B7280;
}

.status-tag {
  font-size: 12px;
}

.action-buttons {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 2px;
}

.empty-state {
  padding: 48px 24px;
  text-align: center;
}

.empty-state__icon {
  font-size: 36px;
  color: #D1D5DB;
  margin-bottom: 12px;
}

.empty-state__icon.pi-filter-slash {
  color: #F48024;
}

.empty-state__text {
  font-size: 15px;
  font-weight: 600;
  color: #6B7280;
  margin-bottom: 4px;
}

.empty-state__hint {
  font-size: 13px;
  color: #9CA3AF;
}

.loading-state {
  padding: 48px 24px;
  text-align: center;
}

.loading-state__icon {
  font-size: 32px;
  color: #F48024;
  margin-bottom: 12px;
}

.loading-state__text {
  font-size: 14px;
  color: #6B7280;
}

:deep(.p-datatable .p-datatable-thead > tr > th) {
  background: #F9FAFB;
  font-size: 12px;
  font-weight: 600;
  color: #9CA3AF;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding: 12px 20px;
  border-color: #F3F4F6;
}

:deep(.p-datatable .p-datatable-tbody > tr > td) {
  padding: 14px 20px;
  font-size: 14px;
  border-color: #F9FAFB;
}

:deep(.p-datatable .p-datatable-tbody > tr:hover) {
  background: #FAFAFA !important;
}

:deep(.p-datatable .p-paginator) {
  border: none;
  padding: 12px 20px;
}
</style>
