<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Textarea from 'primevue/textarea'
import InputNumber from 'primevue/inputnumber'
import ToggleSwitch from 'primevue/toggleswitch'
import Select from 'primevue/select'
import { api } from '@/services/api'
import type { BannerCta } from '@/stores/banners'

// URL base para montar preview de imagens já salvas no servidor
const BASE_UPLOADS = `${import.meta.env.VITE_API_URL ?? ''}/uploads/banners/`

const router = useRouter()
const route = useRoute()
const toast = useToast()

const isEditando = computed(() => route.params.hash !== undefined)
const bannerId = computed(() =>
  typeof route.params.hash === 'string' ? route.params.hash : undefined,
)

interface BannerForm {
  badge: string
  titulo_linha1: string
  titulo_destaque: string
  titulo_linha3: string
  descricao: string
  imagem: string
  gradient_overlay: string
  ordem: number
  ativo: boolean
  ctas: BannerCta[]
}

const gradientOpcoes = [
  { label: 'Escuro padrão (95% → 35%)',    value: 'from-black/95 to-black/35' },
  { label: 'Escuro suave (80% → 20%)',     value: 'from-black/80 to-black/20' },
  { label: 'Escuro intenso (90% → 60%)',   value: 'from-black/90 to-black/60' },
  { label: 'Azul profundo',                value: 'from-blue-950/90 to-blue-900/40' },
  { label: 'Verde profundo',               value: 'from-emerald-950/90 to-emerald-900/40' },
  { label: 'Laranja AVA',                  value: 'from-violet-950/85 to-violet-600/30' },
  { label: 'Roxo elegante',                value: 'from-purple-950/90 to-purple-800/35' },
  { label: 'Slate moderno',                value: 'from-slate-900/90 to-slate-700/30' },
  { label: 'Transparente suave',           value: 'from-black/50 to-black/10' },
  { label: 'Diagonal escuro',              value: 'from-black/95 via-black/60 to-transparent' },
]

const formulario = ref<BannerForm>({
  badge: '',
  titulo_linha1: '',
  titulo_destaque: '',
  titulo_linha3: '',
  descricao: '',
  imagem: '',             // nome do arquivo salvo no servidor (ex: banner_xxx.webp)
  gradient_overlay: 'from-black/95 to-black/35',
  ordem: 1,
  ativo: true,
  ctas: [
    { label: '', href: '', primary: true },
  ],
})

// ── Upload de imagem ────────────────────────────────────────────────────────
const fileInputRef = ref<HTMLInputElement | null>(null)
const previewLocal = ref<string | null>(null)   // blob URL do arquivo selecionado localmente
const enviandoImagem = ref(false)

/** URL a exibir no preview: blob local (novo) ou imagem já salva (edição) */
const previewUrl = computed(() => {
  if (previewLocal.value) return previewLocal.value
  if (formulario.value.imagem) return BASE_UPLOADS + formulario.value.imagem
  return null
})

/** Converte o valor do gradient_overlay para CSS inline */
const gradientStyle = computed(() => {
  const map: Record<string, string> = {
    'from-black/95 to-black/35': 'linear-gradient(to right, rgba(0,0,0,0.95), rgba(0,0,0,0.35))',
    'from-black/80 to-black/20': 'linear-gradient(to right, rgba(0,0,0,0.80), rgba(0,0,0,0.20))',
    'from-black/90 to-black/60': 'linear-gradient(to right, rgba(0,0,0,0.90), rgba(0,0,0,0.60))',
    'from-blue-950/90 to-blue-900/40': 'linear-gradient(to right, rgba(23,37,84,0.90), rgba(30,58,138,0.40))',
    'from-emerald-950/90 to-emerald-900/40': 'linear-gradient(to right, rgba(2,44,34,0.90), rgba(6,78,59,0.40))',
    'from-violet-950/85 to-violet-600/30': 'linear-gradient(to right, rgba(67,20,7,0.85), rgba(234,88,12,0.30))',
    'from-purple-950/90 to-purple-800/35': 'linear-gradient(to right, rgba(59,7,100,0.90), rgba(107,33,168,0.35))',
    'from-slate-900/90 to-slate-700/30': 'linear-gradient(to right, rgba(15,23,42,0.90), rgba(51,65,85,0.30))',
    'from-black/50 to-black/10': 'linear-gradient(to right, rgba(0,0,0,0.50), rgba(0,0,0,0.10))',
    'from-black/95 via-black/60 to-transparent': 'linear-gradient(to right, rgba(0,0,0,0.95), rgba(0,0,0,0.60), transparent)',
  }
  const bg = map[formulario.value.gradient_overlay] ?? map['from-black/95 to-black/35']
  return { background: bg }
})

function abrirSeletor() {
  fileInputRef.value?.click()
}

const TAMANHO_MAX_MB = 5
const TAMANHO_MAX_BYTES = TAMANHO_MAX_MB * 1024 * 1024

async function aoSelecionarArquivo(event: Event) {
  const input = event.target as HTMLInputElement
  const arquivo = input.files?.[0]
  if (!arquivo) return

  // Valida tamanho antes de qualquer upload
  if (arquivo.size > TAMANHO_MAX_BYTES) {
    const tamanhoMB = (arquivo.size / 1024 / 1024).toFixed(1)
    toast.add({
      severity: 'warn',
      summary: 'Arquivo muito grande',
      detail: `O arquivo selecionado tem ${tamanhoMB} MB. O limite é ${TAMANHO_MAX_MB} MB. Use uma imagem menor ou comprima antes de enviar.`,
      life: 6000,
    })
    input.value = ''
    return
  }

  // Prévia local imediata — sem esperar o upload
  previewLocal.value = URL.createObjectURL(arquivo)

  // Upload para o backend
  enviandoImagem.value = true
  try {
    const formData = new FormData()
    formData.append('imagem', arquivo)

    const res = await fetch(`${import.meta.env.VITE_API_URL ?? ''}/api/banners/upload`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      body: formData,
    })

    if (!res.ok) {
      const erro = await res.json()
      throw new Error(erro.error ?? 'Falha no upload')
    }

    const data = await res.json()
    formulario.value.imagem = data.imagem   // salva só o nome do arquivo
    toast.add({ severity: 'success', summary: 'Imagem enviada', life: 2000 })
  } catch (e: any) {
    previewLocal.value = null
    formulario.value.imagem = ''
    toast.add({ severity: 'error', summary: 'Erro no upload', detail: e.message, life: 4000 })
  } finally {
    enviandoImagem.value = false
    input.value = ''  // permite selecionar o mesmo arquivo novamente
  }
}

async function removerImagem() {
  // Se está editando e a imagem já está salva no servidor, remove via API
  if (isEditando.value && bannerId.value && formulario.value.imagem && !previewLocal.value) {
    enviandoImagem.value = true
    try {
      await fetch(`/api/banners/${bannerId.value}/imagem`, {
        method: 'DELETE',
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      })
    } catch {
      toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível remover a imagem do servidor.', life: 3000 })
      return
    } finally {
      enviandoImagem.value = false
    }
  }

  previewLocal.value = null
  formulario.value.imagem = ''
  toast.add({ severity: 'success', summary: 'Imagem removida', life: 2000 })
}

function alternarAtivo(valor: boolean) {
  formulario.value.ativo = valor
  toast.add({ severity: 'success', summary: valor ? 'Banner ativado' : 'Banner desativado', life: 2000 })
}

const carregando = ref(false)

onMounted(async () => {
  if (isEditando.value && bannerId.value) {
    carregando.value = true
    try {
      const banner = await api.get<BannerForm>(`/banners/${bannerId.value}`)
      formulario.value = {
        badge: banner.badge,
        titulo_linha1: banner.titulo_linha1,
        titulo_destaque: banner.titulo_destaque,
        titulo_linha3: banner.titulo_linha3,
        descricao: banner.descricao,
        imagem: banner.imagem,
        gradient_overlay: banner.gradient_overlay,
        ordem: banner.ordem,
        ativo: banner.ativo,
        ctas: banner.ctas.map((c) => ({ ...c })),
      }
    } catch (error) {
      toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível carregar o banner', life: 3000 })
      setTimeout(() => router.push('/dashboard/banners'), 1000)
    } finally {
      carregando.value = false
    }
  }
})

function adicionarCta() {
  if (formulario.value.ctas.length >= 3) {
    toast.add({ severity: 'warn', summary: 'Limite', detail: 'Máximo de 3 botões por banner', life: 3000 })
    return
  }
  formulario.value.ctas.push({ label: '', href: '', primary: false })
}

function removerCta(index: number) {
  formulario.value.ctas.splice(index, 1)
}

function definirCtaPrimario(index: number) {
  formulario.value.ctas.forEach((c, i) => {
    c.primary = i === index
  })
}

function validar(): boolean {
  if (!formulario.value.titulo_linha1.trim()) {
    toast.add({ severity: 'warn', summary: 'Aviso', detail: 'Título (linha 1) é obrigatório', life: 3000 })
    return false
  }
  if (!formulario.value.titulo_destaque.trim()) {
    toast.add({ severity: 'warn', summary: 'Aviso', detail: 'Título em destaque é obrigatório', life: 3000 })
    return false
  }
  if (!formulario.value.titulo_linha3.trim()) {
    toast.add({ severity: 'warn', summary: 'Aviso', detail: 'Título (linha 3) é obrigatório', life: 3000 })
    return false
  }
  for (const [i, cta] of formulario.value.ctas.entries()) {
    if (!cta.label.trim()) {
      toast.add({ severity: 'warn', summary: 'Aviso', detail: `Botão ${i + 1}: texto é obrigatório`, life: 3000 })
      return false
    }
    if (!cta.href.trim()) {
      toast.add({ severity: 'warn', summary: 'Aviso', detail: `Botão ${i + 1}: link é obrigatório`, life: 3000 })
      return false
    }
  }
  return true
}

async function salvar() {
  if (!validar()) return

  carregando.value = true
  try {
    const dados = { ...formulario.value }

    if (isEditando.value && bannerId.value) {
      await api.put(`/banners/${bannerId.value}`, dados)
      toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Banner atualizado', life: 3000 })
    } else {
      await api.post('/banners', dados)
      toast.add({ severity: 'success', summary: 'Sucesso', detail: 'Banner criado', life: 3000 })
    }

    setTimeout(() => router.push('/dashboard/banners'), 800)
  } catch (error: any) {
    const msg = error?.message ?? 'Ocorreu um erro ao salvar o banner'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  } finally {
    carregando.value = false
  }
}

function cancelar() {
  router.push('/dashboard/banners')
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="form-header">
      <div>
        <h1 class="form-title">{{ isEditando ? 'Editar Banner' : 'Novo Banner' }}</h1>
        <p class="form-subtitle">
          {{ isEditando ? 'Atualize o conteúdo do slide' : 'Adicione um novo slide ao carrossel da home' }}
        </p>
      </div>
      <div class="form-actions-top">
        <Button label="Cancelar" severity="secondary" text :disabled="carregando" @click="cancelar" />
        <Button label="Salvar" icon="pi pi-check" :loading="carregando" @click="salvar" />
      </div>
    </div>

    <form @submit.prevent="salvar" class="form-grid">
      <!-- Coluna principal -->
      <div class="form-content">

        <!-- Textos do título -->
        <div class="form-card">
          <h3 class="card-title">Título do slide</h3>
          <p class="card-hint">O título é exibido em três linhas. A linha do meio aparece em destaque (laranja).</p>

          <div class="field-group">
            <label class="field-label">Linha 1 *</label>
            <InputText
              v-model="formulario.titulo_linha1"
              placeholder="ex: Formação que"
              class="w-full"
              :disabled="carregando"
            />
          </div>

          <div class="field-group">
            <label class="field-label">Destaque (laranja) *</label>
            <InputText
              v-model="formulario.titulo_destaque"
              placeholder="ex: transforma"
              class="w-full"
              :disabled="carregando"
            />
          </div>

          <div class="field-group" style="margin-bottom: 0">
            <label class="field-label">Linha 3 *</label>
            <InputText
              v-model="formulario.titulo_linha3"
              placeholder="ex: sala de aula"
              class="w-full"
              :disabled="carregando"
            />
          </div>
        </div>

        <!-- Descrição -->
        <div class="form-card">
          <label class="field-label">Descrição</label>
          <Textarea
            v-model="formulario.descricao"
            placeholder="Texto de apoio exibido abaixo do título..."
            :rows="3"
            class="w-full"
            :disabled="carregando"
          />
        </div>

        <!-- CTAs -->
        <div class="form-card">
          <div class="ctas-header">
            <div>
              <h3 class="card-title">Botões de ação (CTAs)</h3>
              <p class="card-hint">Máximo 3 botões. O botão primário é exibido em destaque.</p>
            </div>
            <Button
              label="Adicionar"
              icon="pi pi-plus"
              size="small"
              severity="secondary"
              outlined
              :disabled="carregando || formulario.ctas.length >= 3"
              @click="adicionarCta"
            />
          </div>

          <div
            v-for="(cta, index) in formulario.ctas"
            :key="index"
            class="cta-item"
          >
            <div class="cta-item__header">
              <span class="cta-item__label">Botão {{ index + 1 }}</span>
              <div class="cta-item__actions">
                <button
                  type="button"
                  class="cta-primary-btn"
                  :class="{ 'is-primary': cta.primary }"
                  :title="cta.primary ? 'Botão primário' : 'Definir como primário'"
                  @click="definirCtaPrimario(index)"
                >
                  <i class="pi pi-star-fill" />
                  {{ cta.primary ? 'Primário' : 'Secundário' }}
                </button>
                <button
                  v-if="formulario.ctas.length > 1"
                  type="button"
                  class="cta-remove-btn"
                  title="Remover botão"
                  @click="removerCta(index)"
                >
                  <i class="pi pi-times" />
                </button>
              </div>
            </div>
            <div class="cta-item__fields">
              <div class="field-group" style="margin-bottom: 0; flex: 1">
                <label class="field-label">Texto *</label>
                <InputText
                  v-model="cta.label"
                  placeholder="ex: Ver Jornadas"
                  class="w-full"
                  :disabled="carregando"
                />
              </div>
              <div class="field-group" style="margin-bottom: 0; flex: 1">
                <label class="field-label">Link *</label>
                <InputText
                  v-model="cta.href"
                  placeholder="ex: #jornadas ou /jornadas"
                  class="w-full"
                  :disabled="carregando"
                />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="form-sidebar">
        <div class="form-card">
          <h3 class="card-title" style="margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #F3F4F6">
            Configurações
          </h3>

          <!-- Badge -->
          <div class="field-group">
            <label class="field-label">Badge (etiqueta)</label>
            <InputText
              v-model="formulario.badge"
              placeholder="ex: Formação Continuada 2026"
              class="w-full"
              :disabled="carregando"
            />
            <p class="field-hint">Texto pequeno acima do título</p>
          </div>

          <!-- Imagem -->
          <div class="field-group">
            <label class="field-label">Imagem de fundo</label>

            <!-- Zona de upload -->
            <div
              class="upload-zone"
              :class="{ 'is-loading': enviandoImagem }"
              @click="abrirSeletor"
            >
              <template v-if="enviandoImagem">
                <i class="pi pi-spin pi-spinner upload-zone__icon" />
                <span class="upload-zone__text">Convertendo para WebP…</span>
              </template>
              <template v-else-if="previewUrl">
                <img :src="previewUrl" alt="Prévia" class="upload-zone__preview" />
                <div
                  class="upload-zone__gradient-overlay"
                  :style="gradientStyle"
                  aria-hidden="true"
                />
                <div class="upload-zone__overlay">
                  <i class="pi pi-image" />
                  <span>Trocar imagem</span>
                </div>
              </template>
              <template v-else>
                <i class="pi pi-cloud-upload upload-zone__icon" />
                <span class="upload-zone__text">Clique para selecionar</span>
                <span class="upload-zone__hint">JPG, PNG ou WebP · máx. {{ TAMANHO_MAX_MB }} MB</span>
              </template>
            </div>

            <!-- Input file oculto -->
            <input
              ref="fileInputRef"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="upload-hidden"
              :disabled="enviandoImagem || carregando"
              @change="aoSelecionarArquivo"
            />

            <!-- Botão remover -->
            <button
              v-if="previewUrl && !enviandoImagem"
              type="button"
              class="upload-remove"
              @click.stop="removerImagem"
            >
              <i class="pi pi-times" /> Remover imagem
            </button>
          </div>

          <!-- Gradiente -->
          <div class="field-group">
            <label class="field-label">Sobreposição escura</label>
            <Select
              v-model="formulario.gradient_overlay"
              :options="gradientOpcoes"
              option-label="label"
              option-value="value"
              class="w-full"
              :disabled="carregando"
            />
          </div>

          <!-- Ordem -->
          <div class="field-group">
            <label class="field-label">Ordem de exibição</label>
            <InputNumber
              v-model="formulario.ordem"
              :min="1"
              :max="99"
              class="w-full"
              :disabled="carregando"
            />
            <p class="field-hint">Menor número aparece primeiro</p>
          </div>

          <!-- Ativo -->
          <div class="field-switch">
            <div class="field-switch__info">
              <label class="field-label" style="margin-bottom: 0">Ativo</label>
              <p class="field-hint">Exibe o banner no carrossel</p>
            </div>
            <ToggleSwitch :model-value="formulario.ativo" :disabled="carregando" @update:model-value="alternarAtivo" />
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

.form-grid {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 24px;
  align-items: start;
}

@media (max-width: 900px) {
  .form-grid { grid-template-columns: 1fr; }
}

.form-content,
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

.card-title {
  font-size: 14px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 4px;
}

.card-hint {
  font-size: 12px;
  color: #9CA3AF;
  margin-bottom: 20px;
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

.field-hint {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 6px;
}

.field-switch {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 16px;
  border-top: 1px solid #F3F4F6;
}

.field-switch__info { min-width: 0; }

/* CTAs */
.ctas-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 20px;
}

.cta-item {
  border: 1px solid #EAECF0;
  border-radius: 10px;
  padding: 16px;
  margin-bottom: 12px;
}

.cta-item:last-child { margin-bottom: 0; }

.cta-item__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

.cta-item__label {
  font-size: 12px;
  font-weight: 600;
  color: #9CA3AF;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.cta-item__actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.cta-item__fields {
  display: flex;
  gap: 12px;
}

@media (max-width: 600px) {
  .cta-item__fields { flex-direction: column; }
}

.cta-primary-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  font-weight: 500;
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid #E5E7EB;
  background: #F9FAFB;
  color: #9CA3AF;
  cursor: pointer;
  transition: all 0.12s;
}

.cta-primary-btn i { font-size: 11px; }

.cta-primary-btn.is-primary {
  background: #FFF4EC;
  border-color: #6A42C2;
  color: #6A42C2;
}

.cta-remove-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: 1px solid #FEE2E2;
  background: #FFF5F5;
  color: #EF4444;
  cursor: pointer;
  transition: all 0.12s;
  font-size: 12px;
}

.cta-remove-btn:hover {
  background: #FEE2E2;
}

/* Upload zone */
.upload-zone {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 130px;
  border: 2px dashed #E5E7EB;
  border-radius: 10px;
  background: #F9FAFB;
  cursor: pointer;
  overflow: hidden;
  transition: border-color 0.15s, background 0.15s;
}

.upload-zone:hover {
  border-color: #6A42C2;
  background: #FFF9F5;
}

.upload-zone.is-loading {
  cursor: wait;
  opacity: 0.7;
}

.upload-zone__icon {
  font-size: 24px;
  color: #9CA3AF;
}

.upload-zone__text {
  font-size: 13px;
  font-weight: 500;
  color: #6B7280;
}

.upload-zone__hint {
  font-size: 11px;
  color: #9CA3AF;
}

.upload-zone__preview {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.upload-zone__gradient-overlay {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.upload-zone__overlay {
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

.upload-zone__overlay i {
  font-size: 20px;
}

.upload-zone:hover .upload-zone__overlay {
  opacity: 1;
}

.upload-hidden {
  display: none;
}

.upload-remove {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 8px;
  font-size: 12px;
  color: #EF4444;
  background: none;
  border: none;
  cursor: pointer;
  padding: 0;
}

.upload-remove:hover {
  text-decoration: underline;
}
</style>
