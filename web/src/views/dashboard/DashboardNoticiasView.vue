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
import { useNoticiasStore, tipoNoticiaColor, formatarDataNoticia } from '@/stores/noticias'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const store = useNoticiasStore()

onMounted(async () => {
  await store.carregarNoticiasAdmin()
})

const busca = ref('')

const listaFiltrada = computed(() => {
  if (!busca.value) return store.noticias
  return store.noticias.filter((n) =>
    n.titulo.toLowerCase().includes(busca.value.toLowerCase()),
  )
})

function novaNoticia() {
  router.push('/dashboard/noticias/novo')
}

function editarNoticia(hash: string) {
  router.push(`/dashboard/noticias/${hash}/editar`)
}

function deletarNoticia(hash: string) {
  confirm.require({
    group: 'headless',
    message: 'Tem certeza que deseja deletar esta notícia?',
    header: 'Excluir notícia',
    icon: 'pi pi-trash',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.remover(hash)
        toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Notícia removida', life: 3000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a notícia', life: 3000 })
      }
    },
  })
}

async function toggleDestaque(hash: string) {
  try {
    await store.definirDestaque(hash)
    toast.add({ severity: 'info', summary: 'Destaque atualizado', life: 2000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível atualizar o destaque', life: 3000 })
  }
}

const tipoBgMap: Record<string, { text: string; bg: string }> = {
  orange: { text: '#6A42C2', bg: '#FFF4EC' },
  green:  { text: '#10B981', bg: '#ECFDF5' },
  amber:  { text: '#F59E0B', bg: '#FFFBEB' },
  blue:   { text: '#3B82F6', bg: '#EFF6FF' },
  purple: { text: '#8B5CF6', bg: '#F5F3FF' },
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="noticias-header">
      <div>
        <h1 class="noticias-title">Notícias</h1>
        <p class="noticias-subtitle">Crie, edite e gerencie as publicações do AVA.</p>
      </div>
      <Button
        label="Nova Notícia"
        icon="pi pi-plus"
        @click="novaNoticia"
      />
    </div>

    <!-- Search bar -->
    <div class="noticias-search">
      <span class="p-input-icon-left noticias-search__field">
        <i class="pi pi-search" />
        <InputText
          v-model="busca"
          placeholder="Buscar por título..."
          class="w-full"
        />
      </span>
      <span class="noticias-search__count">
        {{ listaFiltrada.length }} notícia{{ listaFiltrada.length !== 1 ? 's' : '' }}
      </span>
    </div>

    <!-- DataTable -->
    <div class="noticias-table-card">
      <DataTable
        :value="listaFiltrada"
        :paginator="listaFiltrada.length > 10"
        :rows="10"
        :rows-per-page-options="[10, 20, 50]"
        responsive-layout="scroll"
        striped-rows
        removable-sort
        class="noticias-datatable"
      >
        <template #empty>
          <div class="empty-state">
            <i class="pi pi-inbox empty-state__icon" />
            <p class="empty-state__text">Nenhuma notícia encontrada</p>
            <p class="empty-state__hint">Tente alterar o termo de busca ou crie uma nova notícia</p>
          </div>
        </template>

        <Column field="titulo" header="Título" sortable style="min-width: 280px; max-width: 280px">
          <template #body="{ data }">
            <span class="cell-title" :title="data.titulo">{{ data.titulo }}</span>
          </template>
        </Column>

        <Column field="tipo" header="Tipo" sortable style="min-width: 130px">
          <template #body="{ data }">
            <span
              class="tipo-badge"
              :style="{
                color: tipoBgMap[tipoNoticiaColor(data.tipo)]?.text ?? '#6B7280',
                background: tipoBgMap[tipoNoticiaColor(data.tipo)]?.bg ?? '#F3F4F6',
              }"
            >
              {{ data.tipo }}
            </span>
          </template>
        </Column>

        <Column field="data_publicacao" header="Data" sortable style="min-width: 160px">
          <template #body="{ data }">
            <span class="cell-date">{{ formatarDataNoticia(data.data_publicacao) || '—' }}</span>
          </template>
        </Column>

        <Column field="publicada" header="Status" sortable style="min-width: 110px">
          <template #body="{ data }">
            <Tag
              :value="data.publicada ? 'Publicada' : 'Rascunho'"
              :severity="data.publicada ? 'success' : 'warn'"
              class="status-tag"
            />
          </template>
        </Column>

        <Column header="Ações" style="min-width: 140px; text-align: right">
          <template #body="{ data }">
            <div class="action-buttons">
              <Button
                v-tooltip.top="data.destaque ? 'Remover destaque' : 'Destacar'"
                :icon="data.destaque ? 'pi pi-star-fill' : 'pi pi-star'"
                text
                rounded
                :severity="data.destaque ? 'warn' : 'secondary'"
                size="small"
                @click="toggleDestaque(data.hash)"
              />
              <Button
                v-tooltip.top="'Editar'"
                icon="pi pi-pencil"
                text
                rounded
                severity="secondary"
                size="small"
                @click="editarNoticia(data.hash)"
              />
              <Button
                v-tooltip.top="'Excluir'"
                icon="pi pi-trash"
                text
                rounded
                severity="danger"
                size="small"
                @click="deletarNoticia(data.hash)"
              />
            </div>
          </template>
        </Column>
      </DataTable>
    </div>
  </div>
</template>

<style scoped>
.noticias-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.noticias-title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
}

.noticias-subtitle {
  font-size: 14px;
  color: #9CA3AF;
  margin-top: 4px;
}

.noticias-search {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.noticias-search__field {
  flex: 1;
  max-width: 400px;
  position: relative;
}

.noticias-search__field i {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  z-index: 1;
}

.noticias-search__field .p-inputtext {
  padding-left: 36px;
  border-radius: 8px;
  font-size: 13px;
}

.noticias-search__count {
  font-size: 13px;
  color: #9CA3AF;
}

.noticias-table-card {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
}

.cell-title {
  display: block;
  font-weight: 500;
  color: #111827;
  font-size: 14px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 280px;
}

.cell-date {
  font-size: 13px;
  color: #9CA3AF;
}

.tipo-badge {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 20px;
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

/* DataTable overrides */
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
