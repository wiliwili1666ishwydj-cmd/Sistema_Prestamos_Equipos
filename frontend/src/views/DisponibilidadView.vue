<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../services/api'
import { useResource } from '../composables/useResource'
import EstadoBadge from '../components/EstadoBadge.vue'
import LoadingState from '../components/LoadingState.vue'
import EmptyState from '../components/EmptyState.vue'
import { Monitor, Search } from 'lucide-vue-next'
import { fechasValidas } from '../utils/validacion'

const { records, loading, error, load } = useResource('/disponibilidad')
const catalogs = ref({})
const filters = reactive({
  busqueda: '',
  id_categoria: '',
  id_marca: '',
  id_estado_equipo: '',
  fecha_requerida: '',
  fecha_devolucion_estimada: '',
})
const validation = ref('')

function search() {
  validation.value = ''
  if (
    (filters.fecha_requerida || filters.fecha_devolucion_estimada) &&
    !fechasValidas(filters.fecha_requerida, filters.fecha_devolucion_estimada)
  ) {
    validation.value = 'Selecciona ambas fechas; la devolución no puede ser anterior al inicio.'
    return
  }
  load(filters)
}

onMounted(async () => {
  await load()
  try {
    catalogs.value = await api.get('/catalogos')
  } catch (e) {
    error.value = e.message
  }
})
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">EXPLORAR EQUIPOS</span>
      <h1>Disponibilidad</h1>
      <p>Encuentra el equipo que necesitas y consulta su disponibilidad por periodo.</p>
    </div>
    <RouterLink to="/solicitudes" class="btn btn-primary">Ir a solicitudes</RouterLink>
  </div>

  <form class="surface filter-grid mb-4" @submit.prevent="search">
    <div>
      <label class="form-label" for="buscar">Nombre o inventario</label>
      <input id="buscar" v-model="filters.busqueda" class="form-control" placeholder="Buscar equipo…" />
    </div>
    <div>
      <label class="form-label" for="categoria">Categoría</label>
      <select id="categoria" v-model="filters.id_categoria" class="form-select">
        <option value="">Todas</option>
        <option v-for="c in catalogs.categorias || []" :key="c.id_categoria" :value="c.id_categoria">
          {{ c.nombre_categoria }}
        </option>
      </select>
    </div>
    <div>
      <label class="form-label" for="marca">Marca</label>
      <select id="marca" v-model="filters.id_marca" class="form-select">
        <option value="">Todas</option>
        <option v-for="c in catalogs.marcas || []" :key="c.id_marca" :value="c.id_marca">
          {{ c.nombre_marca }}
        </option>
      </select>
    </div>
    <div>
      <label class="form-label" for="estado">Estado físico</label>
      <select id="estado" v-model="filters.id_estado_equipo" class="form-select">
        <option value="">Todos</option>
        <option v-for="c in catalogs.estados || []" :key="c.id_estado_equipo" :value="c.id_estado_equipo">
          {{ c.nombre_estado }}
        </option>
      </select>
    </div>
    <div>
      <label class="form-label" for="desde">Fecha requerida</label>
      <input id="desde" v-model="filters.fecha_requerida" type="date" class="form-control" />
    </div>
    <div>
      <label class="form-label" for="hasta">Devolución estimada</label>
      <input id="hasta" v-model="filters.fecha_devolucion_estimada" type="date" class="form-control" />
    </div>
    <button class="btn btn-primary align-self-end" :disabled="loading">
      <Search :size="18" /> Consultar
    </button>
    <div v-if="validation" class="text-danger w-100">{{ validation }}</div>
  </form>

  <LoadingState v-if="loading" />
  <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
  <EmptyState v-else-if="!records.length" title="Sin equipos para estos filtros" />
  <div v-else class="equipment-grid">
    <article v-for="e in records" :key="e.id_equipo" class="surface equipment-card">
      <div class="equipment-visual">
        <Monitor :size="44" />
        <EstadoBadge :value="e.reservado ? 'Reservado en periodo' : e.estado || e.nombre_estado" />
      </div>
      <small class="text-secondary">{{ e.numero_inventario }}</small>
      <h2>{{ e.nombre }}</h2>
      <p class="mb-1 text-secondary small">{{ e.nombre_marca }} · {{ e.modelo || 'Sin modelo' }}</p>
      <div class="equipment-meta">{{ e.nombre_categoria }}</div>
      <p class="small mt-1 mb-0">{{ e.descripcion }}</p>
      <div v-if="filters.fecha_requerida" :class="['availability', e.disponible_periodo ? 'text-success' : 'text-danger']">
        {{ e.disponible_periodo ? '✓ Disponible para el periodo' : '⊘ No disponible / reservado en el periodo' }}
      </div>
    </article>
  </div>
</template>
