import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import EstadoBadge from '../src/components/EstadoBadge.vue'
import FieldInput from '../src/components/FieldInput.vue'
import { api, setCsrf, rows } from '../src/services/api'
import { useAuth } from '../src/stores/auth'

describe('Componentes Vue y servicio Fetch API', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.restoreAllMocks()
  })

  it('renderiza EstadoBadge con clases semánticas y texto accesible', () => {
    const ok = mount(EstadoBadge, { props: { value: 'Disponible' } })
    expect(ok.text()).toBe('Disponible')
    expect(ok.find('span').classes()).toContain('text-bg-success')

    const warn = mount(EstadoBadge, { props: { value: 'Mantenimiento' } })
    expect(warn.find('span').classes()).toContain('text-bg-warning')

    const danger = mount(EstadoBadge, { props: { value: 'Rechazada' } })
    expect(danger.find('span').classes()).toContain('text-bg-danger')
  })

  it('muestra indicadores de contraseña en FieldInput tipo password', async () => {
    const wrapper = mount(FieldInput, {
      props: {
        field: { key: 'contrasena', label: 'Contraseña', type: 'password' },
        modelValue: 'Abcdef1!',
        editing: false,
      },
    })
    expect(wrapper.findAll('.password-rules li')).toHaveLength(5)
    expect(wrapper.findAll('.password-rules li.text-success')).toHaveLength(5)
  })

  it('envía encabezado CSRF y procesa respuestas JSON mediante Fetch API', async () => {
    setCsrf('token-prueba-123', 'X-CSRF-TOKEN')
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      headers: new Headers({ 'X-CSRF-TOKEN': 'token-nuevo-456' }),
      json: async () => ({ success: true, message: 'OK', data: [{ id: 1 }] }),
    })
    vi.stubGlobal('fetch', fetchMock)

    const result = await api.post('/solicitudes', { motivo: 'Clase' })
    expect(rows(result)).toEqual([{ id: 1 }])
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/solicitudes',
      expect.objectContaining({
        method: 'POST',
        credentials: 'same-origin',
        headers: expect.objectContaining({
          'X-CSRF-TOKEN': 'token-prueba-123',
          'Content-Type': 'application/json',
        }),
      })
    )
  })

  it('conserva el objeto usuario completo en Pinia store auth sin confundir el string usuario', async () => {
    const fetchMock = vi.fn().mockImplementation(async (url) => {
      if (url === '/api/csrf') {
        return {
          ok: true,
          status: 200,
          headers: new Headers(),
          json: async () => ({ success: true, data: { token: 'csrf1', header: 'X-CSRF-TOKEN' } }),
        }
      }
      return {
        ok: true,
        status: 200,
        headers: new Headers(),
        json: async () => ({
          success: true,
          data: { id_usuario: 1, nombre: 'Carlos', apellidos: 'Mendoza', usuario: 'admin', id_rol: 1, rol: 'Administrador' },
        }),
      }
    })
    vi.stubGlobal('fetch', fetchMock)

    const auth = useAuth()
    await auth.entrar({ usuario: 'admin', contrasena: 'secret' })
    expect(auth.usuario.id_usuario).toBe(1)
    expect(auth.rol).toBe('Administrador')
    expect(auth.admin).toBe(true)
  })
})
