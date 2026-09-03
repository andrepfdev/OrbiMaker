<script setup lang="ts">
import { onMounted, ref, watch, computed } from 'vue'
import { useGestorStore, type RelatorioPor } from '@/stores/gestor'

const store = useGestorStore()
const por = ref<RelatorioPor>('escola')

const abas: { valor: RelatorioPor; label: string }[] = [
  { valor: 'escola', label: 'Por escola' },
  { valor: 'ano', label: 'Por ano / série' },
  { valor: 'jornada', label: 'Por jornada' },
]

const rotuloColuna = computed(
  () => ({ escola: 'Escola', ano: 'Ano / série', jornada: 'Jornada' })[por.value],
)

const maxAlunos = computed(() => Math.max(1, ...store.relatorio.dados.map((d) => d.alunos)))

function corBarra(pct: number): string {
  if (pct >= 80) return '#2e9e5b'
  if (pct >= 40) return '#ffc107'
  return '#c96b3e'
}

watch(por, (p) => store.carregarRelatorio(p))
onMounted(() => store.carregarRelatorio(por.value))
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="text-[22px] font-bold text-[#1b1b4b] m-0">Relatórios</h1>
      <p class="text-[13px] text-[#6A737C] mt-1 m-0">Engajamento nas jornadas, agrupado por diferentes recortes.</p>
    </div>

    <div class="inline-flex bg-[#F1F0F7] rounded-lg p-1 w-fit">
      <button
        v-for="a in abas"
        :key="a.valor"
        class="px-4 py-1.5 text-[13px] font-semibold rounded-md transition-colors"
        :class="por === a.valor ? 'bg-white text-[#6a42c2] shadow-sm' : 'text-[#6A737C]'"
        @click="por = a.valor"
      >
        {{ a.label }}
      </button>
    </div>

    <div v-if="store.carregando" class="text-[13px] text-[#6A737C]">Carregando…</div>
    <div v-else-if="store.erro" class="text-[13px] text-red-600">{{ store.erro }}</div>

    <div v-else class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
      <table class="w-full text-[13px]">
        <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
          <tr>
            <th class="px-5 py-3 font-semibold">{{ rotuloColuna }}</th>
            <th class="px-5 py-3 font-semibold w-[200px]">Alunos</th>
            <th class="px-5 py-3 font-semibold">Concluídas</th>
            <th class="px-5 py-3 font-semibold w-[220px]">Progresso médio</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="d in store.relatorio.dados" :key="d.rotulo" class="border-t border-[#EAECF0]">
            <td class="px-5 py-3 font-semibold text-[#1b1b4b]">{{ d.rotulo }}</td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
                  <div
                    class="h-full rounded-full bg-[#6a42c2]"
                    :style="{ width: (d.alunos / maxAlunos) * 100 + '%' }"
                  />
                </div>
                <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums w-6 text-right">{{ d.alunos }}</span>
              </div>
            </td>
            <td class="px-5 py-3 text-[#5b6470]">{{ d.concluidas }}</td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
                  <div
                    class="h-full rounded-full"
                    :style="{ width: d.percentual_medio + '%', background: corBarra(d.percentual_medio) }"
                  />
                </div>
                <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums w-9 text-right">
                  {{ d.percentual_medio }}%
                </span>
              </div>
            </td>
          </tr>
          <tr v-if="!store.relatorio.dados.length">
            <td colspan="4" class="px-5 py-8 text-center text-[#9199A1]">Sem dados para este recorte ainda.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
