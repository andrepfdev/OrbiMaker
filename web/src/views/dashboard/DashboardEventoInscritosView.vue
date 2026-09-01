<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import { useEventosStore } from '@/stores/eventos'

const route  = useRoute()
const router = useRouter()
const toast  = useToast()
const store  = useEventosStore()

const eventoId = route.params.hash as string
const busca    = ref('')
const salvando = ref<string | null>(null)

onMounted(async () => {
  await Promise.all([
    store.carregarEvento(eventoId),
    store.listarInscritos(eventoId),
  ])
})

const inscritosFiltrados = computed(() => {
  const q = busca.value.toLowerCase()
  if (!q) return store.inscritos
  return store.inscritos.filter(
    (i) => i.nome.toLowerCase().includes(q) || i.email.toLowerCase().includes(q),
  )
})

const totalPresentes = computed(() => store.inscritos.filter((i) => i.presente).length)

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  return new Date(dt).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' })
}

async function togglePresenca(inscritoHash: string, nomeAtual: string, presenteAtual: boolean) {
  if (salvando.value !== null) return
  salvando.value = inscritoHash
  try {
    await store.marcarPresenca(inscritoHash)
    toast.add({
      severity: presenteAtual ? 'warn' : 'success',
      summary: presenteAtual ? 'Presença removida' : 'Presença registrada',
      detail: nomeAtual,
      life: 2500,
    })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível alterar a presença.', life: 3000 })
  } finally {
    salvando.value = null
  }
}
</script>

<template>
  <div class="inscritos">
    <!-- Header -->
    <div class="inscritos__header">
      <div class="inscritos__header-left">
        <Button
          icon="pi pi-arrow-left"
          text
          rounded
          severity="secondary"
          title="Voltar para eventos"
          @click="router.push('/dashboard/eventos')"
        />
        <div class="inscritos__header-info">
          <h1 class="inscritos__title">Inscritos e Presença</h1>
          <p class="inscritos__subtitle">
            <span class="inscritos__evento-nome" :title="store.eventoAtual?.titulo ?? undefined">{{ store.eventoAtual?.titulo ?? '...' }}</span>
          </p>
        </div>
      </div>

      <div class="inscritos__stats">
        <div class="inscritos__stat">
          <span class="inscritos__stat-num">{{ store.inscritos.length }}</span>
          <span class="inscritos__stat-label">inscritos</span>
        </div>
        <div class="inscritos__stat inscritos__stat--presentes">
          <span class="inscritos__stat-num">{{ totalPresentes }}</span>
          <span class="inscritos__stat-label">presentes</span>
        </div>
      </div>
    </div>

    <!-- Busca -->
    <div class="inscritos__busca">
      <i class="pi pi-search inscritos__busca-icon" />
      <InputText
        v-model="busca"
        placeholder="Buscar por nome ou e-mail..."
        class="inscritos__busca-input"
      />
    </div>

    <!-- Tabela -->
    <div class="inscritos__table-wrap">
      <table class="inscritos__table">
        <thead>
          <tr>
            <th>Participante</th>
            <th>Inscrição</th>
            <th style="text-align: center;">Presença</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="inscritosFiltrados.length === 0">
            <td colspan="3" class="inscritos__empty">
              <i class="pi pi-users" />
              <span>{{ busca ? 'Nenhum participante encontrado para esta busca.' : 'Nenhum participante inscrito ainda.' }}</span>
            </td>
          </tr>
          <tr v-for="inscrito in inscritosFiltrados" :key="inscrito.hash" :class="{ 'is-presente': inscrito.presente }">
            <td>
              <div class="inscritos__participante">
                <div class="inscritos__avatar">
                  {{ inscrito.nome.charAt(0).toUpperCase() }}
                </div>
                <div>
                  <p class="inscritos__nome">{{ inscrito.nome }}</p>
                  <p class="inscritos__email">{{ inscrito.email }}</p>
                </div>
              </div>
            </td>
            <td class="inscritos__meta">{{ formatarData(inscrito.data_inscricao) }}</td>
            <td style="text-align: center;">
              <Button
                :icon="!!inscrito.presente ? 'pi pi-check-circle' : 'pi pi-circle'"
                :severity="!!inscrito.presente ? 'success' : 'secondary'"
                :text="!inscrito.presente"
                :outlined="!!inscrito.presente"
                rounded
                :loading="salvando === inscrito.hash"
                :title="!!inscrito.presente ? 'Remover presença' : 'Confirmar presença'"
                @click="togglePresenca(inscrito.hash, inscrito.nome, !!inscrito.presente)"
              />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.inscritos {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.inscritos__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.inscritos__header-left {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  flex: 1;
}

.inscritos__header-info {
  min-width: 0;
  flex: 1;
}

.inscritos__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.inscritos__subtitle {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
  overflow: hidden;
}

.inscritos__evento-nome {
  display: block;
  font-weight: 600;
  color: #374151;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
}

.inscritos__stats {
  display: flex;
  gap: 16px;
}

.inscritos__stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  background: #F9FAFB;
  border: 1px solid #EAECF0;
  border-radius: 10px;
  padding: 10px 20px;
  min-width: 80px;
}

.inscritos__stat--presentes {
  background: #F0FDF4;
  border-color: #BBF7D0;
}

.inscritos__stat-num {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  line-height: 1;
}

.inscritos__stat--presentes .inscritos__stat-num {
  color: #15803D;
}

.inscritos__stat-label {
  font-size: 11px;
  color: #6B7280;
  margin-top: 2px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.inscritos__busca {
  position: relative;
  max-width: 420px;
}

.inscritos__busca-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.inscritos__busca-input {
  width: 100%;
  padding-left: 36px !important;
}

.inscritos__table-wrap {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
  overflow-x: auto;
}

.inscritos__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.inscritos__table thead tr {
  background: #F9FAFB;
  border-bottom: 1px solid #EAECF0;
}

.inscritos__table th {
  padding: 11px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

.inscritos__table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background 0.1s;
}

.inscritos__table tbody tr:last-child { border-bottom: none; }
.inscritos__table tbody tr:hover { background: #F9FAFB; }
.inscritos__table tbody tr.is-presente { background: #F0FDF4; }
.inscritos__table tbody tr.is-presente:hover { background: #DCFCE7; }

.inscritos__table td {
  padding: 13px 16px;
  color: #374151;
  vertical-align: middle;
}

.inscritos__participante {
  display: flex;
  align-items: center;
  gap: 12px;
}

.inscritos__avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: #EFF6FF;
  color: #1D4ED8;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 14px;
  flex-shrink: 0;
}

.inscritos__nome {
  font-weight: 600;
  color: #111827;
}

.inscritos__email {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 1px;
}

.inscritos__meta {
  color: #6B7280;
  font-size: 13px;
  white-space: nowrap;
}

.inscritos__empty {
  text-align: center;
  padding: 48px 16px !important;
  color: #9CA3AF;
}

.inscritos__empty i {
  font-size: 32px;
  display: block;
  margin-bottom: 8px;
}
</style>
