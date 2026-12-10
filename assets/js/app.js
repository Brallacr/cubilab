import * as THREE from 'https://unpkg.com/three@0.179.1/build/three.module.js';
import { OrbitControls } from 'https://unpkg.com/three@0.179.1/examples/jsm/controls/OrbitControls.js';

//|--------------------------------------------------------------------------
//| CONFIGURACIÓN
//|--------------------------------------------------------------------------
const DEBUG = false;

//|--------------------------------------------------------------------------
//| CONSTANTES DE DATOS
//|--------------------------------------------------------------------------
const cajas = {
    cajaEstand1: {
        largo: 60,
        ancho: 40,
        alto: 30,
        peso: 1.05,
        cargaMaxima: 35,
        volCm3: 72000
    },
    cajaEstand2: {
        largo: 60,
        ancho: 40,
        alto: 20,
        peso: 0.88,
        cargaMaxima: 30,
        volCm3: 48000
    },
    cajaEstand3: {
        largo: 40,
        ancho: 30,
        alto: 30,
        peso: 0.71,
        cargaMaxima: 25,
        volCm3: 36000
    },
    cajaEstand4: {
        largo: 30,
        ancho: 20,
        alto: 20,
        peso: 0.34,
        cargaMaxima: 15,
        volCm3: 12000
    }
};

const pallets = {
    europeo: {
        largo: 120,
        ancho: 80,
        alto: 14.4,
        alturaMaxima: 20,
        peso: 25,
        capacidad: 1500,
        apilado: 4000
    },
    estandar: {
        largo: 120,
        ancho: 100,
        alto: 14.4,
        alturaMaxima: 20,
        peso: 30,
        capacidad: 1500,
        apilado: 4500
    }
};

const contenedores = {
    estandar20: {
        categoria: "estandar",
        medidaExt: {
            ancho: 2.44,
            alto: 2.59,
            largo: 6.06
        },
        medidaInt:{
            ancho: 2.39,
            alto: 2.49,
            largo: 5.96
        },
        volumen: 33.1,
        peso: 26000,
        tara: 2200
    },
    estandar40: {
        categoria: "estandar",
        medidaExt: {
            ancho: 2.44,
            alto: 2.59,
            largo: 12.19
        },
        medidaInt:{
            ancho: 2.39,
            alto: 2.49,
            largo: 12.09
        },
        volumen: 67.5,
        peso: 28750,
        tara: 3800
    }
};

//|--------------------------------------------------------------------------
//| ESTADO DE LA APLICACIÓN
//|--------------------------------------------------------------------------
let scene;
let camera;
let renderer;
let controls;

let grupoCajas = null;
let palletGroup = null;
let containerGroup = null;
let lastData = null;

//|--------------------------------------------------------------------------
//| ACTUALIZACIÓN DE FORMULARIOS
//|--------------------------------------------------------------------------

function actualizarDatosPallet() {
    const tipo = document.getElementById('tipo_pallet').value;
    const pallet = pallets[tipo];
    const excederPeso = document.getElementById('exceder_peso').checked;
    const excederAltura = document.getElementById('exceder_altura').checked;

    document.getElementById('pallet_largo').value = pallet.largo;
    document.getElementById('pallet_ancho').value = pallet.ancho;
    document.getElementById('pallet_alto').value = (excederPeso && excederAltura) ? pallet.alturaMaxima : pallet.alto;
    document.getElementById('pallet_peso').value = pallet.peso;
    document.getElementById('pallet_capacidad').value = pallet.capacidad;
    document.getElementById('pallet_apilado').value = pallet.apilado;
}

function actualizarDatosCaja() {
    const tipo = document.getElementById('caja_tipo').value;
    const caja = cajas[tipo];
    const predefinida = document.getElementById('caja_predefinida');
    const manual = document.getElementById('caja_manual');

    if (tipo === 'manual') {
        if (predefinida) predefinida.style.display = 'none';
        if (manual) manual.style.display = 'block';
    } else {
        if (predefinida) predefinida.style.display = 'block';
        if (manual) manual.style.display = 'none';

        document.getElementById('caja_largo').value = caja.largo;
        document.getElementById('caja_ancho').value = caja.ancho;
        document.getElementById('caja_alto').value = caja.alto;
        document.getElementById('caja_peso').value = caja.peso;
        document.getElementById('carga_maxima').value = caja.cargaMaxima;
    }
}

function calcularPesoCajaInterna() {
    const pesoProducto = Number(document.getElementById('peso_producto').value) || 0;
    const cantidadPorCajaInterna = Number(document.getElementById('cantidad_por_caja_interna').value) || 0;
    const pesoEmpaqueInterno = Number(document.getElementById('peso_empaque_interno').value) || 0;

    const pesoCajaInternaLlena = pesoEmpaqueInterno + (cantidadPorCajaInterna * pesoProducto);
    document.getElementById('peso_caja_interna_llena').value = pesoCajaInternaLlena.toFixed(3);
}

function actualizarDatosContenedor(){
    const tipo = document.getElementById('tipo_contenedor').value;
    const contenedor = contenedores[tipo];

    if (!contenedor) {
        if (DEBUG) console.warn(`Contenedor no encontrado para tipo: ${tipo}`);
        return;
    }

    document.getElementById('int_container_largo').value = contenedor.medidaInt.largo;
    document.getElementById('int_container_ancho').value = contenedor.medidaInt.ancho;
    document.getElementById('int_container_alto').value = contenedor.medidaInt.alto;

    document.getElementById('ext_container_largo').value = contenedor.medidaExt.largo;
    document.getElementById('ext_container_ancho').value = contenedor.medidaExt.ancho;
    document.getElementById('ext_container_alto').value = contenedor.medidaExt.alto;

    document.getElementById('contenedor_volumen').value = contenedor.volumen;
    document.getElementById('contenedor_peso').value = contenedor.peso;
    document.getElementById('contenedor_tara').value = contenedor.tara;
}

//|--------------------------------------------------------------------------
//| FORMULARIO
//|--------------------------------------------------------------------------

function obtenerDatosFormulario() {
    return {
        distribucion: {
            tipo: document.getElementById('tipo_distribucion').value
        },
        producto: {
            nombre: document.getElementById('descripcion_producto').value,
            pesoProducto: Number(document.getElementById('peso_producto').value),
            largoProducto: Number(document.getElementById('largo_producto').value),
            anchoProducto: Number(document.getElementById('ancho_producto').value),
            altoProducto: Number(document.getElementById('alto_producto').value),
            cantidadProducto: Number(document.getElementById('cantidad_producto')?.value || 1)
        },
        cajaInterna: {
            cantidadPorCajaInterna: Number(document.getElementById('cantidad_por_caja_interna').value) || 1,
            largo: Number(document.getElementById('caja_interna_largo').value) || 0,
            ancho: Number(document.getElementById('caja_interna_ancho').value) || 0,
            alto: Number(document.getElementById('caja_interna_alto').value) || 0,
            pesoEmpaqueInterno: Number(document.getElementById('peso_empaque_interno').value) || 0,
            pesoLlena: Number(document.getElementById('peso_caja_interna_llena').value) || 0
        },
        caja: (() => {
            const tipo = document.getElementById('caja_tipo').value;
            if (tipo === 'manual') {
                return {
                    tipo: tipo,
                    largo: Number(document.getElementById('caja_largo_manual').value),
                    ancho: Number(document.getElementById('caja_ancho_manual').value),
                    alto: Number(document.getElementById('caja_alto_manual').value),
                    peso: Number(document.getElementById('caja_peso_manual').value),
                    cargaMaxima: Number(document.getElementById('carga_maxima_manual').value),
                    cantidadCajasInternasPorMaster: Number(document.getElementById('cantidad_cajas_internas_por_master').value) || 1
                };
            }

            const caja = cajas[tipo];
            return {
                tipo: tipo,
                largo: Number(document.getElementById('caja_largo').value),
                ancho: Number(document.getElementById('caja_ancho').value),
                alto: Number(document.getElementById('caja_alto').value),
                peso: Number(document.getElementById('caja_peso').value),
                cargaMaxima: Number(document.getElementById('carga_maxima').value),
                cantidadCajasInternasPorMaster: Number(document.getElementById('cantidad_cajas_internas_por_master').value) || 1
            };
        })(),
        pallet: {
            tipo: document.getElementById('tipo_pallet').value,
            largo: Number(document.getElementById('pallet_largo').value),
            ancho: Number(document.getElementById('pallet_ancho').value),
            alto: Number(document.getElementById('pallet_alto').value),
            peso: Number(document.getElementById('pallet_peso').value),
            capacidad: Number(document.getElementById('pallet_capacidad').value),
            apilado: Number(document.getElementById('pallet_apilado').value),
            excederPeso: document.getElementById('exceder_peso').checked,
            excederAltura: document.getElementById('exceder_altura').checked
        },
        contenedor: {
            tipo: document.getElementById('tipo_contenedor').value,
            medidaInt: {
                largo: Number(document.getElementById('int_container_largo').value),
                ancho: Number(document.getElementById('int_container_ancho').value),
                alto: Number(document.getElementById('int_container_alto').value)
            },
            medidaExt: {
                largo: Number(document.getElementById('ext_container_largo').value),
                ancho: Number(document.getElementById('ext_container_ancho').value),
                alto: Number(document.getElementById('ext_container_alto').value)
            },
            volumen: Number(document.getElementById('contenedor_volumen').value),
            peso: Number(document.getElementById('contenedor_peso').value),
            tara: Number(document.getElementById('contenedor_tara').value)
        }
    };
}

//|--------------------------------------------------------------------------
//| Enviar Formulario
//|--------------------------------------------------------------------------

function enviarFormulario(e) {
    e.preventDefault();

    const tipoDistribucion = document.getElementById('tipo_distribucion').value;
    if (!tipoDistribucion) {
        alert('Por favor selecciona un Tipo de Distribución antes de continuar');
        return;
    }

    const datos = obtenerDatosFormulario();

    fetch('../controlador/calcularController.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(datos)
    })
        .then(response => response.json())
        .then(data => {
            if (DEBUG) console.log(data);

            lastData = data;
            mostrarResultado(data);

            if (data.success) {
                dibujarPallet(data);
                dibujarCajas(data);
                enfocarCamara(data);
            }
        })
        .catch(error => {
            if (DEBUG) console.error(error);
        });
}

//|--------------------------------------------------------------------------
//| RESULTADO
//|--------------------------------------------------------------------------

function mostrarResultado(data) {
    const resultado = document.getElementById('resultado');
    if (!resultado) return;

    if (!data.success) {
        resultado.innerHTML = `
            <strong>Error:</strong>
            ${data.message || 'No se pudo calcular'}
        `;
        return;
    }

    const html = `
        <div class="resultado-mejorado">

            <div class="resultado-seccion">
                <h5>Caja Interna / Caja Master</h5>
                <div class="resultado-fila"><span class="etiqueta">Productos por caja interna:</span> <span class="valor">${data.caja_interna?.productos_por_caja_interna ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Cajas internas por master:</span> <span class="valor">${data.caja_interna?.cajas_internas_por_master ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Productos por caja master:</span> <span class="valor">${data.caja_interna?.productos_por_caja_master ?? 'N/A'}</span></div>
            </div>

            <div class="resultado-seccion">
                <h5>Resumen del Pallet</h5>
                <div class="resultado-fila"><span class="etiqueta">Cajas por pallet:</span> <span class="valor">${data.resultado.cajas_usadas ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Cajas necesarias:</span> <span class="valor">${data.resultado.cajas_necesarias ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Pallets necesarios:</span> <span class="valor">${data.resultado.palletes_necesarios ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Capas (niveles):</span> <span class="valor">${data.resultado.capas ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Altura máxima (cm):</span> <span class="valor">${data.resultado.altura_maxima_permitida ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Peso pallet (kg):</span> <span class="valor">${data.resultado.peso_total_unidad_carga ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Estado:</span> <span class="valor">${data.resultado.pallet_valido ? 'Válido' : 'Excede peso'}</span></div>
            </div>

            <div class="resultado-seccion">
                <h5>Contenedor</h5>
                <div class="resultado-fila"><span class="etiqueta">Tipo:</span> <span class="valor">${data.contenedor?.tipo ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Volumen (m³):</span> <span class="valor">${data.contenedor?.volumen ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Peso máximo (kg):</span> <span class="valor">${data.contenedor?.peso ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Peso neto (kg):</span> <span class="valor">${data.contenedor?.peso_neto_disponible ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Ocupación:</span> <span class="valor">${data.contenedor?.ocupacion_volumen ? (Math.round(data.contenedor?.ocupacion_volumen * 10000) / 100) + '%' : 'N/A'}</span></div>
            </div>

            <div class="resultado-seccion">
                <h5>Cabida en contenedor</h5>
                <div class="resultado-fila"><span class="etiqueta">Volumen:</span> <span class="valor">${data.contenedor?.cabe_por_volumen ? 'Sí' : 'No'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Peso:</span> <span class="valor">${data.contenedor?.cabe_por_peso_contenedor ? 'Sí' : 'No'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Área pallets:</span> <span class="valor">${data.contenedor?.cabe_por_area ? 'Sí' : 'No'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Válido:</span> <span class="valor">${data.contenedor?.contenedor_valido ? 'Sí' : 'No'}</span></div>
            </div>

            <div class="resultado-seccion">
                <h5>Distribución final</h5>
                <div class="resultado-fila"><span class="etiqueta">Pallets dentro:</span> <span class="valor">${data.contenedor?.palletes_en_contenedor ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Pallets fuera:</span> <span class="valor">${data.contenedor?.palletes_fuera ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Cajas en contenedor:</span> <span class="valor">${data.contenedor?.cajas_en_contenedor ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Productos solicitados:</span> <span class="valor">${data.resultado.productos_totales ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Productos en contenedor:</span> <span class="valor">${data.contenedor?.productos_en_contenedor ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Productos fuera:</span> <span class="valor" style="color:${data.contenedor?.productos_fuera > 0 ? '#dc2626' : '#1e293b'};font-weight:${data.contenedor?.productos_fuera > 0 ? '600' : '500'}">${data.contenedor?.productos_fuera ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Total carga (kg):</span> <span class="valor">${data.contenedor?.peso_total_carga_dentro ?? 'N/A'}</span></div>
                <div class="resultado-fila"><span class="etiqueta">Contenedor + carga (kg):</span> <span class="valor">${data.contenedor?.peso_total_contenedor_con_carga ?? 'N/A'}</span></div>

                <div class="resultado-subseccion">
                    <h6>Información de productos por pallet</h6>
                    <div class="resultado-fila"><span class="etiqueta">Primer pallet:</span> <span class="valor">${data.info_pallet?.primer_pallet?.productos ?? 'N/A'} productos</span></div>
                    <div class="resultado-fila"><span class="etiqueta">Último pallet:</span> <span class="valor">${data.info_pallet?.ultimo_pallet?.productos ?? 'N/A'} productos</span></div>
                    <div class="resultado-fila"><span class="etiqueta">Capacidad máxima:</span> <span class="valor">${data.info_pallet?.ultimo_pallet?.capacidad_maxima ?? 'N/A'} productos</span></div>
                    <div class="resultado-fila"><span class="etiqueta">Faltan:</span> <span class="valor">${data.info_pallet?.ultimo_pallet?.faltan ?? 'N/A'} productos</span></div>
                    <div class="resultado-fila"><span class="etiqueta">Estado:</span> <span class="valor" style="color:${data.info_pallet?.ultimo_pallet?.estado === 'Completo' ? '#16a34a' : '#dc2626'};font-weight:600">${data.info_pallet?.ultimo_pallet?.estado ?? 'N/A'}</span></div>
                </div>
            </div>

        </div>
    `;

    resultado.innerHTML = html;
}

//|--------------------------------------------------------------------------
//| LIMPIAR FORMULARIO
//|--------------------------------------------------------------------------

function limpiarFormulario() {
    const camposProducto = [
        'descripcion_producto',
        'peso_producto',
        'largo_producto',
        'ancho_producto',
        'alto_producto',
        'cantidad_producto'
    ];

    const camposCajaInterna = [
        'cantidad_por_caja_interna',
        'caja_interna_largo',
        'caja_interna_ancho',
        'caja_interna_alto',
        'peso_empaque_interno',
        'peso_caja_interna_llena'
    ];

    camposProducto.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    camposCajaInterna.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    document.getElementById('cantidad_producto').value = '1';
    document.getElementById('cantidad_por_caja_interna').value = '1';
    document.getElementById('peso_empaque_interno').value = '0';

    if (palletGroup) {
        scene.remove(palletGroup);
        palletGroup.clear();
        palletGroup = null;
    }

    if (containerGroup) {
        scene.remove(containerGroup);
        containerGroup.clear();
        containerGroup = null;
    }

    if (grupoCajas) {
        scene.remove(grupoCajas);
        grupoCajas.clear();
        grupoCajas = null;
    }

    const resultado = document.getElementById('resultado');
    if (resultado) {
        resultado.innerHTML = 'Esperando cálculo...';
    }

    lastData = null;
}

//|--------------------------------------------------------------------------
//| THREE.JS
//|--------------------------------------------------------------------------

function iniciarThreeJS() {
    const contenedor = document.getElementById('renderArea');

    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf4f6fa);

    camera = new THREE.PerspectiveCamera(
        60,
        contenedor.clientWidth / contenedor.clientHeight,
        0.1,
        5000
    );
    camera.position.set(250, 200, 250);

    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(contenedor.clientWidth, contenedor.clientHeight);
    contenedor.appendChild(renderer.domElement);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.minDistance = 50;
    controls.maxDistance = 3000;
    controls.zoomSpeed = 1.2;

    scene.add(new THREE.AmbientLight(0xffffff, 2));

    const luz = new THREE.DirectionalLight(0xffffff, 2);
    luz.position.set(100, 200, 100);
    scene.add(luz);

    animate();
}

function animate() {
    requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
}

function crearCajaMesh(geometria, color = 0x8b5a2b, opacidad = 1, colorBordes = 0x111111) {
    const material = new THREE.MeshStandardMaterial({ color, transparent: opacidad < 1, opacidad });
    const mesh = new THREE.Mesh(geometria, material);
    const bordes = new THREE.LineSegments(
        new THREE.EdgesGeometry(geometria),
        new THREE.LineBasicMaterial({ color: colorBordes })
    );
    return { mesh, bordes };
}

function dibujarPallet(datos) {
    if (palletGroup) {
        scene.remove(palletGroup);
        palletGroup.clear();
    }

    if (containerGroup) {
        scene.remove(containerGroup);
        containerGroup.clear();
    }

    containerGroup = new THREE.Group();

    const medidaInt = datos.contenedor?.medida_int || {};
    const mostrarContenedorCheckbox = document.getElementById('mostrar_contenedor');
    const mostrarContenedor = mostrarContenedorCheckbox ? mostrarContenedorCheckbox.checked : true;

    const containerLargo = (medidaInt.largo || 0) * 100;
    const containerAncho = (medidaInt.ancho || 0) * 100;
    const containerAlto = (medidaInt.alto || 0) * 100;

    if (mostrarContenedor && containerLargo > 0 && containerAncho > 0 && containerAlto > 0) {
        const extGeometry = new THREE.BoxGeometry(containerLargo, containerAlto, containerAncho);
        const material = new THREE.MeshBasicMaterial({
            color: 0xffffff,
            transparent: true,
            opacity: 0.08,
            depthWrite: false
        });
        const mesh = new THREE.Mesh(extGeometry, material);
        const bordes = new THREE.LineSegments(
            new THREE.EdgesGeometry(extGeometry),
            new THREE.LineBasicMaterial({ color: 0x666666 })
        );
        mesh.position.set(0, containerAlto / 2, 0);
        bordes.position.copy(mesh.position);
        containerGroup.add(mesh);
        containerGroup.add(bordes);
    }

    palletGroup = new THREE.Group();

    const tipoDistribucion = datos.resultado?.tipo_distribucion || 'horizontal';
    const palletsDentro = datos.resultado.palletes_en_contenedor || [];

    palletsDentro.forEach(pallet => {
        let geometria;

        if ((tipoDistribucion === 'rectangular' || tipoDistribucion === 'doubleline') && pallet.orientacion === 'vertical') {
            geometria = new THREE.BoxGeometry(
                datos.pallet.ancho,
                datos.pallet.alto,
                datos.pallet.largo
            );
        } else {
            geometria = new THREE.BoxGeometry(
                datos.pallet.largo,
                datos.pallet.alto,
                datos.pallet.ancho
            );
        }

        const instance = crearCajaMesh(geometria, 0x8b5a2b, 0.8, 0x000000);
        instance.mesh.position.set(pallet.x, pallet.y, pallet.z);
        instance.bordes.position.copy(instance.mesh.position);
        palletGroup.add(instance.mesh);
        if (DEBUG) palletGroup.add(instance.bordes);
    });

    const palletsFuera = datos.resultado.palletes_fuera || [];
    if (palletsFuera.length > 0) {
        const palletFuera = palletsFuera[0];
        let geometria;

        if ((tipoDistribucion === 'rectangular' || tipoDistribucion === 'doubleline') && palletFuera.orientacion === 'vertical') {
            geometria = new THREE.BoxGeometry(
                datos.pallet.ancho,
                datos.pallet.alto,
                datos.pallet.largo
            );
        } else {
            geometria = new THREE.BoxGeometry(
                datos.pallet.largo,
                datos.pallet.alto,
                datos.pallet.ancho
            );
        }

        const fuera = crearCajaMesh(geometria, 0xaaaaaa, 0.35, 0x666666);
        const distanciaMargen = 80;
        fuera.mesh.position.set(
            palletFuera.x + distanciaMargen,
            palletFuera.y,
            palletFuera.z
        );
        fuera.bordes.position.copy(fuera.mesh.position);
        palletGroup.add(fuera.mesh);
        if (DEBUG) palletGroup.add(fuera.bordes);
    }

    containerGroup.add(palletGroup);
    scene.add(containerGroup);
}

function dibujarCajas(datos) {
    if (grupoCajas) {
        scene.remove(grupoCajas);
        grupoCajas.clear();
    }

    grupoCajas = new THREE.Group();

    const caja = datos.caja;
    const tipoDistribucion = datos.resultado?.tipo_distribucion || 'horizontal';
    const rotarCajas = datos.resultado?.rotar_cajas ? true : false;

    datos.coordenadas.forEach(pos => {
        let geometria;

        if ((tipoDistribucion === 'rectangular' || tipoDistribucion === 'doubleline') && pos.orientacion_pallet === 'vertical') {
            const cajaLargo = rotarCajas ? caja.ancho : caja.largo;
            const cajaAncho = rotarCajas ? caja.largo : caja.ancho;

            geometria = new THREE.BoxGeometry(
                cajaAncho,
                caja.alto,
                cajaLargo
            );
        } else {
            const cajaLargo = rotarCajas ? caja.ancho : caja.largo;
            const cajaAncho = rotarCajas ? caja.largo : caja.ancho;

            geometria = new THREE.BoxGeometry(
                cajaLargo,
                caja.alto,
                cajaAncho
            );
        }

        const instance = crearCajaMesh(geometria, 0x4f8cff, 0.9, 0x111111);
        instance.mesh.position.set(pos.x, pos.y, pos.z);
        instance.bordes.position.copy(instance.mesh.position);

        grupoCajas.add(instance.mesh);
        grupoCajas.add(instance.bordes);
    });

    scene.add(grupoCajas);
}

function enfocarCamara(datos) {
    const contenedorLargo = (datos.contenedor?.medidaInt?.largo || 0) * 100;
    const contenedorAncho = (datos.contenedor?.medidaInt?.ancho || 0) * 100;
    const contenedorAlto = (datos.contenedor?.medidaInt?.alto || 0) * 100;

    const layoutWidth = contenedorLargo || datos.pallet.largo;
    const layoutDepth = contenedorAncho || datos.pallet.ancho;
    const layoutHeight = contenedorAlto || (datos.pallet.alto + (datos.resultado.capas || 1) * datos.caja.alto);

    const distancia = Math.max(layoutWidth, layoutDepth, layoutHeight) * 1.2;

    camera.position.set(
        distancia * 0.8,
        layoutHeight * 1.2,
        distancia * 0.8
    );

    controls.target.set(0, layoutHeight / 2, 0);
    controls.update();
}

//|--------------------------------------------------------------------------
//| REDIMENSIÓN
//|--------------------------------------------------------------------------

window.addEventListener('resize', () => {
    const contenedor = document.getElementById('renderArea');

    camera.aspect = contenedor.clientWidth / contenedor.clientHeight;
    camera.updateProjectionMatrix();

    renderer.setSize(contenedor.clientWidth, contenedor.clientHeight);
});

//|--------------------------------------------------------------------------
//| INICIALIZACIÓN
//|--------------------------------------------------------------------------

document.getElementById('tipo_pallet').addEventListener('change', actualizarDatosPallet);
document.getElementById('exceder_peso').addEventListener('change', actualizarDatosPallet);
document.getElementById('exceder_altura').addEventListener('change', actualizarDatosPallet);
actualizarDatosPallet();

document.getElementById('caja_tipo').addEventListener('change', actualizarDatosCaja);
actualizarDatosCaja();

document.getElementById('peso_producto').addEventListener('input', calcularPesoCajaInterna);
document.getElementById('cantidad_por_caja_interna').addEventListener('input', calcularPesoCajaInterna);
document.getElementById('peso_empaque_interno').addEventListener('input', calcularPesoCajaInterna);
calcularPesoCajaInterna();

document.getElementById('tipo_contenedor').addEventListener('change', actualizarDatosContenedor);
actualizarDatosContenedor();

const checkboxContenedor = document.getElementById('mostrar_contenedor');
if (checkboxContenedor) {
    checkboxContenedor.addEventListener('change', () => {
        if (lastData) {
            dibujarPallet(lastData);
        }
    });
}

const formulario = document.getElementById('palletForm');
if (DEBUG) console.log("Formulario obtenido:", formulario);
formulario.addEventListener('submit', enviarFormulario);

const botonLimpiar = document.getElementById('limpiar-formulario');
if (botonLimpiar) {
    botonLimpiar.addEventListener('click', limpiarFormulario);
}

iniciarThreeJS();
