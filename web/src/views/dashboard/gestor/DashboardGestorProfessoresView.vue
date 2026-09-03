<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import InputText from 'primevue/inputtext'
import { useGestorStore } from '@/stores/gestor'

const store = useGestorStore()
const busca = ref('')

const filtrados = computed(() => {
  const t = busca.value.trim().toLowerCase()
  return [...store.professores]
    .filter((p) => !t || p.name.toLowerCase().includes(t) || p.email.toLowerCase().includes(t))
    .sort((a, b) => a.name.localeCompare(b.name))
})

onMounted(() => store.carregarProfessores())
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="text-[22px] font-bold text-[#1b1b4b] m-0">Professores</h1>
      <p class="text-[13px] text-[#6A737C] mt-1 m-0">Docentes vinculados às escolas do seu município.</p>
    </div>

    <InputText v-model="busca" placeholder="Buscar por nome ou e-mail" class="max-w-[320px]" />

    <div v-if="store.carregando" class="text-[13px] text-[#6A737C]">Carregando…</div>
    <div v-else-if="store.erro" class="text-[13px] text-red-600">{{ store.erro }}</div>

    <div v-else class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
      <table class="w-full text-[13px]">
        <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
          <tr>
            <th class="px-5 py-3 font-semibold">Professor</th>
            <th class="px-5 py-3 font-semibold">Escola</th>
            <th class="px-5 py-3 font-semibold">Alunos</th>
            <th class="px-5 py-3 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in filtrados" :key="p.hash" class="border-t border-[#EAECF0]">
            <td class="px-5 py-3">
              <div class="font-semibold text-[#1b1b4b]">{{ p.name }}</div>
              <div class="text-[12px] text-[#9199A1]">{{ p.email }}</div>
            </td>
            <td class="px-5 py-3 text-[#5b6470]">{{ p.escola_nome || '—' }}</td>
            <td class="px-5 py-3 text-[#5b6470] font-semibold">{{ p.alunos }}</td>
            <td class="px-5 py-3">
              <span
                class="text-[11px] font-bold px-2 py-0.5 rounded-full border"
                :class="p.status === 'active'
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  : 'bg-gray-100 text-[#9199A1] border-[#E3E6E8]'"
              >
                {{ p.status === 'active' ? 'Ativo' : 'Inativo' }}
              </span>
            </td>
          </tr>
          <tr v-if="!filtrados.length">
            <td colspan="4" class="px-5 py-8 text-center text-[#9199A1]">Nenhum professor encontrado.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
