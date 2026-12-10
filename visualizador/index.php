<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Sistema Cubilab3D</title>
    <link rel="stylesheet" href="../assets/css/visualizador.css">
</head>

<body>

    <form id="palletForm" class="main-form">

        <!--|--------------------------------------------------------------------------
        || PANEL IZQUIERDO - CONFIGURACIÓN DE PRODUCTO Y CAJAS
        |---------------------------------------------------------------------------->
        <div class="form-panel form-panel-left">

            <h1>🚛 CubiLab3D v5.0</h1>

            <div class="section-title">Tipo de Distribución</div>
            <div class="form-group">
                <label for="tipo_distribucion">Estrategia de Empaque</label>
                <select id="tipo_distribucion" required>
                    <option value="">-- Seleccionar distribución --</option>
                    <option value="horizontal">Horizontal Pack (Funcional)</option>
                    <option value="rectangular">Rectangular Pack (Funcional)</option>
                    <option value="doubleline">Double Line Pack (Funcional)</option>
                </select>
            </div>

            <div class="section-title">Datos del Producto</div>
            <div class="form-group">
                <label>Descripcion del producto</label>
                <input type="text" id="descripcion_producto" >
            </div>
            <div class="form-group">
                <label>Peso del producto (kg)</label>
                <input type="number" id="peso_producto" step="0.01" min="0" >
            </div>
            <div class="form-group">
                <label>Largo del producto(cm)</label>
                <input type="number" id="largo_producto" >
            </div>
            <div class="form-group">
                <label>Ancho del producto(cm)</label>
                <input type="number" id="ancho_producto" >
            </div>
            <div class="form-group">
                <label>Alto del producto(cm)</label>
                <input type="number" id="alto_producto" >
            </div>
            <div class="form-group">
                <label>Cantidad de productos</label>
                <input type="number" id="cantidad_producto" min="1" value="1" >
            </div>

            <div class="section-title">Caja Interna</div>
            <div class="form-group">
                <label>Unidades por caja interna</label>
                <input type="number" id="cantidad_por_caja_interna" min="1" value="1">
            </div>
            <div class="form-group">
                <label>Largo caja interna (cm)</label>
                <input type="number" id="caja_interna_largo" >
            </div>
            <div class="form-group">
                <label>Ancho caja interna (cm)</label>
                <input type="number" id="caja_interna_ancho" >
            </div>
            <div class="form-group">
                <label>Alto caja interna (cm)</label>
                <input type="number" id="caja_interna_alto" >
            </div>
            <div class="form-group">
                <label>Peso empaque interno vacío (kg)</label>
                <input type="number" id="peso_empaque_interno" step="0.01" min="0" value="0">
            </div>
            <div class="form-group">
                <label>Peso caja interna llena (kg)</label>
                <input type="number" id="peso_caja_interna_llena" step="0.01" min="0" readonly>
            </div>

            <div class="section-title">Caja Master</div>
            <div class="form-group">
                <label for="caja_tipo">Tipo de caja</label>
                <select id="caja_tipo">
                    <option value="cajaEstand1">Estandar No1 (60x40x30)</option>
                    <option value="cajaEstand2">Estandar No2 (60x40x20)</option>
                    <option value="cajaEstand3">Estandar No3 (40x30x30)</option>
                    <option value="cajaEstand4">Estandar No4 (30x20x20)</option>
                    <option value="manual">Ingresar medidas manual</option>
                </select>
            </div>
            <div id="caja_predefinida">
                <div class="form-group">
                    <label>Largo(cm)</label>
                    <input type="number" id="caja_largo" readonly>
                </div>
                <div class="form-group">
                    <label>Ancho(cm)</label>
                    <input type="number" id="caja_ancho" readonly>
                </div>
                <div class="form-group">
                    <label>Alto(cm)</label>
                    <input type="number" id="caja_alto" readonly>
                </div>
                <div class="form-group">
                    <label>Peso caja vacia (kg)</label>
                    <input type="number" id="caja_peso" step="0.01" min="0" readonly>
                </div>
                <div class="form-group">
                    <label>Peso maximo soportado (kg)</label>
                    <input type="number" id="carga_maxima" readonly>
                </div>
                <div class="form-group">
                    <label>Cajas internas por caja master</label>
                    <input type="number" id="cantidad_cajas_internas_por_master" min="1" value="1">
                </div>
            </div>
            <div id="caja_manual" style="display:none;">
                <div class="form-group">
                    <label>Largo manual(cm)</label>
                    <input type="number" id="caja_largo_manual" min="1">
                </div>
                <div class="form-group">
                    <label>Ancho manual(cm)</label>
                    <input type="number" id="caja_ancho_manual" min="1">
                </div>
                <div class="form-group">
                    <label>Alto manual(cm)</label>
                    <input type="number" id="caja_alto_manual" min="1">
                </div>
                <div class="form-group">
                    <label>Peso caja vacia manual (kg)</label>
                    <input type="number" id="caja_peso_manual" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label>Peso maximo soportado manual (kg)</label>
                    <input type="number" id="carga_maxima_manual" min="1">
                </div>
                <div class="form-group">
                    <label>Cajas internas por caja master</label>
                    <input type="number" id="cantidad_cajas_internas_por_master" min="1" value="1">
                </div>
            </div>

        </div>

        <!--|--------------------------------------------------------------------------
        || PANEL CENTRAL - RESULTADOS Y VISUALIZACION 3D
        |---------------------------------------------------------------------------->
        <div class="form-panel form-panel-center">

            <div id="resultado" class="resultado">
                Esperando cálculo...
            </div>

            <main class="viewer">
                <div id="renderArea"></div>
            </main>

        </div>

        <!--|--------------------------------------------------------------------------
        || PANEL DERECHO - PALLET Y CONTENEDOR
        |---------------------------------------------------------------------------->
        <div class="form-panel form-panel-right">

            <div class="section-title">Datos del Pallet</div>
            <div class="form-group">
                <label>Tipo de pallet</label>
                <select id="tipo_pallet">
                    <option value="europeo">Pallet Europeo (120 x 80)</option>
                    <option value="estandar">Pallet Estándar (120 x 100)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Largo (cm)</label>
                <input type="number" id="pallet_largo" readonly>
            </div>
            <div class="form-group">
                <label>Ancho (cm)</label>
                <input type="number" id="pallet_ancho" readonly>
            </div>
            <div class="form-group">
                <label>Altura del pallet (cm)</label>
                <input type="number" id="pallet_alto" readonly>
            </div>
            <div class="form-group">
                <label>Peso del pallet (kg)</label>
                <input type="number" id="pallet_peso" readonly>
            </div>
            <div class="form-group">
                <label>Capacidad de carga (kg)</label>
                <input type="number" id="pallet_capacidad" readonly>
            </div>
            <div class="form-group">
                <label>Carga adicional apilable (kg)</label>
                <input type="number" id="pallet_apilado" readonly>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="exceder_peso">
                <label for="exceder_peso">Exceder límite estándar de peso(1000kg a 1500 kg)</label>
            </div>
            <div class="form-group checkbox-group">
                <input type="checkbox" id="exceder_altura">
                <label for="exceder_altura">Exceder limite estandar de altura 1.50mts (usar altura maxima permitida para el pallet)</label>
            </div>

            <div class="section-title">Datos del Contenedor</div>
            <div class="form-group">
                <label>Tipos de contenedor</label>
                <select id="tipo_contenedor">
                    <option value="estandar20">Contenedor 20'</option>
                    <option value="estandar40">Contenedor 40'</option>
                </select>
            </div>
            <label>Medidas Internas del Contenedor</label>
            <div class="form-group">
                <label>Largo container(mt)</label>
                <input type="number" id="int_container_largo" readonly>
            </div>
            <div class="form-group">
                <label>Ancho container(mt)</label>
                <input type="number" id="int_container_ancho" readonly>
            </div>
            <div class="form-group">
                <label>Alto container(mt)</label>
                <input type="number" id="int_container_alto" readonly>
            </div>
            <label>Medidas externas del contenedor</label>
            <div class="form-group">
                <label>Largo container(mt)</label>
                <input type="number" id="ext_container_largo" readonly>
            </div>
            <div class="form-group">
                <label>Ancho container(mt)</label>
                <input type="number" id="ext_container_ancho" readonly>
            </div>
            <div class="form-group">
                <label>Alto container(mt)</label>
                <input type="number" id="ext_container_alto" readonly>
            </div>
            <div class="form-group">
                <label>Volumen contenedor (m³)</label>
                <input type="number" id="contenedor_volumen" readonly>
            </div>
            <div class="form-group">
                <label>Peso máximo contenedor (kg)</label>
                <input type="number" id="contenedor_peso" readonly>
            </div>
            <div class="form-group">
                <label>Tara contenedor (kg)</label>
                <input type="number" id="contenedor_tara" readonly>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="mostrar_contenedor" checked>
                <label for="mostrar_contenedor">Mostrar contenedor</label>
            </div>

            <button type="submit" class="btn">
                Previsualizar Pallet
            </button>
            <button type="button" id="limpiar-formulario" class="btn btn-secondary">
                Limpiar formulario
            </button>

        </div>

    </form>

    <script type="module" src="../assets/js/app.js"></script>

</body>
<script type="importmap">
    {
  "imports": {
    "three": "https://unpkg.com/three@0.179.1/build/three.module.js"
  }
}
</script>

</html>
