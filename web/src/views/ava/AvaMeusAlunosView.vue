<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Dialog from 'primevue/dialog'
import Button from 'primevue/button'
import { useToast } from 'primevue/usetoast'
import { useAlunosStore, type Aluno, type ProgressoAluno, type ImportacaoResultado } from '@/stores/alunos'
import { anosEscolares, labelAno } from '@/data/anosEscolares'
import { useAuthStore } from '@/stores/auth'

const store = useAlunosStore()
const auth = useAuthStore()
const toast = useToast()

const busca = ref('')
const filtroAno = ref<string>('todos')

const opcoesAno = [{ code: 'todos', label: 'Todos os anos' }, ...anosEscolares]

const escolaNome = computed(
  () => store.alunos[0]?.escola_nome ?? auth.user?.municipioNome ?? 'Sua escola',
)

const alunosFiltrados = computed(() => {
  const termo = busca.value.trim().toLowerCase()
  return store.ordenados.filter((a) => {
    const matchTermo =
      !termo || a.name.toLowerCase().includes(termo) || a.email.toLowerCase().includes(termo)
    const matchAno = filtroAno.value === 'todos' || a.ano_escolar === filtroAno.value
    return matchTermo && matchAno
  })
})

const resumo = computed(() => {
  const lista = alunosFiltrados.value
  if (!lista.length) return { total: 0, media: 0, comJornada: 0 }
  const media = Math.round(lista.reduce((s, a) => s + a.percentual_medio, 0) / lista.length)
  const comJornada = lista.filter((a) => a.jornadas_concluidas > 0).length
  return { total: lista.length, media, comJornada }
})

function tempoRelativo(iso: string | null): string {
  if (!iso) return 'nunca'
  const d = new Date(iso.replace(' ', 'T'))
  const dias = Math.floor((Date.now() - d.getTime()) / 86_400_000)
  if (dias <= 0) return 'hoje'
  if (dias === 1) return 'ontem'
  if (dias < 30) return `há ${dias} dias`
  if (dias < 60) return 'há 1 mês'
  return `há ${Math.floor(dias / 30)} meses`
}

function corBarra(pct: number): string {
  if (pct >= 80) return '#2e9e5b'
  if (pct >= 40) return '#ffc107'
  return '#c96b3e'
}

// --- Drilldown por aluno ---
const detalheAberto = ref(false)
const detalhe = ref<ProgressoAluno | null>(null)
const carregandoDetalhe = ref(false)

async function abrirDetalhe(aluno: Aluno) {
  detalheAberto.value = true
  detalhe.value = null
  carregandoDetalhe.value = true
  try {
    detalhe.value = await store.progresso(aluno.hash)
  } catch (e) {
    toast.add({
      severity: 'error',
      summary: 'Progresso',
      detail: e instanceof Error ? e.message : 'Não foi possível carregar o progresso.',
      life: 4000,
    })
    detalheAberto.value = false
  } finally {
    carregandoDetalhe.value = false
  }
}

// --- Importação em massa ---
const importAberto = ref(false)
const importTexto = ref('')
const importAno = ref<string | null>(null)
const importando = ref(false)
const resultado = ref<ImportacaoResultado | null>(null)

function parseLinhas(): { nome: string; email: string }[] {
  return importTexto.value
    .split('\n')
    .map((l) => l.trim())
    .filter(Boolean)
    .map((linha) => {
      const angulo = linha.match(/^(.*?)<\s*([^>]+?)\s*>$/)
      if (angulo) return { nome: angulo[1].trim(), email: angulo[2].trim().toLowerCase() }
      const partes = linha.split(/[;,\t]/).map((p) => p.trim())
      if (partes.length >= 2) {
        const emailIdx = partes.findIndex((p) => p.includes('@'))
        if (emailIdx >= 0) {
          const email = partes[emailIdx].toLowerCase()
          const nome = partes.filter((_, i) => i !== emailIdx).join(' ').trim()
          return { nome: nome || email.split('@')[0], email }
        }
      }
      const email = linha.toLowerCase()
      return { nome: email.split('@')[0], email }
    })
}

const previa = computed(parseLinhas)

async function importar() {
  if (!importAno.value) {
    toast.add({ severity: 'warn', summary: 'Escolha o ano/série da turma.', life: 3000 })
    return
  }
  if (!previa.value.length) {
    toast.add({ severity: 'warn', summary: 'Cole ao menos um e-mail.', life: 3000 })
    return
  }
  importando.value = true
  try {
    resultado.value = await store.importar(
      previa.value.map((a) => ({ ...a, ano_escolar: importAno.value as string })),
    )
    if (resultado.value.criados.length) {
      toast.add({
        severity: 'success',
        summary: resultado.value.message,
        life: 3000,
      })
    }
    importTexto.value = ''
  } catch (e) {
    toast.add({
      severity: 'error',
      summary: 'Importação',
      detail: e instanceof Error ? e.message : 'Não foi possível importar.',
      life: 4000,
    })
  } finally {
    importando.value = false
  }
}

function fecharImport() {
  importAberto.value = false
  resultado.value = null
  importTexto.value = ''
}

onMounted(() => store.carregar())
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <div class="max-w-[1100px] mx-auto px-6 py-8 flex flex-col gap-6">

      <!-- Cabeçalho -->
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 class="text-[26px] font-extrabold text-[#1b1b4b] m-0 tracking-tight">Meus alunos</h1>
          <p class="text-[14px] text-[#5b6470] mt-1 m-0">
            {{ escolaNome }} · acompanhe quem está avançando nas jornadas
          </p>
        </div>
        <Button
          label="Importar alunos"
          icon="pi pi-user-plus"
          @click="importAberto = true"
          :style="{ background: '#6a42c2', borderColor: '#6a42c2', borderRadius: '10px' }"
        />
      </div>

      <!-- Resumo -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white border border-[#EAECF0] rounded-2xl px-5 py-4">
          <div class="text-[12px] font-semibold uppercase tracking-wide text-[#9199A1]">Alunos</div>
          <div class="text-[24px] font-extrabold text-[#1b1b4b] mt-1">{{ resumo.total }}</div>
        </div>
        <div class="bg-white border border-[#EAECF0] rounded-2xl px-5 py-4">
          <div class="text-[12px] font-semibold uppercase tracking-wide text-[#9199A1]">Progresso médio</div>
          <div class="text-[24px] font-extrabold text-[#1b1b4b] mt-1">{{ resumo.media }}%</div>
        </div>
        <div class="bg-white border border-[#EAECF0] rounded-2xl px-5 py-4">
          <div class="text-[12px] font-semibold uppercase tracking-wide text-[#9199A1]">Concluíram jornada</div>
          <div class="text-[24px] font-extrabold text-[#1b1b4b] mt-1">{{ resumo.comJornada }}</div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="flex flex-wrap items-center gap-3">
        <span class="p-input-icon-left flex-1 min-w-[220px]">
          <InputText v-model="busca" placeholder="Buscar por nome ou e-mail" class="w-full" />
        </span>
        <Select
          v-model="filtroAno"
          :options="opcoesAno"
          optionLabel="label"
          optionValue="code"
          class="w-[200px]"
        />
      </div>

      <!-- Tabela -->
      <div class="bg-white border border-[#EAECF0] rounded-2xl overflow-hidden">
        <div v-if="store.carregando" class="px-5 py-10 text-center text-[13px] text-[#9199A1]">
          <i class="pi pi-spin pi-spinner text-xl" />
        </div>
        <div v-else-if="store.erro" class="px-5 py-10 text-center text-[13px] text-red-600">{{ store.erro }}</div>
        <div v-else-if="!alunosFiltrados.length" class="px-5 py-14 text-center">
          <i class="pi pi-users text-3xl text-[#c9cfd6]" />
          <p class="text-[14px] font-semibold text-[#5b6470] mt-3 m-0">Nenhum aluno por aqui ainda</p>
          <p class="text-[13px] text-[#9199A1] mt-1 m-0">
            Importe uma lista de e-mails ou peça que se cadastrem escolhendo a sua escola.
          </p>
        </div>
        <table v-else class="w-full text-[13px]">
          <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
            <tr>
              <th class="px-5 py-3 font-semibold">Aluno</th>
              <th class="px-5 py-3 font-semibold">Ano / série</th>
              <th class="px-5 py-3 font-semibold">Jornadas</th>
              <th class="px-5 py-3 font-semibold w-[200px]">Progresso médio</th>
              <th class="px-5 py-3 font-semibold">Último acesso</th>
              <th class="px-5 py-3"></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="a in alunosFiltrados"
              :key="a.hash"
              class="border-t border-[#EAECF0] hover:bg-[#faf9fe] cursor-pointer transition-colors"
              @click="abrirDetalhe(a)"
            >
              <td class="px-5 py-3">
                <div class="font-semibold text-[#1b1b4b]">{{ a.name }}</div>
                <div class="text-[12px] text-[#9199A1]">{{ a.email }}</div>
              </td>
              <td class="px-5 py-3 text-[#5b6470]">{{ a.ano_escolar ? labelAno(a.ano_escolar) : '—' }}</td>
              <td class="px-5 py-3 text-[#5b6470]">
                <span class="font-semibold text-[#1b1b4b]">{{ a.jornadas_concluidas }}</span>
                / {{ a.jornadas_total }}
              </td>
              <td class="px-5 py-3">
                <div class="flex items-center gap-2">
                  <div class="flex-1 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
                    <div
                      class="h-full rounded-full transition-[width]"
                      :style="{ width: a.percentual_medio + '%', background: corBarra(a.percentual_medio) }"
                    />
                  </div>
                  <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums w-9 text-right">
                    {{ a.percentual_medio }}%
                  </span>
                </div>
              </td>
              <td class="px-5 py-3 text-[#5b6470]">{{ tempoRelativo(a.ultimo_acesso) }}</td>
              <td class="px-5 py-3 text-right text-[#c9cfd6]"><i class="pi pi-chevron-right text-[12px]" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Drilldown -->
    <Dialog
      v-model:visible="detalheAberto"
      modal
      :header="detalhe?.aluno.name ?? 'Progresso do aluno'"
      :style="{ width: '32rem' }"
    >
      <div v-if="carregandoDetalhe" class="py-8 text-center text-[#9199A1]">
        <i class="pi pi-spin pi-spinner text-xl" />
      </div>
      <div v-else-if="detalhe" class="flex flex-col gap-4">
        <div class="flex items-center gap-4 text-[13px] text-[#5b6470]">
          <span>{{ detalhe.aluno.email }}</span>
          <span v-if="detalhe.aluno.ano_escolar" class="text-[#9199A1]">·</span>
          <span v-if="detalhe.aluno.ano_escolar">{{ labelAno(detalhe.aluno.ano_escolar) }}</span>
          <span class="ml-auto inline-flex items-center gap-1 font-semibold text-[#1b1b4b]">
            <i class="pi pi-bolt text-[#ffc107]" /> {{ detalhe.aluno.xp }} XP
          </span>
        </div>

        <div v-if="!detalhe.jornadas.length" class="text-[13px] text-[#9199A1] py-4 text-center">
          Ainda não entrou em nenhuma jornada.
        </div>
        <ul v-else class="list-none p-0 m-0 flex flex-col gap-3">
          <li
            v-for="j in detalhe.jornadas"
            :key="j.jornada_hash"
            class="border border-[#EAECF0] rounded-xl px-4 py-3"
          >
            <div class="flex items-center justify-between gap-3">
              <span class="font-semibold text-[#1b1b4b] text-[13px]">{{ j.jornada }}</span>
              <span class="text-[12px] font-semibold text-[#5b6470] tabular-nums">
                {{ j.percentual_conclusao }}%
              </span>
            </div>
            <div class="mt-2 h-2 rounded-full bg-[#EEF0F3] overflow-hidden">
              <div
                class="h-full rounded-full"
                :style="{ width: j.percentual_conclusao + '%', background: corBarra(j.percentual_conclusao) }"
              />
            </div>
            <div class="text-[11px] text-[#9199A1] mt-1.5">
              Último acesso {{ tempoRelativo(j.ultimo_acesso) }}
            </div>
          </li>
        </ul>
      </div>
    </Dialog>

    <!-- Importação em massa -->
    <Dialog
      v-model:visible="importAberto"
      modal
      header="Importar alunos"
      :style="{ width: '34rem' }"
      @hide="fecharImport"
    >
      <div v-if="!resultado" class="flex flex-col gap-4">
        <p class="text-[13px] text-[#5b6470] m-0">
          Cole uma lista de e-mails — um por linha. Aceita
          <code class="text-[12px] bg-[#F1F0F7] px-1 rounded">Nome &lt;email&gt;</code> ou
          <code class="text-[12px] bg-[#F1F0F7] px-1 rounded">Nome, email</code>.
          Todos entram na sua escola.
        </p>

        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-semibold text-[#3C3F41]">Ano / série da turma <span class="text-red-500">*</span></label>
          <Select
            v-model="importAno"
            :options="anosEscolares"
            optionLabel="label"
            optionValue="code"
            placeholder="Selecione"
            class="w-full"
          />
        </div>

        <div class="flex flex-col gap-1.5">
          <label class="text-[13px] font-semibold text-[#3C3F41]">E-mails</label>
          <textarea
            v-model="importTexto"
            rows="7"
            placeholder="Ana Souza &lt;ana@escola.com&gt;&#10;bruno@escola.com&#10;Carla Dias, carla@escola.com"
            class="w-full px-3 py-2 border border-[#DDE1E6] rounded-lg text-[13px] text-[#3C3F41] bg-white outline-none focus:border-[#6a42c2] resize-none"
          />
          <span v-if="previa.length" class="text-[12px] text-[#9199A1]">
            {{ previa.length }} aluno(s) reconhecido(s).
          </span>
        </div>
      </div>

      <!-- Resultado -->
      <div v-else class="flex flex-col gap-4">
        <div
          v-if="resultado.criados.length"
          class="border border-emerald-200 bg-emerald-50 rounded-xl px-4 py-3"
        >
          <div class="text-[13px] font-bold text-emerald-800 mb-2">
            {{ resultado.criados.length }} aluno(s) criado(s) — anote as senhas temporárias:
          </div>
          <ul class="list-none p-0 m-0 flex flex-col gap-1">
            <li
              v-for="c in resultado.criados"
              :key="c.email"
              class="text-[12px] text-emerald-900 flex justify-between gap-3 font-mono"
            >
              <span class="truncate">{{ c.email }}</span>
              <strong>{{ c.senha_temporaria }}</strong>
            </li>
          </ul>
        </div>
        <div
          v-if="resultado.ignorados.length"
          class="border border-amber-200 bg-amber-50 rounded-xl px-4 py-3"
        >
          <div class="text-[13px] font-bold text-amber-800 mb-2">
            {{ resultado.ignorados.length }} ignorado(s):
          </div>
          <ul class="list-none p-0 m-0 flex flex-col gap-1">
            <li v-for="ig in resultado.ignorados" :key="ig.email" class="text-[12px] text-amber-900">
              {{ ig.email }} — {{ ig.motivo }}
            </li>
          </ul>
        </div>
      </div>

      <template #footer>
        <template v-if="!resultado">
          <Button label="Cancelar" text @click="importAberto = false" />
          <Button
            :label="importando ? 'Importando…' : 'Importar'"
            :loading="importando"
            @click="importar"
            :style="{ background: '#6a42c2', borderColor: '#6a42c2' }"
          />
        </template>
        <Button v-else label="Concluir" @click="fecharImport" :style="{ background: '#6a42c2', borderColor: '#6a42c2' }" />
      </template>
    </Dialog>
  </div>
</template>
