<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import InputText from 'primevue/inputtext'
import { useGestorStore } from '@/stores/gestor'

const store = useGestorStore()
const busca = ref('')

const filtrados = computed(() => {
  const t = busca.value.trim().toLowerCase()
  return [...store.alunos]
    .filter((a) => !t || a.name.toLowerCase().includes(t) || a.email.toLowerCase().includes(t))
    .sort((a, b) => a.name.localeCompare(b.name))
})

function corBarra(pct: number): string {
  if (pct >= 80) return '#2e9e5b'
  if (pct >= 40) return '#ffc107'
  return '#c96b3e'
}

onMounted(() => store.carregarAlunos())
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="text-[22px] font-bold text-[#1b1b4b] m-0">Alunos</h1>
      <p class="text-[13px] text-[#6A737C] mt-1 m-0">Estudantes vinculados às escolas do seu município.</p>
    </div>

    <InputText v-model="busca" placeholder="Buscar por nome ou e-mail" class="max-w-[320px]" />

    <div v-if="store.carregando" class="text-[13px] text-[#6A737C]">Carregando…</div>
    <div v-else-if="store.erro" class="text-[13px] text-red-600">{{ store.erro }}</div>

    <div v-else class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
      <table class="w-full text-[13px]">
        <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
          <tr>
            <th class="px-5 py-3 font-semibold">Aluno</th>
            <th class="px-5 py-3 font-semibold">Escola</th>
            <th class="px-5 py-3 font-semibold">Ano escolar</th>
            <th class="px-5 py-3 font-semibold">XP</th>
            <th class="px-5 py-3 font-semibold">Concluídas</th>
            <th class="px-5 py-3 font-semibold w-[200px]">Progresso médio</th>
            <th class="px-5 py-3 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="a in filtrados" :key="a.hash" class="border-t border-[#EAECF0]">
            <td class="px-5 py-3">
              <div class="font-semibold text-[#1b1b4b]">{{ a.name }}</div>
              <div class="text-[12px] text-[#9199A1]">{{ a.email }}</div>
            </td>
            <td class="px-5 py-3 text-[#5b6470]">{{ a.escola_nome || '—' }}</td>
            <td class="px-5 py-3 text-[#5b6470]">{{ a.ano_escolar || '—' }}</td>
            <td class="px-5 py-3 text-[#5b6470] font-semibold">{{ a.xp.toLocaleString('pt-BR') }}</td>
            <td class="px-5 py-3 text-[#5b6470]">{{ a.jornadas_concluidas }}/{{ a.jornadas_total }}</td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
                  <div
                    class="h-full rounded-full"
                    :style="{ width: a.percentual_medio + '%', background: corBarra(a.percentual_medio) }"
                  />
                </div>
                <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums w-9 text-right">
                  {{ a.percentual_medio }}%
                </span>
              </div>
            </td>
            <td class="px-5 py-3">
              <span
                class="text-[11px] font-bold px-2 py-0.5 rounded-full border"
                :class="a.status === 'active'
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  : 'bg-gray-100 text-[#9199A1] border-[#E3E6E8]'"
              >
                {{ a.status === 'active' ? 'Ativo' : 'Inativo' }}
              </span>
            </td>
          </tr>
          <tr v-if="!filtrados.length">
            <td colspan="7" class="px-5 py-8 text-center text-[#9199A1]">Nenhum aluno encontrado.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
