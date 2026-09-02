<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import ToggleSwitch from 'primevue/toggleswitch'
import Calendar from 'primevue/calendar'
import { useEventosStore } from '@/stores/eventos'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const store = useEventosStore()

const id = computed(() => (route.params.hash ? route.params.hash as string : null))
const modoEdicao = computed(() => id.value !== null)

const titulo = ref('')
const descricao = ref('')
const local = ref('')
const modalidade = ref<'presencial' | 'online' | 'hibrido'>('presencial')
const dataInicio = ref<Date | null>(null)
const dataFim = ref<Date | null>(null)
const vagas = ref<number | null>(null)
const cargaHoraria = ref<number | null>(null)
const certificado = ref(false)
const publicado = ref(false)

function alternarCertificado(valor: boolean) {
  certificado.value = valor
  toast.add({ severity: 'success', summary: valor ? 'Certificado ativado' : 'Certificado desativado', life: 2000 })
}

function alternarPublicado(valor: boolean) {
  publicado.value = valor
  toast.add({ severity: 'success', summary: valor ? 'Evento publicado' : 'Evento salvo como rascunho', life: 2000 })
}

const erros = ref<Record<string, string>>({})
const salvando = ref(false)

const capaFile = ref<File | null>(null)
const previewLocal = ref<string | null>(null)
const capaExistente = ref<string | null>(null)
const removendoCapa = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)

const previewCapa = computed(() => previewLocal.value ?? capaExistente.value ?? null)

function abrirSeletorCapa() {
  fileInputRef.value?.click()
}

function aoSelecionarCapa(e: Event) {
  const arquivo = (e.target as HTMLInputElement).files?.[0]
  if (!arquivo) return
  if (arquivo.size > 5 * 1024 * 1024) {
    toast.add({ severity: 'warn', summary: 'Arquivo muito grande', detail: 'A imagem deve ter no máximo 5 MB.', life: 3000 })
    return
  }
  if (previewLocal.value) URL.revokeObjectURL(previewLocal.value)
  capaFile.value = arquivo
  previewLocal.value = URL.createObjectURL(arquivo)
  ;(e.target as HTMLInputElement).value = ''
}

function limparPreviewCapa() {
  if (previewLocal.value) URL.revokeObjectURL(previewLocal.value)
  previewLocal.value = null
  capaFile.value = null
}

async function removerCapaExistente() {
  if (!id.value || !capaExistente.value) {
    limparPreviewCapa()
    capaExistente.value = null
    return
  }
  removendoCapa.value = true
  try {
    await store.removerCapa(id.value)
    capaExistente.value = null
    limparPreviewCapa()
    toast.add({ severity: 'success', summary: 'Removida', detail: 'Imagem de capa removida.', life: 3000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a capa.', life: 3000 })
  } finally {
    removendoCapa.value = false
  }
}

const opcoesModalidade = [
  { label: 'Presencial', value: 'presencial' },
  { label: 'Online', value: 'online' },
  { label: 'Híbrido', value: 'hibrido' },
]

onMounted(async () => {
  if (modoEdicao.value && id.value !== null) {
    try {
      const evento = await store.carregarEvento(id.value)
      titulo.value = evento.titulo
      descricao.value = evento.descricao ?? ''
      local.value = evento.local ?? ''
      modalidade.value = evento.modalidade
      dataInicio.value = evento.data_inicio ? new Date(evento.data_inicio) : null
      dataFim.value = evento.data_fim ? new Date(evento.data_fim) : null
      vagas.value = evento.vagas
      cargaHoraria.value = evento.carga_horaria
      certificado.value = Boolean(evento.certificado)
      publicado.value = evento.status === 'publicado'
      capaExistente.value = evento.capa_url_publica ?? null
    } catch {
      toast.add({ severity: 'error', summary: 'Não encontrado', detail: 'Evento não encontrado.', life: 3000 })
      router.replace('/dashboard/eventos')
    }
  }
})

function validar(): boolean {
  erros.value = {}
  if (!titulo.value.trim()) erros.value.titulo = 'Título é obrigatório.'
  if (dataInicio.value && dataFim.value && dataFim.value < dataInicio.value) {
    erros.value.dataFim = 'A data de término deve ser após a data de início.'
  }
  return Object.keys(erros.value).length === 0
}

function formatarDataISO(d: Date | null): string | null {
  if (!d) return null
  return d.toISOString().slice(0, 19).replace('T', ' ')
}

async function salvar() {
  if (!validar()) return
  salvando.value = true

  const dados = {
    titulo: titulo.value.trim(),
    descricao: descricao.value.trim() || null,
    local: local.value.trim() || null,
    modalidade: modalidade.value,
    data_inicio: formatarDataISO(dataInicio.value),
    data_fim: formatarDataISO(dataFim.value),
    vagas: vagas.value,
    carga_horaria: cargaHoraria.value,
    certificado: certificado.value,
    status: publicado.value ? 'publicado' as const : 'rascunho' as const,
  }

  try {
    let eventoHash: string
    if (modoEdicao.value && id.value !== null) {
      await store.atualizar(id.value, dados)
      eventoHash = id.value
      toast.add({ severity: 'success', summary: 'Salvo', detail: 'Evento atualizado com sucesso.', life: 3000 })
    } else {
      const novoEvento = await store.criar(dados)
      eventoHash = novoEvento.hash
      toast.add({ severity: 'success', summary: 'Criado', detail: 'Evento criado com sucesso.', life: 3000 })
    }

    if (capaFile.value) {
      try {
        await store.uploadCapa(eventoHash, capaFile.value)
      } catch {
        toast.add({ severity: 'warn', summary: 'Evento salvo', detail: 'Mas houve erro ao enviar a imagem de capa.', life: 4000 })
      }
    }

    router.push('/dashboard/eventos')
  } catch (err: any) {
    const msg = err?.errors
      ? Object.values(err.errors).join(', ')
      : err?.message ?? 'Erro ao salvar evento.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 5000 })
  } finally {
    salvando.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-5">

    <!-- Cabeçalho -->
    <div class="flex flex-col gap-1">
      <button
        class="inline-flex items-center gap-1.5 text-[13px] text-gray-500 hover:text-gray-900 bg-transparent border-none cursor-pointer p-0 transition-colors w-fit mb-4"
        @click="router.push('/dashboard/eventos')"
      >
        <i class="pi pi-arrow-left" />
        Eventos
      </button>
      <h1 class="text-[22px] font-bold text-gray-900 m-0">
        {{ modoEdicao ? 'Editar evento' : 'Novo evento' }}
      </h1>
    </div>

    <!-- Layout duas colunas -->
    <div class="grid gap-6 items-start" style="grid-template-columns: minmax(0, 1fr) 38%;">

      <!-- Coluna esquerda: formulário -->
      <div class="flex flex-col gap-5">

        <!-- Informações gerais -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-calendar text-gray-400 text-[15px]" />
            Informações do evento
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <!-- Título -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Título <span class="text-red-500">*</span>
              </label>
              <InputText
                v-model="titulo"
                placeholder="Ex: Seminário de Formação Continuada"
                :class="{ 'p-invalid': erros.titulo }"
                class="w-full"
                maxlength="200"
              />
              <small v-if="erros.titulo" class="text-[12px] text-red-500">{{ erros.titulo }}</small>
            </div>

            <!-- Descrição -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Descrição</label>
              <Textarea
                v-model="descricao"
                placeholder="Descreva o objetivo e conteúdo do evento..."
                rows="4"
                class="w-full"
              />
            </div>

            <!-- Local -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Local / Link</label>
              <InputText
                v-model="local"
                placeholder="Ex: Auditório da Orbi Maker ou https://meet.google.com/..."
                class="w-full"
              />
            </div>

            <!-- Modalidade -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Modalidade</label>
              <Select
                v-model="modalidade"
                :options="opcoesModalidade"
                optionLabel="label"
                optionValue="value"
                class="w-full"
              />
            </div>

            <!-- Carga horária -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Carga horária (horas)</label>
              <InputNumber
                v-model="cargaHoraria"
                :min="1"
                :useGrouping="false"
                placeholder="Ex: 8"
                class="w-full"
                suffix="h"
              />
            </div>

          </div>
        </div>

        <!-- Datas e vagas -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-clock text-gray-400 text-[15px]" />
            Datas e vagas
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <!-- Data início -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Data de início</label>
              <Calendar
                v-model="dataInicio"
                dateFormat="dd/mm/yy"
                showTime
                hourFormat="24"
                showIcon
                class="w-full"
                placeholder="dd/mm/aaaa hh:mm"
              />
            </div>

            <!-- Data fim -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Data de término</label>
              <Calendar
                v-model="dataFim"
                dateFormat="dd/mm/yy"
                showTime
                hourFormat="24"
                showIcon
                class="w-full"
                placeholder="dd/mm/aaaa hh:mm"
                :class="{ 'p-invalid': erros.dataFim }"
              />
              <small v-if="erros.dataFim" class="text-[12px] text-red-500">{{ erros.dataFim }}</small>
            </div>

            <!-- Vagas -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Vagas</label>
              <InputNumber
                v-model="vagas"
                :min="0"
                :useGrouping="false"
                placeholder="Deixe vazio para ilimitado"
                class="w-full"
              />
              <small class="text-[12px] text-gray-400">0 ou vazio = ilimitado</small>
            </div>

            <!-- Certificado -->
            <div class="flex flex-col gap-1.5 justify-center">
              <label class="text-[13px] font-semibold text-gray-700">Emitir certificado</label>
              <div class="flex items-center gap-3 mt-1">
                <ToggleSwitch :model-value="certificado" @update:model-value="alternarCertificado" />
                <span class="text-[14px] text-gray-600">
                  {{ certificado ? 'Sim — certificado ao término' : 'Não' }}
                </span>
              </div>
            </div>

          </div>
        </div>

        <!-- Rodapé -->
        <div class="bg-white border border-[#EAECF0] rounded-xl px-7 py-5 flex justify-end gap-3">
          <Button
            label="Cancelar"
            severity="secondary"
            text
            :disabled="salvando"
            @click="router.push('/dashboard/eventos')"
          />
          <Button
            :label="modoEdicao ? 'Salvar alterações' : 'Criar evento'"
            icon="pi pi-check"
            :loading="salvando"
            @click="salvar"
          />
        </div>

      </div>

      <!-- Coluna direita: painel de publicação -->
      <aside class="flex flex-col gap-4 sticky top-20">

        <!-- Imagem de capa -->
        <div class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
          <div class="px-5 pt-5 pb-3 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-violet-50 flex items-center justify-center text-violet-700 text-[15px] shrink-0">
                <i class="pi pi-image" />
              </div>
              <h3 class="text-[13px] font-bold text-gray-900 m-0">Imagem de capa</h3>
            </div>
            <button
              v-if="previewCapa"
              class="w-6 h-6 rounded-full bg-red-50 flex items-center justify-center text-red-500 hover:bg-red-100 border-none cursor-pointer transition-colors"
              :disabled="removendoCapa"
              title="Remover imagem"
              @click="removerCapaExistente"
            >
              <i class="pi pi-times text-[11px]" />
            </button>
          </div>

          <!-- Zona de upload -->
          <div
            class="ev-capa-zone mx-5 mb-5 rounded-xl overflow-hidden cursor-pointer border-2 border-dashed border-gray-200 hover:border-violet-300 transition-colors"
            :class="{ 'border-violet-300': previewCapa }"
            @click="abrirSeletorCapa"
          >
            <!-- Preview da capa -->
            <div v-if="previewCapa" class="relative group">
              <img
                :src="previewCapa"
                alt="Capa do evento"
                class="w-full h-[160px] object-cover block"
              />
              <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                <span class="text-white text-[12px] font-semibold flex items-center gap-1.5">
                  <i class="pi pi-camera" /> Trocar imagem
                </span>
              </div>
            </div>

            <!-- Placeholder -->
            <div v-else class="h-[140px] flex flex-col items-center justify-center gap-2 text-gray-400">
              <i class="pi pi-image text-3xl" />
              <span class="text-[12px] font-medium">Clique para adicionar imagem</span>
              <span class="text-[11px] text-gray-300">JPG, PNG ou WebP · máx. 5 MB</span>
            </div>
          </div>

          <input
            ref="fileInputRef"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
            class="hidden"
            @change="aoSelecionarCapa"
          />
        </div>

        <!-- Status de publicação -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-5 flex flex-col gap-4">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-700 text-[15px] shrink-0">
              <i class="pi pi-send" />
            </div>
            <h3 class="text-[13px] font-bold text-gray-900 m-0">Publicação</h3>
          </div>

          <div class="flex items-center justify-between py-3 border-y border-gray-100">
            <div>
              <p class="text-[13px] font-semibold text-gray-700 m-0">Status</p>
              <p class="text-[12px] text-gray-400 m-0 mt-0.5">
                {{ publicado ? 'Visível para professores' : 'Salvo como rascunho' }}
              </p>
            </div>
            <ToggleSwitch :model-value="publicado" @update:model-value="alternarPublicado" />
          </div>

          <div
            :class="[
              'rounded-lg px-3 py-2 text-[12px] font-semibold flex items-center gap-2',
              publicado ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-50 text-gray-500',
            ]"
          >
            <i :class="publicado ? 'pi pi-eye' : 'pi pi-eye-slash'" />
            {{ publicado ? 'Evento publicado — professores podem se inscrever' : 'Rascunho — apenas admins visualizam' }}
          </div>
        </div>

        <!-- Resumo do evento (modo edição) -->
        <div v-if="modoEdicao && store.eventoAtual" class="bg-white border border-[#EAECF0] rounded-xl p-5 flex flex-col gap-3">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-700 text-[15px] shrink-0">
              <i class="pi pi-users" />
            </div>
            <h3 class="text-[13px] font-bold text-gray-900 m-0">Inscrições</h3>
          </div>
          <div class="flex items-center justify-between text-[13px]">
            <span class="text-gray-500">Inscritos</span>
            <span class="font-bold text-gray-900">{{ store.eventoAtual.inscritos ?? 0 }}</span>
          </div>
          <div v-if="store.eventoAtual.vagas" class="flex items-center justify-between text-[13px]">
            <span class="text-gray-500">Vagas disponíveis</span>
            <span class="font-bold text-gray-900">
              {{ Math.max(0, store.eventoAtual.vagas - (store.eventoAtual.inscritos ?? 0)) }}
            </span>
          </div>
        </div>

        <!-- Dica -->
        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 flex items-start gap-2.5">
          <i class="pi pi-lightbulb text-[15px] text-amber-500 mt-0.5 shrink-0" />
          <p class="text-[13px] text-gray-500 leading-relaxed m-0">
            Eventos em rascunho ficam invisíveis para professores. Publique somente quando todas as
            informações estiverem confirmadas.
          </p>
        </div>

      </aside>

    </div>
  </div>
</template>
