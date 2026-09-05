<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Dialog from 'primevue/dialog'
import ToggleSwitch from 'primevue/toggleswitch'
import { useMunicipiosStore, type Municipio, type MunicipioFormData } from '@/stores/municipios'

const store = useMunicipiosStore()
const toast = useToast()
const confirm = useConfirm()

const busca = ref('')
const filtroStatus = ref('todos')

const opcoesStatus = [
  { label: 'Todos os status', value: 'todos' },
  { label: 'Ativos', value: 'ativo' },
  { label: 'Inativos', value: 'inativo' },
]

const listaFiltrada = computed(() =>
  store.ordenados.filter((m) => {
    const q = busca.value.toLowerCase()
    const matchBusca =
      !q ||
      m.nome.toLowerCase().includes(q) ||
      m.uf.toLowerCase().includes(q) ||
      (m.secretaria ?? '').toLowerCase().includes(q)
    const matchStatus =
      filtroStatus.value === 'todos' ||
      (filtroStatus.value === 'ativo' && m.status === 'active') ||
      (filtroStatus.value === 'inativo' && m.status === 'inactive')
    return matchBusca && matchStatus
  }),
)

const totalAtivos = computed(() => store.municipios.filter((m) => m.status === 'active').length)

const dialogAberto = ref(false)
const editando = ref<Municipio | null>(null)
const salvando = ref(false)
const form = ref<MunicipioFormData>({ nome: '', uf: '', secretaria: '', ativo: true })

onMounted(() => store.carregar())

function abrirNovo() {
  editando.value = null
  form.value = { nome: '', uf: '', secretaria: '', ativo: true }
  dialogAberto.value = true
}

function abrirEdicao(m: Municipio) {
  editando.value = m
  form.value = { nome: m.nome, uf: m.uf, secretaria: m.secretaria ?? '', ativo: m.status === 'active' }
  dialogAberto.value = true
}

async function salvar() {
  if (!form.value.nome.trim() || form.value.uf.trim().length !== 2) {
    toast.add({ severity: 'warn', summary: 'Preencha nome e UF (2 letras).', life: 3000 })
    return
  }
  salvando.value = true
  try {
    if (editando.value) {
      await store.atualizar(editando.value.hash, form.value)
      toast.add({ severity: 'success', summary: 'Município atualizado.', life: 2000 })
    } else {
      await store.criar(form.value)
      toast.add({ severity: 'success', summary: 'Município criado.', life: 2000 })
    }
    dialogAberto.value = false
  } catch (e) {
    toast.add({ severity: 'error', summary: e instanceof Error ? e.message : 'Erro ao salvar.', life: 4000 })
  } finally {
    salvando.value = false
  }
}

function remover(m: Municipio) {
  confirm.require({
    group: 'headless',
    header: 'Remover município',
    message: `Remover "${m.nome} — ${m.uf}"? Só é possível se não houver escolas vinculadas.`,
    icon: 'pi pi-trash',
    acceptLabel: 'Remover',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.remover(m.hash)
        toast.add({ severity: 'success', summary: 'Município removido.', life: 2000 })
      } catch (e) {
        toast.add({ severity: 'error', summary: e instanceof Error ? e.message : 'Não foi possível remover.', life: 4000 })
      }
    },
  })
}
</script>

<template>
  <div class="municipios">
    <!-- Header -->
    <div class="municipios__header">
      <div>
        <h1 class="municipios__title">Municípios</h1>
        <p class="municipios__subtitle">
          {{ totalAtivos }} município{{ totalAtivos !== 1 ? 's' : '' }} ativo{{ totalAtivos !== 1 ? 's' : '' }} · cada um é um tenant com professores, alunos e escolas próprios
        </p>
      </div>
      <Button label="Novo município" icon="pi pi-plus" @click="abrirNovo" />
    </div>

    <!-- Loading -->
    <div v-if="store.carregando" class="flex items-center justify-center py-20">
      <i class="pi pi-spin pi-spinner text-3xl text-gray-400" />
    </div>
    <div v-else-if="store.erro" class="municipios__erro">{{ store.erro }}</div>

    <template v-else>
      <!-- Filtros -->
      <div class="municipios__filtros">
        <div class="municipios__search">
          <i class="pi pi-search municipios__search-icon" />
          <InputText
            v-model="busca"
            placeholder="Buscar por nome, UF ou secretaria..."
            class="municipios__search-input"
          />
        </div>
        <Select
          v-model="filtroStatus"
          :options="opcoesStatus"
          optionLabel="label"
          optionValue="value"
          class="municipios__select"
        />
      </div>

      <!-- Tabela -->
      <div class="municipios__table-wrap">
        <table class="municipios__table">
          <thead>
            <tr>
              <th>Município</th>
              <th>Secretaria</th>
              <th>Status</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="listaFiltrada.length === 0">
              <td colspan="4" class="municipios__empty">
                <i class="pi pi-map-marker" />
                <span>Nenhum município encontrado</span>
              </td>
            </tr>
            <tr v-for="m in listaFiltrada" :key="m.hash" :class="{ 'is-inativo': m.status !== 'active' }">
              <td>
                <div class="municipios__nome-cell">
                  <div class="municipios__icon-wrap">
                    <i class="pi pi-map-marker" />
                  </div>
                  <div>
                    <p class="municipios__nome">{{ m.nome }}</p>
                    <p class="municipios__uf">{{ m.uf }}</p>
                  </div>
                </div>
              </td>
              <td class="municipios__meta">{{ m.secretaria || '—' }}</td>
              <td>
                <span :class="['municipios__status', m.status === 'active' ? 'is-ativo' : 'is-inativo-badge']">
                  {{ m.status === 'active' ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
              <td>
                <div class="municipios__acoes">
                  <Button
                    v-tooltip.top="'Editar município'"
                    icon="pi pi-pencil"
                    text rounded severity="secondary"
                    @click="abrirEdicao(m)"
                  />
                  <Button
                    v-tooltip.top="'Remover município'"
                    icon="pi pi-trash"
                    text rounded severity="danger"
                    @click="remover(m)"
                  />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <Dialog v-model:visible="dialogAberto" modal :header="editando ? 'Editar município' : 'Novo município'" :style="{ width: '26rem' }">
      <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-semibold text-gray-700">Nome <span class="text-red-500">*</span></label>
          <InputText v-model="form.nome" placeholder="Ex.: Grajaú" class="w-full" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-semibold text-gray-700">UF <span class="text-red-500">*</span></label>
          <InputText v-model="form.uf" placeholder="MA" maxlength="2" class="w-24 uppercase" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-semibold text-gray-700">Secretaria</label>
          <InputText v-model="form.secretaria" placeholder="Secretaria Municipal de Educação de…" class="w-full" />
        </div>
        <div class="flex items-center gap-2">
          <ToggleSwitch v-model="form.ativo" />
          <span class="text-[13px] text-gray-700">Ativo</span>
        </div>
      </div>
      <template #footer>
        <Button label="Cancelar" text @click="dialogAberto = false" />
        <Button :label="salvando ? 'Salvando…' : 'Salvar'" :loading="salvando" @click="salvar" />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.municipios {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.municipios__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.municipios__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.municipios__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

.municipios__erro {
  font-size: 13px;
  color: #DC2626;
}

/* Filtros */
.municipios__filtros {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.municipios__search {
  position: relative;
  flex: 1;
  min-width: 240px;
}

.municipios__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.municipios__search-input {
  width: 100%;
  padding-left: 36px !important;
}

.municipios__select {
  min-width: 180px;
}

/* Tabela */
.municipios__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.municipios__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.municipios__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.municipios__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.municipios__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.municipios__table tbody tr:last-child { border-bottom: none; }
.municipios__table tbody tr:hover { background: #F9FAFB; }
.municipios__table tbody tr.is-inativo { opacity: 0.55; }

.municipios__table td {
  padding: 12px 16px;
  color: #374151;
  vertical-align: middle;
}

.municipios__nome-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.municipios__icon-wrap {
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

.municipios__nome {
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.municipios__uf {
  font-size: 12px;
  color: #9CA3AF;
  margin: 1px 0 0;
}

.municipios__meta {
  color: #6B7280;
  font-size: 13px;
}

.municipios__status {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.municipios__status.is-ativo { background: #D1FAE5; color: #065F46; }
.municipios__status.is-inativo-badge { background: #F3F4F6; color: #9CA3AF; }

.municipios__acoes {
  display: flex;
  align-items: center;
  gap: 2px;
}

.municipios__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.municipios__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}
</style>
