<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const dropdownAberto = ref(false)

const usuario = computed(() => {
  const nome = authStore.user?.name.split(' ').slice(0, 2).join(' ') ?? ''
  const firstName = nome.split(' ')[0] ?? 'Usuário'
  const role = authStore.user?.role ?? 'professor'
  const avatar = authStore.user?.avatar ?? null
  return { nome, firstName, avatar, role }
})

const isFormador = computed(() => usuario.value.role === 'formador')
const isAdmin = computed(() => usuario.value.role === 'admin')

function logout() {
  dropdownAberto.value = false
  authStore.logout()
  router.push('/login')
}
</script>

<template>
  <div class="relative">
    <button
      class="flex items-center gap-2.5 cursor-pointer border-none bg-transparent p-0"
      @click="dropdownAberto = !dropdownAberto"
    >
      <div class="w-9 h-9 rounded-full bg-gradient-to-br from-slate-300 to-slate-400 flex items-center justify-center text-white text-[13px] font-bold shrink-0 overflow-hidden">
        <img v-if="usuario.avatar" :src="usuario.avatar" alt="Avatar" class="w-full h-full object-cover" />
        <i v-else class="pi pi-user text-[16px]" />
      </div>
      <span class="text-[14px] font-semibold text-white">{{ usuario.firstName }}</span>
      <i class="pi pi-chevron-down text-[11px] text-white/50 transition-transform duration-200" :class="{ 'rotate-180': dropdownAberto }" />
    </button>

    <Transition
      enter-active-class="transition-all duration-150"
      enter-from-class="opacity-0 -translate-y-1"
      leave-active-class="transition-all duration-100"
      leave-to-class="opacity-0 -translate-y-1"
    >
      <div v-if="dropdownAberto" class="absolute right-0 top-[calc(100%+8px)] w-[260px] bg-white border border-gray-100 rounded-2xl shadow-2xl z-50 overflow-hidden">
        <div class="flex items-center gap-3 p-4">
          <div class="w-11 h-11 rounded-full bg-gradient-to-br from-slate-500 to-slate-600 flex items-center justify-center text-white text-[15px] font-bold shrink-0 overflow-hidden">
            <img v-if="usuario.avatar" :src="usuario.avatar" alt="Avatar" class="w-full h-full object-cover" />
            <i v-else class="pi pi-user text-[18px]" />
          </div>
          <div>
            <p class="text-[14px] font-semibold text-[#0C0D0E] m-0">{{ usuario.nome }}</p>
            <p class="text-[12px] text-gray-400 m-0 mt-0.5">{{ isFormador ? 'Formador(a)' : 'Professor(a)' }}</p>
          </div>
        </div>
        <div class="h-px bg-gray-100 mx-4" />
        <RouterLink to="/ava" class="flex items-center gap-3 px-4 py-3 text-[13px] text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors" @click="dropdownAberto = false">
          <i class="pi pi-home text-[15px] text-gray-400 w-5 text-center" />
          Meu AVA
        </RouterLink>
        <RouterLink to="/ava/meus-eventos" class="flex items-center gap-3 px-4 py-3 text-[13px] text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors" @click="dropdownAberto = false">
          <i class="pi pi-calendar text-[15px] text-gray-400 w-5 text-center" />
          Meus Eventos
        </RouterLink>
        <RouterLink to="/ava/meus-certificados" class="flex items-center gap-3 px-4 py-3 text-[13px] text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors" @click="dropdownAberto = false">
          <i class="pi pi-folder-open text-[15px] text-gray-400 w-5 text-center" />
          Meus Certificados
        </RouterLink>
        <RouterLink to="/ava/perfil" class="flex items-center gap-3 px-4 py-3 text-[13px] text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors" @click="dropdownAberto = false">
          <i class="pi pi-user text-[15px] text-gray-400 w-5 text-center" />
          Meu Perfil
        </RouterLink>
        <template v-if="isAdmin">
          <div class="h-px bg-gray-100 mx-4" />
          <RouterLink to="/dashboard" class="flex items-center gap-3 px-4 py-3 text-[13px] text-[#3C3F41] no-underline hover:bg-gray-50 transition-colors" @click="dropdownAberto = false">
            <i class="pi pi-th-large text-[15px] text-gray-400 w-5 text-center" />
            Dashboard
          </RouterLink>
        </template>
        <div class="h-px bg-gray-100 mx-4" />
        <button class="flex items-center gap-3 px-4 py-3 text-[13px] text-red-500 w-full text-left border-none bg-transparent hover:bg-red-50 cursor-pointer transition-colors" @click="logout">
          <i class="pi pi-sign-out text-[15px] w-5 text-center" />
          Sair
        </button>
      </div>
    </Transition>

    <div v-if="dropdownAberto" class="fixed inset-0 z-40" @click="dropdownAberto = false" />
  </div>
</template>
