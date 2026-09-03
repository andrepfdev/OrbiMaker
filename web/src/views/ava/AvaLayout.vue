<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import AccessibilityBar from '@/components/AccessibilityBar.vue'
import UserMenu from '@/components/UserMenu.vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificacoesStore } from '@/stores/notificacoes'
import { getRegiao } from '@/data/regioes'

const router = useRouter()
const route = useRoute()
const menuAberto = ref(false)

watch(menuAberto, (aberto) => {
  document.body.style.overflow = aberto ? 'hidden' : ''
})
onUnmounted(() => {
  document.body.style.overflow = ''
})

const authStore = useAuthStore()

const notificacoesStore = useNotificacoesStore()

const usuario = computed(() => {
  const nome = authStore.user?.name.split(" ").slice(0, 2).join(" ") ?? ''
  const role = (authStore.user?.role ?? 'professor') as 'professor' | 'formador' | 'aluno' | 'admin'
  const avatar = authStore.user?.avatar ?? null
  return { nome, avatar, role }
})

const isFormador = computed(() => usuario.value.role === 'formador')
const isProfessor = computed(() => usuario.value.role === 'professor')
const ehStaff = computed(() => ['professor', 'formador', 'admin'].includes(usuario.value.role))
const isAutenticado = computed(() => authStore.isAuthenticated)
const homeLink = computed(() => isAutenticado.value ? '/ava' : '/')

/* ── Sino de notificações ── */
const sinoAberto = ref(false)
let pollTimer: ReturnType<typeof setInterval> | undefined

function toggleSino() {
  sinoAberto.value = !sinoAberto.value
  if (sinoAberto.value) notificacoesStore.carregar({ apenasNaoLidas: false })
}
async function abrirNotificacao(hash: string, link: string | null) {
  await notificacoesStore.marcarLida(hash)
  sinoAberto.value = false
  if (link) router.push(link)
}

onMounted(() => {
  if (isAutenticado.value) {
    authStore.carregarMe()
    notificacoesStore.carregarContagem()
    pollTimer = setInterval(() => notificacoesStore.carregarContagem(), 60000)
  }
})
onUnmounted(() => { if (pollTimer) clearInterval(pollTimer) })

function tempoRelativo(iso: string): string {
  const d = new Date(iso.replace(' ', 'T'))
  const min = Math.floor((Date.now() - d.getTime()) / 60000)
  if (min < 1) return 'agora'
  if (min < 60) return `há ${min} min`
  const h = Math.floor(min / 60)
  if (h < 24) return `há ${h} h`
  return d.toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' })
}

/** Região de Orbis pela qual o professor "entrou" (?regiao=slug) */
const regiaoAtual = computed(() => {
  const slug = route.query.regiao
  return typeof slug === 'string' ? getRegiao(slug) ?? null : null
})

function logout() {
  authStore.logout()
  router.push('/login')
}

const navItems = computed(() => [
  { label: 'Início', to: homeLink.value, icon: 'pi pi-home' },
  { label: 'Jornadas', to: '/ava/jornadas', icon: 'pi pi-bookmark' },
  ...(isProfessor.value ? [{ label: 'Meus alunos', to: '/ava/alunos', icon: 'pi pi-users' }] : []),
  ...(ehStaff.value ? [{ label: 'Comentários', to: '/ava/comentarios', icon: 'pi pi-comments' }] : []),
  { label: 'Ranking', to: '/ava/ranking', icon: 'pi pi-trophy' },
])

function isAtivo(to: string) {
  if (to === '/' || to === '/ava') return route.path === to
  return route.path.startsWith(to)
}

</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] font-[Inter,sans-serif]">
    <a
      href="#conteudo-ava"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-[#6A42C2] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
    >
      Pular para o conteúdo
    </a>
    <Toast position="top-right" />
    <ConfirmDialog />
    <AccessibilityBar />

    <!-- Topbar -->
    <header class="sticky top-0 z-50 bg-white border-b border-[#eceef5]">
      <div class="max-w-[1440px] mx-auto h-[58px] px-6 flex items-center gap-4">

        <!-- Brand -->
        <RouterLink :to="homeLink" class="flex items-center gap-2.5 no-underline shrink-0">
          <img src="/images/logo-orbi.webp" width="400" height="230" alt="Orbi Maker" class="h-[34px] w-auto" />
        </RouterLink>

        <!-- Nav central (desktop) -->
        <nav class="hidden md:flex items-center gap-0.5 ml-30">
          <RouterLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-1.5 px-3 py-1.5 rounded-md text-[13px] font-medium no-underline transition-all duration-150"
            :class="isAtivo(item.to)
              ? 'bg-violet-50 text-[#6A42C2]'
              : 'text-[#1b1b4b]/55 hover:bg-[#1b1b4b]/5 hover:text-[#1b1b4b]'"
          >
            <i :class="item.icon" class="text-[13px]" />
            {{ item.label }}
          </RouterLink>
        </nav>

        <!-- Spacer -->
        <div class="flex-1" />

        <!-- Portal link (desktop) -->
        <RouterLink
          to="/"
          target="_blank"
          rel="noopener"
          title="Abrir o mapa de Orbis em nova aba"
          class="group hidden lg:inline-flex items-center gap-1.5 text-[12px] font-semibold no-underline pl-2 pr-2.5 py-1.5 rounded-lg border transition-colors text-[#6A42C2] border-violet-200 bg-violet-50/60 hover:bg-violet-100 hover:border-violet-300"
        >
          <i class="pi pi-globe text-[13px]" />
          <span>Mapa de Orbis</span>
          <i class="pi pi-external-link text-[9px] opacity-50 group-hover:opacity-80 transition-opacity" />
        </RouterLink>

        <!-- XP / nível (desktop) -->
        <div
          v-if="isAutenticado"
          class="hidden md:inline-flex items-center gap-1.5 text-[12px] font-extrabold text-[#8a6d00] bg-[#fff6d6] border border-[#ffd873] px-2.5 py-1 rounded-full shadow-[0_0_0_2px_rgba(255,193,7,0.25)]"
          :title="`Nível: ${authStore.nivel}`"
        >
          <i class="pi pi-bolt text-[#b26b00] text-[12px]" /> {{ authStore.xp }} XP
          <span class="font-bold text-[#a98a2b] hidden lg:inline">· {{ authStore.nivel }}</span>
        </div>

        <!-- Sino de notificações (desktop) -->
        <div v-if="isAutenticado" class="hidden md:block relative">
          <button
            class="relative flex items-center justify-center w-9 h-9 rounded-lg text-[#1b1b4b]/70 hover:bg-[#1b1b4b]/5 hover:text-[#1b1b4b] transition-colors cursor-pointer border-none bg-transparent"
            :aria-label="`Notificações${notificacoesStore.contagem ? ` (${notificacoesStore.contagem} não lidas)` : ''}`"
            @click="toggleSino"
          >
            <i class="pi pi-bell text-[16px]" />
            <span
              v-if="notificacoesStore.contagem"
              class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#e91e63] text-white text-[10px] font-bold flex items-center justify-center"
            >{{ notificacoesStore.contagem > 9 ? '9+' : notificacoesStore.contagem }}</span>
          </button>

          <div
            v-if="sinoAberto"
            class="fixed inset-0 z-40"
            @click="sinoAberto = false"
          />
          <div
            v-if="sinoAberto"
            class="absolute right-0 mt-2 w-[340px] max-h-[420px] overflow-y-auto bg-white border border-[#E3E6E8] rounded-xl shadow-lg z-50"
          >
            <div class="flex items-center justify-between px-4 py-3 border-b border-[#F0F2F3]">
              <span class="text-[13px] font-bold text-[#1b1b4b]">Notificações</span>
              <button
                v-if="notificacoesStore.contagem"
                class="text-[11px] font-semibold text-[#6A42C2] cursor-pointer bg-transparent border-none hover:underline"
                @click="notificacoesStore.marcarTodasLidas()"
              >Marcar todas como lidas</button>
            </div>
            <div v-if="notificacoesStore.carregando" class="px-4 py-6 text-center text-[12px] text-[#9199A1]">
              <i class="pi pi-spin pi-spinner" />
            </div>
            <div v-else-if="!notificacoesStore.itens.length" class="px-4 py-8 text-center text-[12px] text-[#9199A1]">
              Nenhuma notificação ainda.
            </div>
            <ul v-else class="list-none p-0 m-0">
              <li
                v-for="n in notificacoesStore.itens.slice(0, 12)"
                :key="n.hash"
                class="flex gap-2.5 px-4 py-3 border-b border-[#F5F6F7] last:border-b-0 cursor-pointer hover:bg-[#FAFAFB] transition-colors"
                :class="{ 'bg-violet-50/60': !n.lida }"
                @click="abrirNotificacao(n.hash, n.link)"
              >
                <i
                  class="text-[13px] mt-0.5 shrink-0"
                  :class="n.tipo === 'comentario' ? 'pi pi-comment text-[#6A42C2]' : 'pi pi-info-circle text-[#9199A1]'"
                />
                <div class="min-w-0 flex-1">
                  <p class="text-[12px] font-bold text-[#1b1b4b] m-0">{{ n.titulo }}</p>
                  <p class="text-[12px] text-[#5b6470] leading-snug m-0 line-clamp-2">{{ n.mensagem }}</p>
                  <p class="text-[10px] text-[#9199A1] mt-0.5 m-0">{{ tempoRelativo(n.createdAt) }}</p>
                </div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Avatar + dropdown (desktop) -->
        <div class="hidden md:block">
          <UserMenu v-if="isAutenticado" />
          <RouterLink
            v-else
            to="/login"
            class="inline-flex items-center gap-1.5 bg-[#6A42C2] text-white font-medium text-[13px] px-4 py-1.5 rounded-md hover:bg-[#5A34AD] transition-colors no-underline"
          >
            Entrar
          </RouterLink>
        </div>

        <!-- Hamburger (mobile) -->
        <button
          class="flex md:hidden items-center justify-center w-9 h-9 bg-[#1b1b4b]/5 border border-[#1b1b4b]/12 rounded-lg text-[#1b1b4b]/70 text-[15px] cursor-pointer transition-all hover:bg-[#1b1b4b]/10 hover:text-[#1b1b4b]"
          @click="menuAberto = !menuAberto"
          :aria-label="menuAberto ? 'Fechar menu' : 'Abrir menu'"
          :aria-expanded="menuAberto"
        >
          <i :class="menuAberto ? 'pi pi-times' : 'pi pi-bars'" />
        </button>
      </div>
    </header>

    <!-- Faixa de contexto da região de Orbis -->
    <div
      v-if="regiaoAtual"
      class="sticky top-[58px] z-40 text-white"
      :style="{ background: regiaoAtual.corVar }"
    >
      <div class="max-w-[1440px] mx-auto min-h-9 py-1.5 px-6 flex items-center justify-between gap-3 text-[12.5px] font-semibold">
        <span>Explorando <strong>{{ regiaoAtual.nome }}</strong> — {{ regiaoAtual.area }}</span>
        <RouterLink
          to="/"
          class="inline-flex items-center gap-1 text-white/90 no-underline hover:text-white shrink-0"
        >
          <i class="pi pi-arrow-left text-[11px]" />
          <span>mapa</span>
        </RouterLink>
      </div>
    </div>

    <!-- Mobile nav — backdrop -->
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150"
      leave-to-class="opacity-0"
    >
      <div
        v-if="menuAberto"
        class="fixed inset-0 z-30 bg-black/30 md:hidden"
        @click="menuAberto = false"
      />
    </Transition>

    <!-- Mobile nav drawer -->
    <Transition
      enter-active-class="transition-all duration-200"
      enter-from-class="opacity-0 -translate-y-2"
      leave-active-class="transition-all duration-150"
      leave-to-class="opacity-0 -translate-y-2"
    >
      <nav v-if="menuAberto" class="fixed top-[58px] left-0 right-0 bg-white border-b border-[#E3E6E8] shadow-lg z-40 md:hidden">
        <!-- User row -->
        <div v-if="isAutenticado" class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
          <div class="w-9 h-9 rounded-full bg-[#6a42c2] flex items-center justify-center text-white text-[13px] font-bold shrink-0 overflow-hidden">
            <img v-if="usuario.avatar" :src="usuario.avatar" alt="Avatar" class="w-full h-full object-cover" />
            <i v-else class="pi pi-user text-[16px]" />
          </div>
          <div>
            <p class="text-[13px] font-semibold text-[#0C0D0E] m-0">{{ usuario.nome }}</p>
            <span
              class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide"
              :class="isFormador ? 'bg-violet-50 text-violet-700' : 'bg-emerald-50 text-emerald-700'"
            >
              {{ isFormador ? 'Formador' : 'Professor' }}
            </span>
          </div>
        </div>
        <RouterLink
          v-else
          to="/login"
          class="flex items-center gap-3 px-5 py-4 text-[14px] font-semibold text-[#6A42C2] no-underline border-b border-gray-100 hover:bg-violet-50 transition-colors"
          @click="menuAberto = false"
        >
          <i class="pi pi-sign-in text-[15px]" />
          Entrar
        </RouterLink>
        <!-- Nav links -->
        <div class="py-2">
          <RouterLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-5 py-3 text-[14px] font-medium no-underline transition-colors"
            :class="isAtivo(item.to) ? 'text-[#6A42C2] bg-violet-50' : 'text-[#3C3F41] hover:bg-gray-50'"
            @click="menuAberto = false"
          >
            <i :class="item.icon" class="text-[15px] w-5 text-center" />
            {{ item.label }}
          </RouterLink>
          <button
            v-if="isAutenticado"
            class="w-full flex items-center gap-3 px-5 py-3 text-[14px] font-medium text-[#3C3F41] bg-transparent border-none cursor-pointer hover:bg-gray-50 transition-colors"
            @click="toggleSino"
          >
            <i class="pi pi-bell text-[15px] w-5 text-center" />
            Notificações
            <span
              v-if="notificacoesStore.contagem"
              class="ml-auto min-w-[18px] h-[18px] px-1 rounded-full bg-[#e91e63] text-white text-[10px] font-bold flex items-center justify-center"
            >{{ notificacoesStore.contagem > 9 ? '9+' : notificacoesStore.contagem }}</span>
          </button>
          <ul v-if="sinoAberto" class="list-none p-0 m-0 bg-[#FAFAFB] border-y border-[#F0F2F3]">
            <li
              v-for="n in notificacoesStore.itens.slice(0, 8)"
              :key="n.hash"
              class="flex gap-2.5 px-5 py-3 border-b border-[#F0F2F3] last:border-b-0"
              :class="{ 'bg-violet-50/60': !n.lida }"
              @click="abrirNotificacao(n.hash, n.link); menuAberto = false"
            >
              <i class="pi pi-comment text-[12px] text-[#6A42C2] mt-0.5 shrink-0" />
              <div class="min-w-0">
                <p class="text-[12px] font-bold text-[#1b1b4b] m-0">{{ n.titulo }}</p>
                <p class="text-[11px] text-[#5b6470] leading-snug m-0 line-clamp-2">{{ n.mensagem }}</p>
              </div>
            </li>
            <li v-if="!notificacoesStore.itens.length" class="px-5 py-4 text-[12px] text-[#9199A1] text-center">
              Nenhuma notificação.
            </li>
          </ul>
          <RouterLink
            to="/"
            target="_blank"
            class="flex items-center gap-3 px-5 py-3 text-[14px] font-medium text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors"
            @click="menuAberto = false"
          >
            <i class="pi pi-external-link text-[15px] w-5 text-center" />
            Portal
          </RouterLink>
          <div class="h-px bg-gray-100 my-1" />
          <button v-if="isAutenticado" class="flex items-center gap-3 px-5 py-3 text-[14px] text-red-500 w-full text-left border-none bg-transparent cursor-pointer hover:bg-red-50 transition-colors" @click="logout">
            <i class="pi pi-sign-out text-[15px] w-5 text-center" />
            Sair
          </button>
        </div>
      </nav>
    </Transition>

    <!-- Page content -->
    <main id="conteudo-ava">
      <RouterView />
    </main>
  </div>
</template>
