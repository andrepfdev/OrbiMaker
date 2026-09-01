<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import ToggleSwitch from 'primevue/toggleswitch'
import RichTextEditor from '@/components/RichTextEditor.vue'
import { useNoticiasStore } from '@/stores/noticias'
import type { Noticia } from '@/stores/noticias'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const store = useNoticiasStore()

const isEditando = computed(() => route.params.hash !== undefined)
const noticiaId = computed(() => (typeof route.params.hash === 'string' ? route.params.hash : undefined))

// Upload de capa
const capaFile = ref<File | null>(null)
const previewLocal = ref<string | null>(null)
const capaExistente = ref<string | null>(null)
const removendoCapa = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)

const previewCapa = computed(() => previewLocal.value ?? capaExistente.value ?? null)

function abrirSeletorCapa() { fileInputRef.value?.click() }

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

async function removerCapa() {
  if (!noticiaId.value || !capaExistente.value) { limparPreviewCapa(); capaExistente.value = null; return }
  removendoCapa.value = true
  try {
    await store.removerCapa(noticiaId.value)
    capaExistente.value = null
    limparPreviewCapa()
    toast.add({ severity: 'success', summary: 'Removida', detail: 'Imagem de capa removida.', life: 3000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a capa.', life: 3000 })
  } finally {
    removendoCapa.value = false
  }
}

const formulario = ref({
  titulo: '',
  descricao: '',
  corpo: '',
  tipo: 'Evento' as Noticia['tipo'],
  data_publicacao: '',
  publicada: true,
})

function alternarPublicada(valor: boolean) {
  formulario.value.publicada = valor
  toast.add({ severity: 'success', summary: valor ? 'Notícia publicada' : 'Notícia despublicada', life: 2000 })
}

const tipoOpcoes = [
  { label: 'Evento', value: 'Evento' },
  { label: 'Material novo', value: 'Material novo' },
  { label: 'Webinar gravado', value: 'Webinar gravado' },
  { label: 'Aviso', value: 'Aviso' },
  { label: 'Resultado', value: 'Resultado' },
]

const carregando = ref(false)

onMounted(async () => {
  if (isEditando.value && noticiaId.value) {
    // Usa a lista admin para acessar rascunhos também
    if (store.noticias.length === 0) {
      await store.carregarNoticiasAdmin({ per_page: 100 })
    }
    const noticia = store.noticias.find((n) => n.hash === noticiaId.value)
    if (noticia) {
      formulario.value = {
        titulo: noticia.titulo,
        descricao: noticia.descricao ?? '',
        corpo: noticia.corpo ?? '',
        tipo: noticia.tipo,
        data_publicacao: noticia.data_publicacao ?? '',
        publicada: noticia.publicada,
      }
      capaExistente.value = noticia.capa_url_publica ?? null
    }
  }
})

function validar(): boolean {
  if (!formulario.value.titulo.trim()) {
    toast.add({ severity: 'warn', summary: 'Aviso', detail: 'Título é obrigatório', life: 3000 })
    return false
  }
  return true
}

async function salvar() {
  if (!validar()) return

  carregando.value = true

  try {
    const dados = {
      titulo: formulario.value.titulo,
      descricao: formulario.value.descricao || null,
      corpo: formulario.value.corpo || null,
      tipo: formulario.value.tipo,
      data_publicacao: formulario.value.data_publicacao || null,
      publicada: formulario.value.publicada,
    }

    let noticiaIdFinal: string

    if (isEditando.value && noticiaId.value) {
      await store.atualizar(noticiaId.value, dados)
      noticiaIdFinal = noticiaId.value
      toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Notícia atualizada', life: 3000 })
    } else {
      const nova = await store.criar(dados)
      noticiaIdFinal = nova.hash
      toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Notícia criada', life: 3000 })
    }

    if (capaFile.value) {
      try {
        await store.uploadCapa(noticiaIdFinal, capaFile.value)
      } catch {
        toast.add({ severity: 'warn', summary: 'Salvo', detail: 'Mas houve erro ao enviar a imagem de capa.', life: 4000 })
      }
    }

    setTimeout(() => router.push('/dashboard/noticias'), 800)
  } catch (err: any) {
    toast.add({ severity: 'error', summary: 'Erro', detail: err?.message ?? 'Não foi possível salvar', life: 4000 })
  } finally {
    carregando.value = false
  }
}

function cancelar() {
  router.push('/dashboard/noticias')
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="form-header">
      <div>
        <h1 class="form-title">{{ isEditando ? 'Editar Notícia' : 'Nova Notícia' }}</h1>
        <p class="form-subtitle">{{ isEditando ? 'Atualize o conteúdo da publicação' : 'Crie uma nova publicação para o AVA' }}</p>
      </div>
      <div class="form-actions-top">
        <Button
          label="Cancelar"
          severity="secondary"
          text
          @click="cancelar"
          :disabled="carregando"
        />
        <Button
          label="Publicar"
          icon="pi pi-check"
          :loading="carregando"
          @click="salvar"
        />
      </div>
    </div>

    <form @submit.prevent="salvar" class="form-grid">
      <!-- Left: Content -->
      <div class="form-content">
        <!-- Título -->
        <div class="form-card">
          <label class="field-label">Título *</label>
          <InputText
            v-model="formulario.titulo"
            type="text"
            placeholder="Digite o título da notícia"
            class="w-full"
            :disabled="carregando"
            maxlength="200"
          />
        </div>

        <!-- Resumo/Lead -->
        <div class="form-card">
          <label class="field-label">Resumo (exibido na listagem)</label>
          <textarea
            v-model="formulario.descricao"
            placeholder="Breve descrição exibida nos cards e na listagem..."
            rows="3"
            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm resize-y focus:outline-none focus:ring-2 focus:ring-[#02643A]/30"
            :disabled="carregando"
          />
        </div>

        <!-- Corpo completo (Rich Editor) -->
        <div class="form-card">
          <label class="field-label">Conteúdo completo</label>
          <RichTextEditor
            v-model="formulario.corpo"
            placeholder="Escreva o conteúdo completo da notícia aqui..."
            :disabled="carregando"
          />
        </div>
      </div>

      <!-- Right: Settings -->
      <div class="form-sidebar">

        <!-- Imagem de capa -->
        <div class="form-card" style="padding: 0; overflow: hidden;">
          <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
              <div style="width: 32px; height: 32px; border-radius: 8px; background: #f3f0ff; display: flex; align-items: center; justify-content: center; color: #7c3aed; font-size: 15px;">
                <i class="pi pi-image" />
              </div>
              <span style="font-size: 13px; font-weight: 700; color: #111827;">Imagem de capa</span>
            </div>
            <button
              v-if="previewCapa"
              style="width: 24px; height: 24px; border-radius: 50%; background: #fff1f2; border: none; cursor: pointer; color: #ef4444; display: flex; align-items: center; justify-content: center;"
              :disabled="removendoCapa"
              title="Remover imagem"
              @click="removerCapa"
            >
              <i class="pi pi-times" style="font-size: 11px;" />
            </button>
          </div>

          <div
            style="margin: 0 20px 20px; border-radius: 12px; overflow: hidden; cursor: pointer; border: 2px dashed #e5e7eb; transition: border-color .2s;"
            @click="abrirSeletorCapa"
          >
            <div v-if="previewCapa" style="position: relative;">
              <img :src="previewCapa" alt="Capa" style="width: 100%; height: 140px; object-fit: cover; display: block;" />
              <div style="position: absolute; inset: 0; background: rgba(0,0,0,.4); opacity: 0; transition: opacity .2s; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: 600; gap: 6px;"
                @mouseover="($event.currentTarget as HTMLElement).style.opacity = '1'"
                @mouseleave="($event.currentTarget as HTMLElement).style.opacity = '0'"
              >
                <i class="pi pi-camera" /> Trocar imagem
              </div>
            </div>
            <div v-else style="height: 120px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; color: #9ca3af;">
              <i class="pi pi-image" style="font-size: 28px;" />
              <span style="font-size: 12px; font-weight: 500;">Clique para adicionar</span>
              <span style="font-size: 11px; color: #d1d5db;">JPG, PNG ou WebP · máx. 5 MB</span>
            </div>
          </div>

          <input ref="fileInputRef" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" @change="aoSelecionarCapa" />
        </div>

        <div class="form-card">
          <h3 class="sidebar-section-title">Configurações</h3>

          <!-- Tipo -->
          <div class="field-group">
            <label class="field-label">Categoria</label>
            <Select
              v-model="formulario.tipo"
              :options="tipoOpcoes"
              option-label="label"
              option-value="value"
              class="w-full"
              :disabled="carregando"
            />
          </div>

          <!-- Data -->
          <div class="field-group">
            <label class="field-label">Data de publicação</label>
            <InputText
              v-model="formulario.data_publicacao"
              type="date"
              class="w-full"
              :disabled="carregando"
            />
          </div>

          <!-- Publicada switch -->
          <div class="field-switch">
            <div class="field-switch__info">
              <label class="field-label" style="margin-bottom: 0">Publicar</label>
              <p class="field-hint">Torna a notícia visível publicamente</p>
            </div>
            <ToggleSwitch
              :model-value="formulario.publicada"
              :disabled="carregando"
              @update:model-value="alternarPublicada"
            />
          </div>
        </div>
      </div>
    </form>
  </div>
</template>

<style scoped>
.form-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.form-title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
}

.form-subtitle {
  font-size: 14px;
  color: #9CA3AF;
  margin-top: 4px;
}

.form-actions-top {
  display: flex;
  gap: 8px;
}

/* Grid: content left, sidebar right */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 24px;
  align-items: start;
}

@media (max-width: 900px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

.form-content {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-sidebar {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-card {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  padding: 24px;
}

.field-label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
}

.field-group {
  margin-bottom: 20px;
}

.field-group:last-child {
  margin-bottom: 0;
}

.sidebar-section-title {
  font-size: 14px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid #F3F4F6;
}

.field-switch {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 16px;
  border-top: 1px solid #F3F4F6;
}

.field-switch__info {
  min-width: 0;
}

.field-hint {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 2px;
}
</style>
