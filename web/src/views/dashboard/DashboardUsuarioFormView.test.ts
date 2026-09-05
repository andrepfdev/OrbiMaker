import { mount, flushPromises } from '@vue/test-utils'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import DashboardUsuarioFormView from '@/views/dashboard/DashboardUsuarioFormView.vue'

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

// Mock da store de escolas
const mockEscolasStore = {
  escolas: [
    { id: 1, nome: 'Escola Municipal Teste 1', status: 'active' },
    { id: 2, nome: 'Centro de Educação Infantil', status: 'active' },
  ],
  escolasAtivas: [
    { id: 1, nome: 'Escola Municipal Teste 1', status: 'active' },
    { id: 2, nome: 'Centro de Educação Infantil', status: 'active' },
  ],
  carregando: false,
  carregarEscolas: vi.fn().mockResolvedValue(undefined),
}

vi.mock('@/stores/escolas', () => ({
  useEscolasStore: () => mockEscolasStore,
}))

describe('DashboardUsuarioFormView', () => {
  let pinia: ReturnType<typeof createPinia>
  let router: ReturnType<typeof createRouter>

  beforeEach(() => {
    pinia = createPinia()
    setActivePinia(pinia)
    vi.clearAllMocks()

    router = createRouter({
      history: createWebHistory(),
      routes: [
        { path: '/dashboard/usuarios/novo', component: DashboardUsuarioFormView },
        { path: '/dashboard/usuarios/:id/editar', component: DashboardUsuarioFormView },
        { path: '/dashboard/usuarios', component: { template: '<div>Lista</div>' } },
      ],
    })
  })

  describe('Modo Criação', () => {
    it('renderiza formulário de novo usuário', async () => {
      mockApi.get.mockResolvedValue({ data: [], meta: { total: 0 } })

      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      expect(wrapper.find('h1').text()).toBe('Novo usuário')
      expect(wrapper.find('input[type="text"]').exists()).toBe(true)
      expect(wrapper.find('input[type="email"]').exists()).toBe(true)
    })

    it('carrega escolas ao montar', async () => {
      await router.push('/dashboard/usuarios/novo')

      mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      expect(mockEscolasStore.carregarEscolas).toHaveBeenCalled()
    })

    it('valida campo nome obrigatório', async () => {
      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      // Preenche apenas email
      const emailInput = wrapper.find('input[type="email"]')
      await emailInput.setValue('teste@orbimaker.com.br')

      // Clica em salvar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoSalvar = botoes.find((b) => (b.props() as any).icon === 'pi pi-check')
      await botaoSalvar?.trigger('click')

      await wrapper.vm.$nextTick()

      expect(wrapper.text()).toContain('Nome é obrigatório')
    })

    it('valida campo email obrigatório', async () => {
      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      // Preenche apenas nome
      const nomeInput = wrapper.find('input[type="text"]')
      await nomeInput.setValue('Teste Usuario')

      // Clica em salvar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoSalvar = botoes.find((b) => (b.props() as any).icon === 'pi pi-check')
      await botaoSalvar?.trigger('click')

      await wrapper.vm.$nextTick()

      expect(wrapper.text()).toContain('E-mail é obrigatório')
    })

    it('valida formato de email', async () => {
      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      // Preenche com email inválido
      const nomeInput = wrapper.find('input[type="text"]')
      await nomeInput.setValue('Teste Usuario')

      const emailInput = wrapper.find('input[type="email"]')
      await emailInput.setValue('email-invalido')

      // Clica em salvar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoSalvar = botoes.find((b) => (b.props() as any).icon === 'pi pi-check')
      await botaoSalvar?.trigger('click')

      await wrapper.vm.$nextTick()

      expect(wrapper.text()).toContain('E-mail inválido')
    })

    it('cria usuário com sucesso', async () => {
      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      mockApi.post.mockResolvedValue({})

      // Preenche formulário
      const nomeInput = wrapper.find('input[type="text"]')
      await nomeInput.setValue('Novo Usuário')

      const emailInput = wrapper.find('input[type="email"]')
      await emailInput.setValue('novo@orbimaker.com.br')

      // Seleciona perfil
      const vm = wrapper.vm as any
      vm.role = 'professor'

      // Clica em salvar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoSalvar = botoes.find((b) => (b.props() as any).icon === 'pi pi-check')
      await botaoSalvar?.trigger('click')

      await flushPromises()

      expect(mockApi.post).toHaveBeenCalledWith('/users', expect.objectContaining({
        name: 'Novo Usuário',
        email: 'novo@orbimaker.com.br',
        role: 'professor',
      }))

      expect(mockToast.add).toHaveBeenCalledWith(
        expect.objectContaining({
          severity: 'success',
          detail: 'Usuário cadastrado com sucesso',
        })
      )

      // Verifica redirecionamento
      expect(router.currentRoute.value.path).toBe('/dashboard/usuarios')
    })
  })

  describe('Modo Edição', () => {
    it('carrega dados do usuário para edição', async () => {
      const usuarioMock = {
        id: 1,
        name: 'Usuário Existente',
        email: 'existente@orbimaker.com.br',
        matricula: '123456',
        role: 'admin',
        school_id: 1,
        status: 'active',
      }

      mockApi.get.mockResolvedValue(usuarioMock)

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      expect(wrapper.find('h1').text()).toBe('Editar usuário')
      expect(mockApi.get).toHaveBeenCalledWith('/users/1')

      // Verifica se os campos foram preenchidos
      const vm = wrapper.vm as any
      expect(vm.nome).toBe('Usuário Existente')
      expect(vm.email).toBe('existente@orbimaker.com.br')
      expect(vm.matricula).toBe('123456')
      expect(vm.role).toBe('admin')
    })

    it('atualiza usuário com sucesso', async () => {
      const usuarioMock = {
        id: 1,
        name: 'Usuário Existente',
        email: 'existente@orbimaker.com.br',
        matricula: '123456',
        role: 'admin',
        school_id: 1,
        status: 'active',
      }

      mockApi.get.mockResolvedValue(usuarioMock)
      mockApi.put.mockResolvedValue({})

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      // Altera nome
      const nomeInput = wrapper.find('input[type="text"]')
      await nomeInput.setValue('Nome Atualizado')

      // Clica em salvar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoSalvar = botoes.find((b) => (b.props() as any).icon === 'pi pi-check')
      await botaoSalvar?.trigger('click')

      await flushPromises()

      expect(mockApi.put).toHaveBeenCalledWith('/users/1', expect.objectContaining({
        name: 'Nome Atualizado',
        email: 'existente@orbimaker.com.br',
      }))

      expect(mockToast.add).toHaveBeenCalledWith(
        expect.objectContaining({
          severity: 'success',
          detail: 'Usuário atualizado com sucesso',
        })
      )
    })

    it('exibe erro ao falhar carregamento', async () => {
      mockApi.get.mockRejectedValue(new Error('Erro na API'))

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      expect(mockToast.add).toHaveBeenCalledWith(
        expect.objectContaining({
          severity: 'error',
          detail: 'Não foi possível carregar o usuário',
        })
      )

      // Verifica redirecionamento
      expect(router.currentRoute.value.path).toBe('/dashboard/usuarios')
    })

    it('permite selecionar perfil', async () => {
      const usuarioMock = {
        id: 1,
        name: 'Usuário',
        email: 'user@orbimaker.com.br',
        role: 'professor',
        school_id: null,
        status: 'active',
      }

      mockApi.get.mockResolvedValue(usuarioMock)

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      const vm = wrapper.vm as any

      // Verifica opções de perfil disponíveis
      expect(vm.opcoesRole).toEqual([
        { label: 'Administrador', value: 'admin' },
        { label: 'Gestor', value: 'gestor' },
        { label: 'Formador', value: 'formador' },
        { label: 'Professor', value: 'professor' },
      ])

      // Altera perfil
      vm.role = 'admin'
      await wrapper.vm.$nextTick()

      expect(vm.role).toBe('admin')
    })

    it('permite selecionar escola', async () => {
      const usuarioMock = {
        id: 1,
        name: 'Usuário',
        email: 'user@orbimaker.com.br',
        role: 'professor',
        school_id: null,
        status: 'active',
      }

      mockApi.get.mockResolvedValue(usuarioMock)

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      const vm = wrapper.vm as any

      // Seleciona escola
      vm.escolaId = '1'
      await wrapper.vm.$nextTick()

      expect(vm.escolaId).toBe('1')
    })

    it('alterna status ativo/inativo', async () => {
      const usuarioMock = {
        id: 1,
        name: 'Usuário',
        email: 'user@orbimaker.com.br',
        role: 'professor',
        school_id: null,
        status: 'active',
      }

      mockApi.get.mockResolvedValue(usuarioMock)

      await router.push('/dashboard/usuarios/1/editar')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      const vm = wrapper.vm as any

      // Verifica status inicial
      expect(vm.ativo).toBe(true)

      // Alterna para inativo
      vm.ativo = false
      await wrapper.vm.$nextTick()

      expect(vm.ativo).toBe(false)
    })
  })

  describe('Cancelamento', () => {
    it('redireciona para lista ao cancelar', async () => {
      await router.push('/dashboard/usuarios/novo')

      const wrapper = mount(DashboardUsuarioFormView, {
        global: {
          plugins: [pinia, router, PrimeVue, ToastService],
          mocks: { $toast: mockToast },
        },
      })

      await flushPromises()

      const routerPushSpy = vi.spyOn(router, 'push')

      // Clica em cancelar
      const botoes = wrapper.findAllComponents({ name: 'Button' })
      const botaoCancelar = botoes.find((b) => (b.props() as any).label === 'Cancelar')
      await botaoCancelar?.trigger('click')

      expect(routerPushSpy).toHaveBeenCalledWith('/dashboard/usuarios')
    })
  })
})
