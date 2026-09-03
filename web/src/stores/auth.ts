import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '@/services/api'

interface User {
  hash: string
  name: string
  email: string
  role?: string
  avatar?: string | null
  avatarPreset?: string | null
  matricula?: string | null
  schoolHash?: string | null
  municipioId?: number | null
  municipioNome?: string | null
  anoEscolar?: string | null
  xp?: number
  nivel?: string
}

interface LoginResponse {
  token: string
  user: User & {
    avatar_preset?: string | null
    municipio_id?: number | null
    municipio_nome?: string | null
    ano_escolar?: string | null
  }
}

interface MeResponse {
  id: number
  hash: string
  name: string
  email: string
  avatar: string | null
  avatar_preset: string | null
  school_id: number | null
  municipio_id: number | null
  municipio_nome: string | null
  ano_escolar: string | null
  role: string
  xp: number
  nivel: string
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<User | null>(JSON.parse(localStorage.getItem('auth_user') ?? 'null'))

  const isAuthenticated = computed(() => !!token.value)
  const xp = computed(() => user.value?.xp ?? 0)
  const nivel = computed(() => user.value?.nivel ?? 'Recruta')

  function persist() {
    if (user.value) localStorage.setItem('auth_user', JSON.stringify(user.value))
  }

  async function login(email: string, password: string): Promise<void> {
    const res = await api.post<LoginResponse>('/login', { email, password })

    token.value = res.token
    user.value = {
      ...res.user,
      avatarPreset: res.user.avatar_preset ?? null,
      municipioId: res.user.municipio_id ?? null,
      municipioNome: res.user.municipio_nome ?? null,
      anoEscolar: res.user.ano_escolar ?? null,
    }

    localStorage.setItem('token', res.token)
    localStorage.setItem('auth_user', JSON.stringify(user.value))
    localStorage.setItem('role', res.user.role ?? 'professor')
  }

  /** Recarrega XP/nível (e nome) do usuário autenticado. Silencioso. */
  async function carregarMe(): Promise<void> {
    if (!token.value) return
    try {
      const me = await api.get<MeResponse>('/me')
      user.value = {
        ...(user.value ?? ({} as User)),
        hash: me.hash,
        name: me.name,
        email: me.email,
        avatar: me.avatar,
        avatarPreset: me.avatar_preset ?? null,
        municipioId: me.municipio_id ?? null,
        municipioNome: me.municipio_nome ?? null,
        anoEscolar: me.ano_escolar ?? null,
        role: me.role,
        xp: me.xp,
        nivel: me.nivel,
      }
      persist()
    } catch {
      /* rede/sessão — mantém o que já tinha */
    }
  }

  /** Atualiza o personagem escolhido no store (após salvar no backend). */
  function setAvatarPreset(id: string | null): void {
    if (user.value) {
      user.value.avatarPreset = id
      persist()
    }
  }

  function logout(): void {
    token.value = null
    user.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('auth_user')
    localStorage.removeItem('role')
  }

  return { token, user, isAuthenticated, xp, nivel, login, carregarMe, setAvatarPreset, logout }
})
