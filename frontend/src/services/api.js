let token = ''
let csrfHeader = 'X-CSRF-TOKEN'

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

export function setCsrf(value, header) {
  if (value) token = value
  if (header) csrfHeader = header
}

export function queryString(values = {}) {
  const q = new URLSearchParams()
  Object.entries(values).forEach(([k, v]) => {
    if (v !== '' && v !== null && v !== undefined) q.set(k, v)
  })
  return q.toString()
}

export async function ensureCsrf() {
  if (token) return token
  const data = await request('/csrf', { method: 'GET' })
  if (data?.token) setCsrf(data.token, data.header)
  return token
}

async function request(path, { method = 'GET', body, signal } = {}) {
  if (method !== 'GET' && method !== 'HEAD' && !token && path !== '/csrf') {
    await ensureCsrf()
  }

  const headers = { Accept: 'application/json' }
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(body)
  }
  if (token) headers[csrfHeader] = token

  let response
  try {
    response = await fetch('/api' + path, {
      method,
      headers,
      body,
      credentials: 'same-origin',
      signal,
    })
  } catch (error) {
    if (error.name === 'AbortError') throw error
    throw new ApiError('No se pudo conectar con el servidor. Intenta nuevamente.', 0)
  }

  const updated = response.headers.get(csrfHeader) || response.headers.get('X-CSRF-TOKEN')
  if (updated) token = updated

  let result
  try {
    result = await response.json()
  } catch {
    throw new ApiError('El servidor devolvió una respuesta no válida.', response.status)
  }

  if (result.data?.token && path === '/csrf') {
    setCsrf(result.data.token, result.data.header)
  }
  if (result.csrf) {
    if (typeof result.csrf === 'string') token = result.csrf
    else setCsrf(result.csrf.hash || result.csrf.token, result.csrf.header)
  }
  if (result.csrf_token) token = result.csrf_token

  if (!response.ok || result.success === false) {
    if (response.status === 401 && path !== '/login' && path !== '/me') {
      window.dispatchEvent(new CustomEvent('sesion-expirada'))
    }
    throw new ApiError(
      result.message || 'No fue posible completar la operación.',
      response.status,
      result.errors || {}
    )
  }

  return result.data ?? result
}

export const api = {
  get: (p, q) => request(p + (q && queryString(q) ? '?' + queryString(q) : '')),
  post: (p, b) => request(p, { method: 'POST', body: b }),
  put: (p, b) => request(p, { method: 'PUT', body: b }),
  patch: (p, b) => request(p, { method: 'PATCH', body: b }),
  delete: (p) => request(p, { method: 'DELETE' }),
}

export function rows(data) {
  if (Array.isArray(data)) return data
  return (
    data?.registros ||
    data?.items ||
    data?.equipos ||
    data?.usuarios ||
    data?.solicitudes ||
    data?.prestamos ||
    []
  )
}

export async function download(path, params, name) {
  const qs = queryString(params)
  const response = await fetch('/api' + path + (qs ? '?' + qs : ''), {
    credentials: 'same-origin',
  })
  if (!response.ok) {
    let msg = 'No se pudo generar el archivo.'
    try {
      const err = await response.json()
      if (err?.message) msg = err.message
    } catch {
      // keep default message
    }
    throw new ApiError(msg, response.status)
  }
  const blob = await response.blob()
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = name
  a.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
