<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useAuth } from '../stores/auth'
import { api, rows } from '../services/api'
import { useResource } from '../composables/useResource'
import { confirm, success, failure } from '../services/alerts'
import { fechasValidas, etiqueta } from '../utils/validacion'
import DataTable from '../components/DataTable.vue'
import ModalForm from '../components/ModalForm.vue'
import LoadingState from '../components/LoadingState.vue'
import EstadoBadge from '../components/EstadoBadge.vue'
import { Plus, Search, X } from 'lucide-vue-next'

const auth = useAuth()
const { records, loading, error, load } = useResource('/solicitudes')

const modal = ref(false)
const busy = ref(false)
const form = reactive({
  equipos: [],
  motivo: '',
  fecha_requerida: '',
  fecha_devolucion_estimada: '',
  id_usuario: '',
})
const available = ref([])
const selectedNames = reactive({})
const users = ref([])
const search = ref('')
const formError = ref('')
const errors = ref({})
const detail = ref(null)
const decision = ref(null)
const observaciones = ref('')
const filter = ref('')

const columns = [
  { data: 'folio', title: 'Folio' },
  { data: 'solicitante', title: 'Solicitante' },
  { data: 'motivo', title: 'Motivo' },
  { data: 'fecha_requerida', title: 'Fecha requerida' },
  { data: 'fecha_devolucion_estimada', title: 'Devolución estimada' },
  { data: 'estado', title: 'Estado' },
]

const filtered = computed(() => records.value.filter((x) => !filter.value || x.estado === filter.value))
const choices = computed(() => available.value.filter((x) => !form.equipos.includes(Number(x.id_equipo))))

function isoDateOffset(days = 0) {
  const d = new Date()
  d.setDate(d.getDate() + days)
  return d.toISOString().slice(0, 10)
}

async function open() {
  Object.assign(form, {
    equipos: [],
    motivo: '',
    fecha_requerida: isoDateOffset(0),
    fecha_devolucion_estimada: isoDateOffset(2),
    id_usuario: '',
  })
  available.value = []
  search.value = ''
  errors.value = {}
  formError.value = ''
  modal.value = true
  if (auth.admin) {
    try {
      users.value = rows(await api.get('/usuarios')).filter((x) => Number(x.activo) !== 0 && [1, 3, 4].includes(Number(x.id_rol)))
    } catch (e) {
      formError.value = e.message
    }
  }
  await find()
}

function addEquipment(e) {
  const id = Number(e.id_equipo)
  if (!form.equipos.includes(id)) {
    form.equipos.push(id)
    selectedNames[id] = `${e.nombre} (${e.numero_inventario})`
  }
}

async function find() {
  formError.value = ''
  if (!fechasValidas(form.fecha_requerida, form.fecha_devolucion_estimada)) {
    formError.value = 'Indica un periodo válido antes de buscar equipos.'
    return
  }
  try {
    available.value = rows(
      await api.get('/disponibilidad', {
        busqueda: search.value,
        fecha_requerida: form.fecha_requerida,
        fecha_devolucion_estimada: form.fecha_devolucion_estimada,
      })
    ).filter((x) => x.disponible_periodo === true || Number(x.disponible_periodo) === 1)
  } catch (e) {
    formError.value = e.message
  }
}

async function save() {
  if (busy.value) return
  if (!form.equipos.length) {
    formError.value = 'Selecciona al menos un equipo.'
    return
  }
  if (!fechasValidas(form.fecha_requerida, form.fecha_devolucion_estimada)) {
    formError.value = 'Revisa las fechas de la solicitud.'
    return
  }
  if (!(await confirm('Se registrará una solicitud pendiente con ' + form.equipos.length + ' equipo(s).'))) {
    return
  }
  busy.value = true
  formError.value = ''
  try {
    const body = { ...form }
    if (!body.id_usuario) delete body.id_usuario
    await api.post('/solicitudes', body)
    modal.value = false
    await load()
    success('Solicitud registrada.')
  } catch (e) {
    formError.value = e.message
    errors.value = e.errors || {}
  } finally {
    busy.value = false
  }
}

async function show(row) {
  try {
    detail.value = await api.get('/solicitudes/' + row.id_solicitud)
  } catch (e) {
    failure(e)
  }
}

function decide(row, state) {
  decision.value = { id_solicitud: row.id_solicitud, decision: state, folio: row.folio }
  observaciones.value = ''
  formError.value = ''
}

async function resolve() {
  if (busy.value) return
  busy.value = true
  formError.value = ''
  try {
    await api.post('/solicitudes/estado', { ...decision.value, observaciones: observaciones.value })
    decision.value = null
    await load()
    success('Solicitud actualizada.')
  } catch (e) {
    formError.value = e.message
  } finally {
    busy.value = false
  }
}

async function deliver(row) {
  const Swal = (await import('sweetalert2')).default
  const value = await Swal.fire({
    title: 'Condición de entrega',
    input: 'textarea',
    inputLabel: 'Describe la condición de los equipos y accesorios entregados',
    inputPlaceholder: 'Ej. Equipo funcional con cargador y maletín completos',
    inputValidator: (v) => (!v?.trim() ? 'Describe la condición de entrega.' : undefined),
    showCancelButton: true,
    confirmButtonText: 'Registrar entrega',
    cancelButtonText: 'Cancelar',
  })
  if (!value.isConfirmed) return
  try {
    await api.post('/prestamos', { id_solicitud: row.id_solicitud, condicion_entrega: value.value })
    await load()
    success('Entrega registrada.')
  } catch (e) {
    failure(e)
  }
}

onMounted(load)
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">SOLICITUD Y AUTORIZACIÓN</span>
      <h1>{{ auth.operador ? 'Solicitudes de préstamo' : 'Mis solicitudes' }}</h1>
      <p>Solicita equipos y consulta el avance de cada solicitud.</p>
    </div>
    <button v-if="auth.solicitante" class="btn btn-primary" @click="open">
      <Plus :size="18" /> Nueva solicitud
    </button>
  </div>

  <section class="surface">
    <div class="table-toolbar">
      <span>{{ filtered.length }} solicitudes</span>
      <select v-model="filter" class="form-select w-auto" aria-label="Estado de solicitudes">
        <option value="">Todos los estados</option>
        <option>Pendiente</option>
        <option>Autorizada</option>
        <option>Rechazada</option>
        <option>Atendida</option>
      </select>
    </div>

    <LoadingState v-if="loading" />
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <DataTable v-else :rows="filtered" :columns="columns" actions>
      <template #actions="{ row }">
        <div class="d-flex gap-1 flex-wrap">
          <button class="btn btn-sm btn-light" @click="show(row)">Detalle</button>
          <template v-if="auth.operador && row.estado === 'Pendiente'">
            <button class="btn btn-sm btn-outline-success" @click="decide(row, 'Autorizada')">Autorizar</button>
            <button class="btn btn-sm btn-outline-danger" @click="decide(row, 'Rechazada')">Rechazar</button>
          </template>
          <button v-if="auth.operador && row.estado === 'Autorizada'" class="btn btn-sm btn-primary" @click="deliver(row)">
            Entregar
          </button>
        </div>
      </template>
    </DataTable>
  </section>

  <ModalForm v-if="modal" title="Nueva solicitud de préstamo" :busy="busy" @close="modal = false" @submit="save">
    <div v-if="formError" class="alert alert-danger" role="alert">{{ formError }}</div>
    <div v-if="auth.admin" class="mb-3">
      <label class="form-label" for="solicitante">Solicitante</label>
      <select id="solicitante" v-model="form.id_usuario" class="form-select">
        <option value="">Mi cuenta</option>
        <option v-for="u in users" :key="u.id_usuario" :value="u.id_usuario">
          {{ etiqueta(u) }} · {{ u.usuario }} ({{ u.rol }})
        </option>
      </select>
    </div>
    <div class="form-grid">
      <div>
        <label class="form-label" for="fecha-requerida">Fecha requerida *</label>
        <input id="fecha-requerida" type="date" v-model="form.fecha_requerida" class="form-control" required />
        <small class="text-danger">{{ errors.fecha_requerida }}</small>
      </div>
      <div>
        <label class="form-label" for="fecha-devolucion">Devolución estimada *</label>
        <input id="fecha-devolucion" type="date" v-model="form.fecha_devolucion_estimada" class="form-control" required />
        <small class="text-danger">{{ errors.fecha_devolucion_estimada }}</small>
      </div>
    </div>

    <label for="motivo" class="form-label mt-3">Motivo *</label>
    <textarea id="motivo" v-model.trim="form.motivo" class="form-control" required maxlength="250" rows="3"></textarea>
    <small class="text-danger">{{ errors.motivo }}</small>

    <h3 class="h6 mt-4">Equipos solicitados ({{ form.equipos.length }})</h3>
    <div class="input-group mb-3">
      <input v-model="search" class="form-control" placeholder="Buscar equipo disponible" aria-label="Buscar equipo disponible" />
      <button type="button" class="btn btn-outline-primary" @click="find">
        <Search :size="17" /> Buscar
      </button>
    </div>
    <div class="equipment-picker">
      <button v-for="e in choices" :key="e.id_equipo" type="button" class="picker-item" @click="addEquipment(e)">
        <span>{{ e.nombre }}<small>{{ e.numero_inventario }} · {{ e.nombre_categoria }}</small></span>
        <Plus :size="18" />
      </button>
      <p v-if="!choices.length" class="text-secondary small m-2">
        Selecciona las fechas y consulta los equipos disponibles.
      </p>
    </div>
    <div class="selected-chips">
      <button
        v-for="id in form.equipos"
        :key="id"
        type="button"
        class="selected-chip"
        @click="form.equipos = form.equipos.filter((x) => x !== id)"
      >
        {{ selectedNames[id] || 'Equipo #' + id }} <X :size="15" />
      </button>
    </div>
  </ModalForm>

  <ModalForm
    v-if="decision"
    :title="(decision.decision === 'Autorizada' ? 'Autorizar ' : 'Rechazar ') + decision.folio"
    :busy="busy"
    @close="decision = null"
    @submit="resolve"
  >
    <div v-if="formError" class="alert alert-danger">{{ formError }}</div>
    <p>Se comprobarán de nuevo la disponibilidad física y los conflictos de fechas antes de aplicar la decisión.</p>
    <label class="form-label" for="observaciones">
      {{ decision.decision === 'Rechazada' ? 'Motivo de rechazo *' : 'Observaciones' }}
    </label>
    <textarea
      id="observaciones"
      class="form-control"
      v-model.trim="observaciones"
      :required="decision.decision === 'Rechazada'"
      maxlength="250"
      rows="3"
    ></textarea>
  </ModalForm>

  <div v-if="detail" class="modal-backdrop-custom" @click.self="detail = null">
    <section class="modal-panel" role="dialog" aria-modal="true" aria-label="Detalle de solicitud">
      <header>
        <h2>{{ detail.folio || 'Detalle de solicitud' }}</h2>
        <button class="btn-close" aria-label="Cerrar" @click="detail = null"></button>
      </header>
      <div class="modal-body-custom">
        <EstadoBadge :value="detail.estado" />
        <p class="mt-3 mb-2"><strong>Solicitante:</strong> {{ detail.solicitante }}</p>
        <p class="mb-3">{{ detail.motivo }}</p>
        <dl class="detail-list mb-3">
          <div>
            <dt>Periodo solicitado</dt>
            <dd>{{ detail.fecha_requerida }} → {{ detail.fecha_devolucion_estimada }}</dd>
          </div>
          <div>
            <dt>Observaciones</dt>
            <dd>{{ detail.observaciones || 'Sin observaciones' }}</dd>
          </div>
        </dl>
        <h3 class="h6">Equipos incluidos</h3>
        <ul class="list-group">
          <li
            v-for="e in detail.equipos || detail.detalle || []"
            :key="e.id_equipo"
            class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2"
          >
            <span>
              <strong>{{ e.nombre || e.equipo }}</strong>
              <small class="text-secondary d-block">{{ e.numero_inventario }} · Estado físico: {{ e.estado_equipo || '—' }}</small>
            </span>
            <EstadoBadge :value="e.disponible_periodo ? 'Disponible' : 'Conflicto / No disponible'" />
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>
