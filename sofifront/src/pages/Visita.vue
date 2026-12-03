<template>
  <div style="height: 350px; width: 100%;">
    <!-- Igual que el mapa de Avance: v-model:zoom (con v-model a secas el zoom
         podia quedar sin valor y Leaflet tiraba "infinite number of tiles"),
         Leaflet global y mapa de Google. -->
    <l-map
      @ready="onReady"
      @locationfound="onLocationFound"
      v-model:zoom="zoom"
      :center="center"
      :use-global-leaflet="true"
    >
      <div class="q-pa-xs text-caption text-bold"
           style="position: absolute; right: 8px; top: 8px; z-index: 999; background: white; border-radius: 6px;">
        <div>
          <q-badge color="green" class="q-mr-sm">P: {{ resumen.pedido }}</q-badge>
          <q-badge color="red" class="q-mr-sm">NP: {{ resumen.nopedido }}</q-badge>
          <q-badge color="yellow-8" class="q-mr-sm">R: {{ resumen.parado }}</q-badge>
        </div>
        <div class="q-mt-xs">
          <q-badge color="primary" class="q-mr-sm">Total: {{ resumen.total }}</q-badge>
          <q-badge color="deep-orange">Efec: {{ resumen.efectividad }}%</q-badge>
        </div>
      </div>
      <!--      @click="ubicacion"-->
      <l-tile-layer
        url="https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}" :subdomains="['mt0', 'mt1', 'mt2', 'mt3']"
        :max-zoom="20" attribution="Google"
      ></l-tile-layer>
      <l-polygon
        v-for="zona in zonasFondo"
        :key="`zona-fondo-${zona.id}`"
        :lat-lngs="zona.coordenadas"
        :color="zona.color"
        :fill-color="zona.color"
        :fill="true"
        :fill-opacity="0.4"
        :opacity="0.35"
        :weight="1"
        :interactive="false"
      >
        <l-tooltip
          :options="{
            permanent: true,
            direction: 'center',
            className: 'zona-tooltip'
          }"
        >
          {{ zona.nombre }}
        </l-tooltip>
      </l-polygon>
      <!--      <l-control-layers />-->
      <!--      <l-marker :lat-lng="[-17.970491, -67.113511]" draggable @moveend="log('moveend')">-->
      <!--        <l-tooltip>-->
      <!--          lol-->
      <!--        </l-tooltip>-->
      <!--      </l-marker>-->

      <l-marker @click="clickopciones(c)" v-for="c in clientes" :key="c.Cod_Aut" :lat-lng="[c.Latitud, c.longitud]">
        <l-icon>
          <q-badge
            :class="c.tipo=='PEDIDO'?'bg-green-5  text-italic':c.tipo=='PARADO'?'bg-yellow-5  text-italic':c.tipo=='NO PEDIDO'?'bg-red-5 text-italic':''"
            class="q-pa-none" color="info">{{ c.Cod_Aut }}
          </q-badge>
        </l-icon>
      </l-marker>
      <l-marker :lat-lng="center">
        <!--        <l-icon><q-badge color="info">{{c.Cod_Aut}}</q-badge></l-icon>-->
      </l-marker>

      <!--      <l-marker :lat-lng="[50, 50]" draggable @moveend="log('moveend')">-->
      <!--        <l-popup>-->
      <!--          lol-->
      <!--        </l-popup>-->
      <!--      </l-marker>-->

      <!--      <l-polyline-->
      <!--        :lat-lngs="[-->
      <!--          [47.334852, -1.509485],-->
      <!--          [47.342596, -1.328731],-->
      <!--          [47.241487, -1.190568],-->
      <!--          [47.234787, -1.358337],-->
      <!--        ]"-->
      <!--        color="green"-->
      <!--      ></l-polyline>-->
      <!--      <l-polygon-->
      <!--        :lat-lngs="[-->
      <!--          [46.334852, -1.509485],-->
      <!--          [46.342596, -1.328731],-->
      <!--          [46.241487, -1.190568],-->
      <!--          [46.234787, -1.358337],-->
      <!--        ]"-->
      <!--        color="#41b782"-->
      <!--        :fill="true"-->
      <!--        :fillOpacity="0.5"-->
      <!--        fillColor="#41b782"-->
      <!--      />-->
      <!--      <l-rectangle-->
      <!--        :lat-lngs="[-->
      <!--          [46.334852, -1.509485],-->
      <!--          [46.342596, -1.328731],-->
      <!--          [46.241487, -1.190568],-->
      <!--          [46.234787, -1.358337],-->
      <!--        ]"-->
      <!--        :fill="true"-->
      <!--        color="#35495d"-->
      <!--      />-->
      <!--      <l-rectangle-->
      <!--        :bounds="[-->
      <!--          [46.334852, -1.190568],-->
      <!--          [46.241487, -1.090357],-->
      <!--        ]"-->
      <!--      >-->
      <!--        <l-popup>-->
      <!--          lol-->
      <!--        </l-popup>-->
      <!--      </l-rectangle>-->
    </l-map>
    <!--    <button @click="changeIcon">New kitten icon</button>-->
    <div class="row">
      <div class="col-12">
        <q-table :rows="clientes" hide-header :filter="filter" :columns="columns" :rows-per-page-options="[0]"
                 class="my-sticky-header-table">
          <template v-slot:body-cell-Cod_Aut="props">
            <q-td
              :class="props.row.tipo=='PEDIDO'?'bg-green-3  text-italic':props.row.tipo=='PARADO'?'bg-yellow-3  text-italic':props.row.tipo=='NO PEDIDO'?'bg-red-3 text-italic':''"
              @click="clickopciones(props.row)" :props="props">
              <q-badge color="info"> {{ props.row.Cod_Aut }}</q-badge>
            </q-td>
          </template>
          <template v-slot:body-cell-Nombres="props">
            <q-td
              :class="props.row.tipo=='PEDIDO'?'bg-green-3  text-italic':props.row.tipo=='PARADO'?'bg-yellow-3  text-italic':props.row.tipo=='NO PEDIDO'?'bg-red-3 text-italic':''"
              @click="clickopciones(props.row)" :props="props">
              <div class="text-weight-medium">{{ props.row.Nombres }}</div>
              <div class="text-caption" style="font-size: 8px">{{ props.row.Direccion }}</div>
            </q-td>
          </template>
          <template v-slot:body-cell-opcion="props">
            <q-td
              :class="props.row.tipo=='PEDIDO'?'bg-green-3  text-italic':props.row.tipo=='PARADO'?'bg-yellow-3  text-italic':props.row.tipo=='NO PEDIDO'?'bg-red-3 text-italic':''"
              :props="props">
              <q-btn @click="clickclientes(props.row)" icon="my_location" size="xs" color="accent"/>
            </q-td>
          </template>
          <template v-slot:top-right>
            <div class="row">
              <div class="col-2 flex flex-center">
                <q-btn icon="my_location" size="xs" color="primary" @click="getUserPosition" :loading="loading"/>
              </div>
              <div class="col-2 flex flex-center">
                <q-btn icon="my_location" size="xs" color="secondary" @click="getCentro" :loading="loading"/>
              </div>
              <div class="col-8">
                <q-input filled dense v-model="filter" placeholder="Buscar Cliente" clearable>
                  <template v-slot:append>
                    <q-icon name="search"/>
                  </template>
                </q-input>
              </div>
            </div>
          </template>
          <template v-slot:top-left>
            <div class="row items-center no-wrap q-gutter-xs">
              <q-btn icon="list" size="xs" color="orange" :loading="loading" @click="misclientes">
                <q-tooltip>Todos mis clientes</q-tooltip>
              </q-btn>
              <q-btn icon="today" size="xs" color="cyan" :loading="loading" @click="listhoy">
                <q-tooltip>{{ semana ? 'Clientes del día elegido' : 'Clientes de hoy' }}</q-tooltip>
              </q-btn>
              <!-- Clientes del Día (Clientevisita): se elige el día de la semana para adelantar pedidos. -->
              <q-select v-if="semana" dense outlined options-dense v-model="dia" :options="diasSemana"
                        label="Día" style="min-width: 120px" @update:model-value="cambiarDia"/>
            </div>
          </template>
          <!--          <template v-slot:top>-->
          <!--            a-->
          <!--          </template>-->
        </q-table>
        <!--        {{center}}-->
      </div>
    </div>

    <q-dialog full-width v-model="modalopciones">
      <q-card>
        <q-card-section>
          <div class="row">
            <div class="col-md-6 col-xs-12">
              <div class="text-subtitle2 ">{{ cliente.Cod_Aut }} {{ cliente.Nombres }}</div>
              <div class="text-subtitle2">Cel: {{ cliente.Telf }}</div>
              <div class="text-subtitle2">{{ cliente.Direccion }}</div>
              <div class="text-subtitle2">{{ cliente.Canal }}</div>
              <!-- Empresa obligatoria: si el cliente no la tiene, se llena aqui
                   antes de poder realizar el pedido. -->
              <q-input dense outlined :model-value="empresa" @update:model-value="v => empresa = String(v || '').toUpperCase()"
                       label="Empresa *" maxlength="150" class="q-my-xs"
                       :bg-color="tieneEmpresa ? undefined : 'red-1'"
                       :error="!tieneEmpresa" error-message="Llene la empresa para poder realizar el pedido"
                       @keyup.enter="guardarEmpresa">
                <template v-slot:after>
                  <q-btn v-if="empresaCambiada" round dense flat icon="save" color="primary"
                         :loading="guardandoEmpresa" @click="guardarEmpresa">
                    <q-tooltip>Guardar empresa</q-tooltip>
                  </q-btn>
                </template>
              </q-input>
              <div class="text-subtitle2">Monto Deuda:
                <q-badge color="negative">{{ cliente.totdeuda }} Bs</q-badge>
                NumPedidos:
                <q-badge color="negative">{{ cliente.cantdeuda }}</q-badge>
              </div>
              <div class="text-subtitle2">Fecha minima:
                <q-badge color="negative">{{ cliente.fechaminima }}</q-badge>
              </div>
              <div class="text-h5">Estado para pedidos:
                <q-badge :color="cliente.venta=='ACTIVO'?'green':'negative'" class="text-h5">{{ cliente.venta }}
                </q-badge>
              </div>
              <!-- El bloqueo lo calcula DeudaCliente::bloquear (sofiback/app/Services), desde Clientes o el Kernel (9, 15 y 18 h de lunes a viernes).
                   No impide registrar el pedido: lo retiene y no se envía a despacho hasta que se desbloquee. -->
              <q-banner v-if="cliente.venta=='INACTIVO'" dense class="bg-red-1 text-negative q-my-sm" rounded>
                <template v-slot:avatar>
                  <q-icon name="block" color="negative"/>
                </template>
                Cliente bloqueado por deuda (cobranzas/créditos): debe más de 12 000 Bs o tiene una deuda pendiente de más de 9 días.
                El pedido se puede registrar, pero no se enviará a despacho hasta que pague o lo desbloqueen.
              </q-banner>
              <!-- Fotos del cliente: el vendedor las agrega, cambia o borra en la visita. -->
              <div class="q-mt-sm">
                <div class="row items-center q-mb-xs">
                  <div class="text-subtitle2">Fotos</div>
                  <q-spinner v-if="cargandoFotos" size="xs" class="q-ml-sm"/>
                  <q-space/>
                  <q-btn dense no-caps unelevated color="primary" icon="add_a_photo" label="Agregar"
                         :loading="subiendoFoto && !fotoACambiar" :disable="subiendoFoto" @click="elegirFoto(null)"/>
                </div>
                <input ref="fotoInput" type="file" accept="image/*" style="display:none" @change="fotoElegida"/>
                <div v-if="!fotos.length && !cargandoFotos" class="text-grey-7 text-caption">Sin fotos.</div>
                <div class="row q-gutter-sm">
                  <q-card v-for="f in fotos" :key="f.id" flat bordered class="foto-visita">
                    <a :href="f.url" target="_blank"><q-img :src="f.url" ratio="1" fit="cover"/></a>
                    <q-card-actions align="between" class="q-pa-none">
                      <q-btn flat dense size="sm" color="primary" icon="sync" :loading="subiendoFoto && fotoACambiar === f.id"
                             :disable="subiendoFoto" @click="elegirFoto(f)">
                        <q-tooltip>Cambiar foto</q-tooltip>
                      </q-btn>
                      <q-btn flat dense size="sm" color="negative" icon="delete" :loading="borrandoFoto === f.id"
                             :disable="subiendoFoto" @click="borrarFoto(f)">
                        <q-tooltip>Eliminar foto</q-tooltip>
                      </q-btn>
                    </q-card-actions>
                  </q-card>
                </div>
              </div>


            </div>
            <div class="col-md-6 col-xs-12">
              <q-input dense outlined v-model="comentario.observacion" label="Comentario">
                <template v-slot:after>
                  <q-btn round dense flat icon="edit" @click="modcomentario"/>
                </template>
              </q-input>
            </div>
<!--            <div class="col-12">-->
<!--              <pre>{{cliente}}</pre>-->
<!--            </div>-->
          </div>

        </q-card-section>
        <q-card-section class="q-pt-none">
          <!--          <pre>{{cliente}}</pre>-->
          <div class="row">
            <div class="col-12 col-sm-6">
              <q-btn :loading="loading" class="q-ma-xs" @click="clickpedido" label="realizar pedido" color="positive"
                     style="width: 100%;" icon="shopping_cart" :disable="!tieneEmpresa || empresaCambiada"/>
            </div>
            <div class="col-12 col-sm-6">
              <q-btn :loading="loading" class="q-ma-xs" @click="clickretornar" label="retornar" color="warning"
                     style="width: 100%;" icon="schedule"/>
            </div>
            <div class="col-12 col-sm-6">
              <q-btn :loading="loading" class="q-ma-xs" @click="clicknopedido" label="no pedido" color="negative"
                     style="width: 100%;" icon="highlight_off"/>
            </div>
            <div class="col-12 col-sm-6">
              <q-btn :loading="loading" class="q-ma-xs" label="generar ruta" color="accent" style="width: 100%;"
                     icon="maps" type="a" target="_blank"
                     :href="'https://www.google.com.bo/maps/place/'+cliente.Latitud+','+cliente.longitud+'/@'+cliente.Latitud+','+cliente.longitud+',17z/data=!3m1!4b1!4m6!3m5!1s0x0:0xeda9371aeb8c1574!7e2!8m2!3d-17.981432!4d-67.1061122?hl=es'"/>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="OK" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>
    <q-dialog full-width full-height v-model="modalpedido" persistent>
      <q-card>
        <q-card-section>
          <div class="row">
            <div class="col-12 row items-center">
              {{ cliente.Cod_Aut }} {{ cliente.Nombres }}
              <q-space/>
              <q-btn icon="close" flat @click="modalpedido=false" class="q-ma-xs" color="negative"/>
            </div>
              <div :class="`col-md-6 col-xs-6 ${cliente.Id == '61839000' || cliente.Id == '0023456' ? 'hidden' : ''}`">
                <!-- Tipos de pago segun el cliente (src/utils/reglasPedido.js), igual que en Mis pedidos. -->
                <div v-for="t in tiposPago" :key="t.value">
                  <q-radio v-model="pago" checked-icon="task_alt" dense unchecked-icon="panorama_fish_eye" :val="t.value"
                           :label="t.label"/>
                </div>
              </div>
              <div :class="`col-md-6 col-xs-6 ${cliente.Id == '61839000' || cliente.Id == '0023456' ? 'hidden' : ''}`">
                <q-toggle
                  :label="fact+' FACTURA'"
                  color="green"
                  false-value="NO"
                  true-value="SI"
                  v-model="fact"/>
                <!--              <pre>{{fact}}</pre>-->
              </div>
            <div class="col-md-6 col-xs-6">
              <q-input label="Fecha" v-model="fecha" type="date" dense outlined :min="fechamenos"
                       :hint="fechaEntrega ? 'Entrega: ' + fechaEntrega : ''"/>
            </div>
            <div class="col-md-6 col-xs-6">
              <q-select dense outlined v-model="horario" :options="horarios" label="Horario"/>
            </div>
            <!--            $idsExtra = ['61839000', '0023456'];-->
            <div class="col-12" v-if="cliente.Id == '61839000' || cliente.Id == '0023456'">
<!--              <q-input dense outlined v-model="clienteBonificacion" label="Cliente Bonificacion">-->
<!--              </q-input>-->
              <q-select v-model="clienteBonificacion" dense outlined
                        :options="clientes2" label="Cliente Cambio"
                        option-label="Nombres"
                        option-value="Cod_Aut"
                        emit-value
                        map-options
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      No results
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
<!--              <pre>{{clienteBonificacion}}</pre>-->
            </div>
          </div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row">
            <div class="col-10">
              <q-select label="Producto" dense outlined class="q-ma-xs" use-input input-debounce="0"
                        @filter="filterFn" :options="productos" v-model="producto"
                        hide-selected fill-input options-dense
                        popup-content-class="lista-productos" @keyup.enter="agregarpedido">
                <template v-slot:prepend>
                  <q-icon name="search" size="18px"/>
                </template>
                <!-- Cada opcion entra en una fila con foto, codigo, unidad, stock
                     y precio: asi el vendedor elige mirando y no leyendo una
                     linea larga de texto corrido. -->
                <template v-slot:option="scope">
                  <q-item v-bind="scope.itemProps" class="opcion-producto">
                    <q-item-section avatar class="opcion-foto">
                      <!-- Clic en la foto: se ve en grande y no elige el producto. -->
                      <q-avatar rounded size="34px" class="foto-producto"
                                :class="scope.opt.imagen ? 'cursor-pointer' : ''"
                                @click.stop.prevent="verImagen(scope.opt)">
                        <img v-if="scope.opt.imagen" :src="urlImagen(scope.opt.imagen)" alt="">
                        <q-icon v-else name="inventory_2" size="17px" color="grey-6"/>
                      </q-avatar>
                    </q-item-section>
                    <q-item-section>
                      <q-item-label class="text-weight-medium nombre-producto">{{ scope.opt.Producto }}</q-item-label>
                      <q-item-label caption class="row items-center no-wrap">
                        <span class="cod-producto">{{ scope.opt.cod_prod }}</span>
                        <q-badge outline color="blue-grey-6" class="q-ml-xs" :label="scope.opt.codUnid"/>
                        <q-badge v-if="scope.opt.tipo_nombre" :color="scope.opt.tipo_color || 'primary'"
                                 class="q-ml-xs" :label="scope.opt.tipo_nombre"/>
                        <span v-if="scope.opt.grupoNombre" class="q-ml-xs text-grey-7 ellipsis">{{ scope.opt.grupoNombre }}</span>
                        <span class="q-ml-xs" :class="scope.opt.cantidad > 0 ? 'text-positive' : 'text-grey-6'">
                          {{ scope.opt.cantidad > 0 ? scope.opt.stockTxt : 'sin stock' }}
                        </span>
                      </q-item-label>
                    </q-item-section>
                    <q-item-section side class="opcion-precio">
                      <q-item-label class="text-weight-bold text-primary">{{ scope.opt.precioTxt }} Bs</q-item-label>
                      <!-- Con precio aproximado el subtotal no sale del precio por
                           kilo, asi que se avisa desde la misma lista. -->
                      <q-item-label v-if="scope.opt.aprox > 0" caption class="text-orange-9 text-weight-medium">
                        ~{{ scope.opt.aproxTxt }} c/u
                      </q-item-label>
                    </q-item-section>
                  </q-item>
                </template>
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      Sin resultados
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
            </div>
            <div class="col-2 flex flex-center">
              <q-btn class="q-pa-xs q-ma-none" color="primary" icon="add_circle" @click="agregarpedido"/>
            </div>
            <div class="col-12">
              <q-table dense :rows="misproductos" :filter="filteproducto" :columns="columnsproducto"
                       :rows-per-page-options="[0]"
                       style="height: 300px">
                >
                <template v-slot:body-cell-subtotal="props">
                  <q-td :props="props" auto-width>
                    <q-btn flat @click="seleccionartipo(props.row)" class="q-ma-none q-pa-none" color="accent"
                           icon="tune"/>
                    {{ props.row.subtotal }}
                    <q-badge v-if="props.row.tipo_nombre" :color="props.row.tipo_color || 'primary'"
                             :label="props.row.tipo_nombre"/>
                    <q-badge v-else
                      :color="props.row.tipo=='NORMAL'?'primary':props.row.tipo=='POLLO'?'secondary':props.row.tipo=='CERDO'?'info':'positive'">
                      {{ props.row.tipo.substring(0, 1) }}
                    </q-badge>
                  </q-td>
                </template>
                <template v-slot:body-cell-cantidad="props">
                  <q-td :props="props" auto-width>
                    <div class="row items-center no-wrap">
                      <!-- Pollo, cerdo y res se cargan por piezas en el dialogo
                           del icono de al lado, por eso no llevan cantidad. Las
                           excepciones son el que tiene precio aproximado y el
                           que se vende por caja: esos se piden por bulto y el
                           subtotal sale de cantidad x monto. -->
                      <template v-if="props.row.tipo=='NORMAL' || props.row.precioAprox > 0 || props.row.codUnid == 'CAJA'">
                        <q-btn flat dense @click="agregar(props.row)" class="q-ma-none q-pa-none" color="positive"
                               icon="add_circle"/>
                        <input type="number" min="0" step="0.001" @keyup="tecleado(props.row)"
                               v-model="props.row.cantidad" class="entrada-pedido entrada-cantidad">
                      </template>
                      <!-- Lo que se vende por caja se puede pedir en unidades,
                           cajas o kilos; se guarda en tbpedidos.caja. Va fuera
                           del bloque de arriba porque el pollo, el cerdo y la
                           res tambien se venden por caja aunque la cantidad la
                           carguen por piezas. -->
                      <select v-if="props.row.codUnid == 'CAJA'" v-model="props.row.caja" @change="tecleado(props.row)"
                              class="entrada-pedido entrada-caja q-ml-xs">
                        <option v-for="u in unidadesCaja(props.row)" :key="u" :value="u">{{ u }}</option>
                      </select>
                       <q-btn flat dense @click="quitar(props.row,props.rowIndex)" class="q-ma-none q-pa-none"
                             color="negative" icon="remove_circle"/>
                    </div>
                  </q-td>
                </template>
                <!-- Rango de peso de la linea (2.8, 2.1...) con +-100 g: con el
                     switch apagado se guarda NULL en tbpedidos.rango_kg. -->
                <template v-slot:body-cell-rango="props">
                  <q-td :props="props" auto-width>
                    <!-- Solo el grupo FRIAL lleva rango. -->
                    <div v-if="esFrial(props.row)" class="row items-center no-wrap">
                      <q-toggle v-model="props.row.con_rango" dense size="sm" color="orange-8"
                                @update:model-value="v => { if (!v) props.row.rango_kg = null }"/>
                      <div v-if="props.row.con_rango" class="column q-ml-xs">
                        <input type="number" min="0" step="0.01" inputmode="decimal"
                               v-model="props.row.rango_kg" placeholder="kg"
                               class="entrada-pedido entrada-cantidad">
                        <span class="text-caption text-grey-7" style="line-height: 1">± 100 g</span>
                      </div>
                    </div>
                  </q-td>
                </template>
                <template v-slot:body-cell-precio="props">
                  <q-td :props="props" auto-width>
                    <!-- El precio ya no se escribe a mano: solo se cambia eligiendo
                         uno de los precios cargados del producto. -->
                    <div class="row items-center no-wrap cursor-pointer">
                      <input type="number" readonly tabindex="-1"
                             v-model="props.row.precio" class="entrada-pedido entrada-precio entrada-precio-bloqueada">
                      <q-btn flat dense size="sm" color="primary" icon="expand_more"
                             class="q-ma-none q-pa-none"
                             :disable="!(props.row.precios || []).length"/>
                      <q-menu auto-close v-if="(props.row.precios || []).length">
                        <q-list dense style="min-width: 165px">
                          <q-item-label header class="q-py-xs">Precios del producto</q-item-label>
                          <q-item v-for="opcion in props.row.precios" :key="opcion.etiqueta" clickable
                                  :active="String(props.row.precio) === opcion.valor"
                                  @click="elegirPrecio(props.row, opcion.valor)">
                            <q-item-section>{{ opcion.etiqueta }}</q-item-section>
                            <q-item-section side class="text-weight-bold text-primary">
                              {{ opcion.valor }} Bs
                            </q-item-section>
                          </q-item>
                        </q-list>
                      </q-menu>
                      <q-tooltip>Elegir uno de los precios del producto</q-tooltip>
                    </div>
                  </q-td>
                </template>
                <template v-slot:top-right>
                  <div class="row">
                    <div class="col-1 text-bold flex flex-center">
                      {{ misproductos.length }}
                    </div>
                    <div class="col-11">
                      <q-input outlined dense v-model="filteproducto" placeholder="Buscar pedido">
                        <template v-slot:append>
                          <q-icon name="search"/>
                        </template>
                      </q-input>
                    </div>
                  </div>
                </template>
                <template v-slot:bottom-row>
                  <q-tr>
                    <q-td colspan="100%">
                      <div class="text-subtitle2">Total: {{ total }} Bs.</div>
                      <!--                      <div class="text-subtitle2">Cantidad de pedidos: {{misproductos.length}}</div>-->
                    </q-td>
                  </q-tr>
                </template>
              </q-table>
            </div>
            <div class="col-12 q-mt-sm">
              <q-input dense outlined v-model="coment" label="Comentario"/>
            </div>
            <!-- Lo que mas pidio en los ultimos 4 meses, minimo 5 ventas (ClienteController::masPedidos):
                 doble clic en la fila (o el boton +) lo suma al pedido sin buscarlo. -->
            <div class="col-12 q-mt-sm">
              <div class="row items-center">
                <div class="text-caption text-weight-bold">Lo que más compra <span class="text-grey-7 text-weight-regular">(4 meses, mín. 5 compras<template v-if="masPedidos.pedidos">, {{ masPedidos.pedidos }} ventas facturadas</template>)</span></div>
                <q-spinner v-if="cargandoMasPedidos" size="xs" class="q-ml-sm"/>
                <q-space/>
                <div v-if="masPedidos.productos.length" class="text-caption text-grey-6">Doble clic para agregar</div>
              </div>
              <div v-if="!cargandoMasPedidos && !masPedidos.productos.length" class="text-grey-7 text-caption">Sin productos comprados 5 o más veces en los últimos 4 meses.</div>
              <q-list dense separator bordered class="mas-pedidos rounded-borders" v-if="masPedidos.productos.length">
                <q-item v-for="m in masPedidos.productos" :key="m.cod_prod" dense clickable
                        class="non-selectable" @dblclick="agregarFrecuente(m)">
                  <q-item-section avatar>
                    <q-avatar rounded size="22px" class="foto-producto"
                              :class="m.imagen ? 'cursor-pointer' : ''"
                              @click.stop="verImagen(m)" @dblclick.stop>
                      <img v-if="m.imagen" :src="urlImagen(m.imagen)" alt="">
                      <q-icon v-else name="inventory_2" size="13px" color="grey-6"/>
                    </q-avatar>
                  </q-item-section>
                  <q-item-section>
                    <q-item-label class="text-weight-medium mas-nombre">{{ m.Producto }}</q-item-label>
                    <q-item-label class="mas-detalle text-grey-7">{{ m.cod_prod }} ·
                      <template v-if="m.sugerencia === 'mediana'">mediana <b class="text-deep-orange-8">{{ m.moda }} {{ m.moda_unidad }}</b> (sin moda, {{ m.veces }} compras)</template>
                      <template v-else>moda <b class="text-primary">{{ m.moda }} {{ m.moda_unidad }}</b> ({{ m.moda_veces }} de {{ m.veces }})</template>
                      · últ. {{ m.ultima }}</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-btn round dense unelevated size="xs"
                           :color="enPedido(m) ? 'grey-6' : 'positive'"
                           :icon="enPedido(m) ? 'check' : 'add'"
                           @click.stop="agregarFrecuente(m)" @dblclick.stop>
                      <q-tooltip>{{ enPedido(m) ? 'Ya está en el pedido (sumar 1)' : 'Agregar ' + m.moda + ' ' + m.moda_unidad }}</q-tooltip>
                    </q-btn>
                  </q-item-section>
                </q-item>
              </q-list>
            </div>
            <div class="col-12 q-mt-sm">
              <q-btn @click="enviarpedido" style="width: 100%" label="Realizar pedido" icon="send" color="positive"
                     :loading="loading"/>
            </div>
          </div>

        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="cerrar" color="negative" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="modalpollo" full-width>
      <q-card>
        <q-card-section>
          <div class="text-h6">Pedido Pollo</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row">
            <!-- Del pollo solo se pide la observacion: las cajas/unidades por
                 calibre, el rango, las piezas con su unidad y BS/BS2 quedan
                 comentados.
            <div class="col-6">
              <q-input type="number" dense outlined label="Cja b5" v-model="miproducto.cbrasa5"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Uni b5" v-model="miproducto.ubrasa5"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja b6" v-model="miproducto.cbrasa6"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Uni b6" v-model="miproducto.cubrasa6"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-104(1.5-1.7)" v-model="miproducto.c104"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-104" v-model="miproducto.u104"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-105(1.7-1.9)" v-model="miproducto.c105"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-105" v-model="miproducto.u105"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-106(1.9-2.2)" v-model="miproducto.c106"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-106" v-model="miproducto.u106"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-107(2.2-2.5)" v-model="miproducto.c107"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-107" v-model="miproducto.u107"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-108(2.6-2.7)" v-model="miproducto.c108"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-108" v-model="miproducto.u108"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Cja-109(2.8-2.9)" v-model="miproducto.c109"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="Unid-109" v-model="miproducto.u109"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="Rango Pollo (unidades)" v-model="miproducto.rango"/>
            </div>
            <div class="col-6"></div>

            <div class="col-6">
              <q-input type="number" dense outlined label="ala" v-model="miproducto.ala"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidala" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="cadera" v-model="miproducto.cadera"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidcadera" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="pecho" v-model="miproducto.pecho"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidpecho" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="pi/mu" v-model="miproducto.pie"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidpie" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="filete" v-model="miproducto.filete"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidfilete" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="cuello" v-model="miproducto.cuello"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidcuello" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="hueso" v-model="miproducto.hueso"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidhueso" label="Unidad"/>
            </div>

            <div class="col-6">
              <q-input type="number" dense outlined label="menudencia" v-model="miproducto.menu"/>
            </div>
            <div class="col-6">
              <q-select dense outlined :options="['KG','CJA','U']" v-model="miproducto.unidmenu" label="Unidad"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="BS" v-model="miproducto.bs"/>
            </div>
            <div class="col-6">
              <q-input type="number" dense outlined label="BS2" v-model="miproducto.bs2"/>
            </div>
            -->
            <div class="col-12">
              <q-input type="text" dense outlined label="OBSERVACION" v-model="miproducto.observacion"/>
            </div>


            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Cadera" v-model="miproducto.cadera"/></div>-->
            <!--            <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcadera" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcadera" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcadera" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Pecho" v-model="miproducto.pecho"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpecho" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpecho" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpecho" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Pi/Mu" v-model="miproducto.pie"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpie" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpie" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidpie" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Filete" v-model="miproducto.filete"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidfilete" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidfilete" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidfilete" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Cuello" v-model="miproducto.cuello"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcuello" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcuello" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidcuello" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Hueso" v-model="miproducto.hueso"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidhueso" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidhueso" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidhueso" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="Menud" v-model="miproducto.menu"/></div>-->
            <!--                        <div class="col-7">-->
            <!--              <div class="q-gutter-sm">-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidmenu" val="KG" label="KG" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidmenu" val="CJA" label="CJA" />-->
            <!--                <q-radio size="xs" dense v-model="miproducto.unidmenu" val="U" label="U" />-->
            <!--              </div>-->
            <!--            </div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="bs" v-model="miproducto.bs"/></div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="bs2" v-model="miproducto.bs2"/></div>-->
            <!--            <div class="col-5" ><q-input type="number" dense outlined label="contado" v-model="miproducto.contado"/></div>-->
            <!--            <div class="col-12" ><q-input  dense outlined label="observacion" v-model="miproducto.observacion"/></div>-->
          </div>
        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="cerrar" color="negative" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="modalnormal" full-width>
      <q-card>
        <q-card-section>
          <div class="text-h6">Pedido Normal</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row">
            <div class="col-12">
              <q-input dense outlined label="observacion" v-model="miproducto.observacion"/>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="cerrar" color="negative" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="modalcerdo" full-width>
      <q-card>
        <q-card-section>
          <div class="text-h6">Pedido Cerdo</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row">
            <!-- Ocultos a pedido del cliente: solo usan observacion. Se dejan por si se usan en el futuro.
            <div class="col-4">
              <q-input dense outlined label="precio" v-model="miproducto.pfrial"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="total" v-model="miproducto.total"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="entero" v-model="miproducto.entero"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="desmembre" v-model="miproducto.desmembre"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="corte" v-model="miproducto.corte"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="kilo" v-model="miproducto.kilo"/>
            </div>
            -->
            <div class="col-12">
              <q-input dense outlined label="observacion" v-model="miproducto.observacion"/>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="cerrar" color="negative" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="modalres" full-width>
      <q-card>
        <q-card-section>
          <div class="text-h6">Pedido Res</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row">
            <div class="col-4">
              <q-input dense outlined label="precio" v-model="miproducto.pfrial"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="trozado" v-model="miproducto.trozado"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="entero" v-model="miproducto.entero"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="pierna" v-model="miproducto.pierna"/>
            </div>
            <div class="col-4">
              <q-input dense outlined label="brazo" v-model="miproducto.brazo"/>
            </div>
            <div class="col-12">
              <q-input dense outlined label="observacion" v-model="miproducto.observacion"/>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right" class="bg-white text-teal">
          <q-btn flat label="cerrar" color="negative" v-close-popup/>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Foto del producto en grande (clic en la miniatura del pedido). -->
    <q-dialog v-model="imagenGrande.ver">
      <q-card class="tarjeta-imagen-grande">
        <q-card-section class="row items-center no-wrap q-py-xs q-px-sm">
          <div class="text-weight-bold ellipsis">
            <span class="text-grey-7">{{ imagenGrande.cod_prod }}</span> · {{ imagenGrande.producto }}
          </div>
          <q-space/>
          <q-btn icon="close" flat round dense v-close-popup/>
        </q-card-section>
        <q-img :src="imagenGrande.src" fit="contain" class="imagen-grande" spinner-color="primary"/>
      </q-card>
    </q-dialog>
  </div>
</template>
<script>
import { markRaw } from 'vue'
// Leaflet global, como en Avance: el mapa usa :use-global-leaflet.
import 'leaflet'
import {
  LMap,
  LIcon,
  LTileLayer,
  LMarker,
  LControlLayers,
  LTooltip,
  LPopup,
  LPolyline,
  LPolygon,
  LRectangle,
} from "@vue-leaflet/vue-leaflet";
import "leaflet/dist/leaflet.css";
import {date} from "quasar";

import * as reglasPedido from 'src/utils/reglasPedido.js'
import { avisarFueraHorario } from 'src/utils/horarioPedido.js'
import {comprimirImagen} from 'src/utils/comprimirImagen.js'

const {addToDate} = date
// Los 13 precios del producto en orden: el numero de precio es la posicion + 1.
const CAMPOS_PRECIO = ['Precio', 'Precio_Costo', 'Precio3', 'Precio4', 'Precio5',
  'Precio6', 'Precio7', 'Precio8', 'Precio9', 'Precio10', 'Precio11',
  'Precio12', 'Precio13']


// Dias que entiende filtrarlista: 8 hoy, 0..6 de domingo a sabado, 9 todos.
const DIAS_SEMANA = [
  {label: 'Hoy', value: '8'},
  {label: 'Lunes', value: '1'},
  {label: 'Martes', value: '2'},
  {label: 'Miércoles', value: '3'},
  {label: 'Jueves', value: '4'},
  {label: 'Viernes', value: '5'},
  {label: 'Sábado', value: '6'},
  {label: 'Domingo', value: '0'},
  {label: 'Todos', value: '9'}
]

function diaGuardado() {
  try {
    const guardado = JSON.parse(localStorage.getItem('dia'))
    return DIAS_SEMANA.find(d => guardado && d.value === String(guardado.value)) || DIAS_SEMANA[0]
  } catch (e) {
    return DIAS_SEMANA[0]
  }
}

export default {
  props: {
    // Clientes del Dia (Clientevisita): misma pantalla y mismas reglas del
    // pedido, pero la lista es la del dia de la semana que se elija.
    semana: {type: Boolean, default: false}
  },
  components: {
    LMap,
    LIcon,
    LTileLayer,
    LMarker,
    LPolygon,
    // LControlLayers,
    LTooltip,
    // LPopup,
    // LPolyline,
    // LPolygon,
    // LRectangle,
  },
  data() {
    return {
      diasSemana: DIAS_SEMANA,
      dia: diaGuardado(),
      // Empresa del cliente: sin ella no se puede hacer el pedido.
      empresa: '',
      guardandoEmpresa: false,
      // Fotos del cliente en el dialogo de opciones
      fotos: [],
      cargandoFotos: false,
      subiendoFoto: false,
      fotoACambiar: null,
      borrandoFoto: null,
      clienteBonificacion: null,
      horarios: ['06:00-07:30', '07:30-09:00', '09:00-10:30', '10:30-12:00', 'SEGUNDA VUELTA', 'SE RECOGE'],
      tipopagos: ['CONTADO', 'CREDITO', 'BOLETA ANTERIOR'],
      horario: '',
      coment: '',
      fecha: date.formatDate(new Date(), 'YYYY-MM-DD'),
      fechamenos: date.formatDate(addToDate(new Date(), {days: 0}), 'YYYY-MM-DD'),
      filteproducto: '',
      modalopciones: false,
      modalpedido: false,
      imagenGrande: { ver: false, src: '', producto: '', cod_prod: '' },
      // Precio (1 a 13) del cliente por grupo de productos: { cod_grup: numero }.
      preciosCliente: {},
      modalnormal: false,
      modalpollo: false,
      modalcerdo: false,
      modalres: false,
      center: [-17.970371, -67.112303],
      filter: '',
      zoom: 16,
      mapa: null,
      iconWidth: 25,
      iconHeight: 40,
      zonasFondo: [],
      clientes: [],
      clientes2: [],
      cliente: {},
      productos: [],
      productos2: [],
      // Tipos de producto (Productos > Tipo) y el elegido en el pedido.
      tiposProducto: [],
      tipoFiltro: null,
      masPedidos: {pedidos: 0, productos: []},
      cargandoMasPedidos: false,
      misproductos: [],
      miproducto: {},
      producto: {label: ''},
      userLocation: {},
      pago: '',
      comentario: {},
      fact: '',
      columns: [
        {label: 'Cod_Aut', name: 'Cod_Aut', field: 'Cod_Aut'},
        {label: 'Nombres', name: 'Nombres', field: 'Nombres', align: 'left'},
        {label: 'opcion', name: 'opcion', field: 'opcion'},
      ],
      columnsproducto: [
        {label: 'subtotal', name: 'subtotal', field: 'subtotal'},
        {label: 'cantidad', name: 'cantidad', field: 'cantidad'},
        {label: 'rango', name: 'rango', field: 'rango_kg', align: 'left'},
        {label: 'precio', name: 'precio', field: 'precio', align: 'left'},
        {label: 'cod_prod', name: 'cod_prod', field: 'cod_prod', align: 'left'},
        {label: 'nombre', name: 'nombre', field: 'nombre', align: 'left'},
        {label: 'observacion', name: 'observacion', field: 'observacion', align: 'left'},
      ],
      loading: false,
    };
  },

  created() {
    this.cargarZonasFondo()
    this.listhoy()
    //this.misclientes()
    this.consultamisproductos()
    // this.$q.notify({
    //   message:'aaaa',
    //   color:'red',
    //   icon:'error'
    // })
    this.clientesBonificacion()
  },
  methods: {
    async cargarZonasFondo() {
      try {
        const response = await fetch('https://bsofiafactu.tuprogam.com/api/public/mapa-zona/2')
        const data = await response.json()

        this.zonasFondo = (data.poligonos || [])
          .filter(poligono => Array.isArray(poligono.coordenadas) && poligono.coordenadas.length > 2)
          .map(poligono => ({
            id: poligono.id,
            nombre: poligono.nombre || '',
            color: poligono.color || '#1976d2',
            coordenadas: poligono.coordenadas
              .map(punto => [parseFloat(punto.lat), parseFloat(punto.lng)])
              .filter(punto => !Number.isNaN(punto[0]) && !Number.isNaN(punto[1]))
          }))
          .filter(poligono => poligono.coordenadas.length > 2)
      } catch (error) {
        console.error('No se pudo cargar el mapa de zonas publico', error)
      }
    },
    clientesBonificacion() {
      this.$api.get('cliente', {params: {aprobados: 1}}).then(res => {
        this.clientes2 = []
        res.data.forEach(r => {
          let d = r
          if (this.coordValida(r.Latitud, r.longitud)) {
            d.Latitud = parseFloat(r.Latitud)
            d.longitud = parseFloat(r.longitud)
          } else {
            d.Latitud = 0
            d.longitud = 0
          }

          this.clientes2.push(d)
        })
        // this.clientes2 = [...this.clientes]
        this.clientes2.sort((a, b) => {
          if (a.Nombres < b.Nombres) return -1;
          if (a.Nombres > b.Nombres) return 1;
          return 0;
        });
      })
    },
    modcomentario() {
      console.log(this.comentario)
      this.$api.post('updateComentario', this.comentario).then(res => {
        console.log(res.data)
        this.$q.notify({
          message: 'Modificado Comentario',
          color: 'green',
          icon: 'info'
        })
      })

    },
    // El dia queda guardado: al volver a Clientes del Dia se abre el mismo.
    cambiarDia(valor) {
      try {
        localStorage.setItem('dia', JSON.stringify(valor))
      } catch (e) { /* sin almacenamiento: solo no se recuerda */ }
      this.listhoy()
    },
    listhoy() {
      // this.$q.loading.show()
      this.loading = true
      // 8 = hoy; en modo semana, el dia elegido (0 domingo ... 6 sabado, 9 todos).
      this.$api.post('filtrarlista', {filtradia: this.semana ? this.dia.value : 8}).then(res => {
        console.log(res.data)
        this.clientes = []
        // this.clientes=res.data
        res.data.forEach(r => {
          let d = r
          // if (r.Latitud)
          // console.log(r.Latitud)
          if (this.coordValida(r.Latitud, r.longitud)) {
            // console.log( 'id='+r.Cod_Aut+'  '+(r.Latitud!='' && r.longitud!='' )+' R='+parseFloat(r.Latitud)+'---'+parseFloat(r.longitud))
            d.Latitud = parseFloat(r.Latitud)
            d.longitud = parseFloat(r.longitud)
          } else {
            // console.log( (r.Latitud!='' && r.longitud!='' )+' R='+r.Latitud+'---'+r.longitud)
            d.Latitud = 0
            d.longitud = 0
          }

          this.clientes.push(d)
        })
      }).catch(err => {
        // this.loading=false
        // console.log(err.response)
        // this.$q.loading.hide()
        this.$q.notify({
          message: err.response?.data?.message || err.message,
          color: 'red',
          icon: 'error'
        })
      }).finally(() => {
        this.loading = false
      })
    },
    misclientes() {
      // this.$q.loading.show()
      this.loading = true
      this.$api.get('cliente', {params: {aprobados: 1}}).then(res => {
        console.log(res.data)
        this.clientes = []
        // this.clientes=res.data
        res.data.forEach(r => {
          let d = r
          // if (r.Latitud)
          // console.log(r.Latitud)
          if (this.coordValida(r.Latitud, r.longitud)) {
            // console.log( 'id='+r.Cod_Aut+'  '+(r.Latitud!='' && r.longitud!='' )+' R='+parseFloat(r.Latitud)+'---'+parseFloat(r.longitud))
            d.Latitud = parseFloat(r.Latitud)
            d.longitud = parseFloat(r.longitud)
          } else {
            // console.log( (r.Latitud!='' && r.longitud!='' )+' R='+r.Latitud+'---'+r.longitud)
            d.Latitud = 0
            d.longitud = 0
          }

          this.clientes.push(d)
        })
        // console.log(this.clientes)
        // this.$q.loading.hide()
        this.loading = false
      }).catch(err => {
        // console.log(err.response)
        // this.$q.loading.hide()
        this.loading = false
        this.$q.notify({
          message: err.response?.data?.message || 'No se pudo guardar',
          color: 'red',
          icon: 'error'
        })
      })
    },
    consultamisproductos() {
      this.$api.get('producto').then(res => {
        // console.log(res.data)
        this.productos = []
        // this.productos=res.data
        // Los textos se arman una sola vez y no en el template: la lista tiene
        // cientos de productos y se vuelve a pintar con cada tecla del buscador.
        res.data.forEach(r => {
          let d = r
          if (d.cantidad == null || d.cantidad == undefined) {
            d.cantidad = 0
          }
          d.cod_prod = String(r.cod_prod || '').trim()
          d.Producto = String(r.Producto || '').trim()
          d.codUnid = String(r.codUnid || '').trim()
          d.precioTxt = (parseFloat(r.Precio) || 0).toFixed(2)
          d.aprox = parseFloat(r.precioAprox) || 0
          d.aproxTxt = d.aprox.toFixed(2)
          d.stockTxt = (parseFloat(d.cantidad) || 0).toFixed(2) + ' ' + d.codUnid
          // Lo que queda escrito en el campo al elegir.
          d.label = d.cod_prod + ' · ' + d.Producto
          // El buscador mira codigo, nombre y grupo (cargarGruposPedido): si
          // mirara la linea entera, "23" traeria todo lo que cuesta 23 Bs.
          d.busqueda = this.normalizar(d.cod_prod + ' ' + d.Producto)
          this.productos.push(d)
        })
        this.productos2 = this.productos
        this.cargarGruposPedido()
        // this.producto=this.productos[0]
        // this.$q.loading.hide()
      }).catch(err => {
        // console.log(err.response)
        this.$q.loading.hide()
        this.$q.notify({
          message: err.response.data.message,
          color: 'red',
          icon: 'error'
        })
      })
    },
    enviarpedido() {
      if (this.misproductos.length == 0) {
        this.$q.notify({
          message: 'No tienes productos',
          icon: 'error',
          color: 'red',
          position: 'top'
        })
        return false
      }
      if (this.fact != 'SI' && this.fact != 'NO') {
        this.$q.notify({
          message: 'Debe Marcar Factura',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        return false
      }
      if (this.pago == '' || this.pago == undefined) {
        this.$q.notify({
          message: 'Debe Marcar tipo de pago',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        return false
      }
      if (this.cliente.Id == '61839000' || this.cliente.Id == '0023456' ) {
        if (this.clienteBonificacion == null || this.clienteBonificacion == undefined) {
          this.$q.notify({
            message: 'Debe seleccionar cliente de bonificacion',
            color: 'red',
            icon: 'error',
            position: 'top'
          })
          return false
        }
      } else {
        this.clienteBonificacion = null
      }
      this.dialog = true
      this.$q.dialog({
        title: 'Seguro de enviar pedido',
        color: 'green',
        icon: 'send',
        cancel: true
      }).onOk(data => {
        // this.$q.loading.show()
        this.loading = true
        this.obtenerUbicacion((lat, lng) => this.insertarpedido(lat, lng))
      })
    },
    // Sin callback de error, si el navegador niega o no responde la ubicacion
    // el pedido nunca se enviaba y el boton quedaba cargando. Ahora sigue con
    // 0,0 igual que cuando no hay geolocalizacion.
    obtenerUbicacion(seguir) {
      if (!navigator.geolocation) {
        seguir(0, 0)
        return
      }
      navigator.geolocation.getCurrentPosition(
        pos => seguir(pos.coords.latitude, pos.coords.longitude),
        () => seguir(0, 0),
        {timeout: 10000, maximumAge: 60000}
      )
    },
    clickretornar() {
      this.loading = true
      this.obtenerUbicacion((lat, lng) => this.insertarpedidoestado(lat, lng, 'PARADO', ''))
    },
    clicknopedido() {

      this.$q.dialog({
        title: 'NO PEDIDO',
        message: 'INGRESE ALGUN COMENTARIO?',
        prompt: {
          model: '',
          type: 'text' // optional
        },
        cancel: true,
        persistent: false
      }).onOk(data => {
        this.obtenerUbicacion((lat, lng) => this.insertarpedidoestado(lat, lng, 'NO PEDIDO', data))
      }).onCancel(() => {
        // console.log('>>>> Cancel')
      }).onDismiss(() => {
        // console.log('I am triggered on both OK and Cancel')
      })


    },
    insertarpedidoestado(lat, lng, estado, obs) {
      this.$api.put('pedido/1', {
        idCli: this.cliente.Cod_Aut,
        lat: lat,
        lng: lng,
        estado: estado,
        observacion: obs
      }).then(res => {
        // console.log(res.data)
        // return false
        this.loading = false
        this.modalopciones = false
        this.listhoy()
        //this.misclientes()
      }).catch(err => {
        // console.log(err.response)
        this.loading = false
        this.$q.loading.hide()
        this.$q.notify({
          message: err.response.data.message,
          color: 'red',
          icon: 'error'
        })
      })
    },
    insertarpedido(lat, lng) {
      if (this.fecha == null || this.fecha == undefined || this.fecha == '') {
        this.$q.notify({
          message: 'Debes selecionar una fecha',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        this.loading = false
        return false
      }
      if (this.fact != 'SI' && this.fact != 'NO') {
        this.$q.notify({
          message: 'Debe Marcar Factura',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        this.loading = false
        return false
      }
      if (this.pago == '' || this.pago == undefined) {
        this.$q.notify({
          message: 'Debe Seleccionar tipo pago',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        this.loading = false
        return false
      }
      const sinRango = this.misproductos.find(p => p.con_rango && !(parseFloat(p.rango_kg) > 0))
      if (sinRango) {
        this.$q.notify({
          message: 'Escriba el rango (kg) de ' + sinRango.nombre + ' o apague el switch',
          color: 'red',
          icon: 'error',
          position: 'top'
        })
        this.loading = false
        return false
      }
      this.$api.post('pedido', {
        idCli: this.cliente.Cod_Aut,
        lat: lat,
        lng: lng,
        productos: this.misproductos,
        pago: this.pago,
        fact: this.fact,
        fecha: this.fecha,
        horario: this.horario,
        comentario: this.coment,
        clienteBonificacion: this.clienteBonificacion
      }).then(res => {
        if (res.data && res.data.numero_dia) {
          this.$q.notify({
            message: 'Pedido N° ' + res.data.numero_dia + ' del día guardado',
            color: 'green',
            icon: 'check',
            position: 'top'
          })
        }
        avisarFueraHorario(this.$q, res.data)
        //this.pago=''
        this.fact = ''
        this.horario = ''
        this.coment = ''
        this.modalpedido = false
        this.fecha = date.formatDate(new Date(), 'YYYY-MM-DD')
        this.listhoy()
        this.loading = false
        //this.misclientes()
      }).catch(err => {
        // console.log(err.response)
        // this.$q.loading.hide()
        this.loading = false
        this.$q.notify({
          message: err.response?.data?.message || 'No se pudo guardar',
          color: 'red',
          icon: 'error'
        })
      })
    },
    // Reglas compartidas con Mis pedidos (src/utils/reglasPedido.js).
    esFrial: reglasPedido.esFrial,
    unidadesCaja: reglasPedido.unidadesCaja,
    unidadPorDefecto: reglasPedido.unidadPorDefecto,
    seleccionartipo(m) {
      console.log(m)
      this.miproducto = m
      if (this.miproducto.tipo == 'NORMAL') {
        this.modalnormal = true
      } else if (this.miproducto.tipo == 'POLLO') {
        this.modalpollo = true
      } else if (this.miproducto.tipo == 'CERDO') {
        this.modalcerdo = true
      } else if (this.miproducto.tipo == 'RES') {
        this.modalres = true
      } else {
      }
      // this.$q.dialog({
      //   title: 'Seleccionar tipo',
      //   // message: 'Choose an option:',
      //   options: {
      //     type: 'radio',
      //     model: this.miproducto.tipo,
      //     // inline: true
      //     items: [
      //       { label: 'Normal', value: 'NORMAL', color: 'secondary' },
      //       { label: 'Pollo', value: 'POLLO', color: 'secondary' },
      //       { label: 'Cerdo', value: 'CERDO', color: 'info' },
      //       { label: 'Res', value: 'RES', color: 'accent' }
      //     ]
      //   },
      //   cancel: true,
      //   // persistent: true
      // }).onOk(data => {
      //   // console.log(data)
      //   if (data=='NORMAL'){
      //     this.modalnormal=true
      //     this.miproducto.tipo='NORMAL'
      //   }else if (data=='POLLO'){
      //     this.modalpollo=true
      //     this.miproducto.tipo='POLLO'
      //   }else if (data=='CERDO'){
      //     this.modalcerdo=true
      //     this.miproducto.tipo='CERDO'
      //   }else if (data=='RES'){
      //     this.modalres=true
      //     this.miproducto.tipo='RES'
      //   }else{
      //   }
      // })

    },
    /**
     * Subtotal de una fila del pedido.
     *
     * Hay productos que se piden por bulto pero se cobran por peso (la caja de
     * pollo, el cerdo entero): cuando se toma el pedido todavia no se sabe
     * cuanto pesan, asi que el precio por kilo no sirve para adelantar el
     * monto. Para esos se carga precioAprox -lo que sale aproximadamente cada
     * unidad- y el subtotal se calcula con ese monto, sin que el vendedor
     * tenga que elegir nada. En cero, que es como quedan todos los demas, se
     * multiplica por el precio de siempre.
     */
    // Con factorVenta (Productos) el subtotal es cantidad x factor x precio,
    // ver src/utils/reglasPedido.js.
    calcularSubtotal(fila) {
      return reglasPedido.subtotalLinea(fila)
    },
    agregar(producto) {
      producto.cantidad = (parseFloat(producto.cantidad) || 0) + 1
      producto.subtotal = this.calcularSubtotal(producto)
    },
    quitar(producto, index) {
      if (producto.cantidad == 1) {
        this.misproductos.splice(index, 1);
      } else {
        producto.cantidad = (parseFloat(producto.cantidad) || 0) - 1
        producto.subtotal = this.calcularSubtotal(producto)
      }
    },
    tecleado(e) {
      e.subtotal = this.calcularSubtotal(e)
    },
    // tbproductos guarda 13 precios de venta: Precio es el 1 y Precio_Costo el
    // 2 (el nombre es heredado, no es el costo), despues Precio3..Precio13.
    // Se descartan los que estan en cero; los que tienen el mismo valor salen
    // en una sola opcion con todos sus numeros ("Precio 3 / 8 / 11") para que
    // ninguno desaparezca de la lista.
    listaPrecios(producto) {
      const opciones = []
      CAMPOS_PRECIO.forEach((campo, indice) => {
        const valor = parseFloat(producto[campo])
        if (!valor || isNaN(valor)) return
        const texto = valor.toFixed(2)
        const repetida = opciones.find(o => o.valor === texto)
        if (repetida) repetida.numeros.push(indice + 1)
        else opciones.push({numeros: [indice + 1], valor: texto})
      })
      return opciones.map(o => ({etiqueta: 'Precio ' + o.numeros.join(' / '), valor: o.valor}))
    },
    elegirPrecio(fila, valor) {
      fila.precio = valor
      this.tecleado(fila)
    },
    agregarpedido() {
      if (this.producto.Producto == undefined) {
        this.$q.notify({
          message: "No seleccionaste productos",
          color: "red",
          icon: "error"
        })
        return false
      }
      // console.log(this.cliente)
      this.misproductos.unshift({
        trozado: '',
        pierna: '',
        brazo: '',
        total: '',
        entero: '',
        desmembre: '',
        corte: '',
        kilo: '',
        observacion: '',
        cbrasa5: '',
        ubrasa5: '',
        bsbrasa5: '',
        obsbrasa5: '',
        cbrasa6: '',
        cubrasa6: '',
        bsbrasa6: '',
        obsbrasa6: '',
        c104: '',
        u104: '',
        bs104: '',
        obs104: '',
        c105: '',
        u105: '',
        bs105: '',
        obs105: '',
        c106: '',
        u106: '',
        bs106: '',
        obs106: '',
        c107: '',
        u107: '',
        bs107: '',
        obs107: '',
        c108: '',
        u108: '',
        bs108: '',
        obs108: '',
        c109: '',
        u109: '',
        bs109: '',
        obs109: '',
        rango: '',
        ala: '',
        bsala: '',
        obsala: '',
        cadera: '',
        bscadera: '',
        obscadera: '',
        pecho: '',
        bspecho: '',
        obspecho: '',
        pie: '',
        bspie: '',
        obspie: '',
        filete: '',
        bsfilete: '',
        obsfilete: '',
        cuello: '',
        bscuello: '',
        obscuello: '',
        hueso: '',
        bshueso: '',
        obshueso: '',
        menu: '',
        bsmenu: '',
        obsmenu: '',
        unidala: 'KG',
        unidcadera: 'KG',
        unidpecho: 'KG',
        unidpie: 'KG',
        unidfilete: 'KG',
        unidcuello: 'KG',
        unidhueso: 'KG',
        unidmenu: 'KG',
        bs: '',
        bs2: '',
        contado: '',
        pfrial: '',
        // Switch "Rango" de la linea y su peso (tbpedidos.rango_kg).
        con_rango: false,
        rango_kg: null,
        tipo: this.producto.tipo,
        tipo_nombre: this.producto.tipo_nombre,
        tipo_color: this.producto.tipo_color,
        nombre: this.producto.Producto,
        cod_prod: this.producto.cod_prod,
        codUnid: this.producto.codUnid,
        cod_grup: this.producto.cod_grup,
        // Solo los productos por caja eligen unidad; por defecto se piden en
        // kilos, salvo el cerdo y el frial, que se piden por unidad.
        caja: this.unidadPorDefecto(this.producto),
        // Arranca con el precio que el cliente tiene para el grupo del
        // producto (Clientes > Precios); se puede cambiar por otro de la lista.
        precio: this.precioDelCliente(this.producto),
        precios: this.listaPrecios(this.producto),
        // Si el producto lo trae, el subtotal sale de este monto y no del
        // precio por kilo.
        precioAprox: parseFloat(this.producto.precioAprox) || 0,
        // 1 unidad pedida = factorVenta en la unidad del precio (1 tocino = 0.150 kg).
        factorVenta: parseFloat(this.producto.factorVenta) || 0,
        cantidad: 1,
        subtotal: '0.00'
      })
      this.misproductos[0].subtotal = this.calcularSubtotal(this.misproductos[0])
      this.producto = {label: ''} //comentarpedido
    },
    enPedido(m) {
      return this.misproductos.some(p => p.cod_prod === String(m.cod_prod || '').trim())
    },
    // Boton de "Lo que mas pide": agrega el producto como si se eligiera en el
    // buscador; si ya esta en el pedido le suma 1 (si se pide por cantidad).
    agregarFrecuente(m) {
      const cod = String(m.cod_prod || '').trim()
      const linea = this.misproductos.find(p => p.cod_prod === cod)
      if (linea) {
        if (linea.tipo == 'NORMAL' || linea.precioAprox > 0 || linea.codUnid == 'CAJA') {
          this.agregar(linea)
          this.$q.notify({message: 'Sumado 1 a ' + linea.Producto + ' (' + linea.cantidad + ')', color: 'positive', icon: 'add_circle', timeout: 1500})
        } else {
          this.$q.notify({message: 'Ya está en el pedido, cargue las piezas en la línea', color: 'orange', icon: 'info'})
        }
        return
      }
      const producto = this.productos2.find(p => p.cod_prod === cod)
      if (!producto) {
        this.$q.notify({message: 'El producto ' + cod + ' no está disponible', color: 'red', icon: 'error'})
        return
      }
      this.producto = producto
      this.agregarpedido()
      // Entra con la cantidad y la unidad de su moda de compra (ej. 100 KG de
      // alas), solo en las lineas que se piden por cantidad; pollo, cerdo y
      // res por piezas siguen cargandose en su dialogo.
      const nueva = this.misproductos[0]
      if (nueva && nueva.cod_prod === cod && parseFloat(m.moda) > 0 &&
        (nueva.tipo == 'NORMAL' || nueva.precioAprox > 0 || nueva.codUnid == 'CAJA')) {
        nueva.cantidad = parseFloat(m.moda)
        if (m.moda_caja && this.unidadesCaja(nueva).includes(m.moda_caja)) nueva.caja = m.moda_caja
        nueva.subtotal = this.calcularSubtotal(nueva)
      }
      if (nueva && nueva.cod_prod === cod) {
        const cant = parseFloat(nueva.cantidad) > 0 ? ' (' + nueva.cantidad + ' ' + (nueva.caja || m.moda_unidad || '') + ')' : ''
        this.$q.notify({message: 'Agregado ' + producto.Producto + cant, color: 'positive', icon: 'add_circle', timeout: 1500})
      }
    },
    // Graba solo la empresa del cliente y la deja al dia en la lista.
    guardarEmpresa() {
      const empresa = String(this.empresa || '').trim()
      if (!empresa) {
        this.$q.notify({type: 'negative', message: 'Escriba la empresa del cliente'})
        return
      }
      const cliente = this.cliente
      this.guardandoEmpresa = true
      this.$api.put('cliente/' + cliente.Cod_Aut + '/empresa', {Empresa: empresa}).then(res => {
        cliente.Empresa = res.data.Empresa
        if (this.cliente === cliente) this.empresa = res.data.Empresa
        this.$q.notify({type: 'positive', message: 'Empresa guardada'})
      }).catch(err => {
        this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo guardar la empresa'})
      }).finally(() => {
        this.guardandoEmpresa = false
      })
    },
    clickpedido() {
      // Sin empresa guardada no se hace el pedido.
      if (!this.tieneEmpresa || this.empresaCambiada) {
        this.$q.notify({type: 'warning', message: 'Primero llene y guarde la empresa del cliente'})
        return
      }
      this.clienteBonificacion = null
      this.coment = ''
      this.horario = ''
      this.pago = ''
      this.modalopciones = false
      this.modalpedido = true
      this.misproductos = []
      this.cargarPreciosCliente()
      this.cargarMasPedidos()
      if (this.cliente.Id == '61839000' || this.cliente.Id == '0023456') {
        this.pago = 'CREDITO'
        this.fact = 'NO'
      } else {
        // Ya marcado: credito si el cliente acepta credito (las bajas siempre), si no contado.
        this.pago = reglasPedido.pagoPorDefecto(this.cliente)
        this.fact = ''
      }

    },
    // Que precio (1 a 13) le toca al cliente en cada grupo; sin cargar, el 1.
    cargarPreciosCliente() {
      this.preciosCliente = {}
      const cliente = this.cliente.Cod_Aut
      if (!cliente) return
      this.$api.get('cliente/' + cliente + '/precios').then(res => {
        if (cliente !== this.cliente.Cod_Aut) return
        const mapa = {}
        ;(res.data || []).forEach(p => { mapa[String(p.cod_grup).trim()] = Number(p.precio) || 1 })
        this.preciosCliente = mapa
      }).catch(() => {
        // Sin los precios del cliente el pedido sigue con el precio 1.
      })
    },
    /**
     * El precio del producto que corresponde al cliente segun el grupo. Si
     * ese precio esta vacio o en cero en el producto, el precio 1.
     */
    precioDelCliente(producto) {
      const numero = this.preciosCliente[String(producto.cod_grup || '').trim()] || 1
      const valor = parseFloat(producto[CAMPOS_PRECIO[numero - 1]])
      return (valor > 0 ? valor : parseFloat(producto.Precio) || 0).toFixed(2)
    },
    clickopciones(cliente) {
      this.modalopciones = true
      this.cliente = cliente
      this.empresa = String(cliente.Empresa || '').trim()
      this.comentario = {}
      this.cargarFotos()

      this.$api.post('comentario', {ci: this.cliente.Id}).then(res => {
        //console.log(res.data)
        this.comentario = res.data
      })
    },
    cargarMasPedidos() {
      const cliente = this.cliente.Cod_Aut
      this.masPedidos = {pedidos: 0, productos: []}
      this.cargandoMasPedidos = true
      this.$api.get('cliente/' + cliente + '/mas-pedidos').then(res => {
        if (cliente === this.cliente.Cod_Aut) this.masPedidos = {pedidos: res.data.pedidos || 0, productos: res.data.productos || []}
      }).catch(() => {}).finally(() => {
        if (cliente === this.cliente.Cod_Aut) this.cargandoMasPedidos = false
      })
    },
    // La lista del mapa trae solo las URLs; aqui se piden con su id para poder cambiarlas o borrarlas.
    cargarFotos() {
      const cliente = this.cliente.Cod_Aut
      this.fotos = (this.cliente.fotografias || []).map((url, i) => ({id: 'f' + i, url, temporal: true}))
      this.cargandoFotos = true
      this.$api.get('cliente-photos', {params: {cliente_id: cliente}}).then(res => {
        if (cliente === this.cliente.Cod_Aut) this.fotos = res.data || []
      }).catch(() => {
        this.$q.notify({type: 'negative', message: 'No se pudieron cargar las fotos'})
      }).finally(() => {
        this.cargandoFotos = false
      })
    },
    // foto: la que se reemplaza; null para agregar una nueva.
    elegirFoto(foto) {
      if (foto && foto.temporal) return
      this.fotoACambiar = foto ? foto.id : null
      this.$refs.fotoInput.click()
    },
    async fotoElegida(e) {
      const archivo = (e.target.files || [])[0]
      e.target.value = ''
      if (!archivo) return
      const cliente = this.cliente.Cod_Aut
      const anterior = this.fotoACambiar
      this.subiendoFoto = true
      try {
        // Se achica antes de subir: del celular llega de varios MB.
        const fd = new FormData()
        fd.append('cliente_id', cliente)
        fd.append('photos[]', await comprimirImagen(archivo))
        await this.$api.post('cliente-photos', fd, {headers: {'Content-Type': 'multipart/form-data'}})
        // Cambiar = subir la nueva y recien entonces borrar la anterior.
        if (anterior) await this.$api.delete('cliente-photos/' + anterior)
        this.$q.notify({type: 'positive', message: anterior ? 'Foto cambiada' : 'Foto agregada'})
      } catch (err) {
        this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo guardar la foto'})
      } finally {
        this.subiendoFoto = false
        this.fotoACambiar = null
        if (cliente === this.cliente.Cod_Aut) await this.refrescarFotos()
      }
    },
    borrarFoto(foto) {
      if (foto.temporal) return
      this.$q.dialog({title: 'Eliminar foto', message: '¿Eliminar esta foto del cliente?', cancel: true}).onOk(() => {
        this.borrandoFoto = foto.id
        this.$api.delete('cliente-photos/' + foto.id).then(() => {
          this.refrescarFotos()
        }).catch(err => {
          this.$q.notify({type: 'negative', message: err.response?.data?.message || 'No se pudo eliminar la foto'})
        }).finally(() => {
          this.borrandoFoto = null
        })
      })
    },
    // Recarga las fotos del dialogo y deja al dia la lista del cliente (mapa y tabla).
    async refrescarFotos() {
      const res = await this.$api.get('cliente-photos', {params: {cliente_id: this.cliente.Cod_Aut}}).catch(() => null)
      if (!res) return
      this.fotos = res.data || []
      this.cliente.fotografias = this.fotos.map(f => f.url)
      this.cliente.fotos_count = this.fotos.length
    },
    ubicacion(e) {
      // console.log(e.latlng)
      if (e.latlng != undefined)
        this.center = [e.latlng.lat, e.latlng.lng]
    },
    async getCentro() {
      this.center = [-17.970371, -67.112303]
      // check if API is supported
      // if (navigator.geolocation) {
      //   // get  geolocation
      //   navigator.geolocation.getCurrentPosition(pos => {
      //     // set user location
      //     this.center = [
      //       pos.coords.latitude,
      //       pos.coords.longitude
      //     ]
      //   });
      // }
    },
    async getUserPosition() {
      this.loading = true
      this.center = [0, 0]
      // check if API is supported
      if (navigator.geolocation) {
        // get  geolocation
        await navigator.geolocation.getCurrentPosition(pos => {
          // set user location
          this.center = [
            pos.coords.latitude,
            pos.coords.longitude
          ]
        });
      }
      this.loading = false
    },
    clickclientes(c) {
      // Un cliente con coordenadas mal cargadas no mueve el mapa.
      if (this.coordValida(c.Latitud, c.longitud)) this.center = [Number(c.Latitud), Number(c.longitud)]
    },
    // Chip de tipo del dialogo del pedido; el mismo chip otra vez lo quita.
    elegirTipo(id) {
      this.tipoFiltro = this.tipoFiltro === id ? null : id
      this.productos = this.productosDelTipo()
    },
    productosDelTipo() {
      if (!this.tipoFiltro) return this.productos2
      return this.productos2.filter(p => Number(p.tipo_producto_id) === this.tipoFiltro)
    },
    // El nombre del grupo entra al texto del buscador: escribir "frial" trae
    // todo el grupo FRIAL aunque el producto no lo diga en su nombre.
    cargarGruposPedido() {
      this.$api.get('filtrosProducto').then(res => {
        const nombres = {}
        ;(res.data.grupos || []).forEach(g => { nombres[String(g.value).trim()] = g.label })
        this.productos2.forEach(p => {
          p.grupoNombre = nombres[String(p.cod_grup || '').trim()] || ''
          p.busqueda = this.normalizar(p.cod_prod + ' ' + p.Producto + ' ' + p.grupoNombre)
        })
      }).catch(() => {})
    },
    filterFn(val, update) {
      const texto = this.normalizar(val).trim()
      if (texto === '') {
        update(() => {
          this.productos = this.productosDelTipo()
        })
        return
      }

      update(() => {
        // Palabra por palabra: "pollo entero" encuentra igual aunque en el
        // nombre del producto esas dos palabras no esten pegadas ni en ese orden.
        const terminos = texto.split(/\s+/)
        const encontrados = this.productosDelTipo().filter(p => terminos.every(t => p.busqueda.indexOf(t) > -1))
        // El que empieza con el codigo tecleado va arriba: el vendedor que se
        // sabe el codigo lo escribe y lo quiere en la primera fila. El sort es
        // estable, asi que el resto conserva el orden por stock del backend.
        const codigo = texto.split(/\s+/)[0]
        encontrados.sort((a, b) => {
          return (a.cod_prod.toLowerCase().startsWith(codigo) ? 0 : 1) -
                 (b.cod_prod.toLowerCase().startsWith(codigo) ? 0 : 1)
        })
        this.productos = encontrados
      })
    },
    /** Sin tildes y en minusculas, para que "pollito" encuentre "POLLITO". */
    normalizar(texto) {
      return String(texto == null ? '' : texto)
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
    },
    /** Las fotos se sirven desde public/, no desde /api. */
    urlImagen(ruta) {
      return String(this.$url || '').replace(/api\/?$/, '') + ruta
    },
    verImagen(p) {
      if (!p || !p.imagen) return
      this.imagenGrande = { ver: true, src: this.urlImagen(p.imagen), producto: p.Producto, cod_prod: p.cod_prod }
    },
    onReady(mapObject) {
      this.mapa = markRaw(mapObject)
      // El contenedor puede no tener su tamaño final al montar: sin esto
      // Leaflet calcula las teselas con un mapa de 0 px.
      setTimeout(() => {
        mapObject.invalidateSize()
        mapObject.locate()
      }, 200)
    },
    onLocationFound(location) {
      const { lat, lng } = location.latlng || {}
      if (this.coordValida(lat, lng)) this.center = [lat, lng]
    },
    log(a) {
      console.log(a);
    },
    /** Lat/lng numericas y dentro de rango; con NaN o fuera de rango Leaflet se rompe. */
    coordValida(lat, lng) {
      if (lat === null || lat === undefined || lng === null || lng === undefined) return false
      if (String(lat).trim() === '' || String(lng).trim() === '') return false
      const la = Number(String(lat).trim())
      const lo = Number(String(lng).trim())
      return Number.isFinite(la) && Number.isFinite(lo) && Math.abs(la) <= 90 && Math.abs(lo) <= 180
    },
    changeIcon() {
      this.iconWidth += 2;
      if (this.iconWidth > this.iconHeight) {
        this.iconWidth = Math.floor(this.iconHeight / 2);
      }
    },
  },
  computed: {
    // La empresa grabada del cliente (la que vale para dejar hacer el pedido).
    tieneEmpresa() {
      return String(this.cliente.Empresa || '').trim() !== ''
    },
    // Lo escrito en el modal todavia no se guardo.
    empresaCambiada() {
      return String(this.empresa || '').trim() !== String(this.cliente.Empresa || '').trim()
    },
    // Contado / Credito / Boleta anterior segun el cliente.
    tiposPago() {
      return reglasPedido.tiposPago(this.cliente)
    },
    // El pedido se entrega al dia siguiente; el backend guarda la misma fecha.
    fechaEntrega() {
      if (!this.fecha) return ''
      return date.formatDate(addToDate(new Date(this.fecha + 'T00:00:00'), {days: 1}), 'DD/MM/YYYY')
    },
    resumen() {
      const resumen = {pedido: 0, nopedido: 0, parado: 0, total: 0, efectividad: 0};
      this.clientes.forEach(c => {
        if (c.tipo === 'PEDIDO') resumen.pedido++;
        else if (c.tipo === 'NO PEDIDO') resumen.nopedido++;
        else if (c.tipo === 'PARADO') resumen.parado++;
      });
      // resumen.total = this.clientes.length;
      resumen.total = this.clientes.filter(c => c.Id !== '61839000' && c.Id !== '0023456').length;
      if (resumen.total > 0) {
        resumen.efectividad = ((resumen.pedido / resumen.total) * 100).toFixed(1);
      }
      return resumen;
    },
    // iconUrl() {
    //   return `https://placekitten.com/25/40`;
    // },
    // iconSize() {
    //   return [this.iconWidth, this.iconHeight];
    // },
    total() {
      let total = 0
      this.misproductos.forEach(r => {
        total += parseFloat(r.subtotal)
      })
      return total.toFixed(2)
    }
  },
};
</script>
<style lang="sass">
.entrada-pedido
  border: 1px solid rgba(0, 0, 0, 0.24)
  border-radius: 4px
  font-size: 14px
  padding: 2px 4px
  text-align: right

.entrada-cantidad
  width: 5em
  -moz-appearance: textfield
  &::-webkit-outer-spin-button, &::-webkit-inner-spin-button
    -webkit-appearance: none
    margin: 0

.entrada-caja
  text-align: left
  background: white

// En el celular los chips de tipo se deslizan en vez de partir la fila.
.tipos-pedido
  overflow-x: auto

.lista-productos
  max-height: 60vh

.opcion-producto
  min-height: 42px
  padding: 3px 8px

  .opcion-foto
    min-width: 34px
    padding-right: 8px

  .opcion-precio
    align-items: flex-end
    padding-left: 8px

.foto-producto
  border: 1px solid rgba(0, 0, 0, 0.12)
  background: #fafafa

.foto-visita
  width: 110px

.nombre-producto
  /* Nombre completo sin "...": baja a otra linea con interlineado corto */
  white-space: normal
  word-break: break-word
  line-height: 0.9

.cod-producto
  font-family: monospace
  font-weight: 600
  color: #1976d2

.entrada-precio
  width: 4em

.entrada-precio-bloqueada
  background-color: #f0f0f0
  color: rgba(0, 0, 0, 0.7)
  cursor: pointer
  pointer-events: none

.my-sticky-header-table
  /* height or max-height is important */
  height: 450px

  .q-table__top,
  .q-table__bottom,
  thead tr:first-child th
    /* bg color is important for th; just specify one */
    background-color: white

  thead tr th
    position: sticky
    z-index: 1

  thead tr:first-child th
    top: 0

  /* this is when the loading indicator appears */

  &.q-table--loading thead tr:last-child th
    /* height of all previous header rows */
    top: 48px

.zona-tooltip
  background: rgba(255,255,255,0.9)
  border: 1px solid rgba(0,0,0,0.12)
  border-radius: 6px
  box-shadow: 0 1px 4px rgba(0,0,0,0.18)
  color: #1f2937
  font-size: 11px
  font-weight: 700
  padding: 3px 7px

.zona-tooltip:before
  display: none

.mas-pedidos
  max-height: 170px
  overflow-y: auto

  .q-item
    min-height: 0
    padding: 2px 6px

  .q-item__section--avatar
    min-width: 0
    padding-right: 6px

  .q-item__label + .q-item__label
    margin-top: 0

  .mas-nombre
    font-size: 11.5px
    line-height: 1.15

  .mas-detalle
    font-size: 10.5px
    line-height: 1.1

// Foto del producto en grande
.tarjeta-imagen-grande
  width: 92vw
  max-width: 640px

.imagen-grande
  height: 75vh
  max-height: 640px
  background: #fff
</style>
