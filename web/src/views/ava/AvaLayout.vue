<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import AccessibilityBar from '@/components/AccessibilityBar.vue'
import UserMenu from '@/components/UserMenu.vue'
import { useAuthStore } from '@/stores/auth'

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

const usuario = computed(() => {
  const nome = authStore.user?.name.split(" ").slice(0, 2).join(" ") ?? ''
  const role = (authStore.user?.role ?? 'professor') as 'professor' | 'formador'
  const avatar = authStore.user?.avatar ?? null
  return { nome, avatar, role }
})

const isFormador = computed(() => usuario.value.role === 'formador')
const isAutenticado = computed(() => authStore.isAuthenticated)
const homeLink = computed(() => isAutenticado.value ? '/ava' : '/')

function logout() {
  authStore.logout()
  router.push('/login')
}

const navItems = computed(() => [
  { label: 'Início', to: homeLink.value, icon: 'pi pi-home' },
  { label: 'Trilhas', to: '/ava/trilhas', icon: 'pi pi-bookmark' },
  { label: 'Eventos', to: '/ava/eventos', icon: 'pi pi-calendar' },
])

function isAtivo(to: string) {
  if (to === '/' || to === '/ava') return route.path === to
  return route.path.startsWith(to)
}

</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] font-[Inter,sans-serif]">
    <Toast position="top-right" />
    <ConfirmDialog />
    <AccessibilityBar />

    <!-- Topbar -->
    <header class="sticky top-0 z-50 bg-[#02643A] border-b border-white/7">
      <div class="max-w-[1440px] mx-auto h-[58px] px-6 flex items-center gap-4">

        <!-- Brand -->
        <RouterLink :to="homeLink" class="flex items-center gap-2.5 no-underline shrink-0">
          <img src="/images/logo.svg" alt="AVA Logo" class="h-[34px] w-auto" />
        </RouterLink>

        <!-- Nav central (desktop) -->
        <nav class="hidden md:flex items-center gap-0.5 ml-30">
          <RouterLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-1.5 px-3 py-1.5 rounded-md text-[13px] font-medium no-underline transition-all duration-150"
            :class="isAtivo(item.to)
              ? 'bg-[#F48024]/15 text-[#FFFFFF] border-[#F48024]/25'
              : 'text-white/60 hover:bg-white/8 hover:text-white'"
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
          class="hidden lg:flex items-center gap-1.5 text-[12px] text-white/85 no-underline px-2.5 py-1.5 border border-white/12 rounded-md transition-all hover:text-white/80 hover:border-white/25"
        >
          <i class="pi pi-external-link" />
          <span>Portal</span>
        </RouterLink>

        <!-- Avatar + dropdown (desktop) -->
        <div class="hidden md:block">
          <UserMenu v-if="isAutenticado" />
          <RouterLink
            v-else
            to="/login"
            class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-[13px] px-4 py-1.5 rounded-md hover:bg-[#DA6B0F] transition-colors no-underline"
          >
            Entrar
          </RouterLink>
        </div>

        <!-- Hamburger (mobile) -->
        <button
          class="flex md:hidden items-center justify-center w-9 h-9 bg-white/8 border border-white/12 rounded-lg text-white/70 text-[15px] cursor-pointer transition-all hover:bg-white/14 hover:text-white"
          @click="menuAberto = !menuAberto"
          aria-label="Abrir menu"
        >
          <i :class="menuAberto ? 'pi pi-times' : 'pi pi-bars'" />
        </button>
      </div>
    </header>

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
          <div class="w-9 h-9 rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white text-[13px] font-bold shrink-0 overflow-hidden">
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
          class="flex items-center gap-3 px-5 py-4 text-[14px] font-semibold text-[#F48024] no-underline border-b border-gray-100 hover:bg-orange-50 transition-colors"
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
            :class="isAtivo(item.to) ? 'text-[#F48024] bg-orange-50' : 'text-[#3C3F41] hover:bg-gray-50'"
            @click="menuAberto = false"
          >
            <i :class="item.icon" class="text-[15px] w-5 text-center" />
            {{ item.label }}
          </RouterLink>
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
    <main>
      <RouterView />
    </main>
  </div>
</template>
