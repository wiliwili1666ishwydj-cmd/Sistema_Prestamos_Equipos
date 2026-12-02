import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'
import Layout from '../layouts/MainLayout.vue'

const admin = ['Administrador']
const operador = ['Administrador', 'Encargado']

const gestionModules = [
  'usuarios',
  'alumnos',
  'docentes',
  'carreras',
  'categorias',
  'marcas',
  'equipos',
  'incidencias',
  'mantenimientos',
  'sanciones',
]

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', component: () => import('../views/LoginView.vue') },
    {
      path: '/',
      component: Layout,
      children: [
        { path: '', name: 'dashboard', component: () => import('../views/DashboardView.vue') },
        { path: 'disponibilidad', component: () => import('../views/DisponibilidadView.vue') },
        { path: 'solicitudes', component: () => import('../views/SolicitudesView.vue') },
        { path: 'prestamos', component: () => import('../views/PrestamosView.vue') },
        { path: 'historial', component: () => import('../views/HistorialView.vue') },
        { path: 'reportes', meta: { roles: operador }, component: () => import('../views/ReportesView.vue') },
        ...gestionModules.map((module) => ({
          path: module,
          meta: {
            module,
            roles: ['incidencias', 'mantenimientos', 'sanciones', 'usuarios', 'equipos'].includes(module)
              ? operador
              : admin,
          },
          component: () => import('../views/GestionView.vue'),
        })),
        {
          path: 'incidencias/:id/evidencias',
          meta: { roles: operador },
          component: () => import('../views/EvidenciasView.vue'),
        },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuth()
  if (!auth.checked) await auth.cargar()
  if (to.path !== '/login' && !auth.usuario) return '/login'
  if (to.path === '/login' && auth.usuario) return '/'
  if (to.meta.roles && !to.meta.roles.includes(auth.rol)) return '/'
})

window.addEventListener('sesion-expirada', () => {
  const auth = useAuth()
  auth.usuario = null
  router.replace('/login')
})

export default router
