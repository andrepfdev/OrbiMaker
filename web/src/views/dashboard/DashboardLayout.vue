<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const sidebarAberta = ref(false)

const adminNavSections = [
  {
    label: 'GERAL',
    items: [
      { label: 'Dashboard', to: '/dashboard', icon: 'pi pi-objects-column' },
      { label: 'Jornadas', to: '/dashboard/jornadas', icon: 'pi pi-graduation-cap' },
    ],
  },
  {
    label: 'CONTEÚDO',
    items: [
      { label: 'Notícias', to: '/dashboard/noticias', icon: 'pi pi-file-edit' },
      { label: 'Catálogos', to: '/dashboard/catalogos', icon: 'pi pi-palette' },
    ],
  },
  {
    label: 'GESTÃO',
    items: [
      { label: 'Usuários', to: '/dashboard/usuarios', icon: 'pi pi-users' },
      { label: 'Municípios', to: '/dashboard/municipios', icon: 'pi pi-map-marker' },
      { label: 'Escolas', to: '/dashboard/escolas', icon: 'pi pi-building' },
      { label: 'Logs de Auditoria', to: '/dashboard/audit-logs', icon: 'pi pi-list' },
    ],
  },
]

const gestorNavSections = [
  {
    label: 'GERAL',
    items: [
      { label: 'Dashboard', to: '/dashboard/gestor', icon: 'pi pi-objects-column' },
      { label: 'Professores', to: '/dashboard/gestor/professores', icon: 'pi pi-users' },
      { label: 'Alunos', to: '/dashboard/gestor/alunos', icon: 'pi pi-graduation-cap' },
      { label: 'Relatórios', to: '/dashboard/gestor/relatorios', icon: 'pi pi-chart-bar' },
      { label: 'Comunicados', to: '/dashboard/gestor/comunicados', icon: 'pi pi-megaphone' },
    ],
  },
]

const navSections = computed(() => (auth.user?.role === 'gestor' ? gestorNavSections : adminNavSections))

const bottomItems = computed(() => [
  { label: 'Ajuda', icon: 'pi pi-question-circle', to: null as string | null },
  ...(auth.user?.role === 'gestor' ? [] : [{ label: 'Configurações', icon: 'pi pi-cog', to: '/dashboard/configuracoes' }]),
])

const roleLabel = computed(() => (auth.user?.role === 'gestor' ? 'Gestor' : 'Administrador'))

const userFirstName = computed(() => {
  const fullName = auth.user?.name ?? 'Usuário'
  return fullName.split(' ')[0]
})

// Todos os `to` de navegação (seções + rodapé), usados para achar o
// item mais específico que corresponde à rota atual — evita que uma
// rota "raiz" (ex.: /dashboard/gestor) fique marcada como ativa junto
// com uma rota mais profunda que a tem como prefixo (ex.: /dashboard/gestor/professores).
const todosOsCaminhos = computed(() => [
  ...navSections.value.flatMap((s) => s.items.map((i) => i.to)),
  ...bottomItems.value.map((i) => i.to).filter((to): to is string => to !== null),
])

function isAtivo(to: string) {
  const path = route.path
  const candidatos = todosOsCaminhos.value.filter((c) => path === c || path.startsWith(c + '/'))
  if (candidatos.length === 0) return false
  const maisEspecifico = candidatos.reduce((a, b) => (b.length > a.length ? b : a))
  return maisEspecifico === to
}

function logout() {
  auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="dash">
    <Toast position="top-right" />
    <!-- ── Confirm Dialog headless ── -->
    <ConfirmDialog group="headless">
      <template #container="{ message, acceptCallback, rejectCallback }">
        <div class="flex flex-col items-center px-8 pt-0 pb-8 bg-white rounded-2xl shadow-xl w-[340px]">
          <div
            class="rounded-full inline-flex justify-center items-center h-16 w-16 -mt-8 mb-4 shadow"
            :class="
              message.icon?.includes('trash') ? 'bg-red-50' :
              message.icon?.includes('check') ? 'bg-green-50' : 'bg-amber-50'
            "
          >
            <i
              :class="[
                message.icon || 'pi pi-question',
                'text-2xl',
                message.icon?.includes('trash') ? 'text-red-500' :
                message.icon?.includes('check') ? 'text-green-500' : 'text-amber-500'
              ]"
            />
          </div>
          <span class="font-bold text-[16px] text-[#3C3F41] mb-2 text-center break-words">{{ message.header }}</span>
          <p class="text-[13px] text-[#6A737C] text-center mb-6 leading-relaxed break-words w-full">{{ message.message }}</p>
          <div class="flex items-center gap-3 w-full">
            <Button
              :label="message.rejectLabel || 'Cancelar'"
              variant="outlined"
              class="flex-1"
              @click="rejectCallback"
            />
            <Button
              :label="message.acceptLabel || 'Confirmar'"
              :severity="
                message.icon?.includes('trash') ? 'danger' :
                message.icon?.includes('check') ? 'success' : 'warn'
              "
              class="flex-1"
              @click="acceptCallback"
            />
          </div>
        </div>
      </template>
    </ConfirmDialog>

    <!-- Overlay mobile -->
    <div
      v-if="sidebarAberta"
      class="dash__overlay"
      @click="sidebarAberta = false"
    />

    <!-- Sidebar -->
    <aside
      class="dash__sidebar"
      :class="{ 'is-open': sidebarAberta }"
    >
      <!-- User header -->
      <div class="dash__sidebar-header">
        <div class="dash__avatar">
          <span>{{ auth.user?.name?.charAt(0).toUpperCase() ?? 'U' }}</span>
        </div>
        <div class="dash__user-info">
          <p class="dash__user-name">{{ userFirstName }}</p>
          <p class="dash__user-role">{{ roleLabel }}</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="dash__nav">
        <div v-for="section in navSections" :key="section.label" class="dash__nav-section">
          <p class="dash__nav-label">{{ section.label }}</p>
          <RouterLink
            v-for="item in section.items"
            :key="item.to"
            :to="item.to"
            class="dash__nav-item"
            :class="{ 'is-active': isAtivo(item.to) }"
            @click="sidebarAberta = false"
          >
            <i :class="item.icon" />
            {{ item.label }}
          </RouterLink>
        </div>
      </nav>

      <!-- Bottom links -->
      <div class="dash__sidebar-footer">
        <template v-for="item in bottomItems" :key="item.label">
          <RouterLink
            v-if="item.to"
            :to="item.to"
            class="dash__nav-item dash__nav-item--subtle"
            :class="{ 'dash__nav-item--active': isAtivo(item.to) }"
          >
            <i :class="item.icon" />
            {{ item.label }}
          </RouterLink>
          <button v-else class="dash__nav-item dash__nav-item--subtle">
            <i :class="item.icon" />
            {{ item.label }}
          </button>
        </template>
        <button class="dash__nav-item dash__nav-item--subtle" @click="logout">
          <i class="pi pi-sign-out" />
          Sair
        </button>
      </div>
    </aside>

    <!-- Main content area -->
    <div class="dash__main">
      <!-- Topbar -->
      <header class="dash__topbar">
        <button
          class="dash__menu-btn"
          aria-label="Abrir menu"
          @click="sidebarAberta = !sidebarAberta"
        >
          <i class="pi pi-bars" />
        </button>

        <!-- Search -->
        <div class="dash__search">
          <i class="pi pi-search dash__search-icon" />
          <InputText
            type="text"
            placeholder="Buscar..."
            class="dash__search-input"
          />
        </div>

        <!-- Right side -->
        <div class="dash__topbar-right">
          <span class="dash__date">
            <i class="pi pi-calendar" />
            {{ new Date().toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' }) }}
          </span>
          <RouterLink
            to="/"
            target="_blank"
            class="dash__site-link"
          >
            <i class="pi pi-external-link" />
            Ver site
          </RouterLink>

          <!-- Ícone de notificações -->
          <button class="dash__action-btn" aria-label="Notificações">
            <i class="pi pi-bell" />
          </button>
        </div>
      </header>

      <!-- Page content -->
      <main class="dash__content">
        <RouterView :key="route.path" />
      </main>
    </div>
  </div>
</template>

<style scoped>
/* === Layout === */
.dash {
  display: flex;
  min-height: 100vh;
  background: #F9FAFB;
}

.dash__overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.3);
  z-index: 30;
}

@media (min-width: 1024px) {
  .dash__overlay { display: none; }
}

/* === Sidebar === */
.dash__sidebar {
  position: fixed;
  top: 0;
  left: 0;
  height: 100%;
  width: 240px;
  background: #fff;
  border-right: 1px solid #EAECF0;
  display: flex;
  flex-direction: column;
  z-index: 40;
  transform: translateX(-100%);
  transition: transform 0.2s ease;
}

.dash__sidebar.is-open {
  transform: translateX(0);
}

@media (min-width: 1024px) {
  .dash__sidebar {
    transform: translateX(0);
  }
}

.dash__sidebar-header {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 20px 20px 16px;
}

.dash__avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: #F0F0F0;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 15px;
  color: #374151;
  flex-shrink: 0;
}

.dash__user-info {
  min-width: 0;
}

.dash__user-name {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  line-height: 1.2;
}

.dash__user-role {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 1px;
}

/* Nav */
.dash__nav {
  flex: 1;
  overflow-y: auto;
  padding: 8px 12px;
}

.dash__nav-section {
  margin-bottom: 16px;
}

.dash__nav-label {
  font-size: 10px;
  font-weight: 700;
  color: #9CA3AF;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 0 12px;
  margin-bottom: 6px;
}

.dash__nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 12px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  color: #6B7280;
  text-decoration: none;
  transition: all 0.12s;
  cursor: pointer;
  border: none;
  background: none;
  width: 100%;
  text-align: left;
}

.dash__nav-item i {
  font-size: 16px;
  width: 20px;
  text-align: center;
}

.dash__nav-item:hover {
  background: #F3F4F6;
  color: #111827;
}

.dash__nav-item.is-active {
  background: #F3F4F6;
  color: #111827;
  font-weight: 600;
}

.dash__nav-item.is-active i {
  color: #111827;
}

.dash__nav-item--subtle {
  font-size: 13px;
  color: #9CA3AF;
}

.dash__nav-item--subtle:hover {
  color: #6B7280;
  background: #F3F4F6;
}

.dash__sidebar-footer {
  border-top: 1px solid #EAECF0;
  padding: 12px;
  flex-shrink: 0;
}

/* === Main === */
.dash__main {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

@media (min-width: 1024px) {
  .dash__main {
    margin-left: 240px;
  }
}

/* === Topbar === */
.dash__topbar {
  height: 60px;
  background: #fff;
  border-bottom: 1px solid #EAECF0;
  display: flex;
  align-items: center;
  padding: 0 24px;
  gap: 16px;
  flex-shrink: 0;
  position: sticky;
  top: 0;
  z-index: 20;
}

.dash__menu-btn {
  display: none;
  background: none;
  border: none;
  cursor: pointer;
  padding: 6px;
  border-radius: 6px;
  color: #6B7280;
  font-size: 18px;
}

.dash__menu-btn:hover {
  background: #F3F4F6;
  color: #111827;
}

@media (max-width: 1023px) {
  .dash__menu-btn { display: flex; }
}

.dash__search {
  position: relative;
  flex: 1;
  max-width: 400px;
}

.dash__search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  font-size: 14px;
  pointer-events: none;
}

.dash__search-input {
  width: 100%;
  padding-left: 36px !important;
  height: 38px;
  font-size: 13px;
  border-radius: 8px;
  background: #F9FAFB;
}

.dash__topbar-right {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 16px;
}

.dash__action-btn {
  background: none;
  border: none;
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  color: #6B7280;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.12s;
}

.dash__action-btn i {
  font-size: 18px;
}

.dash__action-btn:hover {
  background: #F3F4F6;
  color: #111827;
}

.dash__date {
  font-size: 13px;
  color: #6B7280;
  display: none;
  align-items: center;
  gap: 6px;
}

@media (min-width: 640px) {
  .dash__date { display: flex; }
}

.dash__site-link {
  display: none;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #6B7280;
  text-decoration: none;
  padding: 6px 12px;
  border: 1px solid #E5E7EB;
  border-radius: 8px;
  transition: all 0.12s;
}

.dash__site-link:hover {
  background: #F3F4F6;
  color: #111827;
  border-color: #D1D5DB;
}

@media (min-width: 640px) {
  .dash__site-link { display: flex; }
}

/* === Content === */
.dash__content {
  flex: 1;
  overflow: auto;
  padding: 28px 28px 40px;
}

@media (max-width: 640px) {
  .dash__content {
    padding: 16px;
  }
}
</style>
