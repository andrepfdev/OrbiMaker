<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import Dialog from 'primevue/dialog'
import { useEventosStore } from '@/stores/eventos'
import { api } from '@/services/api'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const store = useEventosStore()

const busca = ref('')
const filtroStatus = ref('todos')
const filtroModalidade = ref('todos')
const paginaAtual = ref(1)
const POR_PAGINA = 8

const opcoesStatus = [
  { label: 'Todos os status', value: 'todos' },
  { label: 'Publicados', value: 'publicado' },
  { label: 'Rascunhos', value: 'rascunho' },
]

const opcoesModalidade = [
  { label: 'Todas as modalidades', value: 'todos' },
  { label: 'Presencial', value: 'presencial' },
  { label: 'Online', value: 'online' },
  { label: 'Híbrido', value: 'hibrido' },
]

const modalidadeConfig: Record<string, { label: string; color: string; bg: string }> = {
  presencial: { label: 'Presencial', color: '#065F46', bg: '#D1FAE5' },
  online: { label: 'Online', color: '#1D4ED8', bg: '#EFF6FF' },
  hibrido: { label: 'Híbrido', color: '#92400E', bg: '#FEF3C7' },
}

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  const d = new Date(dt)
  return d.toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const listaFiltrada = computed(() =>
  store.eventos.filter((e) => {
    const q = busca.value.toLowerCase()
    const matchBusca = !q || e.titulo.toLowerCase().includes(q) || (e.local ?? '').toLowerCase().includes(q)
    const matchStatus = filtroStatus.value === 'todos' || e.status === filtroStatus.value
    const matchModalidade = filtroModalidade.value === 'todos' || e.modalidade === filtroModalidade.value
    return matchBusca && matchStatus && matchModalidade
  }),
)

const paginado = computed(() => {
  const i = (paginaAtual.value - 1) * POR_PAGINA
  return listaFiltrada.value.slice(i, i + POR_PAGINA)
})

const totais = computed(() => ({
  total: store.eventos.length,
  publicados: store.eventos.filter((e) => e.status === 'publicado').length,
}))

onMounted(async () => {
  await store.carregarEventosAdmin()
})

function resetarPagina() {
  paginaAtual.value = 1
}

function confirmarRemover(hash: string, titulo: string) {
  confirm.require({
    group: 'headless',
    message: `Deseja remover permanentemente "${titulo}"?`,
    header: 'Remover evento',
    icon: 'pi pi-trash',
    acceptLabel: 'Remover',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.remover(hash)
        toast.add({ severity: 'success', summary: 'Removido', detail: `"${titulo}" foi removido.`, life: 3000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover o evento.', life: 3000 })
      }
    },
  })
}

// --- Notificação ---
const dialogNotificar = ref(false)
const notifEvento = ref<{ hash: string; titulo: string } | null>(null)
const notifCanal = ref<string>('email')
const notifDestinatarios = ref<string>('todos')
const notifCarregando = ref(false)

const opcoesCanal = [
  { label: 'E-mail', value: 'email' },
  { label: 'WhatsApp', value: 'whatsapp' },
  { label: 'Ambos (e-mail + WhatsApp)', value: 'ambos' },
]

const opcoesDestinatarios = [
  { label: 'Todos os professores ativos', value: 'todos' },
  { label: 'Apenas inscritos neste evento', value: 'inscritos' },
]

function abrirDialogNotificar(hash: string, titulo: string) {
  notifEvento.value = { hash, titulo }
  notifCanal.value = 'email'
  notifDestinatarios.value = 'todos'
  dialogNotificar.value = true
}

async function dispararNotificacao() {
  if (!notifEvento.value) return
  notifCarregando.value = true
  try {
    const res = await api.post<{ message: string; resultado: { total: number; enviados: number; falhas: number } }>(
      `/eventos/${notifEvento.value.hash}/notificar`,
      { canal: notifCanal.value, destinatarios: notifDestinatarios.value },
    )
    toast.add({
      severity: res.resultado.falhas > 0 ? 'warn' : 'success',
      summary: 'Disparo concluído',
      detail: `✅ ${res.resultado.enviados} enviados · ❌ ${res.resultado.falhas} falhas (de ${res.resultado.total} destinatários)`,
      life: 6000,
    })
    dialogNotificar.value = false
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível disparar as notificações.', life: 4000 })
  } finally {
    notifCarregando.value = false
  }
}

function confirmarToggleStatus(hash: string, titulo: string, publicado: boolean) {
  confirm.require({
    group: 'headless',
    message: publicado ? `Despublicar "${titulo}"?` : `Publicar "${titulo}"?`,
    header: publicado ? 'Despublicar evento' : 'Publicar evento',
    icon: publicado ? 'pi pi-eye-slash' : 'pi pi-send',
    acceptLabel: publicado ? 'Despublicar' : 'Publicar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.toggleStatus(hash)
        toast.add({
          severity: publicado ? 'warn' : 'success',
          summary: publicado ? 'Despublicado' : 'Publicado',
          detail: `"${titulo}" foi ${publicado ? 'movido para rascunho' : 'publicado'}.`,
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
  <div class="eventos">
    <!-- Header -->
    <div class="eventos__header">
      <div>
        <h1 class="eventos__title">Eventos</h1>
        <p class="eventos__subtitle">
          {{ totais.publicados }} publicado{{ totais.publicados !== 1 ? 's' : '' }} ·
          {{ totais.total }} no total
        </p>
      </div>
      <Button
        label="Novo evento"
        icon="pi pi-plus"
        @click="router.push('/dashboard/eventos/novo')"
      />
    </div>

    <!-- Filtros -->
    <div class="eventos__filtros">
      <div class="eventos__search">
        <i class="pi pi-search eventos__search-icon" />
        <InputText
          v-model="busca"
          placeholder="Buscar por título ou local..."
          class="eventos__search-input"
          @input="resetarPagina"
        />
      </div>
      <Select
        v-model="filtroStatus"
        :options="opcoesStatus"
        optionLabel="label"
        optionValue="value"
        class="eventos__select"
        @change="resetarPagina"
      />
      <Select
        v-model="filtroModalidade"
        :options="opcoesModalidade"
        optionLabel="label"
        optionValue="value"
        class="eventos__select"
        @change="resetarPagina"
      />
    </div>

    <!-- Tabela -->
    <div class="eventos__table-wrap">
      <table class="eventos__table">
        <thead>
          <tr>
            <th>Evento</th>
            <th>Modalidade</th>
            <th>Data</th>
            <th>Inscritos / Vagas</th>
            <th>Carga</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="paginado.length === 0">
            <td colspan="7" class="eventos__empty">
              <i class="pi pi-calendar" />
              <span>Nenhum evento encontrado</span>
            </td>
          </tr>
          <tr v-for="e in paginado" :key="e.hash">
            <td>
              <div class="eventos__nome-cell">
                <div class="eventos__icon-wrap">
                  <i class="pi pi-calendar" />
                </div>
                <div>
                  <p class="eventos__nome">{{ e.titulo }}</p>
                  <p class="eventos__local">{{ e.local ?? '—' }}</p>
                </div>
              </div>
            </td>
            <td>
              <span
                class="eventos__badge"
                :style="{
                  color: modalidadeConfig[e.modalidade]?.color ?? '#6B7280',
                  background: modalidadeConfig[e.modalidade]?.bg ?? '#F3F4F6',
                }"
              >
                {{ modalidadeConfig[e.modalidade]?.label ?? e.modalidade }}
              </span>
            </td>
            <td class="eventos__meta">
              <span>{{ formatarData(e.data_inicio) }}</span>
              <br />
              <span class="eventos__data-fim">até {{ formatarData(e.data_fim) }}</span>
            </td>
            <td class="eventos__meta eventos__vagas">
              <span class="eventos__inscritos">{{ e.inscritos ?? 0 }}</span>
              <span class="eventos__vagas-sep"> / </span>
              <span>{{ e.vagas ?? '∞' }}</span>
            </td>
            <td class="eventos__meta">
              {{ e.carga_horaria ? `${e.carga_horaria}h` : '—' }}
            </td>
            <td>
              <span :class="['eventos__status', e.status === 'publicado' ? 'is-publicado' : 'is-rascunho']">
                {{ e.status === 'publicado' ? 'Publicado' : 'Rascunho' }}
              </span>
            </td>
            <td>
              <div class="eventos__acoes">
                <Button
                  v-tooltip.top="'Editar evento'"
                  icon="pi pi-pencil"
                  text rounded severity="secondary"
                  @click="router.push(`/dashboard/eventos/${e.hash}/editar`)"
                />
                <Button
                  v-tooltip.top="'Gerenciar inscritos e presença'"
                  icon="pi pi-users"
                  text rounded severity="secondary"
                  @click="router.push(`/dashboard/eventos/${e.hash}/inscritos`)"
                />
                <Button
                  v-tooltip.top="'Notificar professores'"
                  icon="pi pi-send"
                  text rounded
                  :severity="e.status === 'publicado' ? 'info' : 'secondary'"
                  :disabled="e.status !== 'publicado'"
                  @click="abrirDialogNotificar(e.hash, e.titulo)"
                />
                <Button
                  v-tooltip.top="e.status === 'publicado' ? 'Despublicar' : 'Publicar'"
                  :icon="e.status === 'publicado' ? 'pi pi-eye' : 'pi pi-eye-slash'"
                  text rounded
                  :severity="e.status === 'publicado' ? 'success' : 'warn'"
                  @click="confirmarToggleStatus(e.hash, e.titulo, e.status === 'publicado')"
                />
                <Button
                  v-tooltip.top="'Remover evento'"
                  icon="pi pi-trash"
                  text rounded severity="danger"
                  @click="confirmarRemover(e.hash, e.titulo)"
                />
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Dialog: Notificar Professores -->
    <Dialog
      v-model:visible="dialogNotificar"
      header="Notificar Professores"
      :style="{ width: '460px' }"
      modal
    >
      <div class="notif-dialog">
        <p class="notif-dialog__evento" :title="notifEvento?.titulo ?? undefined">
          <i class="pi pi-calendar" />
          <span class="notif-dialog__evento-texto">{{ notifEvento?.titulo }}</span>
        </p>

        <div class="notif-dialog__field">
          <label class="notif-dialog__label">Canal de envio</label>
          <Select
            v-model="notifCanal"
            :options="opcoesCanal"
            optionLabel="label"
            optionValue="value"
            class="w-full"
          />
        </div>

        <div class="notif-dialog__field">
          <label class="notif-dialog__label">Destinatários</label>
          <Select
            v-model="notifDestinatarios"
            :options="opcoesDestinatarios"
            optionLabel="label"
            optionValue="value"
            class="w-full"
          />
        </div>

        <div v-if="notifCanal === 'whatsapp' || notifCanal === 'ambos'" class="notif-dialog__aviso">
          <i class="pi pi-exclamation-triangle" />
          <span>Envios via WhatsApp usam intervalos aleatórios de 10–20s entre cada mensagem para evitar bloqueio do número.</span>
        </div>
      </div>

      <template #footer>
        <Button
          label="Cancelar"
          severity="secondary"
          text
          :disabled="notifCarregando"
          @click="dialogNotificar = false"
        />
        <Button
          label="Disparar"
          icon="pi pi-send"
          :loading="notifCarregando"
          @click="dispararNotificacao"
        />
      </template>
    </Dialog>

    <!-- Paginação -->
    <Paginator
      v-if="listaFiltrada.length > POR_PAGINA"
      :rows="POR_PAGINA"
      :totalRecords="listaFiltrada.length"
      :first="(paginaAtual - 1) * POR_PAGINA"
      @page="paginaAtual = $event.page + 1"
      class="eventos__paginacao-prime"
    />
  </div>
</template>

<style scoped>
.eventos {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.eventos__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.eventos__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.eventos__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

.eventos__filtros {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.eventos__search {
  position: relative;
  flex: 1;
  min-width: 260px;
}

.eventos__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.eventos__search-input {
  width: 100%;
  padding-left: 36px !important;
}

.eventos__select {
  min-width: 200px;
}

.eventos__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.eventos__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.eventos__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.eventos__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.eventos__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.eventos__table tbody tr:last-child { border-bottom: none; }
.eventos__table tbody tr:hover { background: #F9FAFB; }

.eventos__table td {
  padding: 13px 16px;
  color: #374151;
  vertical-align: middle;
}

.eventos__nome-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.eventos__icon-wrap {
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

.eventos__nome {
  font-weight: 600;
  color: #111827;
  white-space: nowrap;
  max-width: 280px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.eventos__local {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 1px;
  white-space: nowrap;
}

.eventos__badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.eventos__meta {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
}

.eventos__data-fim {
  font-size: 11px;
  color: #9CA3AF;
}

.eventos__vagas {
  text-align: center;
}

.eventos__inscritos {
  font-weight: 700;
  color: #111827;
}

.eventos__vagas-sep {
  color: #D1D5DB;
}

.eventos__status {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.eventos__status.is-publicado { background: #D1FAE5; color: #065F46; }
.eventos__status.is-rascunho { background: #F3F4F6; color: #9CA3AF; }

.eventos__acoes {
  display: flex;
  align-items: center;
  gap: 2px;
}

.eventos__paginacao-prime {
  background: transparent;
  border: none;
  padding: 0;
}

.eventos__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.eventos__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}

/* Dialog Notificar */
.notif-dialog {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 4px 0 8px;
}

.notif-dialog__evento {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: #111827;
  background: #F9FAFB;
  border: 1px solid #E5E7EB;
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 14px;
}

.notif-dialog__evento-texto {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  min-width: 0;
}

.notif-dialog__evento .pi-calendar {
  flex-shrink: 0;
}

.notif-dialog__field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.notif-dialog__label {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
}

.notif-dialog__aviso {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  background: #FEF3C7;
  border-left: 4px solid #F59E0B;
  border-radius: 4px;
  padding: 10px 12px;
  font-size: 13px;
  color: #92400E;
}

.notif-dialog__aviso .pi {
  flex-shrink: 0;
  margin-top: 1px;
}
</style>
