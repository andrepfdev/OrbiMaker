import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '@/services/api'

interface User {
  hash: string
  name: string
  email: string
  role?: string
  avatar?: string | null
  matricula?: string | null
  schoolHash?: string | null
}

interface LoginResponse {
  token: string
  user: User
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<User | null>(JSON.parse(localStorage.getItem('auth_user') ?? 'null'))

  const isAuthenticated = computed(() => !!token.value)

  async function login(email: string, password: string): Promise<void> {
    const res = await api.post<LoginResponse>('/login', { email, password })

    token.value = res.token
    user.value = res.user

    localStorage.setItem('token', res.token)
    localStorage.setItem('auth_user', JSON.stringify(res.user))
    localStorage.setItem('role', res.user.role ?? 'professor')
  }

  function logout(): void {
    token.value = null
    user.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('auth_user')
    localStorage.removeItem('role')
  }

  return { token, user, isAuthenticated, login, logout }
})
