/**
 * Wrapper de fetch com autenticação JWT.
 * - Injeta Authorization: Bearer automaticamente
 * - Redireciona para /login em respostas 401
 * - Lança erro com a mensagem do backend em caso de falha
 */

const BASE = '/api'

type HttpMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

async function request<T = unknown>(
  method: HttpMethod,
  path: string,
  body?: unknown,
  isFormData = false,
): Promise<T> {
  const token = localStorage.getItem('token')

  const headers: Record<string, string> = {}
  if (token) {
    headers['Authorization'] = `Bearer ${token}`
  }
  if (!isFormData) {
    headers['Content-Type'] = 'application/json'
  }

  const res = await fetch(`${BASE}${path}`, {
    method,
    headers,
    body: isFormData
      ? (body as FormData)
      : body !== undefined
        ? JSON.stringify(body)
        : undefined,
  })

  if (res.status === 401) {
    if (window.location.pathname !== '/login') {
      localStorage.removeItem('token')
      window.location.href = '/login'
      throw new Error('Sessão expirada.')
    }
    const errData = await res.json().catch(() => ({}))
    throw new Error(errData?.error ?? 'E-mail ou senha inválidos.')
  }

  if (res.status === 204) {
    return undefined as T
  }

  const data = await res.json()

  if (!res.ok) {
    const err = new Error(data?.error ?? data?.message ?? `Erro ${res.status}`) as Error & { errors?: Record<string, string> }
    if (data?.errors) err.errors = data.errors
    throw err
  }

  return data as T
}

export const api = {
  get:    <T = unknown>(path: string) => request<T>('GET', path),
  post:   <T = unknown>(path: string, body?: unknown) => request<T>('POST', path, body),
  put:    <T = unknown>(path: string, body?: unknown) => request<T>('PUT', path, body),
  delete: <T = unknown>(path: string) => request<T>('DELETE', path),

  /** Upload multipart/form-data */
  upload: <T = unknown>(path: string, formData: FormData) =>
    request<T>('POST', path, formData, true),
}
