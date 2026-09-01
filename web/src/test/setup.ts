import { config } from '@vue/test-utils'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'
import { createPinia, setActivePinia } from 'pinia'
import { vi } from 'vitest'

// Mock do window.matchMedia
Object.defineProperty(window, 'matchMedia', {
  writable: true,
  value: vi.fn().mockImplementation(query => ({
    matches: false,
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })),
})

// Configuração global dos testes
config.global.plugins = [
  createPinia(),
  PrimeVue,
  ToastService,
  ConfirmationService,
]

// Before each hook
import { beforeEach } from 'vitest'
beforeEach(() => {
  setActivePinia(createPinia())
})
