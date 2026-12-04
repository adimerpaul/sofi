<template>
<div>
  <q-card flat bordered>
    <q-card-section class="row items-center q-pa-xs q-gutter-x-xs">
      <div class="text-subtitle1 text-weight-bold q-ml-sm">Camiones</div>
      <q-space/>
      <q-btn flat dense no-caps icon="history" label="Cambios" @click="verCambios"/>
      <q-btn color="positive" dense no-caps icon="add" label="Nuevo camión" @click="nuevo"/>
    </q-card-section>
    <q-separator/>
    <q-markup-table flat dense separator="horizontal">
      <thead>
        <tr>
          <th class="text-left">Camión</th>
          <th class="text-left">Caminero(s)</th>
          <th class="text-right">Pedidos</th>
          <th class="text-left">Último pedido</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="c in camiones" :key="c.id" :class="c.placa === resaltar ? 'bg-blue-1' : ''">
          <td>
            <span class="chip-color" :style="{ background: c.hex || '#bdbdbd' }"></span>
            <b>{{ c.placa }}</b>
          </td>
          <td>
            <span v-if="!c.usuarios.length" class="text-grey">—</span>
            <q-badge v-for="u in c.usuarios" :key="u.CodAut" outline color="primary" class="q-mr-xs">{{ u.nombre }} ({{ u.ci }})</q-badge>
          </td>
          <td class="text-right">{{ c.pedidos }}</td>
          <td>{{ c.ultimo || '—' }}</td>
          <td class="text-right">
            <q-btn flat dense round size="sm" icon="palette" color="grey-8" @click="editarColor(c)"><q-tooltip>Color</q-tooltip></q-btn>
            <q-btn flat dense no-caps size="sm" icon="drive_file_rename_outline" color="primary" label="Cambiar nombre" @click="abrirRenombrar(c)"/>
          </td>
        </tr>
      </tbody>
    </q-markup-table>
  </q-card>

  <!-- Nuevo camion / color -->
  <q-dialog v-model="dialogCamion">
    <q-card style="width: 360px; max-width: 95vw">
      <q-card-section class="text-subtitle1 text-weight-bold">{{ formCamion.id ? 'Color de ' + formCamion.placa : 'Nuevo camión' }}</q-card-section>
      <q-card-section class="q-gutter-y-sm q-pt-none">
        <q-input v-if="!formCamion.id" outlined dense v-model="formCamion.placa" label="Nombre (ej. A7 JUAN)" maxlength="50"/>
        <q-color v-model="formCamion.hex" no-header default-view="palette" format-model="hex"/>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat no-caps label="Cancelar" v-close-popup/>
        <q-btn color="primary" no-caps icon="save" label="Guardar" :loading="guardando" @click="guardarCamion"/>
      </q-card-actions>
    </q-card>
  </q-dialog>

  <!-- Renombrar -->
  <q-dialog v-model="dialogRenombrar" persistent>
    <q-card style="width: 520px; max-width: 95vw">
      <q-card-section class="row items-center q-pb-none">
        <div class="text-subtitle1 text-weight-bold">Cambiar nombre de {{ ren.anterior }}</div>
        <q-space/>
        <q-btn icon="close" flat round dense v-close-popup/>
      </q-card-section>
      <q-card-section class="q-gutter-y-sm">
        <q-input outlined dense v-model="ren.placa" label="Nuevo nombre *" maxlength="50" @update:model-value="previa = null"/>
        <q-option-group dense inline v-model="ren.alcance" @update:model-value="previa = null" :options="[
          { label: 'Desde una fecha', value: 'desde' },
          { label: 'Todo el historial', value: 'todo' }
        ]"/>
        <q-input v-if="ren.alcance === 'desde'" outlined dense type="date" v-model="ren.desde" label="Desde (día de entrega)" stack-label
                 hint="Lo anterior se queda con el nombre viejo" @update:model-value="previa = null"/>
        <div class="text-caption text-grey-8">
          Se cambia el camión en el catálogo, en el usuario caminero y en pedidos, comprobantes, entregas, numeración y cierres
          de esas fechas, todo junto. Si algo falla no se cambia nada.
        </div>

        <div v-if="previa" class="bg-grey-2 q-pa-sm rounded-borders">
          <div class="text-weight-bold q-mb-xs">{{ previa.anterior }} → {{ previa.nueva }} <span class="text-grey-8 text-weight-regular">({{ previa.desde ? 'desde ' + previa.desde : 'todo el historial' }})</span></div>
          <div>Caminero(s): <b>{{ previa.usuarios.length ? previa.usuarios.join(', ') : 'ninguno' }}</b></div>
          <div class="row q-col-gutter-x-md">
            <div class="col-6" v-for="(n, t) in previa.filas" :key="t">
              <span class="text-grey-8">{{ t }}:</span> <b>{{ n }}</b>
            </div>
          </div>
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn flat no-caps label="Cancelar" v-close-popup/>
        <q-btn outline color="primary" no-caps icon="visibility" label="Ver qué cambia" :loading="cargandoPrevia" @click="pedirPrevia"/>
        <q-btn color="negative" no-caps icon="check" label="Aplicar cambio" :disable="!previa" :loading="guardando" @click="aplicar"/>
      </q-card-actions>
    </q-card>
  </q-dialog>

  <!-- Bitacora -->
  <q-dialog v-model="dialogCambios">
    <q-card style="width: 640px; max-width: 95vw">
      <q-card-section class="text-subtitle1 text-weight-bold">Cambios de nombre</q-card-section>
      <q-markup-table flat dense>
        <thead><tr><th class="text-left">Fecha</th><th class="text-left">Cambio</th><th class="text-left">Desde</th><th class="text-left">Usuario</th><th class="text-right">Filas</th></tr></thead>
        <tbody>
          <tr v-if="!cambios.length"><td colspan="5" class="text-grey text-center">Sin cambios</td></tr>
          <tr v-for="c in cambios" :key="c.id">
            <td>{{ (c.created_at || '').substring(0, 16) }}</td>
            <td>{{ c.placa_anterior }} → <b>{{ c.placa_nueva }}</b></td>
            <td>{{ c.desde || 'todo' }}</td>
            <td>{{ c.usuario }}</td>
            <td class="text-right">
              {{ Object.values(c.filas).reduce((a, b) => a + b, 0) }}
              <q-tooltip><div v-for="(n, t) in c.filas" :key="t">{{ t }}: {{ n }}</div></q-tooltip>
            </td>
          </tr>
        </tbody>
      </q-markup-table>
    </q-card>
  </q-dialog>
</div>
</template>

<script>
import { date } from 'quasar'

export default {
  name: 'CamionesAdmin',
  props: { resaltar: { type: String, default: '' } },
  emits: ['cambio'],
  data () {
    return {
      camiones: [],
      cambios: [],
      dialogCamion: false,
      dialogRenombrar: false,
      dialogCambios: false,
      guardando: false,
      cargandoPrevia: false,
      formCamion: {},
      ren: {},
      previa: null
    }
  },
  mounted () {
    this.cargar()
  },
  methods: {
    error (err, porDefecto) {
      const data = (err.response && err.response.data) || {}
      const errores = data.errors ? Object.values(data.errors).flat().join(' ') : ''
      this.$q.notify({ type: 'negative', message: errores || data.message || porDefecto })
    },
    cargar () {
      this.$q.loading.show()
      this.$api.get('camiones').then(res => {
        this.camiones = res.data
      }).catch(err => this.error(err, 'Error al cargar camiones'))
        .finally(() => this.$q.loading.hide())
    },
    nuevo () {
      this.formCamion = { id: null, placa: '', hex: '#757575' }
      this.dialogCamion = true
    },
    editarColor (c) {
      this.formCamion = { id: c.id, placa: c.placa, hex: c.hex || '#757575' }
      this.dialogCamion = true
    },
    guardarCamion () {
      this.guardando = true
      const f = this.formCamion
      const peticion = f.id
        ? this.$api.put('camiones/' + f.id, { hex: f.hex })
        : this.$api.post('camiones', { placa: f.placa, hex: f.hex })
      peticion.then(() => {
        this.dialogCamion = false
        this.$emit('cambio')
        this.$q.notify({ type: 'positive', message: f.id ? 'Color guardado' : 'Camión creado' })
        this.cargar()
      }).catch(err => this.error(err, 'Error al guardar'))
        .finally(() => { this.guardando = false })
    },
    abrirRenombrar (c) {
      this.ren = { id: c.id, anterior: c.placa, placa: '', alcance: 'desde', desde: date.formatDate(new Date(), 'YYYY-MM-DD') }
      this.previa = null
      this.dialogRenombrar = true
    },
    datosRenombrar (confirmar) {
      return {
        placa: this.ren.placa,
        desde: this.ren.alcance === 'desde' ? this.ren.desde : null,
        confirmar
      }
    },
    pedirPrevia () {
      if (this.ren.alcance === 'desde' && !this.ren.desde) {
        this.$q.notify({ type: 'warning', message: 'Elegí la fecha' })
        return
      }
      this.cargandoPrevia = true
      this.$api.post('camiones/' + this.ren.id + '/renombrar', this.datosRenombrar(false)).then(res => {
        this.previa = res.data
      }).catch(err => {
        this.previa = null
        this.error(err, 'Error al revisar el cambio')
      }).finally(() => { this.cargandoPrevia = false })
    },
    aplicar () {
      const p = this.previa
      this.$q.dialog({
        title: 'Confirmar',
        message: `Cambiar "${p.anterior}" por "${p.nueva}" ${p.desde ? 'desde ' + p.desde : 'en TODO el historial'}?`,
        cancel: true,
        persistent: true
      }).onOk(() => {
        this.guardando = true
        this.$api.post('camiones/' + this.ren.id + '/renombrar', this.datosRenombrar(true)).then(res => {
          const total = Object.values(res.data.filas).reduce((a, b) => a + b, 0)
          this.$q.notify({ type: 'positive', message: `Camión renombrado a ${res.data.nueva} (${total} registros)` })
          this.dialogRenombrar = false
          this.$emit('cambio')
          this.cargar()
        }).catch(err => this.error(err, 'No se pudo cambiar el nombre (no se modificó nada)'))
          .finally(() => { this.guardando = false })
      })
    },
    verCambios () {
      this.$api.get('camiones/cambios').then(res => {
        this.cambios = res.data
        this.dialogCambios = true
      }).catch(err => this.error(err, 'Error al cargar los cambios'))
    }
  }
}
</script>

<style scoped>
.chip-color {
  display: inline-block;
  width: 14px;
  height: 14px;
  border-radius: 3px;
  vertical-align: middle;
  margin-right: 6px;
}
</style>
