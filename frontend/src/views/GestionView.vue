<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'
import { modules } from '../services/modules'
import { api, rows } from '../services/api'
import { confirm, success, failure } from '../services/alerts'
import { useResource } from '../composables/useResource'
import { requisitosContrasena } from '../utils/validacion'
import DataTable from '../components/DataTable.vue'
import ModalForm from '../components/ModalForm.vue'
import FieldInput from '../components/FieldInput.vue'
import LoadingState from '../components/LoadingState.vue'
import { Plus, RefreshCw } from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const auth = useAuth()
const module = route.meta.module
const config = modules[module]
const path = '/' + module

const { records, loading, error, load } = useResource(path)
const modal = ref(false)
const editing = ref(null)
const busy = ref(false)
const form = reactive({})
const errors = ref({})
const formError = ref('')
const catalogs = ref({})
const sources = reactive({})
const detail = ref(null)
const filter = ref('')

const writable = computed(() => (['usuarios', 'equipos'].includes(module) ? auth.admin : true))
const fields = computed(() => (editing.value && config.editFields ? config.editFields : config.fields))
const filtered = computed(() =>
  records.value.filter((r) => !filter.value || String(r.estado || r.rol || r.activo) === filter.value)
)
const states = computed(() => [
  ...new Set(records.value.map((r) => r.estado || r.rol || r.activo).filter((v) => v !== undefined)),
])

function options(f) {
  let opts = f.catalog ? catalogs.value[f.catalog] || [] : sources[f.source] || []
  if (f.role) {
    opts = opts.filter(
      (x) =>
        x.rol === f.role ||
        x.nombre_rol === f.role ||
        Number(x.id_rol) === (f.role === 'Alumno' ? 3 : 4)
    )
  }
  if (f.key === 'id_equipo' && module === 'incidencias' && form.id_prestamo) {
    const loan = (sources['/prestamos'] || []).find((x) => Number(x.id_prestamo) === Number(form.id_prestamo))
    if (loan) opts = opts.filter((x) => Number(x.id_equipo) === Number(loan.id_equipo))
  }
  return opts
}

async function open(row = null) {
  editing.value = row
  Object.keys(form).forEach((k) => delete form[k])
  for (const f of row && config.editFields ? config.editFields : config.fields) {
    form[f.key] = f.key === 'contrasena' ? '' : row?.[f.key] ?? (f.type === 'checkbox' ? false : '')
  }
  errors.value = {}
  formError.value = ''
  modal.value = true
  try {
    catalogs.value = await api.get('/catalogos')
    for (const f of fields.value) {
      if (f.source && !sources[f.source]) {
        sources[f.source] = rows(await api.get(f.source))
      }
    }
  } catch (e) {
    formError.value = e.message
  }
}

async function save() {
  if (busy.value) return
  errors.value = {}
  formError.value = ''
  if (form.contrasena && !requisitosContrasena(form.contrasena).every((x) => x.cumple)) {
    errors.value.contrasena = 'La contraseña no cumple todos los requisitos.'
    return
  }
  busy.value = true
  try {
    const body = { ...form }
    if (!body.contrasena) delete body.contrasena
    if (module === 'equipos' && !editing.value) body.id_estado_equipo = 1
    if (editing.value) await api.put(path + '/' + editing.value[config.id], body)
    else await api.post(path, body)
    modal.value = false
    await load()
    success('Información guardada correctamente.')
  } catch (e) {
    errors.value = e.errors || {}
    formError.value = e.message
  } finally {
    busy.value = false
  }
}

async function remove(row) {
  if (!(await confirm('La eliminación solo se realizará si el registro no tiene dependencias.'))) return
  try {
    await api.delete(path + '/' + row[config.id])
    await load()
    success('Registro eliminado.')
  } catch (e) {
    failure(e)
  }
}

async function toggle(row) {
  const activo = Number(row.activo) === 0 ? 1 : 0
  if (!(await confirm(activo ? 'Se reactivará el registro.' : 'Se dará de baja lógica sin eliminar su historial.'))) {
    return
  }
  try {
    await api.patch(path + '/' + row[config.id] + '/estado', { activo })
    await load()
    success('Estado actualizado.')
  } catch (e) {
    failure(e)
  }
}

async function show(row) {
  detail.value = row
  if (module === 'equipos') {
    try {
      detail.value = await api.get(path + '/' + row[config.id])
    } catch (e) {
      failure(e)
    }
  }
}

onMounted(load)
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">{{ auth.admin ? 'ADMINISTRACIÓN' : 'OPERACIÓN' }}</span>
      <h1>{{ config.title }}</h1>
      <p>Consulta y administra la información del sistema.</p>
    </div>
    <button v-if="writable" class="btn btn-primary" @click="open()">
      <Plus :size="18" /> Registrar {{ config.singular }}
    </button>
  </div>

  <section class="surface">
    <div class="table-toolbar">
      <span class="text-secondary">{{ filtered.length }} registros</span>
      <div class="d-flex gap-2">
        <select v-if="states.length" v-model="filter" class="form-select" aria-label="Filtrar por estado o rol">
          <option value="">Todos los estados / roles</option>
          <option v-for="s in states" :key="s" :value="String(s)">
            {{ s === 1 ? 'Activo' : s === 0 ? 'Inactivo' : s }}
          </option>
        </select>
        <button class="btn btn-light" aria-label="Actualizar" @click="load()">
          <RefreshCw :size="18" />
        </button>
      </div>
    </div>

    <LoadingState v-if="loading" />
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <DataTable v-else :rows="filtered" :columns="config.columns" actions>
      <template #actions="{ row }">
        <div class="d-flex flex-wrap gap-1">
          <button class="btn btn-sm btn-light" @click="show(row)">Detalle</button>
          <button v-if="writable && !config.noEdit" class="btn btn-sm btn-outline-primary" @click="open(row)">
            {{ module === 'mantenimientos' ? 'Seguimiento' : 'Editar' }}
          </button>
          <button v-if="config.remove && writable" class="btn btn-sm btn-outline-danger" @click="remove(row)">
            Eliminar
          </button>
          <button
            v-if="['usuarios', 'equipos'].includes(module) && auth.admin"
            class="btn btn-sm btn-outline-secondary"
            @click="toggle(row)"
          >
            {{ Number(row.activo) === 0 ? 'Activar' : 'Dar de baja' }}
          </button>
          <button
            v-if="module === 'incidencias'"
            class="btn btn-sm btn-outline-primary"
            @click="router.push('/incidencias/' + row.id_incidencia + '/evidencias')"
          >
            Evidencias
          </button>
        </div>
      </template>
    </DataTable>
  </section>

  <ModalForm
    v-if="modal"
    :title="(editing ? 'Editar ' : 'Registrar ') + config.singular"
    :busy="busy"
    @close="modal = false"
    @submit="save"
  >
    <div v-if="formError" class="alert alert-danger" role="alert">{{ formError }}</div>
    <div class="form-grid">
      <FieldInput
        v-for="f in fields"
        :key="f.key"
        :field="f"
        v-model="form[f.key]"
        :editing="Boolean(editing)"
        :options="options(f)"
        :error="errors[f.key]"
      />
    </div>
  </ModalForm>

  <div v-if="detail" class="modal-backdrop-custom" @click.self="detail = null">
    <section class="modal-panel" role="dialog" aria-modal="true" aria-label="Detalle del registro">
      <header>
        <h2>Detalle de {{ config.singular }}</h2>
        <button class="btn-close" aria-label="Cerrar" @click="detail = null"></button>
      </header>
      <div class="modal-body-custom">
        <dl class="detail-list">
          <template v-for="(value, key) in detail" :key="key">
            <div v-if="!['contrasena', 'password', 'password_hash'].includes(key)">
              <dt>{{ String(key).replaceAll('_', ' ') }}</dt>
              <dd v-if="typeof value !== 'object' || value === null">{{ value ?? '—' }}</dd>
              <dd v-else><pre>{{ JSON.stringify(value, null, 2) }}</pre></dd>
            </div>
          </template>
        </dl>
        <div v-if="module === 'equipos'" class="mt-3">
          <RouterLink :to="'/historial?id_equipo=' + detail.id_equipo">Ver historial del equipo →</RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
