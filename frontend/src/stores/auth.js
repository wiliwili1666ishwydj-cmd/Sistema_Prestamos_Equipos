import { defineStore } from 'pinia'
import { api, setCsrf } from '../services/api'

function extraerUsuario(d) {
  if (!d || typeof d !== 'object') return null
  if (d.user && typeof d.user === 'object') return d.user
  if (d.usuario && typeof d.usuario === 'object') return d.usuario
  if (d.id_usuario) return d
  return null
}

export const useAuth = defineStore('auth', {
  state: () => ({
    usuario: null,
    checked: false,
  }),
  getters: {
    rol: (s) => s.usuario?.nombre_rol || s.usuario?.rol || '',
    admin() {
      return this.rol === 'Administrador'
    },
    operador() {
      return ['Administrador', 'Encargado'].includes(this.rol)
    },
    solicitante() {
      return ['Administrador', 'Alumno', 'Docente'].includes(this.rol)
    },
  },
  actions: {
    async refrescarCsrf() {
      try {
        const csrf = await api.get('/csrf')
        if (csrf?.token) setCsrf(csrf.token, csrf.header)
      } catch {
        // Ignorar si no hay conectividad
      }
    },
    async cargar() {
      try {
        const d = await api.get('/me')
        this.usuario = extraerUsuario(d)
        if (this.usuario) {
          await this.refrescarCsrf()
        }
      } catch {
        this.usuario = null
      } finally {
        this.checked = true
      }
    },
    async entrar(datos) {
      await this.refrescarCsrf()
      const d = await api.post('/login', datos)
      this.usuario = extraerUsuario(d)
      this.checked = true
      await this.refrescarCsrf()
    },
    async salir() {
      await this.refrescarCsrf()
      await api.post('/logout', {})
      this.usuario = null
      this.checked = true
    },
  },
})
