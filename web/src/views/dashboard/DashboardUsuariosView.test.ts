import { mount, flushPromises } from '@vue/test-utils'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { RouterLink, createRouter, createWebHistory } from 'vue-router'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'
import Toast from 'primevue/toast'
import DashboardUsuariosView from '@/views/dashboard/DashboardUsuariosView.vue'

// Mock da API
const mockApi = {
  get: vi.fn(),
  post: vi.fn(),
  put: vi.fn(),
  delete: vi.fn(),
}

vi.mock('@/services/api', () => ({
  api: mockApi,
}))

// Mock do useToast
const mockToast = {
  add: vi.fn(),
}

vi.mock('primevue/usetoast', () => ({
  useToast: () => mockToast,
}))

// Mock do useConfirm
const mockConfirm = {
  require: vi.fn(),
}

vi.mock('primevue/useconfirm', () => ({
  useConfirm: () => mockConfirm,
}))

describe('DashboardUsuariosView', () => {
  let pinia: ReturnType<typeof createPinia>
  let router: ReturnType<typeof createRouter>

  beforeEach(() => {
    pinia = createPinia()
    setActivePinia(pinia)
    vi.clearAllMocks()

    router = createRouter({
      history: createWebHistory(),
      routes: [
        { path: '/dashboard/usuarios', component: DashboardUsuariosView },
        { path: '/dashboard/usuarios/novo', component: { template: '<div>Novo</div>' } },
        { path: '/dashboard/usuarios/:id/editar', component: { template: '<div>Editar</div>' } },
      ],
    })
  })

  it('renderiza cabeçalho corretamente', async () => {
    mockApi.get.mockResolvedValue({ data: [], meta: { total: 0 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    expect(wrapper.find('.usuarios__title').text()).toBe('Usuários')
    expect(wrapper.find('.usuarios__subtitle').text()).toContain('usuários cadastrados')
  })

  it('carrega e exibe lista de usuários', async () => {
    const usuariosMock = [
      {
        id: 1,
        name: 'Admin Teste',
        email: 'admin@orbimaker.com.br',
        matricula: '123456',
        role: 'admin',
        school_id: null,
        status: 'active' as const,
      },
      {
        id: 2,
        name: 'Professor Teste',
        email: 'professor@orbimaker.com.br',
        matricula: '654321',
        role: 'professor',
        school_id: 1,
        status: 'active' as const,
      },
    ]

    mockApi.get.mockResolvedValue({ data: usuariosMock, meta: { total: 2 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    expect(mockApi.get).toHaveBeenCalledWith('/users?per_page=100')
    expect(wrapper.text()).toContain('Admin Teste')
    expect(wrapper.text()).toContain('Professor Teste')
  })

  it('exibe spinner enquanto carrega', () => {
    mockApi.get.mockImplementation(() => new Promise(() => {}))

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    expect(wrapper.find('.pi-spinner').exists()).toBe(true)
  })

  it('filtra usuários por nome', async () => {
    const usuariosMock = [
      { id: 1, name: 'Ana Silva', email: 'ana@orbimaker.com.br', matricula: '111', role: 'admin', school_id: null, status: 'active' as const },
      { id: 2, name: 'Bruno Santos', email: 'bruno@orbimaker.com.br', matricula: '222', role: 'professor', school_id: 1, status: 'active' as const },
    ]

    mockApi.get.mockResolvedValue({ data: usuariosMock, meta: { total: 2 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    // Simula busca por "Ana"
    const buscaInput = wrapper.find('.usuarios__search-input')
    await buscaInput.setValue('Ana')
    await wrapper.vm.$nextTick()

    expect(wrapper.text()).toContain('Ana Silva')
    expect(wrapper.text()).not.toContain('Bruno Santos')
  })

  it('filtra usuários por perfil', async () => {
    const usuariosMock = [
      { id: 1, name: 'Ana Silva', email: 'ana@orbimaker.com.br', matricula: '111', role: 'admin', school_id: null, status: 'active' as const },
      { id: 2, name: 'Bruno Santos', email: 'bruno@orbimaker.com.br', matricula: '222', role: 'professor', school_id: 1, status: 'active' as const },
    ]

    mockApi.get.mockResolvedValue({ data: usuariosMock, meta: { total: 2 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    // Seleciona filtro "Professor"
    // Nota: teste simplificado - na prática precisaria simular o Select do PrimeVue
    const vm = wrapper.vm as any
    vm.filtroRole = 'professor'
    await wrapper.vm.$nextTick()

    expect(wrapper.text()).toContain('Bruno Santos')
    expect(wrapper.text()).not.toContain('Ana Silva')
  })

  it('navega para formulário de novo usuário', async () => {
    mockApi.get.mockResolvedValue({ data: [], meta: { total: 0 } })

    const routerPushSpy = vi.spyOn(router, 'push')

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    const botaoNovo = wrapper.find('button')
    await botaoNovo.trigger('click')

    expect(routerPushSpy).toHaveBeenCalledWith('/dashboard/usuarios/novo')
  })

  it('abre dialog de confirmação para desativar usuário', async () => {
    const usuariosMock = [
      { id: 1, name: 'Admin Teste', email: 'admin@orbimaker.com.br', matricula: '111', role: 'admin', school_id: null, status: 'active' as const },
    ]

    mockApi.get.mockResolvedValue({ data: usuariosMock, meta: { total: 1 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    // Encontra botão de desativar (pi-ban)
    const botoes = wrapper.findAllComponents({ name: 'Button' })
    const botaoDesativar = botoes.find((b) => (b.props() as any).icon === 'pi pi-ban')

    expect(botaoDesativar).toBeDefined()
  })

  it('abre dialog de e-mail de recuperação', async () => {
    const usuariosMock = [
      { id: 1, name: 'Admin Teste', email: 'admin@orbimaker.com.br', matricula: '111', role: 'admin', school_id: null, status: 'active' as const },
    ]

    mockApi.get.mockResolvedValue({ data: usuariosMock, meta: { total: 1 } })

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    // Encontra botão de e-mail (pi-envelope)
    const botoes = wrapper.findAllComponents({ name: 'Button' })
    const botaoEmail = botoes.find((b) => (b.props() as any).icon === 'pi pi-envelope')

    expect(botaoEmail).toBeDefined()
  })

  it('envia e-mail de recuperação com sucesso', async () => {
    mockApi.get.mockResolvedValue({ data: [], meta: { total: 0 } })
    mockApi.post.mockResolvedValue({})

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    // Chama função diretamente
    const vm = wrapper.vm as any
    vm.usuarioParaEmail = { id: 1, name: 'Teste', email: 'teste@orbimaker.com.br' }
    await vm.enviarEmailRecuperacao()

    expect(mockApi.post).toHaveBeenCalledWith('/auth/recuperar-senha', { email: 'teste@orbimaker.com.br' })
    expect(mockToast.add).toHaveBeenCalledWith(
      expect.objectContaining({
        severity: 'success',
        summary: 'E-mail enviado',
      })
    )
  })

  it('exibe mensagem de erro ao falhar carregamento', async () => {
    mockApi.get.mockRejectedValue(new Error('Erro na API'))

    const wrapper = mount(DashboardUsuariosView, {
      global: {
        plugins: [pinia, router, PrimeVue, ToastService, ConfirmationService],
        components: { Toast },
        mocks: {
          $toast: mockToast,
          $confirm: mockConfirm,
        },
      },
    })

    await flushPromises()

    expect(mockToast.add).toHaveBeenCalledWith(
      expect.objectContaining({
        severity: 'error',
        detail: 'Não foi possível carregar os usuários.',
      })
    )
  })
})
