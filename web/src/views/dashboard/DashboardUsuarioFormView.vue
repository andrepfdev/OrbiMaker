<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import ToggleSwitch from 'primevue/toggleswitch'
import { api } from '@/services/api'
import { useEscolasStore } from '@/stores/escolas'
import { useMunicipiosStore } from '@/stores/municipios'
import { anosEscolares } from '@/data/anosEscolares'

const router = useRouter()
const route = useRoute()
const toast = useToast()
const esclasStore = useEscolasStore()
const municipiosStore = useMunicipiosStore()

const id = computed(() => (route.params.hash ? route.params.hash as string : null))
const modoEdicao = computed(() => id.value !== null)

const nome = ref('')
const email = ref('')
const matricula = ref('')
const whatsapp = ref('')

function normalizarEmailInput(e: Event) {
  const el = e.target as HTMLInputElement
  const v = el.value.toLowerCase()
  el.value = v
  email.value = v
}

function mascaraWhatsApp(e: Event) {
  const el = e.target as HTMLInputElement
  let v = el.value.replace(/\D/g, '').slice(0, 11)
  if (v.length > 7) v = `(${v.slice(0, 2)}) ${v.slice(2, 7)}-${v.slice(7)}`
  else if (v.length > 2) v = `(${v.slice(0, 2)}) ${v.slice(2)}`
  else if (v.length > 0) v = `(${v}`
  el.value = v
  whatsapp.value = v
}
const escolaId = ref<string>('')
const municipioHash = ref<string | null>(null)
const anoEscolar = ref<string | null>(null)
const role = ref('professor')
const ativo = ref(true)

// professor/aluno/gestor pertencem a um município; aluno também exige escola + ano
const precisaMunicipio = computed(() => ['professor', 'aluno', 'gestor'].includes(role.value))
const precisaEscolaEAno = computed(() => role.value === 'aluno')

function alternarAtivo(valor: boolean) {
  ativo.value = valor
  toast.add({ severity: 'success', summary: valor ? 'Usuário ativado' : 'Usuário desativado', life: 2000 })
}
const erros = ref<Record<string, string>>({})
const salvando = ref(false)
const carregando = ref(false)
const carregandoEscolas = ref(false)

// Perfil de formador
const perfilFormacao = ref('')
const perfilInstituicao = ref('')
const perfilBio = ref('')
const perfilEspecialidades = ref<string[]>([])
const tagInput = ref('')

function adicionarTag() {
  const val = tagInput.value.trim().replace(/,$/, '')
  if (val && !perfilEspecialidades.value.includes(val)) {
    perfilEspecialidades.value.push(val)
  }
  tagInput.value = ''
}

function removerTag(idx: number) {
  perfilEspecialidades.value.splice(idx, 1)
}

function onTagKeydown(e: KeyboardEvent) {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault()
    adicionarTag()
  } else if (e.key === 'Backspace' && tagInput.value === '' && perfilEspecialidades.value.length) {
    perfilEspecialidades.value.pop()
  }
}

const opcoesRole = [
  { label: 'Administrador', value: 'admin' },
  { label: 'Gestor', value: 'gestor' },
  { label: 'Formador', value: 'formador' },
  { label: 'Professor', value: 'professor' },
  { label: 'Aluno', value: 'aluno' },
]

onMounted(async () => {
  // Carrega escolas para o dropdown
  carregandoEscolas.value = true
  try {
    await Promise.all([
      esclasStore.carregarOpcoes(),
      municipiosStore.opcoes.length === 0 ? municipiosStore.carregarOpcoes() : Promise.resolve(),
    ])
  } finally {
    carregandoEscolas.value = false
  }

  if (modoEdicao.value && id.value !== null) {
    carregando.value = true
    try {
      const user = await api.get<{
        hash: string
        name: string
        email: string
        matricula: string | null
        whatsapp: string | null
        role: string
        schoolHash: string | null
        municipioHash: string | null
        ano_escolar: string | null
        status: string
        formacao?: string | null
        instituicao?: string | null
        bio?: string | null
        especialidades?: string | null
      }>(`/users/${id.value}`)

      nome.value = user.name
      email.value = user.email.toLowerCase()
      matricula.value = user.matricula ?? ''
      whatsapp.value = user.whatsapp ?? ''
      escolaId.value = user.schoolHash ?? ''
      municipioHash.value = user.municipioHash ?? null
      anoEscolar.value = user.ano_escolar ?? null
      role.value = user.role || 'professor'
      ativo.value = user.status === 'active'

      perfilFormacao.value = user.formacao ?? ''
      perfilInstituicao.value = user.instituicao ?? ''
      perfilBio.value = user.bio ?? ''
      perfilEspecialidades.value = user.especialidades
        ? JSON.parse(user.especialidades)
        : []
    } catch {
      toast.add({ severity: 'error', summary: 'Erro', detail: 'Não foi possível carregar o usuário.', life: 3000 })
      router.replace('/dashboard/usuarios')
    } finally {
      carregando.value = false
    }
  }
})

function validar(): boolean {
  erros.value = {}
  if (!nome.value.trim()) erros.value.nome = 'Nome é obrigatório.'
  const emailNormalizado = email.value.trim().toLowerCase()
  if (!emailNormalizado) {
    erros.value.email = 'E-mail é obrigatório.'
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailNormalizado)) {
    erros.value.email = 'E-mail inválido.'
  }
  if (precisaMunicipio.value && !municipioHash.value) {
    erros.value.municipio = 'Selecione o município.'
  }
  if (precisaEscolaEAno.value && !escolaId.value) {
    erros.value.escola = 'Selecione a escola do aluno.'
  }
  if (precisaEscolaEAno.value && !anoEscolar.value) {
    erros.value.ano_escolar = 'Selecione o ano escolar.'
  }
  return Object.keys(erros.value).length === 0
}

async function salvar() {
  if (!validar()) return
  salvando.value = true

  const dados = {
    name: nome.value.trim(),
    email: email.value.trim().toLowerCase(),
    matricula: matricula.value.trim() || null,
    whatsapp: whatsapp.value.trim() || null,
    role: role.value,
    schoolHash: (escolaId.value !== '' && escolaId.value != null) ? escolaId.value : null,
    municipioHash: municipioHash.value || null,
    ano_escolar: role.value === 'aluno' ? anoEscolar.value : null,
    status: ativo.value ? 'active' : 'inactive',
  }

  try {
    let userId = id.value
    if (modoEdicao.value && userId !== null) {
      await api.put(`/users/${userId}`, dados)
      toast.add({ severity: 'success', summary: 'Salvo', detail: 'Usuário atualizado com sucesso.', life: 3000 })
    } else {
      const created = await api.post<{ user: { hash: string } }>('/users', dados)
      userId = created.user.hash
      toast.add({ severity: 'success', summary: 'Criado', detail: 'Usuário cadastrado com sucesso. E-mail de boas-vindas enviado.', life: 3000 })
    }

    if (role.value === 'formador' && userId !== null) {
      await api.put(`/users/${userId}/perfil`, {
        formacao: perfilFormacao.value || null,
        instituicao: perfilInstituicao.value || null,
        bio: perfilBio.value || null,
        especialidades: perfilEspecialidades.value,
      })
    }

    router.push('/dashboard/usuarios')
  } catch (err: unknown) {
    const apiErr = err as Error & { errors?: Record<string, string> }
    if (apiErr.errors && Object.keys(apiErr.errors).length > 0) {
      // Mapeia erros por campo vindos do backend (chaves em inglês) para os
      // campos do formulário (chaves em português)
      const mapaCampos: Record<string, string> = {
        name: 'nome',
        municipio_id: 'municipio',
        municipioHash: 'municipio',
        school_id: 'escola',
        schoolHash: 'escola',
      }
      const errosMapeados: Record<string, string> = {}
      for (const [campo, mensagem] of Object.entries(apiErr.errors)) {
        errosMapeados[mapaCampos[campo] ?? campo] = mensagem
      }
      erros.value = { ...erros.value, ...errosMapeados }
      toast.add({ severity: 'error', summary: 'Erro ao salvar', detail: Object.values(apiErr.errors).join(' · '), life: 4000 })
    } else {
      toast.add({ severity: 'error', summary: 'Erro ao salvar', detail: apiErr.message ?? 'Não foi possível salvar.', life: 4000 })
    }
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
        @click="router.push('/dashboard/usuarios')">
        <i class="pi pi-arrow-left" />
        Usuários
      </button>
      <h1 class="text-[22px] font-bold text-gray-900 m-0">
        {{ modoEdicao ? 'Editar usuário' : 'Novo usuário' }}
      </h1>
    </div>

    <!-- Loading -->
    <div v-if="carregando" class="flex items-center justify-center py-20">
      <i class="pi pi-spin pi-spinner text-3xl text-gray-400" />
    </div>

    <!-- Layout duas colunas -->
    <div v-else class="grid gap-6 items-start" style="grid-template-columns: minmax(0, 1fr) 40%;">

      <!-- Coluna esquerda: formulário -->
      <div class="flex flex-col gap-5">

        <!-- Dados pessoais -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-user text-gray-400 text-[15px]" />
            Dados pessoais
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <!-- Nome -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Nome completo <span class="text-red-500">*</span>
              </label>
              <InputText v-model="nome" placeholder="Ex: Ana Paula Ferreira" :class="{ 'p-invalid': erros.nome }"
                class="w-full" maxlength="80" />
              <small v-if="erros.nome" class="text-[12px] text-red-500">{{ erros.nome }}</small>
            </div>

            <!-- Email -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                E-mail <span class="text-red-500">*</span>
              </label>
              <InputText v-model="email" type="email" placeholder="Ex: usuario@escola.com.br"
                :class="{ 'p-invalid': erros.email }" class="w-full" @input="normalizarEmailInput" />
              <small v-if="erros.email" class="text-[12px] text-red-500">{{ erros.email }}</small>
            </div>

            <!-- Matrícula -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Matrícula</label>
              <InputText v-model="matricula" placeholder="Ex: 123456" class="w-full" maxlength="10" />
            </div>

            <!-- WhatsApp -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">WhatsApp</label>
              <InputText :value="whatsapp" placeholder="(98) 99999-0000" :class="{ 'p-invalid': erros.whatsapp }"
                class="w-full" @input="mascaraWhatsApp" />
              <small v-if="erros.whatsapp" class="text-[12px] text-red-500">{{ erros.whatsapp }}</small>
              <small v-else class="text-[12px] text-gray-400">Usado para notificações de eventos.</small>
            </div>

          </div>
        </div>

        <!-- Perfil e acesso -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-id-card text-gray-400 text-[15px]" />
            Perfil e acesso
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <!-- Perfil -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Perfil / Função</label>
              <Select v-model="role" :options="opcoesRole" optionLabel="label" optionValue="value"
                placeholder="Selecione o perfil" class="w-full" />
              <small class="text-[12px] text-gray-400">Defina o nível de acesso do usuário.</small>
            </div>

            <!-- Município -->
            <div v-if="precisaMunicipio" class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Município <span class="text-red-500">*</span>
              </label>
              <Select v-model="municipioHash" :options="municipiosStore.opcoes" optionLabel="nome" optionValue="hash"
                placeholder="Selecione o município" filter filterPlaceholder="Buscar município..." showClear
                :class="{ 'p-invalid': erros.municipio }" class="w-full">
                <template #option="{ option }">
                  {{ option.nome }} <span class="text-gray-400">— {{ option.uf }}</span>
                </template>
              </Select>
              <small v-if="erros.municipio" class="text-[12px] text-red-500">{{ erros.municipio }}</small>
              <small v-else class="text-[12px] text-gray-400">Tenant ao qual o usuário pertence.</small>
            </div>

            <!-- Escola -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Escola / Unidade <span v-if="precisaEscolaEAno" class="text-red-500">*</span>
              </label>
              <Select v-model="escolaId" :options="esclasStore.opcoes" optionLabel="nome" optionValue="hash"
                placeholder="Selecione a escola" filter filterPlaceholder="Buscar escola..." showClear class="w-full"
                overlayClass="escola-select-overlay" :class="{ 'p-invalid': erros.escola }" :loading="carregandoEscolas" />
              <small v-if="erros.escola" class="text-[12px] text-red-500">{{ erros.escola }}</small>
              <small v-else class="text-[12px] text-gray-400">Deixe em branco para usuários da Orbi Maker central.</small>
            </div>

            <!-- Ano escolar (aluno) -->
            <div v-if="precisaEscolaEAno" class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">
                Ano / série <span class="text-red-500">*</span>
              </label>
              <Select v-model="anoEscolar" :options="anosEscolares" optionLabel="label" optionValue="code"
                placeholder="Selecione o ano" :class="{ 'p-invalid': erros.ano_escolar }" class="w-full" />
              <small v-if="erros.ano_escolar" class="text-[12px] text-red-500">{{ erros.ano_escolar }}</small>
              <small v-else class="text-[12px] text-gray-400">Aparece no perfil e no certificado do aluno.</small>
            </div>

            <!-- Status -->
            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Acesso ao sistema</label>
              <div class="flex items-center gap-3">
                <ToggleSwitch :model-value="ativo" @update:model-value="alternarAtivo" />
                <span class="text-[14px] text-gray-700">
                  {{ ativo ? 'Ativo — usuário pode fazer login' : 'Inativo — acesso bloqueado' }}
                </span>
              </div>
            </div>

          </div>
        </div>

        <!-- Perfil de Formador -->
        <div v-if="role === 'formador'" class="bg-white border border-[#EAECF0] rounded-xl p-6 flex flex-col gap-5">
          <h2 class="text-[14px] font-bold text-gray-700 flex items-center gap-2 m-0 pb-4 border-b border-gray-100">
            <i class="pi pi-id-card text-gray-400 text-[15px]" />
            Perfil de Formador
          </h2>
          <div class="grid grid-cols-2 gap-4">

            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Formação acadêmica</label>
              <InputText v-model="perfilFormacao" placeholder="Ex: Mestrado em Educação" class="w-full" />
            </div>

            <div class="flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Instituição</label>
              <InputText v-model="perfilInstituicao" placeholder="Ex: UFMA" class="w-full" />
            </div>

            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Apresentação / Bio</label>
              <textarea v-model="perfilBio" rows="3"
                placeholder="Descreva a trajetória e experiência profissional do formador..."
                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-[13px] text-gray-700 bg-white outline-none focus:border-blue-400 resize-none" />
            </div>

            <div class="col-span-2 flex flex-col gap-1.5">
              <label class="text-[13px] font-semibold text-gray-700">Especialidades</label>
              <div
                class="min-h-[42px] flex flex-wrap gap-1.5 items-center px-3 py-2 border border-gray-200 rounded-lg bg-white focus-within:border-blue-400 transition-colors">
                <span v-for="(tag, i) in perfilEspecialidades" :key="tag"
                  class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                  {{ tag }}
                  <button type="button"
                    class="text-emerald-500 hover:text-emerald-700 leading-none border-none bg-transparent cursor-pointer p-0"
                    @click="removerTag(i)">×</button>
                </span>
                <input v-model="tagInput" type="text" placeholder="Digite e pressione Enter..."
                  class="flex-1 min-w-[120px] text-[13px] bg-transparent outline-none border-none text-gray-700 placeholder:text-gray-400"
                  @keydown="onTagKeydown" @blur="adicionarTag" />
              </div>
              <small class="text-[12px] text-gray-400">Pressione Enter ou vírgula para adicionar.</small>
            </div>
          </div>
        </div>

        <!-- Rodapé -->
        <div class="bg-white border border-[#EAECF0] rounded-xl px-7 py-5 flex justify-end gap-3">
          <Button label="Cancelar" severity="secondary" text :disabled="salvando"
            @click="router.push('/dashboard/usuarios')" />
          <Button :label="modoEdicao ? 'Salvar alterações' : 'Cadastrar usuário'" icon="pi pi-check" :loading="salvando"
            @click="salvar" />
        </div>

      </div>

      <!-- Coluna direita: painel informativo (sticky) -->
      <aside class="flex flex-col gap-4 sticky top-20">

        <!-- Perfis disponíveis -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-5 flex flex-col gap-3">
          <div class="flex items-center gap-2.5">
            <div
              class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-700 text-[15px] shrink-0">
              <i class="pi pi-shield" />
            </div>
            <h3 class="text-[13px] font-bold text-gray-900 m-0">Perfis de acesso</h3>
          </div>
          <ul class="list-none p-0 m-0 flex flex-col gap-3">
            <li class="flex flex-col gap-0.5">
              <span
                class="inline-flex items-center gap-1.5 w-fit px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-800">
                Administrador
              </span>
              <p class="text-[12px] text-gray-500 m-0 leading-relaxed">
                Acesso completo ao sistema, incluindo gestão de usuários e configurações.
              </p>
            </li>
            <li class="flex flex-col gap-0.5">
              <span
                class="inline-flex items-center gap-1.5 w-fit px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-800">
                Gestor
              </span>
              <p class="text-[12px] text-gray-500 m-0 leading-relaxed">
                Gerencia escolas, turmas e acompanha resultados da unidade.
              </p>
            </li>
            <li class="flex flex-col gap-0.5">
              <span
                class="inline-flex items-center gap-1.5 w-fit px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800">
                Formador
              </span>
              <p class="text-[12px] text-gray-500 m-0 leading-relaxed">
                Cria e gerencia jornadas, materiais e formações continuadas.
              </p>
            </li>
            <li class="flex flex-col gap-0.5">
              <span
                class="inline-flex items-center gap-1.5 w-fit px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800">
                Professor
              </span>
              <p class="text-[12px] text-gray-500 m-0 leading-relaxed">
                Acessa jornadas, materiais e acompanha o progresso dos seus alunos.
              </p>
            </li>
            <li class="flex flex-col gap-0.5">
              <span
                class="inline-flex items-center gap-1.5 w-fit px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800">
                Aluno
              </span>
              <p class="text-[12px] text-gray-500 m-0 leading-relaxed">
                Faz as jornadas e missões. Vinculado a um município, escola e ano.
              </p>
            </li>
          </ul>
        </div>

        <!-- Senha -->
        <div class="bg-white border border-[#EAECF0] rounded-xl p-5 flex flex-col gap-3">
          <div class="flex items-center gap-2.5">
            <div
              class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center text-gray-500 text-[15px] shrink-0">
              <i class="pi pi-lock" />
            </div>
            <h3 class="text-[13px] font-bold text-gray-900 m-0">Sobre a senha</h3>
          </div>
          <p v-if="modoEdicao" class="text-[13px] text-gray-500 leading-relaxed m-0">
            A senha não pode ser alterada aqui. Para redefinir, use a opção
            <strong class="text-gray-700">"Enviar e-mail de recuperação"</strong>
            na lista de usuários.
          </p>
          <p v-else class="text-[13px] text-gray-500 leading-relaxed m-0">
            Após o cadastro, o usuário receberá um e-mail para definir sua senha de acesso.
          </p>
        </div>

        <!-- Dica -->
        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 flex items-start gap-2.5">
          <i class="pi pi-lightbulb text-[15px] text-amber-500 mt-0.5 shrink-0" />
          <p class="text-[13px] text-gray-500 leading-relaxed m-0">
            Campos com <strong class="text-red-500">*</strong> são obrigatórios.
            O campo escola é opcional para usuários da Orbi Maker central.
          </p>
        </div>

      </aside>

    </div>
  </div>
</template>
