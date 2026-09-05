<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Dialog from 'primevue/dialog'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const authStore = useAuthStore()

interface Usuario {
  hash: string
  name: string
  email: string
  matricula: string | null
  role: string
  school_id: number | null
  status: 'active' | 'inactive'
}

const usuarios = ref<Usuario[]>([])
const busca = ref('')
const filtroRole = ref<string>('todas')
const dialogEmailVisivel = ref(false)
const usuarioParaEmail = ref<{ hash: string; name: string; email: string } | null>(null)
const enviandoEmail = ref(false)
const carregando = ref(false)

const opcoesRole = [
  { label: 'Todos os perfis', value: 'todas' },
  { label: 'Administrador', value: 'admin' },
  { label: 'Gestor', value: 'gestor' },
  { label: 'Formador', value: 'formador' },
  { label: 'Professor', value: 'professor' },
  { label: 'Aluno', value: 'aluno' },
]

onMounted(async () => {
  carregando.value = true
  try {
    const res = await api.get<{ data: Usuario[]; meta: { total: number } }>('/users?per_page=100')
    usuarios.value = res.data
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível carregar os usuários.', life: 3000 })
  } finally {
    carregando.value = false
  }
})

const listaFiltrada = computed(() => {
  return usuarios.value.filter((u) => {
    const matchBusca =
      !busca.value ||
      u.name.toLowerCase().includes(busca.value.toLowerCase()) ||
      u.email.toLowerCase().includes(busca.value.toLowerCase())
    const matchRole = filtroRole.value === 'todas' || u.role === filtroRole.value
    return matchBusca && matchRole
  })
})

// Paginação
const paginaAtual = ref(1)
const itensPorPagina = 10
const paginado = computed(() => {
  const inicio = (paginaAtual.value - 1) * itensPorPagina
  return listaFiltrada.value.slice(inicio, inicio + itensPorPagina)
})
const totalPaginas = computed(() => Math.ceil(listaFiltrada.value.length / itensPorPagina))

const totalAdminsAtivos = computed(
  () => usuarios.value.filter((u) => u.role === 'admin' && u.status === 'active').length,
)

function ehUltimoAdminAtivo(u: Usuario): boolean {
  return (
    u.hash === authStore.user?.hash &&
    u.role === 'admin' &&
    u.status === 'active' &&
    totalAdminsAtivos.value <= 1
  )
}

function editarUsuario(hash: string) {
  router.push(`/dashboard/usuarios/${hash}/editar`)
}

function confirmarToggleAtivo(hash: string, nomeAtual: string, ativo: boolean) {
  confirm.require({
    group: 'headless',
    message: ativo
      ? `Desativar o acesso de "${nomeAtual}"?`
      : `Reativar o acesso de "${nomeAtual}"?`,
    header: ativo ? 'Desativar usuário' : 'Reativar usuário',
    icon: ativo ? 'pi pi-ban' : 'pi pi-check-circle',
    acceptLabel: ativo ? 'Desativar' : 'Reativar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        const user = usuarios.value.find((u) => u.hash === hash)
        if (!user) return
        await api.put(`/users/${hash}`, {
          ...user,
          status: ativo ? 'inactive' : 'active',
        })
        user.status = ativo ? 'inactive' : 'active'
        toast.add({
          severity: ativo ? 'warn' : 'success',
          summary: ativo ? 'Acesso desativado' : 'Acesso reativado',
          detail: `"${nomeAtual}" foi ${ativo ? 'desativado' : 'reativado'} com sucesso.`,
          life: 3000,
        })
      } catch (e) {
        toast.add({
          severity: 'error',
          summary: 'Erro',
          detail: (e as Error)?.message || 'Não foi possível atualizar o status.',
          life: 3000,
        })
      }
    },
  })
}

function abrirDialogEmail(hash: string, nome: string, email: string) {
  usuarioParaEmail.value = { hash, name: nome, email }
  dialogEmailVisivel.value = true
}

async function enviarEmailRecuperacao() {
  if (!usuarioParaEmail.value) return
  enviandoEmail.value = true
  try {
    await api.post('/auth/recuperar-senha', { email: usuarioParaEmail.value.email })
    toast.add({
      severity: 'success',
      summary: 'E-mail enviado',
      detail: `Link de recuperação enviado para ${usuarioParaEmail.value.email}`,
      life: 4000,
    })
  } catch {
    toast.add({
      severity: 'error',
      summary: 'Erro',
      detail: 'Não foi possível enviar o e-mail de recuperação.',
      life: 3000,
    })
  } finally {
    enviandoEmail.value = false
    dialogEmailVisivel.value = false
    usuarioParaEmail.value = null
  }
}

const roleMeta: Record<string, { label: string; color: string; bg: string }> = {
  admin:     { label: 'Admin',     color: '#7C3AED', bg: '#F5F3FF' },
  gestor:    { label: 'Gestor',    color: '#0369A1', bg: '#E0F2FE' },
  formador:  { label: 'Formador',  color: '#065F46', bg: '#D1FAE5' },
  professor: { label: 'Professor', color: '#92400E', bg: '#FEF3C7' },
  aluno:     { label: 'Aluno',     color: '#9F1239', bg: '#FFE4E6' },
}

function iniciais(nome: string): string {
  return nome
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p?.[0]?.toUpperCase() ?? '')
    .join('')
}

function formatarData(data: string | null): string {
  if (!data) return '—'
  const d = new Date(data)
  return d.toLocaleDateString('pt-BR')
}
</script>

<template>
  <div class="usuarios">
    <!-- Header -->
    <div class="usuarios__header">
      <div>
        <h1 class="usuarios__title">Usuários</h1>
        <p class="usuarios__subtitle">{{ usuarios.length }} usuários cadastrados</p>
      </div>
      <Button
        label="Novo usuário"
        icon="pi pi-plus"
        @click="router.push('/dashboard/usuarios/novo')"
      />
    </div>

    <!-- Loading -->
    <div v-if="carregando" class="flex items-center justify-center py-20">
      <i class="pi pi-spin pi-spinner text-3xl text-gray-400" />
    </div>

    <template v-else>
      <!-- Filtros -->
      <div class="usuarios__filtros">
        <div class="usuarios__search">
          <i class="pi pi-search usuarios__search-icon" />
          <InputText
            v-model="busca"
            placeholder="Buscar por nome ou e-mail..."
            class="usuarios__search-input"
            @input="paginaAtual = 1"
          />
        </div>
        <Select
          v-model="filtroRole"
          :options="opcoesRole"
          optionLabel="label"
          optionValue="value"
          class="usuarios__select"
          @change="paginaAtual = 1"
        />
      </div>

      <!-- Tabela -->
      <div class="usuarios__table-wrap">
        <table class="usuarios__table">
          <thead>
            <tr>
              <th>Usuário</th>
              <th>E-mail</th>
              <th>Perfil</th>
              <th>Matrícula</th>
              <th>Status</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="paginado.length === 0">
              <td colspan="6" class="usuarios__empty">
                <i class="pi pi-users" />
                <span>Nenhum usuário encontrado</span>
              </td>
            </tr>
            <tr v-for="u in paginado" :key="u.hash" :class="{ 'is-inativo': u.status !== 'active' }">
              <!-- Nome + avatar -->
              <td>
                <div class="usuarios__user-cell">
                  <div class="usuarios__avatar">{{ iniciais(u.name) }}</div>
                  <span class="usuarios__nome" :title="u.name">{{ u.name }}</span>
                </div>
              </td>
              <!-- Email -->
              <td class="usuarios__email">{{ u.email }}</td>
              <!-- Role -->
              <td>
                <span
                  class="usuarios__badge"
                  :style="{
                    color: roleMeta[u.role]?.color,
                    background: roleMeta[u.role]?.bg,
                  }"
                >
                  {{ roleMeta[u.role]?.label }}
                </span>
              </td>
              <!-- Matrícula -->
              <td class="usuarios__matricula">{{ u.matricula ?? '—' }}</td>
              <!-- Status -->
              <td>
                <span :class="['usuarios__status', u.status === 'active' ? 'is-ativo' : 'is-inativo-badge']">
                  {{ u.status === 'active' ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
              <!-- Ações -->
              <td>
                <div class="usuarios__acoes">
                  <Button
                    v-tooltip.top="'Editar usuário'"
                    icon="pi pi-pencil"
                    text
                    rounded
                    severity="secondary"
                    @click="editarUsuario(u.hash)"
                  />
                  <Button
                    v-tooltip.top="'Enviar e-mail de recuperação de senha'"
                    icon="pi pi-envelope"
                    text
                    rounded
                    severity="info"
                    @click="abrirDialogEmail(u.hash, u.name, u.email)"
                  />
                  <Button
                    v-tooltip.top="ehUltimoAdminAtivo(u) ? 'Você é o único administrador ativo' : (u.status === 'active' ? 'Desativar acesso' : 'Reativar acesso')"
                    :icon="u.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'"
                    text
                    rounded
                    :severity="u.status === 'active' ? 'warn' : 'success'"
                    :disabled="ehUltimoAdminAtivo(u)"
                    @click="confirmarToggleAtivo(u.hash, u.name, u.status === 'active')"
                  />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginação -->
      <div v-if="totalPaginas > 1" class="usuarios__paginacao">
        <Button
          icon="pi pi-chevron-left"
          text
          rounded
          severity="secondary"
          :disabled="paginaAtual === 1"
          @click="paginaAtual--"
        />
        <span class="usuarios__pagina-info">
          Página {{ paginaAtual }} de {{ totalPaginas }}
          <span class="usuarios__total">({{ listaFiltrada.length }} usuários)</span>
        </span>
        <Button
          icon="pi pi-chevron-right"
          text
          rounded
          severity="secondary"
          :disabled="paginaAtual === totalPaginas"
          @click="paginaAtual++"
        />
      </div>
    </template>

    <!-- Dialog: recuperação de senha -->
    <Dialog
      v-model:visible="dialogEmailVisivel"
      header="Enviar e-mail de recuperação"
      :style="{ width: '420px' }"
      modal
    >
      <div class="dialog-email">
        <div class="dialog-email__icon">
          <i class="pi pi-envelope" />
        </div>
        <p class="dialog-email__texto">
          Será enviado um link de redefinição de senha para:
        </p>
        <p class="dialog-email__destino">{{ usuarioParaEmail?.email }}</p>
        <p class="dialog-email__nome">{{ usuarioParaEmail?.name }}</p>
      </div>
      <template #footer>
        <Button
          label="Cancelar"
          severity="secondary"
          text
          :disabled="enviandoEmail"
          @click="dialogEmailVisivel = false"
        />
        <Button
          label="Enviar e-mail"
          icon="pi pi-send"
          :loading="enviandoEmail"
          @click="enviarEmailRecuperacao"
        />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.usuarios {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.usuarios__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.usuarios__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.usuarios__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

/* Filtros */
.usuarios__filtros {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.usuarios__search {
  position: relative;
  flex: 1;
  min-width: 240px;
}

.usuarios__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.usuarios__search-input {
  width: 100%;
  padding-left: 36px !important;
}

.usuarios__select {
  min-width: 200px;
}

/* Tabela */
.usuarios__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.usuarios__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.usuarios__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.usuarios__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.usuarios__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.usuarios__table tbody tr:last-child {
  border-bottom: none;
}

.usuarios__table tbody tr:hover {
  background: #F9FAFB;
}

.usuarios__table tbody tr.is-inativo {
  opacity: 0.55;
}

.usuarios__table td {
  padding: 12px 16px;
  color: #374151;
  vertical-align: middle;
}

.usuarios__user-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.usuarios__avatar {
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

.usuarios__nome {
  font-weight: 500;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 240px;
  min-width: 0;
}

.usuarios__email {
  color: #6B7280;
  font-size: 13px;
}

.usuarios__matricula {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
}

/* Badge de role */
.usuarios__badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

/* Status */
.usuarios__status {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.usuarios__status.is-ativo {
  background: #D1FAE5;
  color: #065F46;
}

.usuarios__status.is-inativo-badge {
  background: #F3F4F6;
  color: #9CA3AF;
}

/* Ações */
.usuarios__acoes {
  display: flex;
  align-items: center;
  gap: 2px;
}

/* Paginação */
.usuarios__paginacao {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
}

.usuarios__pagina-info {
  font-size: 14px;
  color: #374151;
}

.usuarios__total {
  color: #9CA3AF;
  font-size: 13px;
}

/* Empty state */
.usuarios__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.usuarios__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}

/* Dialog */
.dialog-email {
  text-align: center;
  padding: 8px 0;
}

.dialog-email__icon {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: #EFF6FF;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
  font-size: 24px;
  color: #3B82F6;
}

.dialog-email__texto {
  color: #6B7280;
  font-size: 14px;
  margin-bottom: 8px;
}

.dialog-email__destino {
  font-weight: 600;
  color: #111827;
  font-size: 15px;
}

.dialog-email__nome {
  color: #9CA3AF;
  font-size: 13px;
  margin-top: 4px;
}
</style>
