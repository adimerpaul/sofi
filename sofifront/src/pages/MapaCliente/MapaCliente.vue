<template>
  <q-page class="bg-grey-3 q-pa-none">
    <q-card flat bordered>
      <q-card-section class="q-pa-none">
        <!-- Todo en una fila baja: fecha, consultar, capas de zonas y las
             herramientas de seleccion sobre el mapa. -->
        <div class="row items-center no-wrap q-gutter-xs q-pa-xs barra-compacta">
          <q-input v-model="fecha" type="date" dense outlined class="campo-fecha" @update:model-value="buscar"/>
          <q-btn color="info" icon="search" dense no-caps padding="4px 10px" label="Consultar"
                 @click="buscar" :loading="loading"/>
          <q-btn-group unelevated>
            <q-btn dense color="purple" label="5" padding="4px 10px" @click="loadGeoJson(5)">
              <q-tooltip>Zonas nivel 5</q-tooltip>
            </q-btn>
            <q-btn dense color="green" label="4" padding="4px 10px" @click="loadGeoJson(4)">
              <q-tooltip>Zonas nivel 4</q-tooltip>
            </q-btn>
            <q-btn dense color="orange" label="3" padding="4px 10px" @click="loadGeoJson(3)">
              <q-tooltip>Zonas nivel 3</q-tooltip>
            </q-btn>
          </q-btn-group>
          <q-space/>
          <!-- Marcar en cuadro: se arrastra un rectangulo en el mapa y quedan
               marcados todos los clientes que caen adentro. -->
          <q-btn
            dense no-caps padding="4px 10px" icon="highlight_alt"
            :color="modoCuadro ? 'deep-orange' : 'white'" :text-color="modoCuadro ? 'white' : 'deep-orange'"
            :outline="!modoCuadro" :unelevated="modoCuadro"
            :label="modoCuadro ? 'Dibujá el cuadro…' : 'Marcar en cuadro'"
            @click="alternarModoCuadro"
          />
          <q-btn
            v-if="seleccionados.length" dense no-caps outline color="grey-8" padding="4px 10px"
            icon="deselect" :label="seleccionados.length + ' marcados · quitar'"
            @click="desmarcarTodo"
          />
        </div>
        <!-- Cuantos pedidos lleva cada camion, en chips chicos que corren en
             una o dos lineas; los que no tienen nada quedan apagados. -->
        <div class="row q-px-xs q-pb-xs chips-camion">
          <q-chip
            v-for="vih in vehiculos" :key="vih.placa"
            dense square
            :color="calculo(vih.placa) ? 'blue-grey-8' : 'grey-3'"
            :text-color="calculo(vih.placa) ? 'white' : 'grey-7'"
          >
            {{ vih.placa == '' ? 'SIN ASIGNAR' : vih.placa }}
            <b class="q-ml-xs">{{ calculo(vih.placa) }}</b>
          </q-chip>
        </div>
        <div class="row">
          <div class="col-xs-12 col-md-12">
            <div class="mapa-contenedor" :class="{ 'mapa-cuadro': modoCuadro }">
              <!-- max-zoom explicito: si no, vue-leaflet manda maxZoom undefined a la
                   capa, Leaflet lo vuelve NaN y al hacer zoom da "infinite number of tiles". -->
              <l-map
                v-model:zoom="zoom"
                :center="center"
                :min-zoom="3"
                :max-zoom="19"
                @ready="mapaListo"
              >
                <!-- Mapa de Google (calles), igual que en Avance/Visita. -->
                <LTileLayer
                  url="https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}"
                  :subdomains="['mt0', 'mt1', 'mt2', 'mt3']"
                  attribution="Map data © Google"
                  :min-zoom="3"
                  :max-zoom="19"
                ></LTileLayer>
                <!-- El color de cada zona va por options-style: vue-leaflet 0.10 pisa
                     options.style con undefined y quedaban todas en el azul por defecto. -->
                <LGeoJson :geojson="geojsonData" :options-style="estiloZona"/>
                <l-marker
                  v-for="(pedido, i) in clientesEnMapa"
                  :key="i"
                  :lat-lng="[parseFloat(pedido.Latitud), parseFloat(pedido.longitud)]"
                  @click="toggleSeleccion(pedido)"
                >
                  <l-tooltip
                    :options="tooltipOptions(pedido)"
                  >
                    <div class="tt-header">
                      <span class="tt-title">{{ pedido.Nombres }}</span> <br>
                      <span
                        :class="pedido.ruta === 'SI' ? 'bg-green' : 'bg-red'"
                      >
      {{ pedido.ruta === 'SI' ? 'EN RUTA' : 'FUERA DE RUTA' }}
    </span>
                    </div>
<!--                    <pre>{{pedido}}</pre>-->

                    <div class="tt-row"><span class="tt-label">Territorio:</span> <b>{{ pedido.territorio || '-' }}</b>
                    </div>
                    <div class="tt-row"><span class="tt-label">Importe:</span>
                      <b>{{ Number(pedido.importe || 0).toFixed(2) }} Bs</b></div>
                    <div class="tt-row"><span class="tt-label">Vendedor:</span> {{ pedido.vendedor || '-' }}</div>
                    <div class="tt-row"><span class="tt-label">Dirección:</span> {{ pedido.Direccion || '-' }}</div>
                    <div class="tt-row" v-if="pedido.horario"><span class="tt-label">Horario:</span> {{
                        pedido.horario
                      }}
                    </div>
                    <div class="tt-row tt-obs" v-if="observacionDe(pedido)">
                      <span class="tt-label">Observación:</span> {{ observacionDe(pedido) }}
                    </div>
                  </l-tooltip>
                  <l-icon>
                    <q-badge
                      style="padding: 2px"
                      :color="pedido.selected ? 'red' : pedido.color"
                    >
                      {{ pedido.num }}
                      <!--                      <pre>{{pedido}}</pre>-->
                    </q-badge>
                  </l-icon>
                </l-marker>
              </l-map>
            </div>
            <br>
            <div class="col-12 col-md-12">
              <!--              <pre>{{ clientes }}</pre>-->
              <div class="row">
                <!--                <div class="col-12 col-md-2">-->
                <!--                  <q-select-->
                <!--                    dense-->
                <!--                    outlined-->
                <!--                    v-model="auto"-->
                <!--                    :options="vehiculos"-->
                <!--                    option-label="placa"-->
                <!--                    label="Camion Asignar"-->
                <!--                  />-->
                <!--                </div>-->
                <div class="col-12 col-md-2">
                  <q-btn color="green" icon="local_shipping" @click="cambiar" no-caps label="Asignar"
                         :loading="loading"/>
                </div>
                <div class="col-12 col-md-2">
                  <q-btn-dropdown color="info" icon="print" label="Reportes" no-caps>
                    <q-list>
                      <q-item clickable @click="generarPdf" v-close-popup>
                        <q-item-section avatar>
                          <q-icon name="print"/>
                        </q-item-section>
                        <q-item-section>Imprimir Pedidos</q-item-section>
                      </q-item>
                      <q-item clickable @click="dialogVehiculo = true" v-close-popup>
                        <q-item-section avatar>
                          <q-icon name="print"/>
                        </q-item-section>
                        <q-item-section>Imprimir Pedidos Por Zona</q-item-section>
                      </q-item>
                      <q-item clickable @click="generarPdfProductos" v-close-popup>
                        <q-item-section avatar>
                          <q-icon name="print"/>
                        </q-item-section>
                        <q-item-section>Imprimir Productos Totales</q-item-section>
                      </q-item>
                    </q-list>
                  </q-btn-dropdown>
                </div>
                <div class="col-12 col-md-2">
                  <!-- Asigna camion y color a todos los clientes que caen
                       dentro de un poligono de la capa de zonas visible. -->
                  <q-btn color="deep-purple" icon="polyline" no-caps label="Asignar por zona"
                         @click="abrirAsignarZona" :loading="loading"/>
                </div>
                <div class="col-12 col-md-2"></div>
                <div class="col-12 col-md-2">
                  <q-select square outlined v-model="usuario" :options="vendedores" label="Vendedor" dense
                            @update:model-value="filtrarClientes"/>
                </div>
                <div class="col-12 col-md-2">
                  <q-select square outlined v-model="tipoProducto" :options="['TODOS','NORMAL','POLLO','CERDO']"
                            label="Producto" dense
                            @update:model-value="buscar"/>
                </div>
              </div>
            </div>
          </div>
          <div class="col-xs-12 col-md-12">
            <q-table dense :rows="clientes" :columns="column" row-key="name" :rows-per-page-options="['0']"
                     :filter="filtro" style="font-size:10px; height: 400px" virtual-scroll flat bordered>
              <template v-slot:top-right>
                <q-input outlined dense debounce="300" v-model="filtro" placeholder="buscar">
                  <template v-slot:append>
                    <q-icon name="search"/>
                  </template>
                </q-input>
              </template>
              <template v-slot:body="props">
                <tr
                  :class=" props.row.selected?'bg-red':'bg-'+props.row.color"
                  style=" font-size:10px "
                  @click="toggleSeleccionZoom(props.row)"
                >
                  <!--                  {{props.row.color}}-->
                  <td v-for="col in column" :key="col.name"
                      :style="col.name === 'obs'
                        ? 'font-size:10px; white-space:normal; min-width:180px; font-weight:600'
                        : 'font-size:10px'">
                    <q-badge v-if="col.name === 'oculto' && props.row.oculto !== 'NO'" color="grey-8"
                             :label="props.row.oculto"/>
                    <template v-else>{{ props.row[col.field] }}</template>
                  </td>
                  <td key="op" class="no-wrap">
                    <q-btn color="info" icon="visibility" dense flat @click="verDetalle(props.row)"/>
                    <!-- Mismo oculto que Facturacion > Pedidos: no sale para facturar. -->
                    <q-btn v-if="props.row.oculto === 'NO'" color="grey-8" icon="visibility_off" dense flat
                           :loading="ocultandoFila === props.row.num" @click.stop="cambiarOculto(props.row, true)">
                      <q-tooltip>Ocultar (no sale en Facturación &gt; Pedidos)</q-tooltip>
                    </q-btn>
                    <q-btn v-else color="positive" icon="restore" dense flat
                           :loading="ocultandoFila === props.row.num" @click.stop="cambiarOculto(props.row, false)">
                      <q-tooltip>Quitar lo oculto</q-tooltip>
                    </q-btn>
                  </td>
                </tr>
              </template>
            </q-table>
            <!--            <pre>-->
            <!--              {{ clientes }}-->
            <!--            </pre>-->
            <!--
          <q-markup-table flat bordered dense wrap-cells class="bg-primary text-white cursor-pointer" >
            <thead>
              <tr>
                <th>#</th>
                <th>Cinit</th>
                <th>Cliente</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(user, index) in clientes" :key="index" @click="toggleSeleccion(user)" :class="user.selected?'bg-red':'bg-'+user.color">
                <td>{{ user.num }}</td>
                <td>{{ user.Id }} </td>
                <td>
                  <div style="text-transform: lowercase; line-height: 0.9;">
                    {{ user.Nombres }}
                  </div>
                </td>
              </tr>
            </tbody>
          </q-markup-table>-->
          </div>
        </div>


      </q-card-section>
    </q-card>

    <q-dialog v-model="dialogDetalle">
      <q-card>
        <q-card-section>
          <div class="text-h6">{{ detalle.Nombres }}</div>
        </q-card-section>
        <q-card-section>
          <table>
            <thead>
              <tr>
                <th>PEDIDO</th>
                <th>CODIGO</th>
                <th>CANTIDAD</th>
                <th>PRODUCTO</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="pedido in detalle.contenido" :key="pedido">
                <td>{{ pedido.NroPed }}</td>
                <td>{{ pedido.cod_prod }}</td>
                <td>{{ pedido.Cant }}</td>
                <td>{{ pedido.Producto }}</td>
              </tr>
            </tbody>
          </table>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="OK" color="primary" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>
    <q-dialog v-model="dialgoCamion">
      <q-card style="width: 300px">
        <q-card-section class="row items-center">
          <div class="text-h6">Asignar Camion</div>
          <q-space/>
          <q-btn flat icon="close" @click="dialgoCamion = false"/>
        </q-card-section>
        <q-card-section>
          <q-form @submit.prevent="asignarCamion">
            <q-select v-model="auto" :options="vehiculos" option-label="placa" label="Camion Asignar" dense outlined
                      :rules="[val => !!val || 'Campo requerido']"
            />
            <q-select v-model="color" :options="colores" option-label="zona" label="Color Asignar" dense outlined
                      :rules="[val => !!val || 'Campo requerido']">
              <template v-slot:option="scope">
                <q-item v-bind="scope.itemProps">
                  <q-item-section>
                    <div :class="'text-center bg-'+scope.opt.color">
                      {{ scope.opt.zona }}
                    </div>
                  </q-item-section>
                </q-item>
              </template>
              <template v-slot:selected-item="scope">
                <!--              <q-item v-bind="scope.itemProps">-->
                <!--                <q-item-section>-->
                <div :class="'text-center bg-'+scope.opt.color">
                  {{ scope.opt.zona }}
                </div>
                <!--                </q-item-section>-->
                <!--              </q-item>-->
              </template>
            </q-select>
            <q-card-actions align="right">
              <q-btn flat label="Cancelar" color="primary" @click="dialgoCamion = false" :loading="loading"/>
              <q-btn label="Asignar" color="primary" type="submit" :loading="loading"/>
            </q-card-actions>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>
    <q-dialog v-model="dialogZona">
      <q-card style="width: 340px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Asignar por zona</div>
          <q-space/>
          <q-btn flat round dense icon="close" v-close-popup/>
        </q-card-section>
        <q-card-section>
          <q-form @submit.prevent="asignarZona" class="q-gutter-sm">
            <q-select v-model="zonaPoligono" :options="poligonos" option-label="name" label="Polígono" dense outlined
                      :rules="[val => !!val || 'Campo requerido']" @update:model-value="elegirPoligono">
              <template v-slot:option="scope">
                <q-item v-bind="scope.itemProps">
                  <q-item-section avatar>
                    <div class="muestra-zona" :style="{ background: scope.opt.color }"/>
                  </q-item-section>
                  <q-item-section>{{ scope.opt.name }}</q-item-section>
                  <q-item-section side>{{ clientesEnPoligono(scope.opt).length }}</q-item-section>
                </q-item>
              </template>
            </q-select>
            <q-select v-model="auto" :options="vehiculos" option-label="placa" label="Camion Asignar" dense outlined
                      :rules="[val => !!val || 'Campo requerido']"/>
            <q-select v-model="color" :options="colores" option-label="zona" label="Color Asignar" dense outlined
                      :rules="[val => !!val || 'Campo requerido']">
              <template v-slot:option="scope">
                <q-item v-bind="scope.itemProps">
                  <q-item-section>
                    <div :class="'text-center bg-'+scope.opt.color">{{ scope.opt.zona }}</div>
                  </q-item-section>
                </q-item>
              </template>
              <template v-slot:selected-item="scope">
                <div :class="'text-center bg-'+scope.opt.color">{{ scope.opt.zona }}</div>
              </template>
            </q-select>
            <q-toggle v-model="zonaSoloSinCamion" dense label="Solo los que no tienen camión"/>
            <div v-if="zonaPoligono" class="text-caption text-grey-8">
              Se asignarán <b>{{ clientesZona.length }}</b> clientes de {{ zonaPoligono.name }}
              <span v-if="usuario !== 'TODOS'"> (vendedor {{ usuario }})</span>.
            </div>
            <q-card-actions align="right" class="q-px-none">
              <q-btn flat label="Cancelar" color="primary" v-close-popup/>
              <q-btn label="Asignar" color="deep-purple" type="submit" :loading="loading"
                     :disable="!clientesZona.length"/>
            </q-card-actions>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>
    <q-dialog v-model="dialogVehiculo" persistent>
      <q-card>
        <q-card-section class="text-h6">
          Seleccionar Vehículo
        </q-card-section>

        <q-card-section>
          <q-select v-model="vehiculoSeleccionado" :options="vehiculos" option-label="placa" label="Vehículo" outlined
                    dense/>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="negative" v-close-popup/>
          <q-btn flat label="Aceptar" color="primary" @click="confirmarReporteZona"/>
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script>
import moment from "moment";
import {markRaw} from "vue";
import "leaflet/dist/leaflet.css";
import {LIcon, LMap, LMarker, LTileLayer, LTooltip, LGeoJson} from "@vue-leaflet/vue-leaflet";
// La misma copia de Leaflet que usa vue-leaflet, para que el rectangulo sea
// una capa que el mapa reconoce.
import {latLngBounds, rectangle} from "leaflet/dist/leaflet-src.esm";


export default {
  name: "mapaCliente",
  components: {
    LMap,
    LIcon,
    LTileLayer,
    LMarker,
    LTooltip,
    LGeoJson
  },
  data() {
    return {
      dialogVehiculo: false,
      vehiculoSeleccionado: null,
      color: '',
      colores: [
        {
          "id": 1,
          "zona": "NORTE",
          "color": "deep-orange-4",
          "colorStyle": "background-color: #FF7043"
        },
        {
          "id": 2,
          "zona": "BOLIVAR",
          "color": "pink-4",
          "colorStyle": "background-color: #F06292"
        },
        {
          "id": 3,
          "zona": "SE RECOGE",
          "color": "blue-grey-4",
          "colorStyle": "background-color: #37474F"
        },
        {
          "id": 4,
          "zona": "CENTRO",
          "color": "yellow",
          "colorStyle": "background-color: #F5EE17"
        },
        {
          "id": 5,
          "zona": "APOYO",
          "color": "green-4",
          "colorStyle": "background-color: #1B5E20"
        },
        {
          "id": 6,
          "zona": "APOYO2",
          "color": "green-9",
          "colorStyle": "background-color: #2E7D32"
        },
        {
          "id": 7,
          "zona": "HUANUNI",
          "color": "deep-purple-4",
          "colorStyle": "background-color: #9575CD"
        },
        {
          "id": 8,
          "zona": "CHALLAPATA",
          "color": "red-10",
          "colorStyle": "background-color: #B71C1C"
        },
        {
          "id": 9,
          "zona": "LLALLAGUA",
          "color": "red-4",
          "colorStyle": "background-color: #E57373"
        },
        {
          "id": 10,
          "zona": "CARACOLLO",
          "color": "light-blue-8",
          "colorStyle": "background-color: #0288D1"
        },
        {
          "id": 11,
          "zona": "SUD",
          "color": "blue-4",
          "colorStyle": "background-color: #0D47A1"
        },
        {
          "id": 12,
          "zona": "MOTO1",
          "color": "amber-8",
          "colorStyle": "background-color: #FFA000"
        },
        {
          "id": 13,
          "zona": "SIN ZONA",
          "color": "grey-6",
          "colorStyle": "background-color: #757575"
        }
      ],
      tipoProducto: 'NORMAL',
      styleGeoJSON: (feature) => ({
        color: feature.properties.color || 'red', // Usa el color de las propiedades o transparente
        weight: 2,
        opacity: 0.2,
        fillOpacity: 0.3, // Ajusta la opacidad del relleno
      }),
      center: [-17.969721, -67.114493],
      filtro: '',
      listado: [],
      vehiculos: [],
      auto: {},
      zoom: 13,
      fecha: moment().format("YYYY-MM-DD"),
      // fecha: '2025-06-28',
      minimo: moment().subtract(1, 'days').format("YYYY-MM-DD"),
      loading: false,
      clientes: [],
      seleccionados: [], // Lista de clientes seleccionados
      // Marcar en cuadro: mientras esta activo, arrastrar en el mapa dibuja
      // un rectangulo en vez de mover el mapa.
      modoCuadro: false,
      column: [
        {label: 'OP', name: 'op', field: 'op', sortable: true},
        {label: 'N', name: 'id', field: 'num', sortable: true, align: 'center'},
        {label: 'CINIT', name: 'id', field: 'Id', sortable: true, align: 'center'},
        {label: 'CLIENTE', name: 'nombre', field: 'Nombres', sortable: true, align: 'left'},
        {label: 'DIRECCION', name: 'direccion', field: 'Direccion', sortable: true, align: 'left'},
        {label: 'IMPORTE', name: 'importe', field: 'importe', sortable: true, align: 'right'},
        {label: 'HORARIO', name: 'horario', field: 'horario', sortable: true, align: 'left'},
        {label: 'OBSERVACION', name: 'obs', field: 'obs', sortable: true, align: 'left'},
        {label: 'VENDEDOR', name: 'vendedor', field: 'vendedor', sortable: true},
        {label: 'ZONA', name: 'zona', field: 'territorio', sortable: true},
        {label: 'PLACA', name: 'placa', field: 'placa', sortable: true},
        // Oculto en Facturacion > Pedidos; el cliente se sigue mostrando.
        {label: 'OCULTO', name: 'oculto', field: 'oculto', sortable: true, align: 'center'},
      ],
      dialgoCamion: false,
      dialogZona: false,
      zonaPoligono: null,
      zonaSoloSinCamion: false,
      ocultandoFila: null,
      geojsonData: null,
      geojsonData5: {
        "type": "FeatureCollection",
        "features": [
          {
            "type": "Feature",
            "properties": {
              "name": "NORTE",
              "color": "#ff0000"
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.099879, -17.95474], [-67.100311, -17.944827], [-67.085978, -17.93315],
                [-67.071816, -17.93217], [-67.075506, -17.919267], [-67.113353, -17.911143],
                [-67.118482, -17.893828], [-67.134844, -17.895579], [-67.130279, -17.92691],
                [-67.121165, -17.94142], [-67.120854, -17.948468], [-67.122543, -17.949004],
                [-67.12654, -17.94755], [-67.127607, -17.956572], [-67.125864, -17.957169],
                [-67.122549, -17.957674], [-67.117989, -17.956378], [-67.115403, -17.956363],
                [-67.114395, -17.956552], [-67.109594, -17.957144], [-67.107067, -17.957802],
                [-67.10601, -17.95376], [-67.104272, -17.954179], [-67.103274, -17.954444],
                [-67.101654, -17.954852], [-67.100496, -17.955036], [-67.099879, -17.95474]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "SUD",
              "color": "green"
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.092556, -17.963821], [-67.093142, -17.971621], [-67.098464, -17.970519],
                [-67.100556, -17.977601], [-67.108699, -17.975938], [-67.108957, -17.976918],
                [-67.111124, -17.976509], [-67.110909, -17.975468], [-67.115952, -17.974713],
                [-67.116317, -17.975489], [-67.116617, -17.976754], [-67.123312, -17.978958],
                [-67.127775, -17.976999], [-67.133354, -17.972346], [-67.138847, -17.965569],
                [-67.144598, -17.96663], [-67.142624, -17.973529], [-67.14477, -17.976958],
                [-67.145242, -17.981693], [-67.141036, -17.983979], [-67.137045, -17.985898],
                [-67.138847, -17.99349], [-67.136358, -18.006061], [-67.10606, -18.001],
                [-67.106575, -17.98998], [-67.096447, -17.983285], [-67.091297, -17.993082],
                [-67.070526, -18.000428], [-67.049898, -17.981904], [-67.047409, -17.97223],
                [-67.07303, -17.964433], [-67.074703, -17.973006], [-67.075905, -17.974639],
                [-67.081012, -17.966515], [-67.092556, -17.963821]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "BOLIVAR",
              "color": "blue"
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.098232, -17.969964], [-67.09815, -17.969718], [-67.097392, -17.967165],
                [-67.105855, -17.965936], [-67.106005, -17.965896], [-67.106906, -17.96859],
                [-67.108699, -17.975938], [-67.100598, -17.977326], [-67.098464, -17.970519],
                [-67.093142, -17.971621], [-67.095195, -17.970559], [-67.098171, -17.970048],
                [-67.098232, -17.969964]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "CENTRO",
              "color": "orange"
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.107257, -17.964448], [-67.112021, -17.964469], [-67.112665, -17.965122],
                [-67.112922, -17.965897], [-67.118587, -17.963938], [-67.120196, -17.964836],
                [-67.120432, -17.967877], [-67.122557, -17.967938], [-67.122771, -17.971939],
                [-67.119316, -17.972449], [-67.11687, -17.974286], [-67.111763, -17.975041],
                [-67.110948, -17.975164], [-67.109875, -17.971408], [-67.10891, -17.971551],
                [-67.107107, -17.964489], [-67.107257, -17.964448]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "APOYO",
              "color": "purple"
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.107067, -17.957679], [-67.10971, -17.957368], [-67.112739, -17.956852],
                [-67.113297, -17.964405], [-67.107031, -17.963751], [-67.106859, -17.965548],
                [-67.097392, -17.967042], [-67.098232, -17.969964], [-67.093142, -17.971621],
                [-67.092556, -17.963821], [-67.081012, -17.966392], [-67.089865, -17.947666],
                [-67.083771, -17.944808], [-67.089092, -17.936153], [-67.100311, -17.944704],
                [-67.099948, -17.954411], [-67.09995, -17.955219], [-67.105829, -17.953913],
                [-67.107067, -17.957679]
              ]]
            }
          }
        ]
      },
      geojsonData4: {
        "type": "FeatureCollection",
        "features": [
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA SUD",
              "color": "#00FF00" // Verde
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.092526, -17.9638446], [-67.0934008, -17.9716146], [-67.097349, -17.9707982], [-67.0981215, -17.9732474],
                [-67.0988939, -17.975758], [-67.100911, -17.9752884], [-67.1011041, -17.9758191], [-67.1044301, -17.9750844],
                [-67.1080349, -17.974023], [-67.1088074, -17.9759824], [-67.1107386, -17.9756967], [-67.116146, -17.9750027],
                [-67.1212528, -17.974615], [-67.122433, -17.9782582], [-67.1253298, -17.9785133], [-67.1385478, -17.9713697],
                [-67.1423243, -17.9744721], [-67.1371745, -18.0067992], [-67.118635, -18.0010853], [-67.1040438, -18.0005955],
                [-67.0892809, -17.9956976], [-67.0839594, -17.9986363], [-67.0683383, -17.9986363], [-67.0635318, -17.9942282],
                [-67.0587597, -17.9863438], [-67.0507265, -17.980418], [-67.0472504, -17.9680901], [-67.0516706, -17.9664572],
                [-67.0731712, -17.9671104], [-67.0733, -17.9725805], [-67.0749307, -17.9725805], [-67.0755316, -17.9746216],
                [-67.0781923, -17.9741317], [-67.0776773, -17.97156], [-67.0809818, -17.9665797], [-67.092526, -17.9638446]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA CENTRO",
              "color": "#FFA500" // Naranja
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.0999669, -17.9547953], [-67.1008037, -17.9550607], [-67.1046017, -17.9540605], [-67.1053742, -17.9538156],
                [-67.1058625, -17.9536869], [-67.1061629, -17.9549933], [-67.1102666, -17.9544279], [-67.1147726, -17.9542238],
                [-67.1192787, -17.9545095], [-67.120459, -17.9599086], [-67.1207593, -17.9608986], [-67.1202229, -17.9616946],
                [-67.1199654, -17.9627969], [-67.1198367, -17.9632051], [-67.1191071, -17.9632052], [-67.12018, -17.9655321],
                [-67.1214245, -17.9673283], [-67.123227, -17.9679406], [-67.1209525, -17.9742271], [-67.1137427, -17.9750844],
                [-67.1107386, -17.9756967], [-67.1097086, -17.9714105], [-67.1086358, -17.9718595], [-67.1055459, -17.9608374],
                [-67.1001814, -17.9618172], [-67.0995806, -17.9584288], [-67.0999669, -17.9547953]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA BOLIVAR",
              "color": "#0000FF" // Azul
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.0999669, -17.9547953], [-67.0998618, -17.9552061], [-67.0995346, -17.9584747],
                [-67.0996204, -17.9594902], [-67.1001569, -17.9619396], [-67.1003607, -17.9618886],
                [-67.1055106, -17.9609088], [-67.1072379, -17.9671038], [-67.107549, -17.9682876],
                [-67.1088794, -17.9726351], [-67.1085146, -17.9729413], [-67.1089009, -17.9738291],
                [-67.104148, -17.9749517], [-67.1031717, -17.9751967], [-67.1022651, -17.9754926],
                [-67.1011041, -17.9758191], [-67.100911, -17.9752884], [-67.0988939, -17.975758],
                [-67.0981215, -17.9732474], [-67.0974425, -17.971135], [-67.0973245, -17.9706145],
                [-67.0934621, -17.9713697], [-67.0926252, -17.9643686], [-67.0928398, -17.9617151],
                [-67.0933333, -17.9594902], [-67.09402, -17.9574694], [-67.0949641, -17.9555914],
                [-67.096316, -17.9531827], [-67.0999669, -17.9547953]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA NORTE",
              "color": "#800080" // Morado
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.1046017, -17.9540605], [-67.1008037, -17.9550607], [-67.096316, -17.9531827],
                [-67.0791921, -17.945785], [-67.0861015, -17.9354962], [-67.0785055, -17.9299432],
                [-67.0850286, -17.9190818], [-67.0964012, -17.9260642], [-67.1100053, -17.9184285],
                [-67.1126669, -17.8967851], [-67.1372145, -17.8989087], [-67.1233099, -17.9284732],
                [-67.1200483, -17.9372925], [-67.1200483, -17.951174], [-67.1195525, -17.9543809],
                [-67.1128147, -17.9540135], [-67.1089524, -17.9544626], [-67.1061629, -17.9549933],
                [-67.1058625, -17.9536869], [-67.1046017, -17.9540605]
              ]]
            }
          }
        ]
      },
      url: process.env.API,
      geojsonData3: {
        "type": "FeatureCollection",
        "features": [
          {
            "type": "Feature",
            "properties": {
              "name": "CENTRO/BOLIVAR",
              "color": "#1f77b4"  // Azul
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.1001614, -17.9618895], [-67.0996035, -17.9593584], [-67.0996571, -17.9565364], [-67.0998663, -17.9556791], [-67.1000326, -17.954837],
                [-67.1006979, -17.9551126], [-67.1041525, -17.954092], [-67.1042813, -17.9565824], [-67.1055258, -17.9604097], [-67.1061481, -17.96241],
                [-67.1102143, -17.9622059], [-67.1125854, -17.9622876], [-67.1135832, -17.9622876], [-67.1133793, -17.9625427], [-67.1144522, -17.9644206],
                [-67.1174992, -17.9634], [-67.1208037, -17.9637674], [-67.1189154, -17.9650737], [-67.1193875, -17.9662984], [-67.1220482, -17.9676048],
                [-67.1232069, -17.972136], [-67.1188725, -17.9749935], [-67.1165551, -17.974422], [-67.1108044, -17.9754833], [-67.109989, -17.9715237],
                [-67.1087016, -17.9718502], [-67.1089161, -17.972585], [-67.1083582, -17.9729932], [-67.1088303, -17.9737688], [-67.1083153, -17.9740138],
                [-67.1042813, -17.9749935], [-67.1037234, -17.9733606], [-67.1016205, -17.9739729], [-67.0998824, -17.9683803], [-67.0981015, -17.9624611],
                [-67.1001614, -17.9618895]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA SUD",
              "color": "#2ca02c"  // Verde
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.0998663, -17.9549646], [-67.0991195, -17.9594247], [-67.1000541, -17.9619712], [-67.0979942, -17.9625428], [-67.1015132, -17.9740546],
                [-67.1036161, -17.9734423], [-67.1042478, -17.9751413], [-67.1062434, -17.9746311], [-67.1082604, -17.9741208], [-67.1089471, -17.9767945],
                [-67.1101058, -17.976815], [-67.1113569, -17.9766065], [-67.1123868, -17.9795456], [-67.1161634, -17.980362], [-67.1225149, -17.9797089],
                [-67.1355611, -17.9756269], [-67.1403676, -17.9697486], [-67.139166, -17.9852603], [-67.1373636, -18.0023214], [-67.1346599, -18.0020358],
                [-67.1331364, -17.9982197], [-67.1232015, -18.0019133], [-67.1027738, -18.0006073], [-67.0897275, -17.9945666], [-67.0698148, -17.9939135],
                [-67.0689565, -17.9862399], [-67.0500738, -17.9823213], [-67.0505887, -17.9735858], [-67.0735145, -17.9705686], [-67.0733857, -17.9728546],
                [-67.074759, -17.9726097], [-67.0754457, -17.9746915], [-67.0779777, -17.9742833], [-67.0776344, -17.9712217], [-67.0804239, -17.9679968],
                [-67.0835996, -17.9613018], [-67.0925689, -17.9613426], [-67.0939422, -17.9570969], [-67.096088, -17.9532236], [-67.0975502, -17.953854],
                [-67.099152, -17.9545406], [-67.0998663, -17.9549646]
              ]]
            }
          },
          {
            "type": "Feature",
            "properties": {
              "name": "ZONA NORTE",
              "color": "#d62728"  // Rojo
            },
            "geometry": {
              "type": "Polygon",
              "coordinates": [[
                [-67.0960451, -17.9532848], [-67.08897, -17.9481364], [-67.0878542, -17.9405424], [-67.0841635, -17.9372761],
                [-67.0864809, -17.9337647], [-67.0779837, -17.9266601], [-67.0841635, -17.9220869], [-67.08897, -17.9248635],
                [-67.0926607, -17.9211885], [-67.0946348, -17.9245368], [-67.1063936, -17.9203719], [-67.1125734, -17.9162885],
                [-67.1151483, -17.8983205], [-67.1188391, -17.8889274], [-67.1273363, -17.8939099], [-67.1308554, -17.8850884],
                [-67.1357477, -17.8876205], [-67.1327436, -17.8987289], [-67.1348036, -17.9071414], [-67.1342028, -17.9133484],
                [-67.138666, -17.9203719], [-67.1357477, -17.9262518], [-67.1292246, -17.9296], [-67.1256197, -17.9318865],
                [-67.1213935, -17.9352188], [-67.1202777, -17.9396284], [-67.1239684, -17.9428947], [-67.1225951, -17.9487738],
                [-67.1268867, -17.9458343], [-67.1289466, -17.9486922], [-67.1268867, -17.9520399], [-67.1281741, -17.9552243],
                [-67.1234534, -17.9579188], [-67.1177886, -17.956694], [-67.1163295, -17.9584087], [-67.1135832, -17.9622876],
                [-67.1098013, -17.9621855], [-67.1061481, -17.96241], [-67.1041525, -17.954092], [-67.1000326, -17.954837], [-67.0960451, -17.9532848]
              ]]
            }
          }
        ]
      }
      ,

      enableTooltip: true,
      options: {
        onEachFeature: this.onEachFeatureFunction
      },
      vendedores: [],
      filtercliente: [],
      estiloZona: (feature) => ({
          color: feature.properties.color, // Color según la propiedad del GeoJSON
          weight: 0.5,
          opacity: 0.1,
          fillOpacity: 0.2,
        }),
      detalle: [],
      dialogDetalle: false,
      usuario: []
    }
  },
  computed: {
    // Solo clientes con coordenadas: un marcador con lat/lng vacio rompe el mapa
    clientesEnMapa() {
      return this.clientes.filter(c => !isNaN(parseFloat(c.Latitud)) && !isNaN(parseFloat(c.longitud)));
    },
    // Poligonos de la capa de zonas que se ve ahora (5, 4 o 3).
    poligonos() {
      return ((this.geojsonData && this.geojsonData.features) || []).map(f => ({
        name: f.properties.name,
        color: f.properties.color,
        geometry: f.geometry
      }));
    },
    clientesZona() {
      if (!this.zonaPoligono) return [];
      return this.clientesEnPoligono(this.zonaPoligono)
        .filter(c => !this.zonaSoloSinCamion || !c.placa);
    }
  },
  mounted() {
    // ordernar zonas por zona
    this.colores.sort((a, b) => a.zona.localeCompare(b.zona));
    this.geojsonData = this.geojsonData5;
    this.buscar();
    this.getVehiculo();
  },

  beforeUnmount() {
    if (this.observadorMapa) this.observadorMapa.disconnect();
    this.quitarEventosCuadro();
  },
  methods: {
    mapaListo(mapa) {
      this.mapa = markRaw(mapa);
      // Si el contenedor cambia de tamano (rotar el celular, abrir el menu
      // lateral) Leaflet debe recalcular, si no las teselas quedan corridas.
      this.$nextTick(() => this.mapa && this.mapa.invalidateSize());
      if (window.ResizeObserver) {
        this.observadorMapa = new ResizeObserver(() => this.mapa && this.mapa.invalidateSize());
        this.observadorMapa.observe(this.mapa.getContainer());
      }
    },
    alternarModoCuadro() {
      if (!this.mapa) return;
      this.modoCuadro = !this.modoCuadro;
      if (this.modoCuadro) {
        // Arrastrar ya no mueve el mapa: dibuja. Se escucha con pointer
        // events para que ande igual con mouse y con el dedo.
        this.mapa.dragging.disable();
        this.mapa.boxZoom.disable();
        if (this.mapa.touchZoom) this.mapa.touchZoom.disable();
        const contenedor = this.mapa.getContainer();
        this.eventosCuadro = {
          down: e => this.empezarCuadro(e),
          move: e => this.moverCuadro(e),
          up: e => this.terminarCuadro(e)
        };
        contenedor.addEventListener('pointerdown', this.eventosCuadro.down);
        window.addEventListener('pointermove', this.eventosCuadro.move);
        window.addEventListener('pointerup', this.eventosCuadro.up);
        this.$q.notify({
          type: 'info', position: 'top', timeout: 2500,
          message: 'Arrastrá sobre el mapa para marcar todos los clientes del cuadro'
        });
      } else {
        this.salirModoCuadro();
      }
    },
    salirModoCuadro() {
      this.modoCuadro = false;
      this.quitarEventosCuadro();
      if (this.mapa) {
        this.mapa.dragging.enable();
        this.mapa.boxZoom.enable();
        if (this.mapa.touchZoom) this.mapa.touchZoom.enable();
      }
    },
    quitarEventosCuadro() {
      if (this.cuadro && this.mapa) this.mapa.removeLayer(this.cuadro);
      this.cuadro = null;
      this.inicioCuadro = null;
      if (!this.eventosCuadro) return;
      if (this.mapa) this.mapa.getContainer().removeEventListener('pointerdown', this.eventosCuadro.down);
      window.removeEventListener('pointermove', this.eventosCuadro.move);
      window.removeEventListener('pointerup', this.eventosCuadro.up);
      this.eventosCuadro = null;
    },
    empezarCuadro(e) {
      // Los botones de zoom de Leaflet siguen andando.
      if (e.target.closest && e.target.closest('.leaflet-control')) return;
      e.preventDefault();
      this.inicioCuadro = this.mapa.mouseEventToLatLng(e);
      const limites = latLngBounds(this.inicioCuadro, this.inicioCuadro);
      this.cuadro = rectangle(limites, {color: '#FF5722', weight: 2, dashArray: '6 4', fillOpacity: 0.12});
      this.cuadro.addTo(this.mapa);
    },
    moverCuadro(e) {
      if (!this.inicioCuadro || !this.cuadro) return;
      this.cuadro.setBounds(latLngBounds(this.inicioCuadro, this.mapa.mouseEventToLatLng(e)));
    },
    terminarCuadro(e) {
      if (!this.inicioCuadro || !this.cuadro) return;
      const limites = latLngBounds(this.inicioCuadro, this.mapa.mouseEventToLatLng(e));
      const marcados = this.marcarEnLimites(limites);
      this.$q.notify({
        type: marcados ? 'positive' : 'warning', position: 'top',
        message: marcados
          ? 'Se marcaron ' + marcados + ' clientes (' + this.seleccionados.length + ' en total)'
          : 'No había clientes sin marcar dentro del cuadro'
      });
      // Un cuadro por vez: el mapa vuelve a moverse normal.
      this.salirModoCuadro();
    },
    // Marca los clientes visibles (respeta el filtro de vendedor) que caen
    // dentro del cuadro; los ya marcados se quedan como estan.
    marcarEnLimites(limites) {
      let marcados = 0;
      this.clientes.forEach(cliente => {
        const lat = parseFloat(cliente.Latitud);
        const lng = parseFloat(cliente.longitud);
        if (isNaN(lat) || isNaN(lng) || cliente.selected) return;
        if (!limites.contains([lat, lng])) return;
        cliente.selected = true;
        this.seleccionados.push(cliente);
        marcados++;
      });
      return marcados;
    },
    desmarcarTodo() {
      this.clientes.forEach(cliente => { cliente.selected = false; });
      if (this.filtercliente) this.filtercliente.forEach(cliente => { cliente.selected = false; });
      this.seleccionados = [];
    },
    // Comentario del pedido + observaciones de sus productos, sin repetir.
    observacionDe(p) {
      const partes = [p.comentario, p.observacion]
        .flatMap(t => String(t || '').split(' | '))
        .map(t => t.trim())
        .filter(t => t && t !== '-');
      return [...new Set(partes)].join(' · ');
    },
    tooltipOptions(p) {
      return {
        permanent: false,
        direction: 'top',
        offset: [0, -10],
        // clase para estilizar el contenedor del tooltip
        className: 'pedido-tooltip'
      }
    },
    confirmarReporteZona() {
      if (!this.vehiculoSeleccionado || !this.vehiculoSeleccionado.placa) {
        this.$q.notify({
          type: 'warning',
          message: 'Debe seleccionar un vehículo'
        });
        return;
      }

      const urlapi = `${this.url}reportePedidoZona/${this.fecha}/${this.vehiculoSeleccionado.placa}`;
      window.open(urlapi, '_blank');
      this.dialogVehiculo = false;
    },
    filtrarClientes() {
      if (this.usuario == 'TODOS') {
        this.clientes = this.filtercliente;
      } else {
        this.clientes = this.filtercliente.filter(c => c.vendedor === this.usuario);
      }
    },
    loadGeoJson(index) {
      switch (index) {
        case 5:
          this.geojsonData = this.geojsonData5;
          break;
        case 4:
          this.geojsonData = this.geojsonData4;
          break;
        case 3:
          this.geojsonData = this.geojsonData3;
          break;
      }
    },
    // Oculta o restablece las comandas de la fila (con el tipo de producto elegido).
    cambiarOculto(fila, oculto) {
      const enviar = () => {
        this.ocultandoFila = fila.num
        this.$api.post('mapClientes/ocultar', { nros: fila.nros, tipo: this.tipoProducto, oculto }).then(() => {
          fila.oculto = oculto ? 'SI' : 'NO'
          this.$q.notify({ type: 'positive', message: oculto ? 'Pedido oculto' : 'Pedido restablecido' })
        }).catch(err => {
          this.$q.notify({ type: 'negative', message: err.response?.data?.message || 'No se pudo cambiar' })
        }).finally(() => { this.ocultandoFila = null })
      }
      if (!oculto) return enviar()
      this.$q.dialog({
        title: 'Ocultar pedido',
        message: 'El pedido de ' + fila.Nombres + ' no saldrá en Facturación > Pedidos hasta que lo restablezcan.',
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Ocultar', color: 'grey-8', unelevated: true }
      }).onOk(enviar)
    },
    verDetalle(dato) {
      dato.fecha = this.fecha
      dato.tipo = this.tipoProducto
      console.log(dato)
      this.$api.post("detallePedMap", dato).then((res) => {
        console.log(res.data)
        this.detalle = dato
        this.detalle.contenido = res.data
        this.dialogDetalle = true
      })
    },
    calculo(veh) {
      let total = 0
      this.clientes.forEach(r => {
        if (r.placa == veh)
          total++;
      });
      return total
    },
    onEachFeatureFunction() {
      if (!this.enableTooltip) {
        return () => {
        };
      }
      return (feature, layer) => {
        layer.bindTooltip(
          "<div>" +
          feature.properties.name +
          "</div>",
          {permanent: false, sticky: true}
        );
      };

    },
    generarPdf() {
      const urlapi = `${this.url}reportePedido/${this.fecha}`
      window.open(urlapi, '_blank')
    },
    generarPdfZona() {
      const urlapi = `${this.url}reportePedidoZona/${this.fecha}`
      window.open(urlapi, '_blank')
    },
    generarPdfProductos() {
      const urlapi = `${this.url}reportePedidoProductos/${this.fecha}`
      window.open(urlapi, '_blank')
    },
    getVehiculo() {
      this.$api.post("listVehiculo").then((res) => {
        res.data.forEach(r => {
          r.cantidad = 0
        });
        this.vehiculos = res.data;
        this.auto = this.vehiculos[0]
      });
    },
    buscar() {
      this.loading = true;
      this.clientes = [];
      this.vendedores = [];
      const setVendedores = new Set();
      this.usuario = []
      this.$api.post("mapClientes", {
        fecha: this.fecha,
        tipo: this.tipoProducto,
      }).then((res) => {
        console.log(res.data)
        let numero = 1
        res.data.forEach(r => {
          r.num = numero
          r.selected = false
          r.showTooltip = false
          r.obs = this.observacionDe(r)
          numero++
          setVendedores.add(r.vendedor);
        });
        this.vendedores = Array.from(setVendedores);
        this.vendedores.push('TODOS')
        this.usuario = 'TODOS'
        this.clientes = res.data;
        this.filtercliente = this.clientes
        console.log(this.usuario)
      }).finally(() => {
        this.loading = false;
      });
    },
    toggleSeleccion(cliente) {
      // this.center = [cliente.Latitud, cliente.longitud];
      // this.zoom = 17;
      cliente.selected = !cliente.selected;
      if (cliente.selected) {
        this.seleccionados.push(cliente);
      } else {
        this.seleccionados = this.seleccionados.filter((item) => item.Id !== cliente.Id);
      }

      // Ocultar todos los tooltips
      // this.clientes.forEach(c => {
      //   c.showTooltip = false;
      //   if (c.marker && c.marker.leafletObject && c.marker.leafletObject.getTooltip()) {
      //     c.marker.leafletObject.closeTooltip();
      //   }
      // });

      this.$nextTick(() => {
        cliente.showTooltip = true;

        if (cliente.marker && cliente.marker.leafletObject) {
          cliente.marker.leafletObject.openTooltip();
        }
      });
    },
    toggleSeleccionZoom(cliente) {
      const lat = parseFloat(cliente.Latitud);
      const lng = parseFloat(cliente.longitud);
      if (!isNaN(lat) && !isNaN(lng)) {
        this.center = [lat, lng];
        this.zoom = 17;
      }
      cliente.selected = !cliente.selected;
      if (cliente.selected) {
        this.seleccionados.push(cliente);
      } else {
        this.seleccionados = this.seleccionados.filter((item) => item.Id !== cliente.Id);
      }

      // Ocultar todos los tooltips
      // this.clientes.forEach(c => {
      //   c.showTooltip = false;
      //   if (c.marker && c.marker.leafletObject && c.marker.leafletObject.getTooltip()) {
      //     c.marker.leafletObject.closeTooltip();
      //   }
      // });

      this.$nextTick(() => {
        cliente.showTooltip = true;

        if (cliente.marker && cliente.marker.leafletObject) {
          cliente.marker.leafletObject.openTooltip();
        }
      });
    },
    asignarCamion() {
      // this.dialgoCamion = false
      this.loading = true;
      // console.log('fecha ' + this.fecha)
      // console.log('vehiculo ' + this.auto.placa)
      // console.log(this.seleccionados)
      this.$api.post("updaVehiPed", {
        fecha: this.fecha,
        placa: this.auto.placa,
        listado: this.seleccionados,
        color: this.color
      }).then((res) => {
        this.seleccionados = []
        this.buscar()
        this.dialgoCamion = false
      }).finally(() => {
        this.loading = false;
      });
    },
    abrirAsignarZona() {
      this.zonaPoligono = null;
      this.dialogZona = true;
    },
    // Si el poligono se llama como un color (NORTE, SUD, ZONA CENTRO...) se
    // propone ese color; el usuario lo puede cambiar.
    elegirPoligono(poligono) {
      if (!poligono) return;
      const nombre = String(poligono.name || '').toUpperCase();
      const sugerido = this.colores.find(c => nombre.split(/[\s/]+/).includes(c.zona));
      if (sugerido) this.color = sugerido;
      // Centra el mapa en el poligono elegido.
      if (this.mapa) {
        const puntos = this.anillosDe(poligono.geometry).flat().map(([lng, lat]) => [lat, lng]);
        if (puntos.length) this.mapa.fitBounds(latLngBounds(puntos), {padding: [20, 20]});
      }
    },
    // Anillos exteriores del poligono en [lng, lat] (Polygon o MultiPolygon).
    anillosDe(geometry) {
      if (!geometry) return [];
      if (geometry.type === 'Polygon') return [geometry.coordinates[0]];
      if (geometry.type === 'MultiPolygon') return geometry.coordinates.map(p => p[0]);
      return [];
    },
    // Ray casting: cuenta cuantas veces una semirrecta cruza el borde.
    puntoEnAnillo(lng, lat, anillo) {
      let dentro = false;
      for (let i = 0, j = anillo.length - 1; i < anillo.length; j = i++) {
        const [xi, yi] = anillo[i];
        const [xj, yj] = anillo[j];
        if ((yi > lat) !== (yj > lat) && lng < (xj - xi) * (lat - yi) / (yj - yi) + xi) dentro = !dentro;
      }
      return dentro;
    },
    // Clientes visibles (respeta el filtro de vendedor) dentro del poligono.
    clientesEnPoligono(poligono) {
      const anillos = this.anillosDe(poligono.geometry);
      return this.clientesEnMapa.filter(c => {
        const lat = parseFloat(c.Latitud);
        const lng = parseFloat(c.longitud);
        return anillos.some(a => this.puntoEnAnillo(lng, lat, a));
      });
    },
    asignarZona() {
      const listado = this.clientesZona;
      if (!listado.length || !this.auto || !this.color) return;
      this.$q.dialog({
        title: 'Asignar por zona',
        message: 'Se asignará el camión ' + (this.auto.placa || 'SIN ASIGNAR') + ' y el color ' + this.color.zona +
          ' a ' + listado.length + ' clientes de ' + this.zonaPoligono.name + '.',
        cancel: {label: 'Cancelar', flat: true},
        ok: {label: 'Asignar', color: 'deep-purple', unelevated: true}
      }).onOk(() => {
        this.loading = true;
        this.$api.post("updaVehiPed", {
          fecha: this.fecha,
          placa: this.auto.placa,
          listado: listado.map(c => ({idCli: c.idCli})),
          color: this.color
        }).then(() => {
          this.$q.notify({type: 'positive', message: 'Se asignaron ' + listado.length + ' clientes'});
          this.dialogZona = false;
          this.desmarcarTodo();
          this.buscar();
        }).catch(err => {
          this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo asignar'});
        }).finally(() => {
          this.loading = false;
        });
      });
    },
    cambiar() {
      this.dialgoCamion = true
      // this.loading = true;
      // console.log('fecha ' + this.fecha)
      // console.log('vehiculo ' + this.auto.placa)
      // console.log(this.seleccionados)
      // this.$api.post("updaVehiPed", {
      //   fecha: this.fecha,
      //   placa: this.auto.placa,
      //   listado: this.seleccionados
      // }).then((res) => {
      //   this.seleccionados = []
      //   this.buscar()
      // })
    }
  }
};
</script>
<style scoped>
/* Alto del mapa segun la pantalla: ocupa casi todo el alto visible. */
.mapa-contenedor {
  width: 100%;
  height: calc(100vh - 170px);
  min-height: 320px;
  max-height: 800px;
}
@media (max-width: 599px) {
  .mapa-contenedor {
    height: 60vh;
  }
}
/* Fila de filtros baja: inputs y botones de 32px. */
.barra-compacta {
  overflow-x: auto;
}
.barra-compacta > * {
  flex: 0 0 auto;
}
.campo-fecha {
  width: 140px;
}
.barra-compacta :deep(.q-field--dense .q-field__control),
.barra-compacta :deep(.q-field--dense .q-field__marginal) {
  height: 32px;
  min-height: 32px;
}
.barra-compacta :deep(.q-field__native) {
  font-size: 12px;
  padding: 0;
}
.chips-camion .q-chip {
  font-size: 11px;
  margin: 2px;
  height: 22px;
}
/* Con "Marcar en cuadro" el cursor dice que se dibuja, y el dedo no hace
   scroll de la pagina mientras se arrastra. */
.mapa-cuadro :deep(.leaflet-container) {
  cursor: crosshair !important;
  touch-action: none;
}
.overlay-menu {
  position: absolute;
  top: 10px; /* más separación del borde superior */
  left: 50px; /* más separación del borde izquierdo */
  z-index: 1000;
  background-color: white;
  padding: 0; /* padding interno más cómodo */
  border-radius: 10px; /* bordes más redondeados */
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2); /* sombra más suave */
  width: 90%; /* ancho completo del contenedor */
}
</style>
<style>
/* El tooltip vive en el pane de Leaflet, fuera del scope del componente. */
.pedido-tooltip {
  width: 360px;
  max-width: 90vw;
  white-space: normal;
  font-size: 12px;
}
.pedido-tooltip .tt-obs {
  margin-top: 2px;
  color: #bf360c;
  font-weight: 600;
}
</style>
