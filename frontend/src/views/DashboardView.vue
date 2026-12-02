<script setup>
import { ref, onMounted, computed } from 'vue'
import { useAuth } from '../stores/auth'
import { api } from '../services/api'
import LoadingState from '../components/LoadingState.vue'
import StatsChart from '../components/StatsChart.vue'
import EstadoBadge from '../components/EstadoBadge.vue'
import { ArrowUpRight, Activity, Monitor } from 'lucide-vue-next'

const auth = useAuth()
const data = ref({})
const loading = ref(true)
const error = ref('')

const labels = {
  total_usuarios: 'Usuarios activos',
  total_equipos: 'Equipos en inventario',
  equipos_disponibles: 'Equipos disponibles',
  equipos_prestados: 'Equipos prestados',
  equipos_mantenimiento: 'En mantenimiento',
  solicitudes_pendientes: 'Solicitudes pendientes',
  prestamos_activos: 'Préstamos activos',
  prestamos_vencidos: 'Préstamos vencidos',
  devoluciones_vencidas: 'Devoluciones vencidas',
  incidencias_abiertas: 'Incidencias abiertas',
  solicitudes_autorizadas: 'Solicitudes autorizadas',
  solicitudes_rechazadas: 'Solicitudes rechazadas',
  proximas_devoluciones: 'Próximas devoluciones',
}

const metrics = computed(() =>
  Object.entries(data.value.indicadores || data.value.resumen || {})
    .filter(([, v]) => typeof v === 'number' || (typeof v === 'string' && !isNaN(Number(v))))
    .map(([k, v]) => ({ label: labels[k] || k.replaceAll('_', ' '), value: v }))
)

const graphs = computed(() => data.value.graficas || {})

onMounted(async () => {
  try {
    data.value = await api.get('/dashboard')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">{{ auth.operador ? 'VISIÓN GENERAL' : 'MI ESPACIO' }}</span>
      <h1>Hola, {{ auth.usuario?.nombre }}</h1>
      <p>
        {{
          auth.operador
            ? 'Un vistazo a la operación y a los pendientes de hoy.'
            : 'Consulta tus solicitudes y da seguimiento a tus préstamos.'
        }}
      </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <RouterLink to="/disponibilidad" class="btn btn-outline-primary">
        <Monitor :size="17" /> Catálogo
      </RouterLink>
      <RouterLink :to="auth.solicitante ? '/solicitudes' : '/prestamos'" class="btn btn-primary">
        {{ auth.solicitante ? 'Nueva solicitud' : 'Atender préstamos' }}
        <ArrowUpRight :size="17" />
      </RouterLink>
    </div>
  </div>

  <LoadingState v-if="loading" />
  <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
  <template v-else>
    <div class="stats-grid">
      <article v-for="m in metrics" :key="m.label" class="stat-card">
        <span class="stat-icon"><Activity :size="20" /></span>
        <span class="stat-label">{{ m.label }}</span>
        <strong>{{ m.value }}</strong>
        <small>Datos reales en MySQL</small>
      </article>
    </div>

    <div class="charts-grid" v-if="auth.operador">
      <StatsChart title="Equipos por estado" :values="graphs.equipos_por_estado || []" />
      <StatsChart title="Préstamos por periodo" :values="graphs.prestamos_por_periodo || []" bar />
      <StatsChart
        title="Categorías más solicitadas"
        :values="graphs.equipos_mas_solicitados || graphs.categorias_mas_solicitadas || []"
        bar
      />
      <StatsChart title="Incidencias por tipo" :values="graphs.incidencias_por_tipo || []" />
      <StatsChart title="Solicitudes por estado" :values="graphs.solicitudes_por_estado || []" />
    </div>

    <section class="surface mt-4">
      <h2 class="h5">Actividad reciente</h2>
      <ul class="activity-list" v-if="(data.actividad_reciente || data.actividad || []).length">
        <li v-for="(item, i) in data.actividad_reciente || data.actividad" :key="i">
          <span>
            <strong>{{ item.folio || item.equipo || item.nombre }}</strong>
            <span v-if="item.descripcion" class="text-secondary"> — {{ item.descripcion }}</span>
          </span>
          <div class="d-flex align-items-center gap-2">
            <EstadoBadge :value="item.estado" />
            <small>{{ item.fecha || item.fecha_solicitud }}</small>
          </div>
        </li>
      </ul>
      <p v-else class="text-secondary">No hay movimientos recientes.</p>
      <RouterLink to="/historial">Consultar historial completo →</RouterLink>
    </section>
  </template>
</template>
