<script setup>
import { ref, computed } from 'vue'
import { useAuth } from '../stores/auth'
import { useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Monitor,
  ClipboardList,
  ArrowLeftRight,
  Users,
  GraduationCap,
  BookOpen,
  Tags,
  Wrench,
  TriangleAlert,
  ShieldAlert,
  ChartNoAxesCombined,
  History,
  Menu,
  LogOut,
  Boxes,
} from 'lucide-vue-next'
import { failure } from '../services/alerts'

const auth = useAuth()
const router = useRouter()
const open = ref(false)

const items = computed(() => [
  { to: '/', label: 'Inicio', icon: LayoutDashboard },
  { to: '/disponibilidad', label: 'Disponibilidad', icon: Monitor },
  { to: '/solicitudes', label: 'Solicitudes', icon: ClipboardList },
  { to: '/prestamos', label: 'Préstamos y devoluciones', icon: ArrowLeftRight },
  { to: '/historial', label: 'Historial', icon: History },
  ...(auth.operador
    ? [
        { to: '/usuarios', label: 'Usuarios', icon: Users },
        { to: '/equipos', label: 'Inventario', icon: Boxes },
      ]
    : []),
  ...(auth.admin
    ? [
        { to: '/alumnos', label: 'Alumnos', icon: GraduationCap },
        { to: '/docentes', label: 'Docentes', icon: BookOpen },
        { to: '/carreras', label: 'Carreras', icon: GraduationCap },
        { to: '/categorias', label: 'Categorías', icon: Tags },
        { to: '/marcas', label: 'Marcas', icon: Tags },
      ]
    : []),
  ...(auth.operador
    ? [
        { to: '/incidencias', label: 'Incidencias', icon: TriangleAlert },
        { to: '/mantenimientos', label: 'Mantenimiento', icon: Wrench },
        { to: '/sanciones', label: 'Sanciones', icon: ShieldAlert },
        { to: '/reportes', label: 'Reportes', icon: ChartNoAxesCombined },
      ]
    : []),
])

async function logout() {
  try {
    await auth.salir()
    router.push('/login')
  } catch (e) {
    failure(e)
  }
}
</script>

<template>
  <div class="app-shell">
    <div v-if="open" class="sidebar-shade" @click="open = false"></div>
    <aside :class="['sidebar', { open }]">
      <RouterLink to="/" class="brand" @click="open = false">
        <span class="brand-icon"><Monitor :size="20" /></span>
        <span>Préstamos<small>Equipo tecnológico</small></span>
      </RouterLink>
      <div class="nav-caption">ESPACIO DE TRABAJO</div>
      <nav>
        <RouterLink
          v-for="item in items"
          :key="item.to"
          :to="item.to"
          :exact-active-class="'active'"
          @click="open = false"
        >
          <component :is="item.icon" :size="19" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>
      <div class="sidebar-footer">
        Gestión institucional<br />
        <small>Inventario · Control · Seguimiento</small>
      </div>
    </aside>

    <div class="main-shell">
      <header class="topbar">
        <button class="btn btn-light mobile-menu" aria-label="Abrir menú" @click="open = !open">
          <Menu :size="20" />
        </button>
        <span class="topbar-title">Sistema de Gestión de Préstamos de Equipo Tecnológico</span>
        <div class="user-box">
          <span class="avatar">{{ auth.usuario?.nombre?.charAt(0) || 'U' }}</span>
          <div>
            <strong>{{ auth.usuario?.nombre }} {{ auth.usuario?.apellidos }}</strong>
            <small>{{ auth.rol }}</small>
          </div>
          <button class="btn btn-light" aria-label="Cerrar sesión" title="Cerrar sesión" @click="logout">
            <LogOut :size="18" />
          </button>
        </div>
      </header>

      <main class="content">
        <RouterView :key="$route.path" />
      </main>

      <footer class="page-footer">
        Gestión de préstamos de equipo tecnológico · Entorno local
      </footer>
    </div>
  </div>
</template>
