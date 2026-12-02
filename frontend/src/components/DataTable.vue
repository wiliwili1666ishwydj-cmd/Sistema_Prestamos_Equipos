<script setup>
import { computed } from 'vue'
import DataTable from 'datatables.net-vue3'
import DataTablesCore from 'datatables.net-bs5'
import 'datatables.net-responsive'
import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css'
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css'
import EstadoBadge from './EstadoBadge.vue'

DataTable.use(DataTablesCore)

const props = defineProps({
  rows: { type: Array, default: () => [] },
  columns: { type: Array, required: true },
  actions: { type: Boolean, default: false },
})

defineEmits(['detail', 'edit'])

const options = {
  responsive: true,
  pageLength: 10,
  autoWidth: false,
  language: {
    search: 'Buscar:',
    lengthMenu: 'Mostrar _MENU_',
    info: 'Registros _START_–_END_ de _TOTAL_',
    infoEmpty: 'Sin registros',
    infoFiltered: '(de _MAX_ registros)',
    zeroRecords: 'No se encontraron coincidencias',
    emptyTable: 'No hay registros',
    paginate: {
      first: 'Primera',
      last: 'Última',
      next: 'Siguiente',
      previous: 'Anterior',
    },
  },
}

const safe = (value) =>
  String(value ?? '—').replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])
  )

const cols = computed(() => [
  ...props.columns.map((c) => ({
    ...c,
    defaultContent: '—',
    render: c.data === 'estado' ? '#estado' : c.data === 'activo' ? '#activo' : safe,
  })),
  ...(props.actions
    ? [{ data: null, title: 'Acciones', orderable: false, searchable: false, render: '#acciones' }]
    : []),
])
</script>

<template>
  <DataTable :data="rows" :columns="cols" :options="options" class="table table-hover align-middle w-100">
    <template #estado="slot">
      <EstadoBadge :value="slot.cellData" />
    </template>
    <template #activo="slot">
      <EstadoBadge :value="Number(slot.cellData) === 1 ? 'Activo' : 'Inactivo'" />
    </template>
    <template #acciones="slot">
      <slot name="actions" :row="slot.rowData">
        <button class="btn btn-sm btn-outline-primary" @click="$emit('detail', slot.rowData)">
          Ver detalle
        </button>
      </slot>
    </template>
  </DataTable>
</template>
