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
            <q-btn
              v-for="padre in padresDb" :key="padre.id"
              dense :color="padre.color" :label="padre.nombre" padding="4px 10px"
              :outline="padreActual !== padre.id" @click="loadGeoJson(padre.id)"
            >
              <q-tooltip>Zonas {{ padre.nombre }}</q-tooltip>
            </q-btn>
          </q-btn-group>
          <q-btn dense flat round color="grey-8" icon="edit_location_alt" @click="abrirPoligonos">
            <q-tooltip>Administrar polígonos</q-tooltip>
          </q-btn>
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
            <div class="mapa-contenedor" :class="{ 'mapa-cuadro': modoCuadro || editandoMapa }">
              <!-- Edicion de un poligono sobre el mapa. -->
              <div v-if="editandoMapa" class="barra-edicion row items-center no-wrap q-gutter-xs">
                <q-icon name="edit_location_alt" color="deep-purple" size="20px"/>
                <div class="col text-caption ellipsis">
                  <b>{{ formPoligono.nombre || 'Nuevo polígono' }}</b> · {{ puntosEdicion.length }} puntos ·
                  clic en el mapa agrega un punto, arrastrá un punto para moverlo, clic en un punto lo quita
                </div>
                <q-btn dense flat no-caps color="grey-8" icon="layers_clear" label="Limpiar" @click="limpiarPuntos"/>
                <q-btn dense flat no-caps color="negative" label="Cancelar" @click="terminarEdicionMapa(false)"/>
                <q-btn dense unelevated no-caps color="deep-purple" icon="check" label="Listo"
                       @click="terminarEdicionMapa(true)"/>
              </div>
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
    <!-- Administrar poligonos: padres (botones 5, 4, 3...) y sus hijos. -->
    <q-dialog v-model="dialogPoligonos">
      <q-card style="width: 560px; max-width: 95vw">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">{{ tituloDialogoPoligonos }}</div>
          <q-space/>
          <q-btn flat round dense icon="close" v-close-popup/>
        </q-card-section>

        <!-- Formulario del padre -->
        <q-card-section v-if="formPadre">
          <q-form @submit.prevent="guardarPadre" class="q-gutter-sm">
            <q-input v-model="formPadre.nombre" label="Nombre del botón (ej. 5, 6, NORTE)" dense outlined
                     :rules="[v => !!(v && String(v).trim()) || 'Campo requerido']"/>
            <div class="row q-col-gutter-sm">
              <div class="col-8">
                <q-select v-model="formPadre.color" :options="coloresBoton" label="Color del botón" dense outlined
                          emit-value map-options>
                  <template v-slot:option="scope">
                    <q-item v-bind="scope.itemProps">
                      <q-item-section avatar><q-badge :color="scope.opt" style="width: 22px; height: 16px"/></q-item-section>
                      <q-item-section>{{ scope.opt }}</q-item-section>
                    </q-item>
                  </template>
                  <template v-slot:selected>
                    <q-badge :color="formPadre.color" class="q-mr-sm" style="width: 22px; height: 16px"/>
                    {{ formPadre.color }}
                  </template>
                </q-select>
              </div>
              <div class="col-4">
                <q-input v-model.number="formPadre.orden" type="number" label="Orden" dense outlined/>
              </div>
            </div>
            <q-card-actions align="right" class="q-px-none">
              <q-btn flat no-caps label="Volver" color="primary" @click="formPadre = null"/>
              <q-btn unelevated no-caps label="Guardar" color="deep-purple" type="submit"
                     :loading="guardandoPoligono === 'padre'"/>
            </q-card-actions>
          </q-form>
        </q-card-section>

        <!-- Formulario del hijo -->
        <q-card-section v-else-if="formPoligono">
          <q-form @submit.prevent="guardarPoligono" class="q-gutter-sm">
            <q-input v-model="formPoligono.nombre" label="Nombre" dense outlined
                     :rules="[v => !!(v && v.trim()) || 'Campo requerido']"/>
            <div class="row q-col-gutter-sm">
              <div class="col-4">
                <q-select v-model="formPoligono.padre_id" :options="padresDb" option-value="id" option-label="nombre"
                          emit-value map-options label="Padre" dense outlined
                          :rules="[v => !!v || 'Requerido']"/>
              </div>
              <div class="col-4">
                <q-input v-model.number="formPoligono.orden" type="number" label="Orden" dense outlined/>
              </div>
              <div class="col-4">
                <q-input v-model="formPoligono.color" label="Color" dense outlined>
                  <template v-slot:append>
                    <input type="color" class="selector-color" :value="colorHex(formPoligono.color)"
                           @input="formPoligono.color = $event.target.value">
                  </template>
                </q-input>
              </div>
            </div>
            <div class="row items-center q-gutter-sm">
              <q-icon :name="puntosEdicion.length >= 3 ? 'check_circle' : 'error'"
                      :color="puntosEdicion.length >= 3 ? 'positive' : 'negative'"/>
              <div class="col">{{ puntosEdicion.length }} puntos en el mapa</div>
              <q-btn dense outline no-caps color="deep-purple" icon="draw"
                     :label="puntosEdicion.length ? 'Editar en el mapa' : 'Dibujar en el mapa'"
                     @click="empezarEdicionMapa"/>
            </div>
            <q-card-actions align="right" class="q-px-none">
              <q-btn flat no-caps label="Volver" color="primary" @click="cancelarFormPoligono"/>
              <q-btn unelevated no-caps label="Guardar" color="deep-purple" type="submit"
                     :loading="guardandoPoligono === 'form'" :disable="puntosEdicion.length < 3"/>
            </q-card-actions>
          </q-form>
        </q-card-section>

        <!-- Listas -->
        <template v-else>
          <q-card-section>
            <div class="row items-center q-mb-xs">
              <div class="text-subtitle2 text-grey-8">Polígonos padre</div>
              <q-space/>
              <q-btn dense flat no-caps color="deep-purple" icon="add" label="Nuevo padre" @click="nuevoPadre"/>
            </div>
            <div class="row items-center q-gutter-xs">
              <q-btn
                v-for="padre in padresDb" :key="padre.id"
                dense no-caps padding="4px 12px" :color="padre.color"
                :outline="padreAdmin !== padre.id" :unelevated="padreAdmin === padre.id"
                :label="padre.nombre + ' (' + hijosDe(padre.id).length + ')'"
                @click="padreAdmin = padre.id"
              />
              <span v-if="!padresDb.length" class="text-grey-7">Todavía no hay padres: creá uno.</span>
            </div>
          </q-card-section>
          <template v-if="padreSeleccionadoAdmin">
            <q-separator/>
            <q-card-section class="row items-center q-py-sm">
              <div class="text-subtitle2">
                Hijos de <q-badge :color="padreSeleccionadoAdmin.color" :label="padreSeleccionadoAdmin.nombre"/>
              </div>
              <q-btn dense flat round size="sm" color="primary" icon="edit" @click="editarPadre(padreSeleccionadoAdmin)">
                <q-tooltip>Editar padre</q-tooltip>
              </q-btn>
              <q-btn dense flat round size="sm" color="negative" icon="delete"
                     :loading="guardandoPoligono === 'padre-' + padreSeleccionadoAdmin.id"
                     @click="eliminarPadre(padreSeleccionadoAdmin)">
                <q-tooltip>Eliminar padre y sus hijos</q-tooltip>
              </q-btn>
              <q-space/>
              <q-btn dense unelevated no-caps color="deep-purple" icon="add" label="Nuevo hijo" @click="nuevoPoligono"/>
            </q-card-section>
            <q-card-section class="q-pt-none" style="max-height: 50vh; overflow-y: auto">
              <q-list bordered separator dense>
                <q-item v-for="p in hijosDe(padreAdmin)" :key="p.id">
                  <q-item-section avatar>
                    <div class="muestra-zona" :style="{ background: p.color }"/>
                  </q-item-section>
                  <q-item-section>
                    <q-item-label>{{ p.nombre }}</q-item-label>
                    <q-item-label caption>{{ (p.coordenadas || []).length }} puntos · orden {{ p.orden }}</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <div class="row no-wrap">
                      <q-btn dense flat round color="primary" icon="edit" @click="editarPoligono(p)">
                        <q-tooltip>Editar</q-tooltip>
                      </q-btn>
                      <q-btn dense flat round color="negative" icon="delete" :loading="guardandoPoligono === p.id"
                             @click="eliminarPoligono(p)">
                        <q-tooltip>Eliminar</q-tooltip>
                      </q-btn>
                    </div>
                  </q-item-section>
                </q-item>
                <q-item v-if="!hijosDe(padreAdmin).length">
                  <q-item-section class="text-grey-7">Este padre no tiene polígonos hijos.</q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </template>
        </template>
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
import {divIcon, latLngBounds, marker, polygon, rectangle} from "leaflet/dist/leaflet-src.esm";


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
      // Poligonos padre (botones 5, 4, 3...) e hijos; se ve un padre a la vez.
      padresDb: [],
      poligonosDb: [],
      padreActual: null,
      dialogPoligonos: false,
      padreAdmin: null,
      // null = lista; objeto = formulario de crear/editar.
      formPadre: null,
      formPoligono: null,
      coloresBoton: ['purple', 'green', 'orange', 'blue', 'red', 'teal', 'indigo', 'pink', 'brown',
        'cyan', 'amber', 'deep-orange', 'deep-purple', 'light-green', 'blue-grey', 'grey-8'],
      guardandoPoligono: null,
      // Puntos del poligono que se edita, en [lat, lng].
      puntosEdicion: [],
      editandoMapa: false,
      url: process.env.API,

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
    padreSeleccionadoAdmin() {
      return this.padresDb.find(p => p.id === this.padreAdmin) || null;
    },
    tituloDialogoPoligonos() {
      if (this.formPadre) return this.formPadre.id ? 'Editar padre' : 'Nuevo padre';
      if (this.formPoligono) return this.formPoligono.id ? 'Editar polígono hijo' : 'Nuevo polígono hijo';
      return 'Polígonos';
    },
    // GeoJSON de la capa visible, armado desde la tabla poligonos.
    geojsonData() {
      return {
        type: 'FeatureCollection',
        features: this.poligonosDb
          .filter(p => p.padre_id === this.padreActual && (p.coordenadas || []).length >= 3)
          // El que se esta editando se dibuja aparte, con sus vertices.
          .filter(p => !(this.editandoMapa && this.formPoligono && p.id === this.formPoligono.id))
          .map(p => ({
            type: 'Feature',
            properties: {id: p.id, name: p.nombre, color: p.color},
            geometry: {type: 'Polygon', coordinates: [p.coordenadas]}
          }))
      };
    },
    // Poligonos de la capa de zonas que se ve ahora (5, 4 o 3).
    poligonos() {
      return ((this.geojsonData && this.geojsonData.features) || []).map(f => ({
        id: f.properties.id,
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
    this.cargarPoligonos();
    this.buscar();
    this.getVehiculo();
  },

  beforeUnmount() {
    if (this.observadorMapa) this.observadorMapa.disconnect();
    this.quitarEventosCuadro();
    this.quitarCapasEdicion();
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
    loadGeoJson(padreId) {
      this.padreActual = padreId;
    },
    // <input type="color"> solo acepta #rrggbb; los nombres (green, orange)
    // se pasan por el canvas para obtener el hex.
    colorHex(color) {
      const ctx = document.createElement('canvas').getContext('2d');
      ctx.fillStyle = '#000000';
      ctx.fillStyle = color || '#000000';
      return ctx.fillStyle.startsWith('#') ? ctx.fillStyle : '#000000';
    },
    cargarPoligonos() {
      return Promise.all([this.$api.get('poligonoPadres'), this.$api.get('poligonos')]).then(([padres, hijos]) => {
        this.padresDb = padres.data;
        this.poligonosDb = hijos.data;
        // Si el padre que se veia ya no existe, se muestra el primero.
        if (!this.padresDb.some(p => p.id === this.padreActual)) {
          this.padreActual = this.padresDb.length ? this.padresDb[0].id : null;
        }
        if (!this.padresDb.some(p => p.id === this.padreAdmin)) this.padreAdmin = this.padreActual;
      }).catch(() => {
        this.$q.notify({type: 'negative', message: 'No se pudieron cargar los polígonos'});
      });
    },
    hijosDe(padreId) {
      return this.poligonosDb.filter(p => p.padre_id === padreId);
    },
    abrirPoligonos() {
      this.formPadre = null;
      this.formPoligono = null;
      this.padreAdmin = this.padreActual;
      this.dialogPoligonos = true;
    },
    // --- Padres ---
    nuevoPadre() {
      this.formPadre = {id: null, nombre: '', color: 'blue-grey', orden: this.padresDb.length + 1};
    },
    editarPadre(padre) {
      this.formPadre = {id: padre.id, nombre: padre.nombre, color: padre.color, orden: padre.orden};
    },
    guardarPadre() {
      const f = this.formPadre;
      const datos = {nombre: String(f.nombre), color: f.color, orden: Number(f.orden) || 0};
      this.guardandoPoligono = 'padre';
      const peticion = f.id ? this.$api.put('poligonoPadres/' + f.id, datos) : this.$api.post('poligonoPadres', datos);
      peticion.then(res => {
        this.$q.notify({type: 'positive', message: f.id ? 'Padre actualizado' : 'Padre creado'});
        this.formPadre = null;
        // Se queda elegido para empezar a crearle hijos.
        this.padreAdmin = res.data.id;
        this.padreActual = res.data.id;
        return this.cargarPoligonos();
      }).catch(err => {
        this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo guardar'});
      }).finally(() => {
        this.guardandoPoligono = null;
      });
    },
    eliminarPadre(padre) {
      const hijos = this.hijosDe(padre.id).length;
      this.$q.dialog({
        title: 'Eliminar padre',
        message: '¿Eliminar el padre ' + padre.nombre + (hijos ? ' y sus ' + hijos + ' polígonos hijos' : '') + '?',
        cancel: {label: 'Cancelar', flat: true},
        ok: {label: 'Eliminar', color: 'negative', unelevated: true}
      }).onOk(() => {
        this.guardandoPoligono = 'padre-' + padre.id;
        this.$api.delete('poligonoPadres/' + padre.id).then(() => {
          this.$q.notify({type: 'positive', message: 'Padre eliminado'});
          this.zonaPoligono = null;
          return this.cargarPoligonos();
        }).catch(err => {
          this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo eliminar'});
        }).finally(() => {
          this.guardandoPoligono = null;
        });
      });
    },
    // --- Hijos ---
    nuevoPoligono() {
      this.formPoligono = {
        id: null,
        nombre: '',
        padre_id: this.padreAdmin,
        color: '#ff0000',
        orden: this.hijosDe(this.padreAdmin).length + 1
      };
      this.puntosEdicion = [];
    },
    editarPoligono(p) {
      this.formPoligono = {id: p.id, nombre: p.nombre, padre_id: p.padre_id, color: p.color, orden: p.orden};
      // GeoJSON [lng, lat] cerrado -> [lat, lng] sin repetir el primer punto.
      const anillo = (p.coordenadas || []).map(([lng, lat]) => [lat, lng]);
      const [primero, ultimo] = [anillo[0], anillo[anillo.length - 1]];
      if (anillo.length > 1 && primero[0] === ultimo[0] && primero[1] === ultimo[1]) anillo.pop();
      this.puntosEdicion = anillo;
    },
    cancelarFormPoligono() {
      this.formPoligono = null;
      this.puntosEdicion = [];
    },
    guardarPoligono() {
      if (this.puntosEdicion.length < 3) {
        this.$q.notify({type: 'warning', message: 'Dibujá al menos 3 puntos en el mapa'});
        return;
      }
      const f = this.formPoligono;
      const datos = {
        nombre: f.nombre,
        padre_id: f.padre_id,
        color: f.color,
        orden: Number(f.orden) || 0,
        coordenadas: this.puntosEdicion.map(([lat, lng]) => [lng, lat])
      };
      this.guardandoPoligono = 'form';
      const peticion = f.id ? this.$api.put('poligonos/' + f.id, datos) : this.$api.post('poligonos', datos);
      peticion.then(() => {
        this.$q.notify({type: 'positive', message: f.id ? 'Polígono actualizado' : 'Polígono creado'});
        this.padreAdmin = datos.padre_id;
        this.padreActual = datos.padre_id;
        this.cancelarFormPoligono();
        return this.cargarPoligonos();
      }).catch(err => {
        this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo guardar'});
      }).finally(() => {
        this.guardandoPoligono = null;
      });
    },
    eliminarPoligono(p) {
      const padre = this.padresDb.find(x => x.id === p.padre_id);
      this.$q.dialog({
        title: 'Eliminar polígono',
        message: '¿Eliminar ' + p.nombre + (padre ? ' (padre ' + padre.nombre + ')' : '') + '?',
        cancel: {label: 'Cancelar', flat: true},
        ok: {label: 'Eliminar', color: 'negative', unelevated: true}
      }).onOk(() => {
        this.guardandoPoligono = p.id;
        this.$api.delete('poligonos/' + p.id).then(() => {
          this.$q.notify({type: 'positive', message: 'Polígono eliminado'});
          if (this.zonaPoligono && this.zonaPoligono.id === p.id) this.zonaPoligono = null;
          return this.cargarPoligonos();
        }).catch(err => {
          this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo eliminar'});
        }).finally(() => {
          this.guardandoPoligono = null;
        });
      });
    },
    // --- Edicion del poligono sobre el mapa ---
    empezarEdicionMapa() {
      if (!this.mapa) return;
      if (this.modoCuadro) this.salirModoCuadro();
      this.respaldoPuntos = this.puntosEdicion.map(p => [...p]);
      // Se ve el padre del poligono, para dibujarlo junto a sus hermanos.
      if (this.formPoligono.padre_id) this.padreActual = this.formPoligono.padre_id;
      this.dialogPoligonos = false;
      this.editandoMapa = true;
      this.mapa.doubleClickZoom.disable();
      this.clickEdicion = e => this.insertarPunto(e.latlng);
      this.mapa.on('click', this.clickEdicion);
      this.dibujarEdicion();
      if (this.puntosEdicion.length) {
        this.mapa.fitBounds(latLngBounds(this.puntosEdicion), {padding: [40, 40]});
      }
    },
    terminarEdicionMapa(aceptar) {
      if (!aceptar) this.puntosEdicion = this.respaldoPuntos || [];
      this.quitarCapasEdicion();
      if (this.mapa) {
        if (this.clickEdicion) this.mapa.off('click', this.clickEdicion);
        this.mapa.doubleClickZoom.enable();
      }
      this.clickEdicion = null;
      this.editandoMapa = false;
      this.dialogPoligonos = true;
    },
    limpiarPuntos() {
      this.puntosEdicion = [];
      this.dibujarEdicion();
    },
    // El punto nuevo va en el lado del poligono donde menos lo deforma, asi
    // se puede agregar un vertice en medio de un borde existente.
    insertarPunto(latlng) {
      const nuevo = [latlng.lat, latlng.lng];
      const pts = this.puntosEdicion;
      if (pts.length < 3) {
        pts.push(nuevo);
      } else {
        const px = ll => this.mapa.latLngToLayerPoint(ll);
        const p = px(nuevo);
        let mejor = 0;
        let menor = Infinity;
        for (let i = 0; i < pts.length; i++) {
          const a = px(pts[i]);
          const b = px(pts[(i + 1) % pts.length]);
          const extra = a.distanceTo(p) + p.distanceTo(b) - a.distanceTo(b);
          if (extra < menor) {
            menor = extra;
            mejor = i + 1;
          }
        }
        pts.splice(mejor, 0, nuevo);
      }
      this.dibujarEdicion();
    },
    dibujarEdicion() {
      this.quitarCapasEdicion();
      if (!this.mapa) return;
      const color = this.formPoligono ? this.colorHex(this.formPoligono.color) : '#673ab7';
      this.capaEdicion = polygon(this.puntosEdicion, {
        color, weight: 2, dashArray: '6 4', fillOpacity: 0.25, interactive: false
      }).addTo(this.mapa);
      this.verticesEdicion = this.puntosEdicion.map((punto, i) => {
        const v = marker(punto, {
          draggable: true,
          icon: divIcon({className: 'vertice-edicion', iconSize: [14, 14]})
        });
        v.on('drag', e => {
          const ll = e.target.getLatLng();
          this.puntosEdicion[i] = [ll.lat, ll.lng];
          this.capaEdicion.setLatLngs(this.puntosEdicion);
        });
        v.on('dragend', () => { this.finArrastre = Date.now(); });
        // Clic (no arrastre) en un vertice lo quita.
        v.on('click', () => {
          if (this.finArrastre && Date.now() - this.finArrastre < 300) return;
          this.puntosEdicion.splice(i, 1);
          this.dibujarEdicion();
        });
        return v.addTo(this.mapa);
      });
    },
    quitarCapasEdicion() {
      if (!this.mapa) return;
      if (this.capaEdicion) this.mapa.removeLayer(this.capaEdicion);
      (this.verticesEdicion || []).forEach(v => this.mapa.removeLayer(v));
      this.capaEdicion = null;
      this.verticesEdicion = [];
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
  position: relative;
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
/* Barra de edicion de poligono, encima del mapa. */
.barra-edicion {
  position: absolute;
  top: 8px;
  left: 56px;
  right: 8px;
  z-index: 1000;
  background: white;
  border-radius: 6px;
  padding: 4px 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
}
.muestra-zona {
  width: 18px;
  height: 18px;
  border-radius: 4px;
  border: 1px solid rgba(0, 0, 0, 0.2);
}
.selector-color {
  width: 28px;
  height: 24px;
  padding: 0;
  border: none;
  background: none;
  cursor: pointer;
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
/* Vertices arrastrables al editar un poligono. */
.vertice-edicion {
  background: white;
  border: 3px solid #673ab7;
  border-radius: 50%;
  cursor: move;
  box-sizing: border-box;
}
.pedido-tooltip .tt-obs {
  margin-top: 2px;
  color: #bf360c;
  font-weight: 600;
}
</style>
