<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useAuth } from '../stores/auth'
import { api } from '../services/api'
import { useResource } from '../composables/useResource'
import { confirm, success } from '../services/alerts'
import DataTable from '../components/DataTable.vue'
import ModalForm from '../components/ModalForm.vue'
import LoadingState from '../components/LoadingState.vue'

const auth = useAuth()
const { records, loading, error, load } = useResource('/prestamos')
const filter = ref('Activo')
const selected = ref(null)
const busy = ref(false)
const formError = ref('')
const form = reactive({
  resultado: 'Bueno',
  condicion_devolucion: '',
  accesorios_devueltos: '',
  accesorios_faltantes: false,
  observaciones: '',
})

const filtered = computed(() => records.value.filter((x) => !filter.value || x.estado === filter.value))
const columns = [
  { data: 'id_prestamo', title: 'Préstamo' },
  { data: 'folio', title: 'Solicitud' },
  { data: 'solicitante', title: 'Solicitante' },
  { data: 'equipo', title: 'Equipo' },
  { data: 'fecha_entrega', title: 'Entrega' },
  { data: 'fecha_devolucion_estimada', title: 'Devolución esperada' },
  { data: 'estado', title: 'Estado' },
]

function open(row) {
  selected.value = row
  Object.assign(form, {
    resultado: 'Bueno',
    condicion_devolucion: '',
    accesorios_devueltos: '',
    accesorios_faltantes: false,
    observaciones: '',
  })
  formError.value = ''
}

async function save() {
  if (busy.value) return
  const msg =
    form.resultado === 'Perdido'
      ? 'Se registrará una pérdida y una incidencia, sin simular una devolución física.'
      : 'Confirmas que revisaste físicamente el equipo y sus accesorios.'
  if (!(await confirm(msg))) return

  busy.value = true
  formError.value = ''
  try {
    await api.post('/devoluciones', {
      ...form,
      id_prestamo: selected.value.id_prestamo,
      id_equipo: selected.value.id_equipo,
    })
    selected.value = null
    await load()
    success('Movimiento registrado correctamente.')
  } catch (e) {
    formError.value = e.message
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">ENTREGA Y DEVOLUCIÓN</span>
      <h1>{{ auth.operador ? 'Préstamos y devoluciones' : 'Mis préstamos' }}</h1>
      <p>Cada equipo tiene un préstamo y una devolución independientes.</p>
    </div>
    <RouterLink v-if="auth.operador" to="/solicitudes" class="btn btn-primary">Registrar una entrega</RouterLink>
  </div>

  <section class="surface">
    <div class="table-toolbar">
      <span>{{ filtered.length }} préstamos</span>
      <select v-model="filter" class="form-select w-auto" aria-label="Estado del préstamo">
        <option value="">Todos</option>
        <option>Activo</option>
        <option>Finalizado</option>
        <option>Perdido</option>
      </select>
    </div>
    <LoadingState v-if="loading" />
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <DataTable v-else :rows="filtered" :columns="columns" :actions="auth.operador">
      <template #actions="{ row }">
        <button v-if="row.estado === 'Activo'" class="btn btn-sm btn-outline-primary" @click="open(row)">
          Registrar devolución
        </button>
        <span v-else class="text-secondary small">Movimiento registrado</span>
      </template>
    </DataTable>
  </section>

  <ModalForm
    v-if="selected"
    :title="'Devolución · ' + (selected.equipo || '#' + selected.id_equipo)"
    :busy="busy"
    @close="selected = null"
    @submit="save"
  >
    <div v-if="formError" class="alert alert-danger" role="alert">{{ formError }}</div>
    <div class="info-strip mb-3">
      <strong>{{ selected.folio }}</strong> · {{ selected.solicitante }}<br />
      Entrega: {{ selected.fecha_entrega }} · Esperada: {{ selected.fecha_devolucion_estimada }}<br />
      Condición original: {{ selected.condicion_entrega || 'No registrada' }}
    </div>

    <label class="form-label" for="resultado">Resultado de la revisión *</label>
    <select id="resultado" v-model="form.resultado" class="form-select mb-3">
      <option value="Bueno">Buenas condiciones: regresar a Disponible</option>
      <option value="Danado">Con daños: enviar a Mantenimiento e incidencia</option>
      <option value="Perdido">Pérdida: marcar Fuera de servicio sin devolución física</option>
    </select>

    <div v-if="form.resultado === 'Perdido'" class="alert alert-warning">
      La pérdida genera una incidencia y mantiene el seguimiento administrativo. No se registrará una recepción física.
    </div>

    <label class="form-label" for="condicion">Condición del equipo *</label>
    <textarea id="condicion" v-model.trim="form.condicion_devolucion" class="form-control mb-3" required maxlength="200"></textarea>

    <label class="form-label" for="accesorios">Accesorios recibidos / faltantes *</label>
    <textarea id="accesorios" v-model.trim="form.accesorios_devueltos" class="form-control mb-3" required maxlength="200"></textarea>

    <div v-if="form.resultado !== 'Perdido'" class="form-check mb-3">
      <input id="acc-faltantes" v-model="form.accesorios_faltantes" type="checkbox" class="form-check-input" />
      <label class="form-check-label" for="acc-faltantes">
        Reportar accesorios faltantes (registra incidencia y revisión)
      </label>
    </div>

    <label class="form-label" for="notas">Observaciones</label>
    <textarea id="notas" v-model.trim="form.observaciones" class="form-control" maxlength="250"></textarea>
  </ModalForm>
</template>
