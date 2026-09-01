import { createRouter, createWebHistory } from 'vue-router'
import { useTrilhasStore } from '@/stores/trilhas'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(_to, _from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    } else {
      return { left: 0, top: 0, behavior: 'smooth' }
    }
  },
  routes: [
    {
      path: '/',
      component: () => import('@/views/MundoOrbisView.vue'),
      meta: { title: 'Explore o planeta Orbis — Orbi Maker' },
    },
    {
      path: '/portal',
      component: () => import('@/views/HomeView.vue'),
      meta: { title: 'Orbi Maker' },
    },
    {
      path: '/login',
      component: () => import('@/views/LoginView.vue'),
    },
    {
      path: '/forgot-password',
      name: 'forgot-password',
      component: () => import('@/views/ForgotPasswordView.vue')
    },
    {
      path: '/resetar-senha',
      name: 'reset-password',
      component: () => import('@/views/ResetPasswordView.vue'),
    },
    {
      path: '/register',
      component: () => import('@/views/RegisterView.vue'),
    },
    {
      path: '/politica-de-privacidade',
      component: () => import('@/views/PoliticaPrivacidadeView.vue'),
    },
    {
      path: '/certificado/:codigo',
      component: () => import('@/views/CertificadoVerificacaoView.vue'),
      meta: { title: 'Verificação de Certificado' },
    },
    {
      path: '/trilhas',
      component: () => import('@/views/TrilhasView.vue'),
    },
    {
      path: '/eventos',
      component: () => import('@/views/EventosView.vue'),
    },
    {
      path: '/eventos/:hash',
      component: () => import('@/views/EventoDetalheView.vue'),
    },
    {
      path: '/formadores',
      component: () => import('@/views/FormadoresView.vue'),
    },
    {
      path: '/noticias',
      component: () => import('@/views/NoticiasView.vue'),
    },
    {
      path: '/noticia/:hash',
      component: () => import('@/views/NoticiaDetalheView.vue'),
    },
    {
      path: '/dashboard',
      component: () => import('@/views/dashboard/DashboardLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          component: () => import('@/views/dashboard/DashboardHomeView.vue'),
          meta: { title: 'Visão Geral', roles: ['admin'] },
        },
        {
          path: 'eventos',
          component: () => import('@/views/dashboard/DashboardEventosView.vue'),
          meta: { title: 'Eventos', roles: ['admin'] },
        },
        {
          path: 'eventos/novo',
          component: () => import('@/views/dashboard/DashboardEventoFormView.vue'),
          meta: { title: 'Novo Evento', roles: ['admin'] },
        },
        {
          path: 'eventos/:hash/editar',
          component: () => import('@/views/dashboard/DashboardEventoFormView.vue'),
          meta: { title: 'Editar Evento', roles: ['admin'] },
        },
        {
          path: 'eventos/:hash/inscritos',
          component: () => import('@/views/dashboard/DashboardEventoInscritosView.vue'),
          meta: { title: 'Inscritos e Presença', roles: ['admin'] },
        },
        {
          path: 'trilhas',
          component: () => import('@/views/dashboard/DashboardTrilhasView.vue'),
          meta: { title: 'Trilhas', roles: ['admin'] },
        },
        {
          path: 'trilhas/nova',
          component: () => import('@/views/dashboard/DashboardTrilhaFormView.vue'),
          meta: { title: 'Nova Trilha', roles: ['admin'] },
        },
        {
          path: 'trilhas/:hash/editar',
          component: () => import('@/views/dashboard/DashboardTrilhaFormView.vue'),
          meta: { title: 'Editar Trilha', roles: ['admin'] },
        },
        {
          path: 'noticias',
          component: () => import('@/views/dashboard/DashboardNoticiasView.vue'),
          meta: { title: 'Notícias', roles: ['admin'] },
        },
        {
          path: 'noticias/novo',
          component: () => import('@/views/dashboard/DashboardNoticiaFormView.vue'),
          meta: { title: 'Nova Notícia', roles: ['admin'] },
        },
        {
          path: 'noticias/:hash/editar',
          component: () => import('@/views/dashboard/DashboardNoticiaFormView.vue'),
          meta: { title: 'Editar Notícia', roles: ['admin'] },
        },
        {
          path: 'catalogos',
          component: () => import('@/views/dashboard/DashboardCatalogosView.vue'),
          meta: { title: 'Catálogos', roles: ['admin'] },
        },
        {
          path: 'banners',
          component: () => import('@/views/dashboard/DashboardBannersView.vue'),
          meta: { title: 'Banners', roles: ['admin'] },
        },
        {
          path: 'banners/novo',
          component: () => import('@/views/dashboard/DashboardBannerFormView.vue'),
          meta: { title: 'Novo Banner', roles: ['admin'] },
        },
        {
          path: 'banners/:hash/editar',
          component: () => import('@/views/dashboard/DashboardBannerFormView.vue'),
          meta: { title: 'Editar Banner', roles: ['admin'] },
        },
        {
          path: 'usuarios',
          component: () => import('@/views/dashboard/DashboardUsuariosView.vue'),
          meta: { title: 'Usuários', roles: ['admin'] },
        },
        {
          path: 'usuarios/novo',
          component: () => import('@/views/dashboard/DashboardUsuarioFormView.vue'),
          meta: { title: 'Novo Usuário', roles: ['admin'] },
        },
        {
          path: 'usuarios/:hash/editar',
          component: () => import('@/views/dashboard/DashboardUsuarioFormView.vue'),
          meta: { title: 'Editar Usuário', roles: ['admin'] },
        },
        {
          path: 'escolas',
          component: () => import('@/views/dashboard/DashboardEscolasView.vue'),
          meta: { title: 'Escolas', roles: ['admin'] },
        },
        {
          path: 'escolas/nova',
          component: () => import('@/views/dashboard/DashboardEscolaFormView.vue'),
          meta: { title: 'Nova Escola', roles: ['admin'] },
        },
        {
          path: 'escolas/:hash/editar',
          component: () => import('@/views/dashboard/DashboardEscolaFormView.vue'),
          meta: { title: 'Editar Escola', roles: ['admin'] },
        },
        {
          path: 'audit-logs',
          component: () => import('@/views/dashboard/DashboardAuditLogsView.vue'),
          meta: { title: 'Logs de Auditoria', roles: ['admin'] },
        },
        {
          path: 'configuracoes',
          component: () => import('@/views/dashboard/DashboardConfiguracoesView.vue'),
          meta: { title: 'Configurações', roles: ['admin'] },
        },
        {
          path: 'gestor',
          component: () => import('@/views/dashboard/gestor/DashboardGestorHomeView.vue'),
          meta: { title: 'Visão Geral', roles: ['gestor'] },
        },
        {
          path: 'gestor/professores',
          component: () => import('@/views/dashboard/gestor/DashboardGestorProfessoresView.vue'),
          meta: { title: 'Professores', roles: ['gestor'] },
        },
        {
          path: 'gestor/relatorios',
          component: () => import('@/views/dashboard/gestor/DashboardGestorRelatoriosView.vue'),
          meta: { title: 'Relatórios', roles: ['gestor'] },
        },
        {
          path: 'gestor/comunicados',
          component: () => import('@/views/dashboard/gestor/DashboardGestorComunicadosView.vue'),
          meta: { title: 'Comunicados', roles: ['gestor'] },
        },
      ],
    },
    {
      path: '/ava',
      component: () => import('@/views/ava/AvaLayout.vue'),
      children: [
        {
          path: '',
          component: () => import('@/views/ava/AvaHomeView.vue'),
          meta: { title: 'Início — AVA', requiresAuth: true },
        },
        {
          path: 'trilhas',
          component: () => import('@/views/ava/AvaTrilhasView.vue'),
          meta: { title: 'Trilhas — AVA' },
        },
        {
          path: 'trilhas/nova',
          component: () => import('@/views/ava/AvaTrilhaNovaView.vue'),
          meta: { title: 'Nova Trilha — AVA', requiresAuth: true },
        },
        {
          // Pública ou restrita — guard verifica pelo campo trilha.restrita
          path: 'trilhas/:hash',
          component: () => import('@/views/ava/AvaTrilhaView.vue'),
          meta: { title: 'Trilha', checkTrilhaRestrita: true },
        },
        {
          path: 'trilhas/:hash/modulos',
          component: () => import('@/views/ava/AvaTrilhaModulosView.vue'),
          meta: { title: 'Módulos', checkTrilhaRestrita: true },
        },
        {
          path: 'trilhas/:hash/relatorios',
          component: () => import('@/views/ava/AvaTrilhaRelatoriosView.vue'),
          meta: { title: 'Relatórios', requiresAuth: true },
        },
        {
          path: 'eventos',
          component: () => import('@/views/ava/AvaEventosView.vue'),
          meta: { title: 'Eventos — AVA' },
        },
        {
          path: 'eventos/:hash',
          component: () => import('@/views/ava/AvaEventoDetalheView.vue'),
          meta: { title: 'Evento — AVA' },
        },
        {
          path: 'meus-eventos',
          component: () => import('@/views/ava/AvaMeusEventosView.vue'),
          meta: { title: 'Meus Eventos — AVA', requiresAuth: true },
        },
        {
          path: 'meus-certificados',
          component: () => import('@/views/ava/AvaMeusCertificadosView.vue'),
          meta: { title: 'Meus Certificados — AVA', requiresAuth: true },
        },
        {
          path: 'perfil',
          component: () => import('@/views/ava/AvaPerfilView.vue'),
          meta: { title: 'Meu Perfil', requiresAuth: true },
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
      meta: { title: 'Página não encontrada' },
    },
  ],
})

// Guard de autenticação
router.beforeEach(async (to) => {
  const token = localStorage.getItem('token')

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth)
  if (requiresAuth && !token) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  // Trilha individual: verifica se é restrita antes de permitir acesso
  if (to.meta.checkTrilhaRestrita && !token) {
    const hashParam = to.params.hash as string
    // Primeiro tenta a store local (cache)
    const store = useTrilhasStore()
    const trilhaLocal = store.getTrilhaBySlug(hashParam)
      ?? store.trilhas.find((t) => t.hash === hashParam)
    if (trilhaLocal) {
      if (trilhaLocal.restrita) {
        return { path: '/login', query: { redirect: to.fullPath } }
      }
    } else {
      // Store vazia na primeira navegação — consulta a API para não liberar acesso indevido
      try {
        const res = await fetch(`/api/trilhas/${hashParam}`)
        if (res.ok) {
          const data = await res.json()
          if (data?.restrita) {
            return { path: '/login', query: { redirect: to.fullPath } }
          }
        }
      } catch {
        // Falha de rede — o backend protege o endpoint, deixa passar
      }
    }
  }

  // Bloqueia acesso a rotas do dashboard restritas a papéis específicos
  if (to.path.startsWith('/dashboard') && token) {
    const user = JSON.parse(localStorage.getItem('auth_user') || '{}')
    const allowedRoles = to.matched.flatMap((record) => (record.meta.roles as string[] | undefined) ?? [])

    if (allowedRoles.length > 0 && !allowedRoles.includes(user?.role)) {
      if (user?.role === 'gestor') {
        return { path: '/dashboard/gestor' }
      }
      if (user?.role === 'admin') {
        return { path: '/dashboard' }
      }
      return { path: '/ava' }
    }
  }

  // Redireciona usuário já autenticado para fora do login
  if (to.path === '/login' && token) {
    const user = JSON.parse(localStorage.getItem('auth_user') || '{}')
    if (user?.role === 'admin') return { path: '/dashboard' }
    if (user?.role === 'gestor') return { path: '/dashboard/gestor' }
    return { path: '/ava' }
  }
})

export default router
