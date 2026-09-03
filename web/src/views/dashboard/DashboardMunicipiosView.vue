<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Dialog from 'primevue/dialog'
import ToggleSwitch from 'primevue/toggleswitch'
import { useMunicipiosStore, type Municipio, type MunicipioFormData } from '@/stores/municipios'

const store = useMunicipiosStore()
const toast = useToast()
const confirm = useConfirm()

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
    header: 'Remover município',
    message: `Remover "${m.nome} — ${m.uf}"? Só é possível se não houver escolas vinculadas.`,
    acceptlabel: 'Remover',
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
  <div class="max-w-[900px] mx-auto px-6 py-8">
    <div class="flex items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-[22px] font-bold text-[#1b1b4b] m-0">Municípios</h1>
        <p class="text-[13px] text-[#6A737C] mt-1 m-0">Cada município é um tenant: professores, alunos e escolas vinculados a ele.</p>
      </div>
      <Button label="Novo município" icon="pi pi-plus" @click="abrirNovo" :style="{ background: '#6A42C2', borderColor: '#6A42C2' }" />
    </div>

    <div v-if="store.carregando" class="text-[13px] text-[#6A737C]">Carregando…</div>
    <div v-else-if="store.erro" class="text-[13px] text-red-600">{{ store.erro }}</div>

    <div v-else class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
      <table class="w-full text-[13px]">
        <thead class="bg-[#F8F9F9] text-[#6A737C] text-left">
          <tr>
            <th class="px-4 py-3 font-semibold">Município</th>
            <th class="px-4 py-3 font-semibold">Secretaria</th>
            <th class="px-4 py-3 font-semibold">Status</th>
            <th class="px-4 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="m in store.ordenados" :key="m.hash" class="border-t border-[#EAECF0]">
            <td class="px-4 py-3 font-semibold text-[#1b1b4b]">{{ m.nome }} <span class="text-[#9199A1] font-normal">— {{ m.uf }}</span></td>
            <td class="px-4 py-3 text-[#6A737C]">{{ m.secretaria || '—' }}</td>
            <td class="px-4 py-3">
              <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                :class="m.status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-[#9199A1] border border-[#E3E6E8]'">
                {{ m.status === 'active' ? 'Ativo' : 'Inativo' }}
              </span>
            </td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <button class="text-[#6A42C2] text-[12px] font-semibold mr-3 hover:underline" @click="abrirEdicao(m)">Editar</button>
              <button class="text-red-500 text-[12px] font-semibold hover:underline" @click="remover(m)">Remover</button>
            </td>
          </tr>
          <tr v-if="!store.ordenados.length"><td colspan="4" class="px-4 py-8 text-center text-[#9199A1]">Nenhum município cadastrado.</td></tr>
        </tbody>
      </table>
    </div>

    <Dialog v-model:visible="dialogAberto" modal :header="editando ? 'Editar município' : 'Novo município'" :style="{ width: '26rem' }">
      <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-medium text-[#3C3F41]">Nome <span class="text-red-500">*</span></label>
          <InputText v-model="form.nome" placeholder="Ex.: Grajaú" class="w-full" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-medium text-[#3C3F41]">UF <span class="text-red-500">*</span></label>
          <InputText v-model="form.uf" placeholder="MA" maxlength="2" class="w-24 uppercase" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-medium text-[#3C3F41]">Secretaria</label>
          <InputText v-model="form.secretaria" placeholder="Secretaria Municipal de Educação de…" class="w-full" />
        </div>
        <div class="flex items-center gap-2">
          <ToggleSwitch v-model="form.ativo" />
          <span class="text-[13px] text-[#3C3F41]">Ativo</span>
        </div>
      </div>
      <template #footer>
        <Button label="Cancelar" text @click="dialogAberto = false" />
        <Button :label="salvando ? 'Salvando…' : 'Salvar'" :loading="salvando" @click="salvar" :style="{ background: '#6A42C2', borderColor: '#6A42C2' }" />
      </template>
    </Dialog>
  </div>
</template>
