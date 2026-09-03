<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useGestorStore } from '@/stores/gestor'
import { useAuthStore } from '@/stores/auth'

const store = useGestorStore()
const auth = useAuthStore()

const municipio = computed(() => auth.user?.municipioNome ?? 'Seu município')

const cards = computed(() => {
  const r = store.resumo
  if (!r) return []
  return [
    { label: 'Professores', valor: r.total_professores, icon: 'pi pi-user' },
    { label: 'Alunos', valor: r.total_alunos, icon: 'pi pi-users' },
    { label: 'Escolas', valor: r.total_escolas, icon: 'pi pi-building' },
    { label: 'Jornadas em andamento', valor: r.jornadas_em_andamento, icon: 'pi pi-spinner' },
    { label: 'Jornadas concluídas', valor: r.jornadas_concluidas, icon: 'pi pi-check-circle' },
    { label: 'XP acumulado', valor: r.xp_total.toLocaleString('pt-BR'), icon: 'pi pi-bolt' },
  ]
})

function corBarra(pct: number): string {
  if (pct >= 80) return '#2e9e5b'
  if (pct >= 40) return '#ffc107'
  return '#c96b3e'
}

onMounted(() => store.carregarResumo())
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="text-[22px] font-bold text-[#1b1b4b] m-0">Visão geral</h1>
      <p class="text-[13px] text-[#6A737C] mt-1 m-0">{{ municipio }} — acompanhamento de professores e alunos.</p>
    </div>

    <div v-if="store.carregando" class="text-[13px] text-[#6A737C]">Carregando…</div>
    <div v-else-if="store.erro" class="text-[13px] text-red-600">{{ store.erro }}</div>

    <template v-else-if="store.resumo">
      <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
        <div
          v-for="c in cards"
          :key="c.label"
          class="bg-white border border-[#EAECF0] rounded-xl px-5 py-4 flex flex-col gap-1"
        >
          <div class="flex items-center gap-2 text-[#9199A1]">
            <i :class="c.icon" class="text-[13px]" />
            <span class="text-[11px] font-semibold uppercase tracking-wide">{{ c.label }}</span>
          </div>
          <div class="text-[24px] font-extrabold text-[#1b1b4b]">{{ c.valor }}</div>
        </div>
      </div>

      <div class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#EAECF0]">
          <h2 class="text-[14px] font-bold text-[#1b1b4b] m-0">Ranking de escolas</h2>
          <p class="text-[12px] text-[#9199A1] mt-0.5 m-0">Por progresso médio dos alunos nas jornadas.</p>
        </div>
        <table class="w-full text-[13px]">
          <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
            <tr>
              <th class="px-5 py-3 font-semibold">Escola</th>
              <th class="px-5 py-3 font-semibold">Alunos</th>
              <th class="px-5 py-3 font-semibold">Concluídas</th>
              <th class="px-5 py-3 font-semibold w-[220px]">Progresso médio</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="e in store.resumo.ranking_escolas" :key="e.nome" class="border-t border-[#EAECF0]">
              <td class="px-5 py-3 font-semibold text-[#1b1b4b]">{{ e.nome }}</td>
              <td class="px-5 py-3 text-[#5b6470]">{{ e.alunos }}</td>
              <td class="px-5 py-3 text-[#5b6470]">{{ e.concluidas }}</td>
              <td class="px-5 py-3">
                <div class="flex items-center gap-2">
                  <div class="flex-1 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
                    <div
                      class="h-full rounded-full"
                      :style="{ width: e.percentual_medio + '%', background: corBarra(e.percentual_medio) }"
                    />
                  </div>
                  <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums w-9 text-right">
                    {{ e.percentual_medio }}%
                  </span>
                </div>
              </td>
            </tr>
            <tr v-if="!store.resumo.ranking_escolas.length">
              <td colspan="4" class="px-5 py-8 text-center text-[#9199A1]">Nenhuma escola cadastrada.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>
