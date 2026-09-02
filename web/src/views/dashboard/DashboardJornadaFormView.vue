<script setup lang="ts">
import { ref, shallowRef, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Textarea from 'primevue/textarea'
import Select from 'primevue/select'
import ToggleSwitch from 'primevue/toggleswitch'
import Dialog from 'primevue/dialog'
import RichTextEditor from '@/components/RichTextEditor.vue'
import AvaliacaoEditor from '@/components/avaliacao/AvaliacaoEditor.vue'
import { useAdminJornadasStore } from '@/stores/adminJornadas'
import { useCatalogosStore } from '@/stores/catalogos'
import type { AdminMissao, AdminMaterial, MaterialFormData, MissaoFormData } from '@/stores/adminJornadas'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const confirm = useConfirm()
const store = useAdminJornadasStore()
const catalogos = useCatalogosStore()

const isEditando = computed(() => route.params.hash !== undefined)
const jornadaId = computed(() =>
  typeof route.params.hash === 'string' ? route.params.hash : undefined,
)

// ── Formulário da jornada ──────────────────────────────────────────────────

const form = ref({
  titulo: '',
  descricao: '',
  areaHash: null as string | null,
  etapaHash: null as string | null,
  duracao: '',
  publicada: false,
  restrita: false,
})

const carregando = ref(false)
const salvando = ref(false)

function alternarPublicada(valor: boolean) {
  form.value.publicada = valor
  toast.add({ severity: 'success', summary: valor ? 'Jornada publicada' : 'Jornada despublicada', life: 2000 })
}

function alternarRestrita(valor: boolean) {
  form.value.restrita = valor
  toast.add({ severity: 'success', summary: valor ? 'Acesso restrito ativado' : 'Acesso restrito desativado', life: 2000 })
}

// Upload de capa
const fileInputRef = ref<HTMLInputElement | null>(null)
const previewLocal = ref<string | null>(null)
const enviandoCapa = ref(false)
const arquivoCapaPendente = shallowRef<File | null>(null)

const previewUrl = computed(() => {
  if (previewLocal.value) return previewLocal.value
  if (store.jornadaAtual?.capa_url) return store.jornadaAtual.capa_url
  return null
})

function abrirSeletorCapa() {
  fileInputRef.value?.click()
}

async function aoSelecionarCapa(event: Event) {
  const input = event.target as HTMLInputElement
  const arquivo = input.files?.[0]
  if (!arquivo) return

  if (arquivo.size > 5 * 1024 * 1024) {
    toast.add({ severity: 'warn', summary: 'Arquivo grande', detail: 'Máximo 5 MB por imagem.', life: 4000 })
    input.value = ''
    return
  }

  if (previewLocal.value) URL.revokeObjectURL(previewLocal.value)
  previewLocal.value = URL.createObjectURL(arquivo)

  if (jornadaId.value) {
    enviandoCapa.value = true
    try {
      await store.uploadCapa(jornadaId.value, arquivo)
      toast.add({ severity: 'success', summary: 'Capa enviada', life: 2000 })
    } catch {
      previewLocal.value = null
      toast.add({ severity: 'error', summary: 'Erro no upload', detail: 'Não foi possível enviar a capa.', life: 3000 })
    } finally {
      enviandoCapa.value = false
      input.value = ''
    }
  } else {
    // Ainda criando a jornada: guarda o arquivo e envia após o registro existir.
    arquivoCapaPendente.value = arquivo
    input.value = ''
  }
}

const removendoCapa = ref(false)

async function removerCapa() {
  if (!jornadaId.value) return
  removendoCapa.value = true
  try {
    await store.removerCapa(jornadaId.value)
    previewLocal.value = null
    toast.add({ severity: 'success', summary: 'Capa removida', life: 2000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a capa.', life: 3000 })
  } finally {
    removendoCapa.value = false
  }
}

// ── Salvar jornada ─────────────────────────────────────────────────────────

function validarForm(): boolean {
  if (!form.value.titulo.trim()) {
    toast.add({ severity: 'warn', summary: 'Campo obrigatório', detail: 'O título da jornada é obrigatório.', life: 3000 })
    return false
  }
  return true
}

async function salvar() {
  if (!validarForm()) return

  salvando.value = true
  try {
    const dados = {
      titulo: form.value.titulo.trim(),
      descricao: form.value.descricao.trim() || undefined,
      areaHash: form.value.areaHash || null,
      etapaHash: form.value.etapaHash || null,
      duracao: form.value.duracao.trim() || undefined,
      publicada: form.value.publicada,
      restrita: form.value.restrita,
    }

    if (isEditando.value && jornadaId.value) {
      await store.atualizar(jornadaId.value, dados)
      toast.add({ severity: 'success', summary: 'Salvo', detail: 'Jornada atualizada com sucesso.', life: 3000 })
      setTimeout(() => router.push('/dashboard/jornadas'), 800)
    } else {
      const nova = await store.criar(dados)

      if (arquivoCapaPendente.value) {
        try {
          await store.uploadCapa(nova.hash, arquivoCapaPendente.value)
        } catch {
          toast.add({ severity: 'warn', summary: 'Jornada criada', detail: 'Mas houve erro ao enviar a imagem de capa.', life: 4000 })
        }
      }

      toast.add({ severity: 'success', summary: 'Criada', detail: 'Jornada criada. Agora adicione missões.', life: 3000 })
      // Redireciona para a edição para habilitar o accordion de missões
      router.replace(`/dashboard/jornadas/${nova.hash}/editar`)
    }
  } catch (err: any) {
    const msg = err?.errors
      ? Object.values(err.errors as Record<string, string>).join(' · ')
      : (err?.message ?? 'Erro ao salvar.')
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 5000 })
  } finally {
    salvando.value = false
  }
}

// ── Missões ───────────────────────────────────────────────────────────────

const missoesExpandidos = ref<Set<string>>(new Set())

function toggleMissao(hash: string) {
  if (missoesExpandidos.value.has(hash)) {
    missoesExpandidos.value.delete(hash)
  } else {
    missoesExpandidos.value.add(hash)
  }
}

// Formulário inline de novo missão
const novoMissaoAberto = ref(false)
const novoMissaoForm = ref({ titulo: '', descricao: '' })
const salvandoMissao = ref(false)

async function adicionarMissao() {
  if (!novoMissaoForm.value.titulo.trim()) {
    toast.add({ severity: 'warn', summary: 'Campo obrigatório', detail: 'Informe o título da missão.', life: 3000 })
    return
  }
  if (!jornadaId.value) return

  salvandoMissao.value = true
  try {
    const missao = await store.adicionarMissao(jornadaId.value, {
      titulo: novoMissaoForm.value.titulo.trim(),
      descricao: novoMissaoForm.value.descricao.trim() || undefined,
    })
    novoMissaoForm.value = { titulo: '', descricao: '' }
    novoMissaoAberto.value = false
    missoesExpandidos.value.add(missao.hash)
    toast.add({ severity: 'success', summary: 'Missão adicionada', life: 2000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível criar a missão.', life: 3000 })
  } finally {
    salvandoMissao.value = false
  }
}

// Edição inline de missão
const missaoEditando = ref<string | null>(null)
const missaoEditForm = ref({ titulo: '', descricao: '' })
const salvandoEdicaoMissao = ref(false)

function abrirEdicaoMissao(missao: AdminMissao) {
  missaoEditando.value = missao.hash
  missaoEditForm.value = { titulo: missao.titulo, descricao: missao.descricao ?? '' }
}

function cancelarEdicaoMissao() {
  missaoEditando.value = null
}

async function salvarEdicaoMissao(hash: string) {
  if (!missaoEditForm.value.titulo.trim()) {
    toast.add({ severity: 'warn', summary: 'Campo obrigatório', detail: 'Informe o título da missão.', life: 3000 })
    return
  }
  salvandoEdicaoMissao.value = true
  try {
    await store.atualizarMissao(hash, {
      titulo: missaoEditForm.value.titulo.trim(),
      descricao: missaoEditForm.value.descricao.trim() || undefined,
    })
    missaoEditando.value = null
    toast.add({ severity: 'success', summary: 'Missão atualizada', life: 2000 })
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível atualizar a missão.', life: 3000 })
  } finally {
    salvandoEdicaoMissao.value = false
  }
}

async function confirmarRemoverMissao(hash: string, titulo: string) {
  confirm.require({
    group: 'headless',
    message: `Remover a missão "${titulo}" e todos os seus materiais?`,
    header: 'Remover missão',
    icon: 'pi pi-trash',
    acceptLabel: 'Remover',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.removerMissao(hash)
        toast.add({ severity: 'success', summary: 'Removido', life: 2000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover.', life: 3000 })
      }
    },
  })
}

// ── Avaliações ────────────────────────────────────────────────────────────

const editorAvaliacaoMissao = ref<string | null>(null)
const avaliacaoEditId = ref<string | undefined>(undefined)

function abrirEditorAvaliacao(missaoId: string, avaliacaoId?: string) {
  editorAvaliacaoMissao.value = missaoId
  avaliacaoEditId.value = avaliacaoId
}

async function aoSalvarAvaliacao() {
  editorAvaliacaoMissao.value = null
  avaliacaoEditId.value = undefined
  if (jornadaId.value) await store.carregarJornada(jornadaId.value)
  toast.add({ severity: 'success', summary: 'Avaliação salva', life: 2000 })
}

async function aoExcluirAvaliacao() {
  editorAvaliacaoMissao.value = null
  avaliacaoEditId.value = undefined
  if (jornadaId.value) await store.carregarJornada(jornadaId.value)
  toast.add({ severity: 'success', summary: 'Avaliação excluída', life: 2000 })
}

// ── Materiais — Dialog ────────────────────────────────────────────────────

const materialDialogAberto = ref(false)
const materialDialogMissaoId = ref<string | null>(null)
const materialEditandoId = ref<string | null>(null)

const tiposMaterial = [
  { label: 'Vídeo', value: 'video' },
  { label: 'Texto / Leitura', value: 'texto' },
  { label: 'Arquivo', value: 'arquivo' },
]

const materialForm = ref<{
  titulo: string
  tipo: 'video' | 'texto' | 'arquivo'
  url: string
  conteudo_html: string
  duracao: string
  descricao: string
}>({
  titulo: '',
  tipo: 'video',
  url: '',
  conteudo_html: '',
  duracao: '',
  descricao: '',
})

const salvandoMaterial = ref(false)

// Upload de arquivo (PDF, DOCX, PPTX)
const arquivoSelecionado = shallowRef<File | null>(null)
const arquivoFileInputRef = ref<HTMLInputElement | null>(null)

const EXTENSOES_ACEITAS = ['.pdf', '.docx', '.pptx', '.doc', '.ppt']
const MAX_ARQUIVO_BYTES = 20 * 1024 * 1024

function nomeArquivoAtual(): string | null {
  if (arquivoSelecionado.value) return arquivoSelecionado.value.name
  if (materialForm.value.url?.startsWith('/uploads/materiais/')) {
    return materialForm.value.url.split('/').pop() ?? null
  }
  return null
}

function aoSelecionarArquivo(event: Event) {
  const input = event.target as HTMLInputElement
  const arquivo = input.files?.[0]
  if (!arquivo) return

  if (arquivo.size > MAX_ARQUIVO_BYTES) {
    toast.add({ severity: 'warn', summary: 'Arquivo grande', detail: 'Máximo permitido: 20 MB.', life: 4000 })
    input.value = ''
    return
  }

  arquivoSelecionado.value = arquivo
  input.value = ''
}

function aoSoltarArquivo(event: DragEvent) {
  const arquivo = event.dataTransfer?.files?.[0]
  if (!arquivo) return

  if (arquivo.size > MAX_ARQUIVO_BYTES) {
    toast.add({ severity: 'warn', summary: 'Arquivo grande', detail: 'Máximo permitido: 20 MB.', life: 4000 })
    return
  }

  arquivoSelecionado.value = arquivo
}

function removerArquivoSelecionado() {
  arquivoSelecionado.value = null
  materialForm.value.url = ''
}

function iconeDoTipo(tipo: string) {
  return tipo === 'video' ? 'pi-youtube' : tipo === 'texto' ? 'pi-file-edit' : 'pi-paperclip'
}

function labelDoTipo(tipo: string) {
  return tipo === 'video' ? 'Vídeo' : tipo === 'texto' ? 'Texto' : 'Arquivo'
}

function abrirAdicionarMaterial(missaoId: string) {
  materialDialogMissaoId.value = missaoId
  materialEditandoId.value = null
  materialForm.value = { titulo: '', tipo: 'video', url: '', conteudo_html: '', duracao: '', descricao: '' }
  arquivoSelecionado.value = null
  materialDialogAberto.value = true
}

function abrirEditarMaterial(missaoId: string, material: AdminMaterial) {
  materialDialogMissaoId.value = missaoId
  materialEditandoId.value = material.hash
  materialForm.value = {
    titulo: material.titulo,
    tipo: material.tipo,
    url: material.url ?? '',
    conteudo_html: material.conteudo_html ?? '',
    duracao: material.duracao ?? '',
    descricao: material.descricao ?? '',
  }
  arquivoSelecionado.value = null
  materialDialogAberto.value = true
}

async function salvarMaterial() {
  if (!materialForm.value.titulo.trim()) {
    toast.add({ severity: 'warn', summary: 'Campo obrigatório', detail: 'Informe o título do material.', life: 3000 })
    return
  }

  if (materialForm.value.tipo === 'arquivo' && !arquivoSelecionado.value && !materialForm.value.url) {
    toast.add({ severity: 'warn', summary: 'Arquivo obrigatório', detail: 'Selecione um arquivo para enviar.', life: 3000 })
    return
  }

  const dados: MaterialFormData = {
    titulo: materialForm.value.titulo.trim(),
    tipo: materialForm.value.tipo,
    descricao: materialForm.value.descricao?.trim() || undefined,
    url: materialForm.value.tipo !== 'arquivo' ? (materialForm.value.url?.trim() || undefined) : (materialForm.value.url || undefined),
    conteudo_html: materialForm.value.conteudo_html?.trim() || undefined,
    duracao: materialForm.value.duracao?.trim() || undefined,
  }

  salvandoMaterial.value = true
  try {
    let materialHash: string

    if (materialEditandoId.value) {
      await store.atualizarMaterial(materialEditandoId.value, dados)
      materialHash = materialEditandoId.value
    } else if (materialDialogMissaoId.value) {
      const novo = await store.adicionarMaterial(materialDialogMissaoId.value, dados)
      materialHash = novo.hash
    } else {
      return
    }

    // Upload de arquivo (se selecionado)
    if (arquivoSelecionado.value) {
      await store.uploadArquivoMaterial(materialHash, arquivoSelecionado.value)
    }

    toast.add({
      severity: 'success',
      summary: materialEditandoId.value ? 'Material atualizado' : 'Material adicionado',
      life: 2000,
    })
    materialDialogAberto.value = false
  } catch (err: any) {
    const msg = err?.message ?? 'Não foi possível salvar o material.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  } finally {
    salvandoMaterial.value = false
  }
}

async function confirmarRemoverMaterial(hash: string, titulo: string) {
  confirm.require({
    group: 'headless',
    message: `Remover o material "${titulo}"?`,
    header: 'Remover material',
    icon: 'pi pi-trash',
    acceptLabel: 'Remover',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await store.removerMaterial(hash)
        toast.add({ severity: 'success', summary: 'Removido', life: 2000 })
      } catch {
        toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover.', life: 3000 })
      }
    },
  })
}

// ── Opções dos selects ────────────────────────────────────────────────────

const opcoesArea = computed(() =>
  catalogos.areasAtivas().map((a) => ({ label: a.label, value: a.hash })),
)

const opcoesEtapa = computed(() =>
  catalogos.etapasAtivas().map((e) => ({ label: e.label, value: e.hash })),
)

// ── Carregamento ──────────────────────────────────────────────────────────

onMounted(async () => {
  carregando.value = true
  try {
    await Promise.all([
      catalogos.areas.length === 0 ? catalogos.carregarAreas() : Promise.resolve(),
      catalogos.etapas.length === 0 ? catalogos.carregarEtapas() : Promise.resolve(),
    ])

    if (isEditando.value && jornadaId.value) {
      const t = await store.carregarJornada(jornadaId.value)
      if (t) {
        form.value = {
          titulo: t.titulo,
          descricao: t.descricao ?? '',
          areaHash: t.areaHash || null,
          etapaHash: t.etapaHash || null,
          duracao: t.duracao ?? '',
          publicada: Boolean(t.publicada),
          restrita: Boolean(t.restrita),
        }
      }
    } else {
      // Garante que dados de uma jornada editada anteriormente (capa, missões)
      // não vazem para o formulário de criação, já que jornadaAtual é estado
      // compartilhado da store, não local ao componente.
      store.jornadaAtual = null
    }
  } catch {
    toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível carregar os dados.', life: 4000 })
  } finally {
    carregando.value = false
  }
})

const missoes = computed(() => store.jornadaAtual?.missoes ?? [])
</script>

<template>
  <div class="jornada-form">
    <!-- Header -->
    <div class="tf__header">
      <div>
        <h1 class="tf__title">{{ isEditando ? 'Editar Jornada' : 'Nova Jornada' }}</h1>
        <p class="tf__subtitle">
          {{ isEditando ? 'Atualize as informações da jornada de formação' : 'Preencha os dados para criar uma nova jornada' }}
        </p>
      </div>
      <div class="tf__header-actions">
        <Button label="Cancelar" severity="secondary" text :disabled="salvando" @click="router.push('/dashboard/jornadas')" />
        <Button label="Salvar jornada" icon="pi pi-check" :loading="salvando" @click="salvar" />
      </div>
    </div>

    <!-- Loading -->
    <div v-if="carregando" class="tf__loading">
      <i class="pi pi-spin pi-spinner" /> Carregando...
    </div>

    <template v-else>
      <!-- Grid principal: form + sidebar -->
      <div class="tf__grid">
        <!-- Coluna principal -->
        <div class="tf__main">
          <!-- Informações básicas -->
          <div class="tf__card">
            <h3 class="tf__card-title">Informações básicas</h3>

            <div class="tf__field">
              <label class="tf__label">Título <span class="tf__required">*</span></label>
              <InputText
                v-model="form.titulo"
                placeholder="ex: Formação em Educação Inclusiva"
                class="w-full"
                :disabled="salvando"
                maxlength="150"
              />
            </div>

            <div class="tf__field">
              <label class="tf__label">Descrição</label>
              <Textarea
                v-model="form.descricao"
                placeholder="Descreva o objetivo e público-alvo desta jornada..."
                :rows="4"
                class="w-full"
                :disabled="salvando"
              />
            </div>

            <div class="tf__row">
              <div class="tf__field">
                <label class="tf__label">Área de conhecimento</label>
                <Select
                  v-model="form.areaHash"
                  :options="opcoesArea"
                  optionLabel="label"
                  optionValue="value"
                  placeholder="Selecionar área"
                  class="w-full"
                  :disabled="salvando"
                  showClear
                />
              </div>
              <div class="tf__field">
                <label class="tf__label">Etapa de ensino</label>
                <Select
                  v-model="form.etapaHash"
                  :options="opcoesEtapa"
                  optionLabel="label"
                  optionValue="value"
                  placeholder="Selecionar etapa"
                  class="w-full"
                  :disabled="salvando"
                  showClear
                />
              </div>
            </div>

            <div class="tf__field" style="margin-bottom: 0">
              <label class="tf__label">Duração estimada</label>
              <InputText
                v-model="form.duracao"
                placeholder="ex: 4h30min"
                class="w-full"
                :disabled="salvando"
                style="max-width: 240px"
              />
              <p class="tf__hint">Tempo total para completar a jornada</p>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="tf__sidebar">
          <!-- Publicação -->
          <div class="tf__card">
            <h3 class="tf__card-title" style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #F3F4F6">
              Publicação
            </h3>

            <div class="tf__switch">
              <div>
                <p class="tf__switch-label">Publicada</p>
                <p class="tf__switch-hint">Visível no catálogo público</p>
              </div>
              <ToggleSwitch :model-value="form.publicada" :disabled="salvando" @update:model-value="alternarPublicada" />
            </div>

            <div class="tf__switch" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F3F4F6">
              <div>
                <p class="tf__switch-label">Acesso restrito</p>
                <p class="tf__switch-hint">Requer login para visualizar</p>
              </div>
              <ToggleSwitch :model-value="form.restrita" :disabled="salvando" @update:model-value="alternarRestrita" />
            </div>
          </div>

          <!-- Capa -->
          <div class="tf__card">
            <h3 class="tf__card-title" style="margin-bottom: 12px">Imagem de capa</h3>

            <div
              class="tf__capa-zone"
              :class="{ 'is-loading': enviandoCapa }"
              @click="abrirSeletorCapa"
              style="cursor: pointer"
            >
              <template v-if="enviandoCapa">
                <i class="pi pi-spin pi-spinner tf__capa-icon" />
                <span class="tf__capa-text">Enviando...</span>
              </template>
              <template v-else-if="previewUrl">
                <img :src="previewUrl" alt="Capa da jornada" class="tf__capa-img" />
                <div class="tf__capa-overlay">
                  <i class="pi pi-image" />
                  <span>Trocar capa</span>
                </div>
              </template>
              <template v-else>
                <i class="pi pi-image tf__capa-icon" />
                <span class="tf__capa-text">Clique para adicionar capa</span>
                <span class="tf__capa-hint">JPG, PNG · máx. 5 MB</span>
              </template>
            </div>

            <input
              ref="fileInputRef"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              style="display: none"
              :disabled="enviandoCapa"
              @change="aoSelecionarCapa"
            />

            <div v-if="previewUrl" class="tf__capa-actions">
              <button
                type="button"
                class="tf__capa-btn-trocar"
                :disabled="enviandoCapa || removendoCapa"
                @click="abrirSeletorCapa"
              >
                <i class="pi pi-refresh" /> Trocar capa
              </button>
              <button
                v-if="isEditando"
                type="button"
                class="tf__capa-btn-remover"
                :disabled="enviandoCapa || removendoCapa"
                @click="removerCapa"
              >
                <i :class="removendoCapa ? 'pi pi-spin pi-spinner' : 'pi pi-trash'" />
                {{ removendoCapa ? 'Removendo...' : 'Remover capa' }}
              </button>
              <button
                v-else
                type="button"
                class="tf__capa-btn-remover"
                @click="previewLocal = null; arquivoCapaPendente = null"
              >
                <i class="pi pi-trash" /> Remover capa
              </button>
            </div>

            <p v-if="!isEditando" class="tf__hint" style="margin-top: 8px">
              A imagem será enviada assim que a jornada for salva.
            </p>
          </div>
        </div>
      </div>

      <!-- ── Missões (apenas no modo edição) ─────────────────────────────── -->
      <div v-if="isEditando" class="tf__missoes">
        <div class="tf__missoes-header">
          <div>
            <h2 class="tf__missoes-title">Missões</h2>
            <p class="tf__missoes-hint">
              {{ missoes.length }} missão{{ missoes.length !== 1 ? 's' : '' }} ·
              {{ missoes.reduce((s, m) => s + (m.materiais?.length ?? 0), 0) }} material{{ missoes.reduce((s, m) => s + (m.materiais?.length ?? 0), 0) !== 1 ? 'is' : '' }}
            </p>
          </div>
          <Button
            label="Adicionar missão"
            icon="pi pi-plus"
            severity="secondary"
            outlined
            size="small"
            @click="novoMissaoAberto = true"
          />
        </div>

        <!-- Form de novo missão -->
        <div v-if="novoMissaoAberto" class="tf__novo-missao">
          <div class="tf__field" style="margin-bottom: 12px">
            <label class="tf__label">Título da missão *</label>
            <InputText
              v-model="novoMissaoForm.titulo"
              placeholder="ex: Introdução à Educação Inclusiva"
              class="w-full"
              :disabled="salvandoMissao"
              @keydown.enter="adicionarMissao"
            />
          </div>
          <div class="tf__field" style="margin-bottom: 12px">
            <label class="tf__label">Descrição (opcional)</label>
            <InputText
              v-model="novoMissaoForm.descricao"
              placeholder="Breve descrição da missão..."
              class="w-full"
              :disabled="salvandoMissao"
            />
          </div>
          <div class="tf__novo-missao-actions">
            <Button
              label="Cancelar"
              severity="secondary"
              text
              size="small"
              :disabled="salvandoMissao"
              @click="novoMissaoAberto = false; novoMissaoForm = { titulo: '', descricao: '' }"
            />
            <Button
              label="Adicionar"
              icon="pi pi-check"
              size="small"
              :loading="salvandoMissao"
              @click="adicionarMissao"
            />
          </div>
        </div>

        <!-- Lista de missões -->
        <div v-if="missoes.length === 0 && !novoMissaoAberto" class="tf__missoes-empty">
          <i class="pi pi-list-check" />
          <p>Nenhuma missão adicionada ainda.</p>
          <p class="tf__missoes-empty-hint">Clique em "Adicionar missão" para começar.</p>
        </div>

        <div class="tf__accordion">
          <div
            v-for="(missao, index) in missoes"
            :key="missao.hash"
            class="tf__missao"
          >
            <!-- Header da missão -->
            <div
              class="tf__missao-header"
              :class="{ 'is-expanded': missoesExpandidos.has(missao.hash) }"
              @click="toggleMissao(missao.hash)"
            >
              <div class="tf__missao-header-left">
                <span class="tf__missao-num">{{ index + 1 }}</span>
                <div class="tf__missao-meta">
                  <p class="tf__missao-titulo">{{ missao.titulo }}</p>
                  <p v-if="missao.descricao" class="tf__missao-desc">{{ missao.descricao }}</p>
                </div>
              </div>
              <div class="tf__missao-header-right" @click.stop>
                <span class="tf__missao-count">
                  {{ missao.materiais?.length ?? 0 }} material{{ (missao.materiais?.length ?? 0) !== 1 ? 'is' : '' }}
                </span>
                <Button
                  icon="pi pi-pencil"
                  text rounded size="small" severity="secondary"
                  title="Editar missão"
                  @click="abrirEdicaoMissao(missao); missoesExpandidos.add(missao.hash)"
                />
                <Button
                  icon="pi pi-trash"
                  text rounded size="small" severity="danger"
                  title="Remover missão"
                  @click="confirmarRemoverMissao(missao.hash, missao.titulo)"
                />
                <i
                  class="pi tf__missao-chevron"
                  :class="missoesExpandidos.has(missao.hash) ? 'pi-chevron-up' : 'pi-chevron-down'"
                  @click="toggleMissao(missao.hash)"
                />
              </div>
            </div>

            <!-- Corpo expandido -->
            <div v-if="missoesExpandidos.has(missao.hash)" class="tf__missao-body">
              <!-- Edição inline da missão -->
              <div v-if="missaoEditando === missao.hash" class="tf__missao-edit">
                <div class="tf__row">
                  <div class="tf__field" style="flex: 1; margin-bottom: 0">
                    <label class="tf__label">Título *</label>
                    <InputText
                      v-model="missaoEditForm.titulo"
                      class="w-full"
                      :disabled="salvandoEdicaoMissao"
                    />
                  </div>
                  <div class="tf__field" style="flex: 1; margin-bottom: 0">
                    <label class="tf__label">Descrição</label>
                    <InputText
                      v-model="missaoEditForm.descricao"
                      class="w-full"
                      :disabled="salvandoEdicaoMissao"
                    />
                  </div>
                </div>
                <div class="tf__missao-edit-actions">
                  <Button label="Cancelar" severity="secondary" text size="small" @click="cancelarEdicaoMissao" />
                  <Button label="Salvar missão" size="small" :loading="salvandoEdicaoMissao" @click="salvarEdicaoMissao(missao.hash)" />
                </div>
              </div>

              <!-- Materiais -->
              <div class="tf__materiais">
                <p class="tf__materiais-titulo">Materiais</p>

                <div v-if="!missao.materiais || missao.materiais.length === 0" class="tf__materiais-empty">
                  <i class="pi pi-inbox" />
                  <span>Nenhum material nesta missão.</span>
                </div>

                <div
                  v-for="mat in missao.materiais"
                  :key="mat.hash"
                  class="tf__material-item"
                >
                  <div class="tf__material-icon" :class="`tipo-${mat.tipo}`">
                    <i :class="`pi ${iconeDoTipo(mat.tipo)}`" />
                  </div>
                  <div class="tf__material-info">
                    <p class="tf__material-titulo">{{ mat.titulo }}</p>
                    <p class="tf__material-meta">
                      {{ labelDoTipo(mat.tipo) }}
                      <template v-if="mat.duracao"> · {{ mat.duracao }}</template>
                      <template v-if="mat.tipo === 'arquivo' && mat.url">
                        · <a :href="mat.url" target="_blank" rel="noopener" class="tf__material-link">{{ mat.url.split('/').pop() }}</a>
                      </template>
                    </p>
                  </div>
                  <div class="tf__material-actions">
                    <Button
                      icon="pi pi-pencil"
                      text rounded size="small" severity="secondary"
                      title="Editar material"
                      @click="abrirEditarMaterial(missao.hash, mat)"
                    />
                    <Button
                      icon="pi pi-trash"
                      text rounded size="small" severity="danger"
                      title="Remover material"
                      @click="confirmarRemoverMaterial(mat.hash, mat.titulo)"
                    />
                  </div>
                </div>

                <Button
                  label="Adicionar material"
                  icon="pi pi-plus"
                  text
                  size="small"
                  class="tf__add-material-btn"
                  @click="abrirAdicionarMaterial(missao.hash)"
                />
              </div>

              <!-- Avaliação da missão -->
              <div class="tf__avaliacao-section">
                <p class="tf__materiais-titulo">Avaliação</p>

                <div v-if="editorAvaliacaoMissao === missao.hash" class="tf__avaliacao-editor">
                  <AvaliacaoEditor
                    :missaoId="missao.hash"
                    :avaliacaoId="avaliacaoEditId"
                    @salvo="aoSalvarAvaliacao"
                    @cancelar="editorAvaliacaoMissao = null"
                    @excluida="aoExcluirAvaliacao"
                  />
                </div>

                <div v-else class="tf__avaliacao-info">
                  <div v-if="missao.avaliacao" class="tf__avaliacao-badge">
                    <i class="pi pi-list-check" style="color: #3b82f6" />
                    <span>{{ missao.avaliacao.titulo }}</span>
                    <span class="tf__avaliacao-meta">
                      · {{ missao.avaliacao.total_questoes }} questões
                      · Nota mín. {{ missao.avaliacao.nota_minima.toFixed(1) }}
                    </span>
                  </div>
                  <span v-else class="tf__avaliacao-empty">Nenhuma avaliação nesta missão.</span>
                  <Button
                    :label="missao.avaliacao ? 'Editar avaliação' : 'Adicionar avaliação'"
                    :icon="missao.avaliacao ? 'pi pi-pencil' : 'pi pi-plus'"
                    text
                    size="small"
                    severity="secondary"
                    @click="abrirEditorAvaliacao(missao.hash, missao.avaliacao?.hash)"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- ── Dialog de material ─────────────────────────────────────────── -->
    <Dialog
      v-model:visible="materialDialogAberto"
      :header="materialEditandoId ? 'Editar material' : 'Adicionar material'"
      :style="{ width: '860px', maxWidth: '95vw' }"
      :draggable="false"
      modal
    >
      <div class="mat-dialog">
        <div class="tf__field">
          <label class="tf__label">Título *</label>
          <InputText
            v-model="materialForm.titulo"
            placeholder="ex: Introdução ao tema"
            class="w-full"
            :disabled="salvandoMaterial"
          />
        </div>

        <div class="tf__field">
          <label class="tf__label">Tipo</label>
          <Select
            v-model="materialForm.tipo"
            :options="tiposMaterial"
            optionLabel="label"
            optionValue="value"
            class="w-full"
            :disabled="salvandoMaterial"
          />
        </div>

        <!-- Campos dinâmicos por tipo -->
        <template v-if="materialForm.tipo === 'video'">
          <div class="tf__field">
            <label class="tf__label">URL do vídeo (YouTube/Vimeo)</label>
            <InputText
              v-model="materialForm.url"
              placeholder="https://www.youtube.com/watch?v=..."
              class="w-full"
              :disabled="salvandoMaterial"
            />
          </div>
          <div class="tf__field">
            <label class="tf__label">Duração estimada</label>
            <InputText
              v-model="materialForm.duracao"
              placeholder="ex: 15 min"
              :disabled="salvandoMaterial"
              style="max-width: 180px"
            />
          </div>
        </template>

        <template v-if="materialForm.tipo === 'arquivo'">
          <div class="tf__field">
            <label class="tf__label">Arquivo <span class="tf__required">*</span></label>

            <!-- Arquivo já enviado (edição sem novo arquivo selecionado) -->
            <div v-if="nomeArquivoAtual() && !arquivoSelecionado" class="tf__arquivo-atual">
              <div class="tf__arquivo-chip">
                <i class="pi pi-file-pdf" />
                <span class="tf__arquivo-nome">{{ nomeArquivoAtual() }}</span>
              </div>
              <button type="button" class="tf__arquivo-trocar" @click="arquivoFileInputRef?.click()">
                <i class="pi pi-refresh" /> Trocar arquivo
              </button>
            </div>

            <!-- Arquivo selecionado localmente (ainda não enviado) -->
            <div v-else-if="arquivoSelecionado" class="tf__arquivo-atual">
              <div class="tf__arquivo-chip tf__arquivo-chip--novo">
                <i class="pi pi-file" />
                <span class="tf__arquivo-nome">{{ arquivoSelecionado.name }}</span>
                <span class="tf__arquivo-tamanho">({{ (arquivoSelecionado.size / 1024 / 1024).toFixed(1) }} MB)</span>
              </div>
              <button type="button" class="tf__arquivo-remover" @click="removerArquivoSelecionado">
                <i class="pi pi-times" /> Remover
              </button>
            </div>

            <!-- Zona de upload vazia -->
            <div
              v-else
              class="tf__arquivo-zone"
              :class="{ 'is-disabled': salvandoMaterial }"
              @click="arquivoFileInputRef?.click()"
              @dragover.prevent
              @drop.prevent="aoSoltarArquivo"
            >
              <i class="pi pi-upload tf__arquivo-zone-icon" />
              <p class="tf__arquivo-zone-text">Clique ou arraste o arquivo aqui</p>
              <p class="tf__arquivo-zone-hint">PDF, DOCX ou PPTX · máx. 20 MB</p>
            </div>

            <input
              ref="arquivoFileInputRef"
              type="file"
              :accept="EXTENSOES_ACEITAS.join(',')"
              style="display: none"
              :disabled="salvandoMaterial"
              @change="aoSelecionarArquivo"
            />
          </div>

          <div class="tf__field">
            <label class="tf__label">Duração estimada</label>
            <InputText
              v-model="materialForm.duracao"
              placeholder="ex: 30 min"
              :disabled="salvandoMaterial"
              style="max-width: 180px"
            />
          </div>
        </template>

        <template v-if="materialForm.tipo === 'texto'">
          <div class="tf__field">
            <label class="tf__label">Conteúdo</label>
            <RichTextEditor
              v-model="materialForm.conteudo_html"
              placeholder="Escreva o conteúdo do material de leitura..."
              :disabled="salvandoMaterial"
            />
          </div>
        </template>

        <div class="tf__field" style="margin-bottom: 0">
          <label class="tf__label">Descrição (opcional)</label>
          <InputText
            v-model="materialForm.descricao"
            placeholder="Breve descrição do material..."
            class="w-full"
            :disabled="salvandoMaterial"
          />
        </div>
      </div>

      <template #footer>
        <Button
          label="Cancelar"
          severity="secondary"
          text
          :disabled="salvandoMaterial"
          @click="materialDialogAberto = false"
        />
        <Button
          :label="materialEditandoId ? 'Salvar alterações' : 'Adicionar'"
          icon="pi pi-check"
          :loading="salvandoMaterial"
          @click="salvarMaterial"
        />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.jornada-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

/* Header */
.tf__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.tf__title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.tf__subtitle {
  font-size: 14px;
  color: #9CA3AF;
  margin-top: 4px;
}

.tf__header-actions {
  display: flex;
  gap: 8px;
}

/* Loading */
.tf__loading {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #6B7280;
  padding: 48px;
  justify-content: center;
  font-size: 14px;
}

/* Grid */
.tf__grid {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 24px;
  align-items: start;
}

@media (max-width: 900px) {
  .tf__grid { grid-template-columns: 1fr; }
}

.tf__main,
.tf__sidebar {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

/* Cards */
.tf__card {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  padding: 24px;
}

.tf__card-title {
  font-size: 14px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 20px;
}

/* Campos */
.tf__field {
  margin-bottom: 18px;
}

.tf__label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
}

.tf__required {
  color: #EF4444;
  margin-left: 2px;
}

.tf__hint {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 6px;
}

.tf__row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

@media (max-width: 600px) {
  .tf__row { grid-template-columns: 1fr; }
}

/* Toggle switches */
.tf__switch {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.tf__switch-label {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin: 0 0 2px;
}

.tf__switch-hint {
  font-size: 12px;
  color: #9CA3AF;
  margin: 0;
}

/* Capa */
.tf__capa-zone {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 120px;
  border: 2px dashed #E5E7EB;
  border-radius: 10px;
  background: #F9FAFB;
  overflow: hidden;
  transition: border-color 0.15s, background 0.15s;
}

.tf__capa-zone:hover {
  border-color: #6A42C2;
  background: #FFF9F5;
}

.tf__capa-icon { font-size: 22px; color: #9CA3AF; }
.tf__capa-text { font-size: 13px; font-weight: 500; color: #6B7280; text-align: center; }
.tf__capa-hint { font-size: 11px; color: #9CA3AF; }

.tf__capa-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.tf__capa-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  background: rgba(0, 0, 0, 0.45);
  color: #fff;
  font-size: 12px;
  font-weight: 500;
  opacity: 0;
  transition: opacity 0.15s;
}

.tf__capa-overlay i { font-size: 18px; }
.tf__capa-zone:hover .tf__capa-overlay { opacity: 1; }

.tf__capa-actions {
  display: flex;
  gap: 8px;
  margin-top: 10px;
}

.tf__capa-btn-trocar,
.tf__capa-btn-remover {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  font-weight: 500;
  background: none;
  border: 1px solid #E5E7EB;
  border-radius: 6px;
  padding: 5px 10px;
  cursor: pointer;
  transition: background 0.15s, color 0.15s, border-color 0.15s;
}

.tf__capa-btn-trocar:disabled,
.tf__capa-btn-remover:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.tf__capa-btn-trocar { color: #6B7280; }
.tf__capa-btn-trocar:hover:not(:disabled) { background: #F3F4F6; color: #374151; border-color: #D1D5DB; }

.tf__capa-btn-remover { color: #EF4444; border-color: #FEE2E2; }
.tf__capa-btn-remover:hover:not(:disabled) { background: #FEF2F2; border-color: #FECACA; }

/* Missões section */
.tf__missoes {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.tf__missoes-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.tf__missoes-title {
  font-size: 18px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}

.tf__missoes-hint {
  font-size: 13px;
  color: #6B7280;
  margin-top: 2px;
}

/* Novo missão inline */
.tf__novo-missao {
  background: #fff;
  border: 1px solid #E0E7FF;
  border-radius: 10px;
  padding: 20px;
}

.tf__novo-missao-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 4px;
}

/* Empty */
.tf__missoes-empty {
  text-align: center;
  padding: 40px;
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  color: #9CA3AF;
}

.tf__missoes-empty i { font-size: 28px; display: block; margin-bottom: 8px; }
.tf__missoes-empty p { margin: 0; font-size: 14px; }
.tf__missoes-empty-hint { font-size: 12px; margin-top: 4px !important; }

/* Accordion */
.tf__accordion {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.tf__missao {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 10px;
  overflow: hidden;
}

.tf__missao-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
  cursor: pointer;
  user-select: none;
  transition: background 0.1s;
  gap: 12px;
}

.tf__missao-header:hover { background: #F9FAFB; }
.tf__missao-header.is-expanded { background: #F9FAFB; border-bottom: 1px solid #EAECF0; }

.tf__missao-header-left {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.tf__missao-num {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: #F3F4F6;
  color: #6B7280;
  font-size: 12px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.tf__missao-titulo {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tf__missao-desc {
  font-size: 12px;
  color: #9CA3AF;
  margin: 2px 0 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tf__missao-header-right {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.tf__missao-count {
  font-size: 12px;
  color: #9CA3AF;
  white-space: nowrap;
  margin-right: 4px;
}

.tf__missao-chevron {
  font-size: 12px;
  color: #9CA3AF;
  cursor: pointer;
  padding: 4px;
}

/* Corpo da missão */
.tf__missao-body {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* Edição inline da missão */
.tf__missao-edit {
  background: #F9FAFB;
  border: 1px solid #E5E7EB;
  border-radius: 8px;
  padding: 16px;
}

.tf__missao-edit-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 12px;
}

/* Materiais */
.tf__materiais { display: flex; flex-direction: column; gap: 8px; }

.tf__materiais-titulo {
  font-size: 12px;
  font-weight: 700;
  color: #9CA3AF;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0 0 4px;
}

.tf__materiais-empty {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #D1D5DB;
  font-size: 13px;
  padding: 10px 0;
}

.tf__material-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid #F3F4F6;
  border-radius: 8px;
  background: #FAFAFA;
  transition: background 0.1s;
}

.tf__material-item:hover { background: #F3F4F6; }

.tf__material-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  flex-shrink: 0;
}

.tf__material-icon.tipo-video   { background: #FEE2E2; color: #DC2626; }
.tf__material-icon.tipo-texto   { background: #DBEAFE; color: #1D4ED8; }
.tf__material-icon.tipo-arquivo { background: #D1FAE5; color: #065F46; }

.tf__material-info { flex: 1; min-width: 0; }
.tf__material-titulo { font-size: 13px; font-weight: 600; color: #374151; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tf__material-meta { font-size: 11px; color: #9CA3AF; margin: 2px 0 0; }
.tf__material-link { color: #6366f1; text-decoration: none; }
.tf__material-link:hover { text-decoration: underline; }

.tf__material-actions { display: flex; gap: 2px; flex-shrink: 0; }

.tf__add-material-btn {
  align-self: flex-start;
  margin-top: 4px;
}

/* Avaliação */
.tf__avaliacao-section {
  border-top: 1px solid #F3F4F6;
  padding: 16px 0 4px;
  margin-top: 8px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.tf__avaliacao-editor {
  border: 1px solid #E5E7EB;
  border-radius: 10px;
  padding: 16px;
  background: #FAFAFA;
}

.tf__avaliacao-info {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.tf__avaliacao-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #374151;
  background: #EFF6FF;
  border: 1px solid #BFDBFE;
  border-radius: 6px;
  padding: 5px 10px;
}

.tf__avaliacao-meta {
  color: #6B7280;
  font-size: 12px;
}

.tf__avaliacao-empty {
  font-size: 13px;
  color: #D1D5DB;
}

/* Dialog de material */
.mat-dialog {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-top: 8px;
}

/* Upload de arquivo */
.tf__arquivo-zone {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 32px 20px;
  border: 2px dashed #E5E7EB;
  border-radius: 10px;
  background: #F9FAFB;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s;
  text-align: center;
}

.tf__arquivo-zone:hover:not(.is-disabled) {
  border-color: #6A42C2;
  background: #FFF9F5;
}

.tf__arquivo-zone.is-disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.tf__arquivo-zone-icon {
  font-size: 28px;
  color: #9CA3AF;
}

.tf__arquivo-zone-text {
  font-size: 14px;
  font-weight: 500;
  color: #6B7280;
  margin: 0;
}

.tf__arquivo-zone-hint {
  font-size: 12px;
  color: #9CA3AF;
  margin: 0;
}

.tf__arquivo-atual {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.tf__arquivo-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  background: #F3F4F6;
  border: 1px solid #E5E7EB;
  border-radius: 8px;
  font-size: 13px;
  color: #374151;
  max-width: 420px;
}

.tf__arquivo-chip--novo {
  background: #EFF6FF;
  border-color: #BFDBFE;
  color: #1D4ED8;
}

.tf__arquivo-chip i {
  font-size: 16px;
  flex-shrink: 0;
}

.tf__arquivo-nome {
  font-weight: 500;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 280px;
}

.tf__arquivo-tamanho {
  color: #6B7280;
  font-size: 12px;
  flex-shrink: 0;
}

.tf__arquivo-trocar,
.tf__arquivo-remover {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px 0;
}

.tf__arquivo-trocar { color: #6B7280; }
.tf__arquivo-trocar:hover { color: #374151; }

.tf__arquivo-remover { color: #EF4444; }
.tf__arquivo-remover:hover { text-decoration: underline; }
</style>
