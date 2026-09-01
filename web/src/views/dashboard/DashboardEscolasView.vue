<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import { useEscolasStore } from '@/stores/escolas'
import { useCatalogosStore } from '@/stores/catalogos'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const store = useEscolasStore()
const catalogos = useCatalogosStore()

const busca = ref('')
const filtroEtapa = ref('todos')
const filtroStatus = ref('todos')

const opcoesEtapa = computed(() => [
  { label: 'Todas as etapas', value: 'todos' },
  ...catalogos.etapasAtivas().map((e) => ({ label: e.label, value: e.hash })),
])

const opcoesStatus = [
  { label: 'Todos os status', value: 'todos' },
  { label: 'Ativas', value: 'ativo' },
  { label: 'Inativas', value: 'inativo' },
]

const paginaAtual = ref(1)
const POR_PAGINA = 8

// Exibe o nome do tipo vindo do join
function tipoVisual(tipo_nome?: string): { label: string; color: string; bg: string } {
  if (!tipo_nome) return { label: '—', color: '#6B7280', bg: '#F3F4F6' }
  return { label: tipo_nome, color: '#1D4ED8', bg: '#EFF6FF' }
}

// Exibe o nome da etapa de ensino vinda do join
function etapaVisual(etapa_nome?: string): { label: string; color: string; bg: string } {
  if (!etapa_nome) return { label: '—', color: '#6B7280', bg: '#F3F4F6' }
  return { label: etapa_nome, color: '#065F46', bg: '#D1FAE5' }
}

const listaFiltrada = computed(() =>
  store.escolas.filter((e) => {
    const q = busca.value.toLowerCase()
    const matchBusca =
      !q ||
      e.nome.toLowerCase().includes(q) ||
      (e.escola_code ?? '').toLowerCase().includes(q) ||
      (e.regiao ?? '').toLowerCase().includes(q) ||
      (e.gestor ?? '').toLowerCase().includes(q)
    const matchStatus =
      filtroStatus.value === 'todos' ||
      (filtroStatus.value === 'ativo' && e.status === 'active') ||
      (filtroStatus.value === 'inativo' && e.status === 'inactive')
    const matchEtapa =
      filtroEtapa.value === 'todos' || e.etapaHash === filtroEtapa.value
    return matchBusca && matchStatus && matchEtapa
  }),
)

const paginado = computed(() => {
  const i = (paginaAtual.value - 1) * POR_PAGINA
  return listaFiltrada.value.slice(i, i + POR_PAGINA)
})

const totais = computed(() => ({
  total: store.escolas.length,
  ativas: store.escolas.filter(e => e.status === 'active').length,
  alunos: store.escolas.filter(e => e.status === 'active').reduce((s, e) => s + Number(e.total_estudantes), 0),
}))

onMounted(async () => {
  await store.carregarEscolas()

  if (catalogos.etapas.length === 0) {
    await catalogos.carregarEtapas()
  }
})

function resetarPagina() { paginaAtual.value = 1 }

function editarEscola(hash: string) {
  router.push(`/dashboard/escolas/${hash}/editar`)
}

function confirmarRemover(hash: string, nome: string) {
  confirm.require({
    group: 'headless',
    message: `Deseja excluir permanentemente "${nome}"? Esta ação não pode ser desfeita.`,
    header: 'Excluir escola',
    icon: 'pi pi-trash',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.remover(hash)
        toast.add({ severity: 'success', summary: 'Excluída', detail: `"${nome}" foi excluída.`, life: 3000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível excluir a escola.', life: 3000 })
      }
    },
  })
}

function confirmarToggle(hash: string, nome: string, ativo: boolean) {
  confirm.require({
    group: 'headless',
    message: ativo ? `Desativar "${nome}"?` : `Reativar "${nome}"?`,
    header: ativo ? 'Desativar escola' : 'Reativar escola',
    icon: ativo ? 'pi pi-ban' : 'pi pi-check-circle',
    acceptLabel: ativo ? 'Desativar' : 'Reativar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.toggleAtivo(hash)
        toast.add({
          severity: ativo ? 'warn' : 'success',
          summary: ativo ? 'Desativada' : 'Reativada',
          detail: `"${nome}" foi ${ativo ? 'desativada' : 'reativada'}.`,
          life: 3000,
        })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível alterar o status.', life: 3000 })
      }
    },
  })
}
</script>

<template>
  <div class="escolas">
    <!-- Header -->
    <div class="escolas__header">
      <div>
        <h1 class="escolas__title">Escolas</h1>
        <p class="escolas__subtitle">
          {{ totais.ativas }} escola{{ totais.ativas !== 1 ? 's' : '' }} ativa{{ totais.ativas !== 1 ? 's' : '' }} ·
          {{ totais.alunos.toLocaleString('pt-BR') }} alunos matriculados
        </p>
      </div>
      <Button
        label="Nova escola"
        icon="pi pi-plus"
        @click="router.push('/dashboard/escolas/nova')"
      />
    </div>

    <!-- Filtros -->
    <div class="escolas__filtros">
      <div class="escolas__search">
        <i class="pi pi-search escolas__search-icon" />
        <InputText
          v-model="busca"
          placeholder="Buscar por nome, código, bairro ou diretor..."
          class="escolas__search-input"
          @input="resetarPagina"
        />
      </div>
      <Select
        v-model="filtroEtapa"
        :options="opcoesEtapa"
        optionLabel="label"
        optionValue="value"
        class="escolas__select"
        @change="resetarPagina"
      />
      <Select
        v-model="filtroStatus"
        :options="opcoesStatus"
        optionLabel="label"
        optionValue="value"
        class="escolas__select"
        @change="resetarPagina"
      />
    </div>

    <!-- Tabela -->
    <div class="escolas__table-wrap">
      <table class="escolas__table">
        <thead>
          <tr>
            <th>Escola</th>
            <th>Cód. interno</th>
            <th>INEP</th>
            <th>Tipo</th>
            <th>Etapa</th>
            <th>Bairro</th>
            <th>Diretor(a)</th>
            <th>Alunos</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="paginado.length === 0">
            <td colspan="10" class="escolas__empty">
              <i class="pi pi-building" />
              <span>Nenhuma escola encontrada</span>
            </td>
          </tr>
          <tr
            v-for="e in paginado"
            :key="e.hash"
            :class="{ 'is-inativa': e.status === 'inactive' }"
          >
            <td>
              <div class="escolas__nome-cell">
                <div class="escolas__icon-wrap">
                  <i class="pi pi-building" />
                </div>
                <div>
                  <p class="escolas__nome" :title="e.nome">{{ e.nome }}</p>
                  <p class="escolas__endereco" :title="e.endereco ?? undefined">{{ e.endereco ?? '—' }}</p>
                </div>
              </div>
            </td>
            <td>
              <span class="escolas__codigo">{{ e.escola_code }}</span>
            </td>
            <td>
              <span v-if="e.inep_code" class="escolas__codigo escolas__codigo--inep">{{ e.inep_code }}</span>
              <span v-else class="escolas__sem-inep">—</span>
            </td>
            <td>
              <span
                class="escolas__badge"
                :style="{ color: tipoVisual(e.tipo_nome).color, background: tipoVisual(e.tipo_nome).bg }"
              >
                {{ tipoVisual(e.tipo_nome).label }}
              </span>
            </td>
            <td>
              <span
                class="escolas__badge"
                :style="{ color: etapaVisual(e.etapa_nome).color, background: etapaVisual(e.etapa_nome).bg }"
              >
                {{ etapaVisual(e.etapa_nome).label }}
              </span>
            </td>
            <td class="escolas__meta" :title="e.regiao ?? undefined">{{ e.regiao ?? '—' }}</td>
            <td class="escolas__meta" :title="e.gestor ?? undefined">{{ e.gestor ?? '—' }}</td>
            <td class="escolas__alunos">{{ Number(e.total_estudantes).toLocaleString('pt-BR') }}</td>
            <td>
              <span :class="['escolas__status', e.status === 'active' ? 'is-ativa' : 'is-inativa-badge']">
                {{ e.status === 'active' ? 'Ativa' : 'Inativa' }}
              </span>
            </td>
            <td>
              <div class="escolas__acoes">
                <Button
                  v-tooltip.top="'Editar escola'"
                  icon="pi pi-pencil"
                  text rounded severity="secondary"
                  @click="editarEscola(e.hash)"
                />
                <Button
                  v-tooltip.top="e.status === 'active' ? 'Desativar' : 'Reativar'"
                  :icon="e.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'"
                  text rounded
                  :severity="e.status === 'active' ? 'warn' : 'success'"
                  @click="confirmarToggle(e.hash, e.nome, e.status === 'active')"
                />
                <Button
                  v-tooltip.top="'Excluir escola'"
                  icon="pi pi-trash"
                  text rounded severity="danger"
                  @click="confirmarRemover(e.hash, e.nome)"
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
      class="escolas__paginacao-prime"
    />
  </div>
</template>

<style scoped>
.escolas {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.escolas__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.escolas__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.escolas__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

.escolas__filtros {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.escolas__search {
  position: relative;
  flex: 1;
  min-width: 260px;
}

.escolas__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.escolas__search-input {
  width: 100%;
  padding-left: 36px !important;
}

.escolas__select {
  min-width: 180px;
}

.escolas__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.escolas__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.escolas__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.escolas__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.escolas__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.escolas__table tbody tr:last-child { border-bottom: none; }
.escolas__table tbody tr:hover { background: #F9FAFB; }
.escolas__table tbody tr.is-inativa { opacity: 0.55; }

.escolas__table td {
  padding: 13px 16px;
  color: #374151;
  vertical-align: middle;
}

.escolas__nome-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.escolas__icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  background: #F3F4F6;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  color: #6B7280;
  flex-shrink: 0;
}

.escolas__nome {
  font-weight: 600;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 280px;
}

.escolas__endereco {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 1px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 280px;
}

.escolas__codigo {
  font-family: monospace;
  font-size: 12px;
  font-weight: 600;
  background: #F3F4F6;
  color: #374151;
  padding: 3px 8px;
  border-radius: 6px;
}

.escolas__codigo--inep {
  background: #EFF6FF;
  color: #1D4ED8;
}

.escolas__sem-inep {
  color: #D1D5DB;
  font-size: 13px;
}

.escolas__badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.escolas__meta {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 200px;
}

.escolas__alunos {
  font-weight: 600;
  color: #111827;
  text-align: right;
  white-space: nowrap;
}

.escolas__status {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.escolas__status.is-ativa { background: #D1FAE5; color: #065F46; }
.escolas__status.is-inativa-badge { background: #F3F4F6; color: #9CA3AF; }

.escolas__acoes {
  display: flex;
  align-items: center;
  gap: 2px;
}

.escolas__paginacao-prime {
  background: transparent;
  border: none;
  padding: 0;
}

.escolas__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.escolas__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}
</style>
