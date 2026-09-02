<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useAuditLogsStore, type AuditoriaFiltros, type AuditLog } from '@/stores/auditLogs'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Calendar from 'primevue/calendar'
import Tag from 'primevue/tag'
import Dialog from 'primevue/dialog'
import Skeleton from 'primevue/skeleton'

const store = useAuditLogsStore()

const busca = ref('')
const filtroUsuario = ref<number | string>('todos')
const filtroAcao = ref<string>('todas')
const filtroEntidade = ref<string>('todas')
const filtroDataInicio = ref<Date | null>(null)
const filtroDataFim = ref<Date | null>(null)

const dialogDetalheVisivel = ref(false)
const logSelecionado = ref<AuditLog | null>(null)

const opcoesAcao = [
  { label: 'Todas as ações', value: 'todas' },
  { label: 'Criação', value: 'create' },
  { label: 'Atualização', value: 'update' },
  { label: 'Exclusão', value: 'delete' },
]

const entidadesDisponiveis = computed(() => {
  const set = new Set(store.logs.map((l) => l.entidade))
  return [
    { label: 'Todas as entidades', value: 'todas' },
    ...[...set].map((e) => ({ label: e.charAt(0).toUpperCase() + e.slice(1), value: e })),
  ]
})

const opcoesUsuarios = computed(() => {
  return [
    { label: 'Todos os usuários', value: 'todos' },
    ...store.usuarios.map((u) => ({
      label: `${u.name} (${u.email})`,
      value: u.hash,
    })),
  ]
})

function formatarData(data: string | null): string {
  if (!data) return '—'
  const d = new Date(data + 'Z')
  return d.toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  })
}

function acaoMeta(acao: string): { label: string; cssClass: string } {
  const map: Record<string, { label: string; cssClass: string }> = {
    create: { label: 'Criação', cssClass: 'audit__tag--create' },
    update: { label: 'Atualização', cssClass: 'audit__tag--update' },
    delete: { label: 'Exclusão', cssClass: 'audit__tag--delete' },
  }
  return map[acao] ?? { label: acao, cssClass: '' }
}

const ENTIDADE_LABELS: Record<string, string> = {
  disparo_logs: 'Notificações',
  audit_logs: 'Auditoria',
  banners: 'Banners',
  noticias: 'Notícias',
  eventos: 'Eventos',
  jornadas: 'Jornadas',
  missoes: 'Missões',
  materiais: 'Materiais',
  avaliacoes: 'Avaliações',
  questoes: 'Questões',
  alternativas: 'Alternativas',
  users: 'Usuários',
  escolas: 'Escolas',
  configuracoes: 'Configurações',
}

function entidadeLabel(entidade: string): string {
  return ENTIDADE_LABELS[entidade] ?? entidade.charAt(0).toUpperCase() + entidade.slice(1)
}

function iniciais(nome: string | null): string {
  if (!nome) return '??'
  return nome
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p?.[0]?.toUpperCase() ?? '')
    .join('')
}

function abrirDetalhes(log: AuditLog) {
  logSelecionado.value = log
  dialogDetalheVisivel.value = true
}

function aplicarFiltros() {
  const filtros: AuditoriaFiltros = {
    page: 1,
    per_page: 20,
  }
  if (busca.value) filtros.busca = busca.value
  if (filtroUsuario.value !== 'todos') filtros.usuarioHash = filtroUsuario.value as string
  if (filtroAcao.value !== 'todas') filtros.acao = filtroAcao.value
  if (filtroEntidade.value !== 'todas') filtros.entidade = filtroEntidade.value
  if (filtroDataInicio.value) {
    filtros.data_inicio = filtroDataInicio.value.toISOString().split('T')[0]
  }
  if (filtroDataFim.value) {
    filtros.data_fim = filtroDataFim.value.toISOString().split('T')[0]
  }
  store.fetchLogs(filtros)
}

function irParaPagina(page: number) {
  const filtros: AuditoriaFiltros = {
    page,
    per_page: store.pager.per_page,
  }
  if (busca.value) filtros.busca = busca.value
  if (filtroUsuario.value !== 'todos') filtros.usuarioHash = filtroUsuario.value as string
  if (filtroAcao.value !== 'todas') filtros.acao = filtroAcao.value
  if (filtroEntidade.value !== 'todas') filtros.entidade = filtroEntidade.value
  if (filtroDataInicio.value) {
    filtros.data_inicio = filtroDataInicio.value.toISOString().split('T')[0]
  }
  if (filtroDataFim.value) {
    filtros.data_fim = filtroDataFim.value.toISOString().split('T')[0]
  }
  store.fetchLogs(filtros)
}

function limparFiltros() {
  busca.value = ''
  filtroUsuario.value = 'todos'
  filtroAcao.value = 'todas'
  filtroEntidade.value = 'todas'
  filtroDataInicio.value = null
  filtroDataFim.value = null
  store.fetchLogs({ page: 1, per_page: 20 })
}

// Debounce na busca
let debounceTimer: ReturnType<typeof setTimeout> | null = null
watch(busca, () => {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    const filtros: AuditoriaFiltros = {
      page: 1,
      per_page: store.pager.per_page,
      busca: busca.value,
    }
    if (filtroUsuario.value !== 'todos') filtros.usuarioHash = filtroUsuario.value as string
    if (filtroAcao.value !== 'todas') filtros.acao = filtroAcao.value
    if (filtroEntidade.value !== 'todas') filtros.entidade = filtroEntidade.value
    if (filtroDataInicio.value) {
      filtros.data_inicio = filtroDataInicio.value.toISOString().split('T')[0]
    }
    if (filtroDataFim.value) {
      filtros.data_fim = filtroDataFim.value.toISOString().split('T')[0]
    }
    store.fetchLogs(filtros)
  }, 400)
})

onMounted(() => {
  store.fetchLogs({ page: 1, per_page: 20 })
})
</script>

<template>
  <div class="audit">
    <!-- Header -->
    <div class="audit__header">
      <div>
        <h1 class="audit__title">Logs de Auditoria</h1>
        <p class="audit__subtitle">
          {{ store.pager.total }} registros — acompanhamento de ações de todos os usuários
        </p>
      </div>
    </div>

    <!-- Filtros -->
    <div class="audit__filtros">
      <div class="audit__search">
        <i class="pi pi-search audit__search-icon" />
        <InputText
          v-model="busca"
          placeholder="Buscar por nome ou e-mail do usuário..."
          class="audit__search-input"
        />
      </div>
      <Select
        v-model="filtroUsuario"
        :options="opcoesUsuarios"
        optionLabel="label"
        optionValue="value"
        placeholder="Filtrar por usuário"
        class="audit__select audit__select--hidden"
        @change="aplicarFiltros"
      />
      <Select
        v-model="filtroAcao"
        :options="opcoesAcao"
        optionLabel="label"
        optionValue="value"
        placeholder="Filtrar por ação"
        class="audit__select"
        @change="aplicarFiltros"
      />
      <Select
        v-model="filtroEntidade"
        :options="entidadesDisponiveis"
        optionLabel="label"
        optionValue="value"
        placeholder="Filtrar por entidade"
        class="audit__select"
        @change="aplicarFiltros"
      />
      <div class="audit__datas">
        <Calendar
          v-model="filtroDataInicio"
          placeholder="Data inicial"
          dateFormat="dd/mm/yy"
          showIcon
          class="audit__calendar"
          @date-select="aplicarFiltros"
        />
        <Calendar
          v-model="filtroDataFim"
          placeholder="Data final"
          dateFormat="dd/mm/yy"
          showIcon
          class="audit__calendar"
          @date-select="aplicarFiltros"
        />
      </div>
      <Button
        label="Limpar filtros"
        icon="pi pi-filter-slash"
        text
        severity="secondary"
        class="audit__btn-limpar"
        @click="limparFiltros"
      />
    </div>

    <!-- Skeleton -->
    <div v-if="store.loading" class="audit__table-wrap">
      <table class="audit__table">
        <thead>
          <tr>
            <th>Usuário</th>
            <th>Ação</th>
            <th>Entidade</th>
            <th>ID Registro</th>
            <th>IP</th>
            <th>Data/Hora</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="n in 10" :key="n" class="audit__skeleton-row">
            <!-- Usuário -->
            <td>
              <div class="audit__user-cell">
                <Skeleton shape="circle" size="34px" />
                <div class="audit__skeleton-user-info">
                  <Skeleton width="120px" height="13px" class="mb-2" />
                  <Skeleton width="80px" height="11px" />
                </div>
              </div>
            </td>
            <!-- Ação -->
            <td><Skeleton width="72px" height="22px" border-radius="12px" /></td>
            <!-- Entidade -->
            <td><Skeleton width="110px" height="13px" /></td>
            <!-- ID Registro -->
            <td><Skeleton width="32px" height="13px" /></td>
            <!-- IP -->
            <td><Skeleton width="90px" height="13px" /></td>
            <!-- Data/Hora -->
            <td><Skeleton width="130px" height="13px" /></td>
            <!-- Ações -->
            <td><Skeleton shape="circle" size="30px" /></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Erro -->
    <div v-else-if="store.error" class="audit__erro">
      <i class="pi pi-exclamation-triangle" />
      <span>{{ store.error }}</span>
      <Button label="Tentar novamente" icon="pi pi-refresh" @click="aplicarFiltros" />
    </div>

    <!-- Tabela -->
    <div v-else class="audit__table-wrap">
      <table class="audit__table">
        <thead>
          <tr>
            <th>Usuário</th>
            <th>Ação</th>
            <th>Entidade</th>
            <th>ID Registro</th>
            <th>IP</th>
            <th>Data/Hora</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="store.logs.length === 0">
            <td colspan="7" class="audit__empty">
              <i class="pi pi-file-edit" />
              <span>Nenhum log encontrado</span>
            </td>
          </tr>
          <tr v-for="log in store.logs" :key="log.hash">
            <!-- Usuário -->
            <td>
              <div class="audit__user-cell">
                <div class="audit__avatar">{{ iniciais(log.usuario_nome) }}</div>
                <div>
                  <span class="audit__nome">{{ log.usuario_nome ?? 'Desconhecido' }}</span>
                  <span class="audit__email">{{ log.usuario_email ?? '—' }}</span>
                </div>
              </div>
            </td>
            <!-- Ação -->
            <td>
              <Tag
                :value="acaoMeta(log.acao).label"
                class="audit__tag"
                :class="acaoMeta(log.acao).cssClass"
              />
            </td>
            <!-- Entidade -->
            <td class="audit__entidade">{{ entidadeLabel(log.entidade) }}</td>
            <!-- ID Registro -->
            <td class="audit__entidade-id">#{{ log.entidadeHash }}</td>
            <!-- IP -->
            <td class="audit__ip">{{ log.ip ?? '—' }}</td>
            <!-- Data -->
            <td class="audit__data">{{ formatarData(log.created_at) }}</td>
            <!-- Ações -->
            <td>
              <Button
                icon="pi pi-eye"
                text
                rounded
                severity="secondary"
                title="Ver detalhes"
                @click="abrirDetalhes(log)"
              />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Paginação -->
    <div v-if="!store.loading && store.pager.total_pages > 1" class="audit__paginacao">
      <Button
        icon="pi pi-chevron-left"
        text
        rounded
        severity="secondary"
        :disabled="store.pager.page === 1"
        @click="irParaPagina(store.pager.page - 1)"
      />
      <span class="audit__pagina-info">
        Página {{ store.pager.page }} de {{ store.pager.total_pages }}
        <span class="audit__total">({{ store.pager.total }} logs)</span>
      </span>
      <Button
        icon="pi pi-chevron-right"
        text
        rounded
        severity="secondary"
        :disabled="store.pager.page === store.pager.total_pages"
        @click="irParaPagina(store.pager.page + 1)"
      />
    </div>

    <!-- Dialog: Detalhes do log -->
    <Dialog
      v-model:visible="dialogDetalheVisivel"
      header="Detalhes do Log"
      :style="{ width: '600px' }"
      modal
    >
      <div v-if="logSelecionado" class="dialog-detalhe">
        <div class="dialog-detalhe__section">
          <h3 class="dialog-detalhe__label">Usuário</h3>
          <div class="dialog-detalhe__user">
            <div class="audit__avatar">{{ iniciais(logSelecionado.usuario_nome) }}</div>
            <div>
              <p class="dialog-detalhe__nome">{{ logSelecionado.usuario_nome ?? 'Desconhecido' }}</p>
              <p class="dialog-detalhe__email">{{ logSelecionado.usuario_email ?? '—' }}</p>
            </div>
          </div>
        </div>

        <div class="dialog-detalhe__grid">
          <div>
            <h3 class="dialog-detalhe__label">Ação</h3>
            <Tag
              :value="acaoMeta(logSelecionado.acao).label"
              class="audit__tag"
              :class="acaoMeta(logSelecionado.acao).cssClass"
            />
          </div>
          <div>
            <h3 class="dialog-detalhe__label">Entidade</h3>
            <p>{{ entidadeLabel(logSelecionado.entidade) }} (#{{ logSelecionado.entidadeHash }})</p>
          </div>
          <div>
            <h3 class="dialog-detalhe__label">IP</h3>
            <p>{{ logSelecionado.ip ?? '—' }}</p>
          </div>
          <div>
            <h3 class="dialog-detalhe__label">Data/Hora</h3>
            <p>{{ formatarData(logSelecionado.created_at) }}</p>
          </div>
        </div>

        <div v-if="logSelecionado.user_agent">
          <h3 class="dialog-detalhe__label">User Agent</h3>
          <p class="dialog-detalhe__ua">{{ logSelecionado.user_agent }}</p>
        </div>

        <div v-if="logSelecionado.dados_antes || logSelecionado.dados_depois">
          <h3 class="dialog-detalhe__label">Dados</h3>
          <div class="dialog-detalhe__diff">
            <div v-if="logSelecionado.dados_antes" class="dialog-detalhe__diff-col">
              <h4>Antes</h4>
              <pre class="dialog-detalhe__json">{{ JSON.stringify(logSelecionado.dados_antes, null, 2) }}</pre>
            </div>
            <div v-if="logSelecionado.dados_depois" class="dialog-detalhe__diff-col">
              <h4>Depois</h4>
              <pre class="dialog-detalhe__json">{{ JSON.stringify(logSelecionado.dados_depois, null, 2) }}</pre>
            </div>
          </div>
        </div>
      </div>
      <template #footer>
        <Button label="Fechar" severity="secondary" @click="dialogDetalheVisivel = false" />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.audit {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.audit__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.audit__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.audit__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

/* Filtros */
.audit__filtros {
  display: flex;
  gap: 10px;
  flex-wrap: nowrap;
  align-items: center;
}

.audit__search {
  position: relative;
  flex: 1;
  min-width: 220px;
}

.audit__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 13px;
  pointer-events: none;
  z-index: 1;
}

.audit__search-input {
  width: 100%;
}

.audit__search-input, .audit__search-input :deep(input) {
  height: 42px !important;
  font-size: 15px !important;
  padding-left: 36px !important;
}

.audit__select {
  width: 220px;
}
.audit__calendar {
  /* flex: 0 0 auto; */
  min-width: 100px;
  max-width: 180px;
}

.audit__datas {
  display: flex;
  gap: 10px;
}


.audit__select--hidden {
  display: none;
}

/* Loading / Erro */
.audit__loading,
.audit__erro {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 48px 16px;
  justify-content: center;
  color: #9CA3AF;
  font-size: 15px;
}

.audit__erro {
  color: #DC2626;
}

.audit__erro i {
  font-size: 24px;
}

/* Tabela */
.audit__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.audit__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.audit__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.audit__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.audit__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.audit__table tbody tr:last-child {
  border-bottom: none;
}

.audit__table tbody tr:hover {
  background: #F9FAFB;
}

.audit__table td {
  padding: 12px 16px;
  color: #374151;
  vertical-align: middle;
}

/* User cell */
.audit__user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.audit__avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #E5E7EB;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  color: #374151;
  flex-shrink: 0;
}

.audit__nome {
  font-weight: 500;
  color: #111827;
  white-space: nowrap;
  display: block;
}

.audit__email {
  color: #9CA3AF;
  font-size: 12px;
  white-space: nowrap;
  display: block;
}

.audit__tag {
  font-size: 11px;
  font-weight: 600;
}

.audit__tag--create {
  background: #D1FAE5 !important;
  color: #065F46 !important;
}

.audit__tag--update {
  background: #DBEAFE !important;
  color: #1E40AF !important;
}

.audit__tag--delete {
  background: #FEE2E2 !important;
  color: #991B1B !important;
}

.audit__entidade {
  font-weight: 500;
  color: #374151;
}

.audit__entidade-id {
  color: #6B7280;
  font-family: monospace;
  font-size: 13px;
}

.audit__ip {
  color: #9CA3AF;
  font-size: 13px;
  font-family: monospace;
}

.audit__data {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
}

/* Skeleton */
.audit__skeleton-row td {
  padding: 13px 16px;
  vertical-align: middle;
}

.audit__skeleton-user-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

/* Empty */
.audit__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.audit__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}

/* Paginação */
.audit__paginacao {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
}

.audit__pagina-info {
  font-size: 14px;
  color: #374151;
}

.audit__total {
  color: #9CA3AF;
  font-size: 13px;
}

/* Dialog */
.dialog-detalhe {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 4px 0;
}

.dialog-detalhe__section {
  border-bottom: 1px solid #EAECF0;
  padding-bottom: 16px;
}

.dialog-detalhe__label {
  font-size: 11px;
  font-weight: 700;
  color: #9CA3AF;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin: 0 0 8px;
}

.dialog-detalhe__user {
  display: flex;
  align-items: center;
  gap: 12px;
}

.dialog-detalhe__nome {
  font-weight: 600;
  color: #111827;
  font-size: 15px;
  margin: 0;
}

.dialog-detalhe__email {
  color: #6B7280;
  font-size: 13px;
  margin: 2px 0 0;
}

.dialog-detalhe__grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.dialog-detalhe__grid p {
  margin: 0;
  font-size: 14px;
  color: #374151;
}

.dialog-detalhe__ua {
  font-size: 12px;
  color: #6B7280;
  word-break: break-all;
  margin: 0;
}

.dialog-detalhe__diff {
  display: flex;
  gap: 16px;
}

.dialog-detalhe__diff-col {
  flex: 1;
}

.dialog-detalhe__diff-col h4 {
  font-size: 12px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  margin: 0 0 8px;
}

.dialog-detalhe__json {
  background: #F9FAFB;
  border: 1px solid #EAECF0;
  border-radius: 8px;
  padding: 12px;
  font-size: 12px;
  line-height: 1.5;
  color: #374151;
  overflow-x: auto;
  margin: 0;
  max-height: 300px;
  overflow-y: auto;
}

@media (max-width: 768px) {
  .audit__filtros {
    flex-direction: column;
    align-items: stretch;
  }
  .audit__select {
    width: 100%;
  }
  .audit__datas {
    width: 100%;
  }
  .audit__calendar {
    flex: 1 1 0;
    min-width: 0;
    max-width: none;
  }
  .dialog-detalhe__grid {
    grid-template-columns: 1fr;
  }
  .dialog-detalhe__diff {
    flex-direction: column;
  }
}
</style>
