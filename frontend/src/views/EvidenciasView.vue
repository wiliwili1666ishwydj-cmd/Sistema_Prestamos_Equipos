<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import { api, rows, download } from '../services/api'
import { success, failure } from '../services/alerts'
import LoadingState from '../components/LoadingState.vue'
import { Upload, FileText, Download } from 'lucide-vue-next'

const route = useRoute()
const records = ref([])
const file = ref(null)
const preview = ref('')
const description = ref('')
const busy = ref(false)
const loading = ref(false)
const error = ref('')
const input = ref()

async function load() {
  loading.value = true
  try {
    records.value = rows(await api.get('/evidencias', { id_incidencia: route.params.id }))
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function select(e) {
  error.value = ''
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = ''
  file.value = e.target.files[0]
  if (!file.value) return
  if (
    !['image/jpeg', 'image/png', 'application/pdf'].includes(file.value.type) ||
    !/\.(jpe?g|png|pdf)$/i.test(file.value.name)
  ) {
    error.value = 'Solo se permiten archivos JPG, PNG y PDF.'
    file.value = null
    return
  }
  if (file.value.size > 5 * 1024 * 1024) {
    error.value = 'El tamaño máximo es 5 MB.'
    file.value = null
    return
  }
  if (file.value.type.startsWith('image/')) {
    preview.value = URL.createObjectURL(file.value)
  }
}

async function upload() {
  if (!file.value || busy.value) return
  busy.value = true
  error.value = ''
  try {
    const body = new FormData()
    body.append('id_incidencia', route.params.id)
    body.append('archivo', file.value)
    body.append('descripcion', description.value)
    await api.post('/evidencias', body)
    file.value = null
    input.value.value = ''
    description.value = ''
    if (preview.value) URL.revokeObjectURL(preview.value)
    preview.value = ''
    await load()
    success('Evidencia guardada.')
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}

async function get(e) {
  try {
    await download('/evidencias/' + e.id_evidencia + '/archivo', {}, e.nombre_original || e.archivo || 'evidencia')
  } catch (err) {
    failure(err)
  }
}

onMounted(load)
onUnmounted(() => {
  if (preview.value) URL.revokeObjectURL(preview.value)
})
</script>

<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">ARCHIVOS PROTEGIDOS</span>
      <h1>Evidencias de incidencia #{{ route.params.id }}</h1>
      <p>Archivos JPG, PNG o PDF. Máximo 5 MB por archivo.</p>
    </div>
    <RouterLink to="/incidencias" class="btn btn-outline-primary">Volver a incidencias</RouterLink>
  </div>

  <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>

  <form class="surface mb-4" @submit.prevent="upload">
    <label for="archivo" class="form-label">Archivo de evidencia *</label>
    <input ref="input" id="archivo" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control mb-3" required @change="select" />
    <img v-if="preview" :src="preview" class="evidence-preview" alt="Vista previa del archivo seleccionado" />
    <label for="descripcion-evidencia" class="form-label">Descripción</label>
    <input id="descripcion-evidencia" v-model="description" class="form-control mb-3" maxlength="200" />
    <button class="btn btn-primary" :disabled="!file || busy">
      <Upload :size="18" /> {{ busy ? 'Cargando…' : 'Guardar evidencia' }}
    </button>
  </form>

  <LoadingState v-if="loading" />
  <div v-else class="equipment-grid">
    <article v-for="e in records" :key="e.id_evidencia" class="surface">
      <img
        v-if="(e.tipo_mime || e.mime || '').startsWith('image/')"
        :src="'/api/evidencias/' + e.id_evidencia + '/archivo?inline=1'"
        class="evidence-preview"
        :alt="e.descripcion || 'Evidencia registrada'"
      />
      <FileText v-else :size="36" class="text-primary mb-3" />
      <h2 class="h6">{{ e.nombre_original || e.archivo }}</h2>
      <p class="small mb-2">{{ e.descripcion }}</p>
      <small class="text-secondary d-block mb-3">
        {{ e.fecha_registro }} · {{ Math.max(1, Math.round((e.tamano || 0) / 1024)) }} KB
      </small>
      <button class="btn btn-outline-primary btn-sm" @click="get(e)">
        <Download :size="16" /> Descargar
      </button>
    </article>
    <p v-if="!records.length" class="text-secondary">No hay evidencias registradas.</p>
  </div>
</template>
