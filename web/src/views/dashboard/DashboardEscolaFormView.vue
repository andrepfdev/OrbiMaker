<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import ToggleSwitch from 'primevue/toggleswitch'
import { useEscolasStore, type EscolaFormData, type TipoEscola } from '@/stores/escolas'
import { useCatalogosStore } from '@/stores/catalogos'
import { useMunicipiosStore } from '@/stores/municipios'
import { api } from '@/services/api'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const store = useEscolasStore()
const catalogos = useCatalogosStore()
const municipios = useMunicipiosStore()

const id = computed(() => (route.params.hash ? route.params.hash as string : null))
const modoEdicao = computed(() => id.value !== null)

const nome = ref('')
const municipioHash = ref<string | null>(null)
const codigo = ref('')
const inep = ref('')
const tipoHash = ref<string | null>(null)
const etapaHash = ref<string | null>(null)
const diretor = ref('')
const bairro = ref('')
const endereco = ref('')
const telefone = ref('')
const totalAlunos = ref<number>(0)
const totalAlunosTexto = ref('')
const ativo = ref(true)

function mascaraTelefone(e: Event) {
  const el = e.target as HTMLInputElement
  let v = el.value.replace(/\D/g, '').slice(0, 11)
  if (v.length > 7) v = `(${v.slice(0, 2)}) ${v.slice(2, 7)}-${v.slice(7)}`
  else if (v.length > 2) v = `(${v.slice(0, 2)}) ${v.slice(2)}`
  else if (v.length > 0) v = `(${v}`
  el.value = v
  telefone.value = v
}

function mascaraTotalAlunos(e: Event) {
  const el = e.target as HTMLInputElement
  const v = el.value.replace(/\D/g, '').slice(0, 6)
  el.value = v
  totalAlunosTexto.value = v
  totalAlunos.value = v ? parseInt(v, 10) : 0
}

function alternarAtivo(valor: boolean) {
  ativo.value = valor
  toast.add({ severity: 'success', summary: valor ? 'Escola ativada' : 'Escola desativada', life: 2000 })
}

const erros = ref<Record<string, string>>({})
const salvando = ref(false)
const opcoesTipo = ref<TipoEscola[]>([])

onMounted(async () => {
  const tipos = await api.get<TipoEscola[]>('/tipo-escolas')
  opcoesTipo.value = tipos

  if (municipios.opcoes.length === 0) {
    await municipios.carregarOpcoes()
  }

  if (catalogos.etapas.length === 0) {
    await catalogos.carregarEtapas()
  }

  if (modoEdicao.value && id.value !== null) {
    try {
      const escola = await store.buscarEscola(id.value)
      if (!escola) throw new Error('não encontrada')
      nome.value = escola.nome
      municipioHash.value = escola.municipioHash ?? null
      codigo.value = escola.escola_code ?? ''
      inep.value = escola.inep_code ?? ''
      tipoHash.value = escola.tipoHash
      etapaHash.value = escola.etapaHash
      diretor.value = escola.gestor ?? ''
      bairro.value = escola.regiao ?? ''
      endereco.value = escola.endereco ?? ''
      telefone.value = escola.telefone ?? ''
      totalAlunos.value = Math.min(Math.max(escola.total_estudantes ?? 0, 0), 999999)
      totalAlunosTexto.value = String(totalAlunos.value)
      ativo.value = escola.status === 'active'
    } catch {
      toast.add({ severity: 'error', summary: 'Não encontrada', detail: 'Escola não encontrada.', life: 3000 })
      router.replace('/dashboard/escolas')
    }
  }
})

function validar(): boolean {
  erros.value = {}
  if (!nome.value.trim()) erros.value.nome = 'Nome é obrigatório.'
  if (!municipioHash.value) erros.value.municipio = 'Município é obrigatório.'
  if (inep.value.trim() && !/^\d{8}$/.test(inep.value.trim())) {
    erros.value.inep = 'O código INEP deve ter exatamente 8 dígitos numéricos.'
  }
  if (!tipoHash.value) erros.value.tipo = 'Tipo de escola é obrigatório.'
  if (!diretor.value.trim()) erros.value.diretor = 'Nome do diretor é obrigatório.'
  if (!bairro.value.trim()) erros.value.bairro = 'Bairro é obrigatório.'
  if (!endereco.value.trim()) erros.value.endereco = 'Endereço é obrigatório.'
  return Object.keys(erros.value).length === 0
}

function montarPayload(): EscolaFormData {
  return {
    nome: nome.value.trim(),
    municipioHash: municipioHash.value,
    codigo: codigo.value.trim().toUpperCase(),
    inep: inep.value.trim() || null,
    tipoHash: tipoHash.value,
    etapaHash: etapaHash.value,
    diretor: diretor.value.trim(),
    bairro: bairro.value.trim(),
    endereco: endereco.value.trim(),
    telefone: telefone.value.trim(),
    totalAlunos: totalAlunos.value ?? 0,
    ativo: ativo.value,
  }
}

async function salvar() {
  if (!validar()) return
  salvando.value = true

  try {
    const dados = montarPayload()
    if (modoEdicao.value && id.value !== null) {
      await store.atualizar(id.value, dados)
      toast.add({ severity: 'success', summary: 'Salvo', detail: 'Escola atualizada com sucesso.', life: 3000 })
    } else {
      await store.criar(dados)
      toast.add({ severity: 'success', summary: 'Cadastrada', detail: 'Escola cadastrada com sucesso.', life: 3000 })
    }
    router.push('/dashboard/escolas')
  } catch (err: any) {
    if (err?.errors) {
      const map: Record<string, string> = {
        nome: 'nome',
        municipio_id: 'municipio',
        municipioHash: 'municipio',
        escola_code: 'codigo',
        inep_code: 'inep',
      }
      Object.entries(err.errors).forEach(([campo, msg]) => {
        const chave = map[campo] ?? campo
        erros.value[chave] = msg as string
      })
    }
    const msg = err?.errors
      ? Object.values(err.errors).join(' · ')
      : err?.message ?? 'Erro ao salvar escola.'
    toast.add({ severity: 'error', summary: 'Erro ao salvar', detail: msg, life: 5000 })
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
        @click="router.push('/dashboard/escolas')"
      >
        <i class="pi pi-arrow-left" />
        Escolas
      </button>
      <h1 class="text-[22px] font-bold text-gray-900 m-0">
        {{ modoEdicao ? 'Editar escola' : 'Nova escola' }}
      </h1>
    </div>

    <!-- Layout duas colunas -->
    <div class="grid gap-6 items-start" style="grid-template-columns: minmax(0, 1fr) 40%;">

      <!-- Coluna esquerda: formulário -->
      <div class="flex flex-col gap-5">

        <!-- Identificação -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-building text-gray-400 text-[15px]" />
            Identificação
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <!-- Nome -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Nome da escola <span class="text-red-500">*</span>
              </label>
              <InputText
                v-model="nome"
                placeholder="Ex: E.M. João XXIII"
                maxlength="255"
                :class="{ 'p-invalid': erros.nome }"
                class="w-full"
              />
              <small v-if="erros.nome" class="text-[12px] text-red-500">{{ erros.nome }}</small>
            </div>

            <!-- Município -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Município <span class="text-red-500">*</span>
              </label>
              <Select
                v-model="municipioHash"
                :options="municipios.opcoes"
                optionLabel="nome"
                optionValue="hash"
                filter
                placeholder="Selecione o município"
                :class="{ 'p-invalid': erros.municipio }"
                class="w-full"
              >
                <template #option="{ option }">
                  {{ option.nome }} <span class="text-gray-400">— {{ option.uf }}</span>
                </template>
              </Select>
              <small v-if="erros.municipio" class="text-[12px] text-red-500">{{ erros.municipio }}</small>
              <small v-else class="text-[12px] text-gray-400">Tenant ao qual a escola pertence</small>
            </div>

            <!-- Código interno -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Código interno</label>
              <InputText
                v-model="codigo"
                placeholder="Ex: GRA-001"
                maxlength="50"
                :class="{ 'p-invalid': erros.codigo }"
                class="w-full"
              />
              <small v-if="erros.codigo" class="text-[12px] text-red-500">{{ erros.codigo }}</small>
              <small v-else class="text-[12px] text-gray-400">Deixe em branco para gerar automaticamente</small>
            </div>

            <!-- INEP -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Código INEP</label>
              <InputText
                v-model="inep"
                placeholder="Ex: 21091201"
                maxlength="8"
                :class="{ 'p-invalid': erros.inep }"
                class="w-full"
              />
              <small v-if="erros.inep" class="text-[12px] text-red-500">{{ erros.inep }}</small>
              <small v-else class="text-[12px] text-gray-400">8 dígitos numéricos · opcional</small>
            </div>

            <!-- Tipo -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Tipo <span class="text-red-500">*</span>
              </label>
              <Select
                v-model="tipoHash"
                :options="opcoesTipo"
                optionLabel="tipo"
                optionValue="hash"
                placeholder="Selecione o tipo"
                :class="{ 'p-invalid': erros.tipo }"
                class="w-full"
              />
              <small v-if="erros.tipo" class="text-[12px] text-red-500">{{ erros.tipo }}</small>
            </div>

            <!-- Etapa de ensino -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Etapa de ensino</label>
              <Select
                v-model="etapaHash"
                :options="catalogos.etapasAtivas()"
                optionLabel="label"
                optionValue="hash"
                placeholder="Selecione a etapa"
                showClear
                class="w-full"
              />
            </div>

            <!-- Total de alunos -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Total de alunos</label>
              <InputText
                :value="totalAlunosTexto"
                inputmode="numeric"
                placeholder="0"
                class="w-full"
                @input="mascaraTotalAlunos"
              />
            </div>

            <!-- Status -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Status</label>
              <div class="flex items-center gap-3">
                <ToggleSwitch :model-value="ativo" @update:model-value="alternarAtivo" />
                <span class="text-[14px] text-gray-700">
                  {{ ativo ? 'Escola ativa — aparece no sistema' : 'Escola inativa — oculta para usuários' }}
                </span>
              </div>
            </div>

          </div>
        </div>

        <!-- Localização e contato -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-map-marker text-gray-400 text-[15px]" />
            Localização e contato
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Endereço <span class="text-red-500">*</span>
              </label>
              <InputText
                v-model="endereco"
                placeholder="Ex: Rua das Flores, 120"
                maxlength="255"
                :class="{ 'p-invalid': erros.endereco }"
                class="w-full"
              />
              <small v-if="erros.endereco" class="text-[12px] text-red-500">{{ erros.endereco }}</small>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Bairro <span class="text-red-500">*</span>
              </label>
              <InputText
                v-model="bairro"
                placeholder="Ex: Centro"
                maxlength="100"
                :class="{ 'p-invalid': erros.bairro }"
                class="w-full"
              />
              <small v-if="erros.bairro" class="text-[12px] text-red-500">{{ erros.bairro }}</small>
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Telefone</label>
              <InputText
                :value="telefone"
                placeholder="(99) 99999-9999"
                class="w-full"
                maxlength="15"
                @input="mascaraTelefone"
              />
            </div>

          </div>
        </div>

        <!-- Gestão -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-user text-gray-400 text-[15px]" />
            Gestão
          </h2>
          <div class="flex flex-col gap-1.5">
            <label class="text-[13px] font-semibold text-gray-700">
              Diretor(a) responsável <span class="text-red-500">*</span>
            </label>
            <InputText
              v-model="diretor"
              placeholder="Ex: Ana Paula Ferreira"
              maxlength="255"
              :class="{ 'p-invalid': erros.diretor }"
              class="w-full"
            />
            <small v-if="erros.diretor" class="text-[12px] text-red-500">{{ erros.diretor }}</small>
          </div>
        </div>

        <!-- Rodapé -->
        <div class="bg-white border border-[#EAECF0] rounded-xl px-7 py-5 flex justify-end gap-3">
          <Button
            label="Cancelar"
            severity="secondary"
            text
            :disabled="salvando"
            @click="router.push('/dashboard/escolas')"
          />
          <Button
            :label="modoEdicao ? 'Salvar alterações' : 'Cadastrar escola'"
            icon="pi pi-check"
            :loading="salvando"
            @click="salvar"
          />
        </div>

      </div>

      <!-- Coluna direita: painel informativo (sticky) -->
      <aside class="flex flex-col gap-4 sticky top-20">

        <!-- O que é o INEP -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-5 flex flex-col gap-3">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-700 text-[15px] shrink-0">
              <i class="pi pi-info-circle" />
            </div>
            <h3 class="text-[13px] font-bold text-gray-900 m-0">O que é o código INEP?</h3>
          </div>
          <p class="text-[13px] text-gray-500 leading-relaxed m-0">
            Identificador oficial de 8 dígitos atribuído pelo
            <strong class="text-gray-700">Instituto Nacional de Estudos e Pesquisas Educacionais</strong>
            a cada estabelecimento de ensino do Brasil.
          </p>
          <p class="text-[13px] text-gray-500 leading-relaxed m-0">
            Utilizado no Censo Escolar, SAEB e sistemas federais de educação.
            Mantenha-o atualizado para cruzamento correto de dados com o MEC.
          </p>
          <a
            href="https://anonymousdata.inep.gov.br/analytics/saw.dll?Portal&PortalPath=%2Fshared%2FCenso%20da%20Educa%C3%A7%C3%A3o%20B%C3%A1sica%2F_portal%2FCat%C3%A1logo%20de%20Escolas"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-blue-700 hover:text-blue-800 hover:underline no-underline transition-colors"
          >
            <i class="pi pi-external-link text-[12px]" />
            Consultar no Catálogo de Escolas — INEP
          </a>
        </div>

        <!-- Dica campos -->
        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 flex items-start gap-2.5">
          <i class="pi pi-lightbulb text-[15px] text-amber-500 mt-0.5 shrink-0" />
          <p class="text-[13px] text-gray-500 leading-relaxed m-0">
            Campos com <strong class="text-red-500">*</strong> são obrigatórios.
            O INEP e o telefone são opcionais, mas recomendados para integração com sistemas do MEC.
          </p>
        </div>

      </aside>

    </div>
  </div>
</template>
