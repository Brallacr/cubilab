<?php

require_once __DIR__ . '/classes/Validador.php';
require_once __DIR__ . '/classes/Calculadora.php';
require_once __DIR__ . '/classes/Respuesta.php';

$config = require __DIR__ . '/config.php';

//|--------------------------------------------------------------------------
//| CONFIGURACIÓN DE RESPUESTA
//|--------------------------------------------------------------------------
header("Content-Type: application/json");
$allowed = $config['allowedOrigins'] ?? ['*'];
header("Access-Control-Allow-Origin: " . (in_array('*', $allowed) ? '*' : $allowed[0]));
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

//|--------------------------------------------------------------------------
//| LECTURA DE ENTRADA
//|--------------------------------------------------------------------------
$input = file_get_contents("php://input");
$data = json_decode($input, true);

//|--------------------------------------------------------------------------
//| VALIDACIONES INICIALES
//|--------------------------------------------------------------------------
$validacion = Validador::validarDatosEntrada($data);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Datos de entrada inválidos');
    Respuesta::error($msg, 400, $validacion);
}

$tipoDistribucion = $data["distribucion"]["tipo"] ?? "";
$validacion = Validador::validarTipoDistribucion($tipoDistribucion);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Tipo de distribución inválido');
    Respuesta::error($msg, 400, $validacion);
}

//|--------------------------------------------------------------------------
//| EXTRACCIÓN DE DATOS - PRODUCTO
//|--------------------------------------------------------------------------
$nombreProducto = $data["producto"]["nombre"] ?? "Producto genérico";
$pesoProducto = (float)$data["producto"]["pesoProducto"] ?? 0;
$largoProducto = (float)$data["producto"]["largoProducto"] ?? 0;
$anchoProducto = (float)$data["producto"]["anchoProducto"] ?? 0;
$altoProducto = (float)$data["producto"]["altoProducto"] ?? 0;
$cantidadProducto = isset($data["producto"]["cantidadProducto"]) ? (int)$data["producto"]["cantidadProducto"] : 0;

$validacion = Validador::validarDimensionesProducto($largoProducto, $anchoProducto, $altoProducto);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Dimensiones inválidas');
    Respuesta::error($msg, 400, $validacion);
}

//|--------------------------------------------------------------------------
//| EXTRACCIÓN DE DATOS - CAJA INTERNA
//|--------------------------------------------------------------------------
$cajaInternaLargo = (float)($data["cajaInterna"]["largo"] ?? 0);
$cajaInternaAncho = (float)($data["cajaInterna"]["ancho"] ?? 0);
$cajaInternaAlto = (float)($data["cajaInterna"]["alto"] ?? 0);
$cantidadPorCajaInterna = isset($data["cajaInterna"]["cantidadPorCajaInterna"]) ? (int)$data["cajaInterna"]["cantidadPorCajaInterna"] : 1;
$pesoEmpaqueInterno = (float)($data["cajaInterna"]["pesoEmpaqueInterno"] ?? 0);
$pesoCajaInternaLlena = (float)($data["cajaInterna"]["pesoLlena"] ?? 0);

if ($cajaInternaLargo <= 0 || $cajaInternaAncho <= 0 || $cajaInternaAlto <= 0) {
    $cajaInternaLargo = $largoProducto > 0 ? $largoProducto : 1;
    $cajaInternaAncho = $anchoProducto > 0 ? $anchoProducto : 1;
    $cajaInternaAlto = $altoProducto > 0 ? $altoProducto : 1;
    $pesoCajaInternaLlena = $pesoProducto;
}

//|--------------------------------------------------------------------------
//| EXTRACCIÓN DE DATOS - CAJA MASTER
//|--------------------------------------------------------------------------
$largoCaja = (float)$data["caja"]["largo"];
$anchoCaja = (float)$data["caja"]["ancho"];
$altoCaja = (float)$data["caja"]["alto"];
$pesoCaja = (float)$data["caja"]["peso"];
$pesoMaximoCaja = (float)$data["caja"]["cargaMaxima"];

$validacion = Validador::validarCajaMaster($largoCaja, $anchoCaja, $altoCaja, $pesoCaja, $pesoMaximoCaja);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Caja master inválida');
    Respuesta::error($msg, 400, $validacion);
}

//|--------------------------------------------------------------------------
//| EXTRACCIÓN DE DATOS - PALLET
//|--------------------------------------------------------------------------
$largoPallet = (float)$data["pallet"]["largo"];
$anchoPallet = (float)$data["pallet"]["ancho"];
$alturaPallet = (float)$data["pallet"]["alto"];
$pesoPallet = (float)$data["pallet"]["peso"];
$pesoMaximoPallet = (float)$data["pallet"]["capacidad"];
$excederPeso = !empty($data["pallet"]["excederPeso"]);
$excederAltura = !empty($data["pallet"]["excederAltura"]);
$apiladoPallet = (float)$data["pallet"]["apilado"];
$tipoPallet = $data["pallet"]["tipo"];

if (!$excederPeso) {
    $pesoMaximoPallet = min(1000, $pesoMaximoPallet);
}

//|--------------------------------------------------------------------------
//| CALCULO DE CAJAS INTERNAS POR MASTER
//|--------------------------------------------------------------------------
$cantidadCajasInternasPorMasterManual = (int)($data["caja"]["cantidadCajasInternasPorMaster"] ?? 0);
$cajasInternasMaximasDimension = Calculadora::calcularCajasInternasDimension(
    $largoCaja, $anchoCaja, $altoCaja,
    $cajaInternaLargo, $cajaInternaAncho, $cajaInternaAlto
);

$cajasInternasPorMaster = min($cajasInternasMaximasDimension, $cantidadCajasInternasPorMasterManual);

if ($cajasInternasPorMaster <= 0) {
    Respuesta::error("La caja interna no cabe en la caja master o la cantidad es inválida", 400);
}

//|--------------------------------------------------------------------------
//| VALIDACIÓN DE PRODUCTOS POR CAJA
//|--------------------------------------------------------------------------
$productosPorCajaInterna = $cantidadPorCajaInterna;
$validacion = Validador::validarProductoCaja($productosPorCajaInterna);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Producto por caja inválido');
    Respuesta::error($msg, 400, $validacion);
}

$pesoCajaInternaLlena = (float)($data["cajaInterna"]["pesoLlena"] ?? $pesoCajaInternaLlena);
$pesoTotalCajaMaster = $pesoCaja + ($cajasInternasPorMaster * $pesoCajaInternaLlena);

$productosPorCajaMaster = $productosPorCajaInterna * $cajasInternasPorMaster;
$totalProductosPorCajaMasterDimension = floor(($largoCaja / $largoProducto) * ($anchoCaja / $anchoProducto) * ($altoCaja / $altoProducto));
$productosPorCaja = min($productosPorCajaMaster, $totalProductosPorCajaMasterDimension);

if ($productosPorCaja <= 0) {
    Respuesta::error("Las dimensiones de la caja master son insuficientes para contener el producto", 400);
}

if ($cantidadProducto < 0) {
    Respuesta::error("La cantidad de productos no puede ser negativa", 400);
}

//|--------------------------------------------------------------------------
//| CÁLCULO DE CAPACIDAD Y PESO
//|--------------------------------------------------------------------------
$capacidadUtilCaja = max(0, $pesoMaximoCaja - $pesoCaja);
if ($pesoProducto > 0) {
    $maxProductosPorPeso = floor($capacidadUtilCaja / $pesoProducto);
} else {
    $maxProductosPorPeso = $productosPorCaja;
}

$productosPorCaja = min($productosPorCaja, $maxProductosPorPeso);
$validacion = Validador::validarCapacidadCaja($productosPorCaja, $capacidadUtilCaja, $pesoProducto);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Capacidad de caja insuficiente');
    Respuesta::error($msg, 400, [
        "max_productos_dimension" => $productosPorCajaMaster,
        "max_productos_peso" => $maxProductosPorPeso
    ]);
}

$pesoTotalCaja = $pesoTotalCajaMaster;
if ($pesoTotalCaja > $pesoMaximoCaja) {
    Respuesta::error("El peso total de la caja master excede el peso máximo permitido", 400, [
        "pesoTotalCaja" => $pesoTotalCaja,
        "pesoMaximoPermitido" => $pesoMaximoCaja,
        "productosPorCaja" => $productosPorCaja
    ]);
}

//|--------------------------------------------------------------------------
//| CÁLCULO DE CAJAS NECESARIAS
//|--------------------------------------------------------------------------
$resultadoCajas = Calculadora::calcularCajasNecesarias($cantidadProducto, $productosPorCaja);
$cajasNecesarias = $resultadoCajas["cajas"];
$productosUltimaCaja = $resultadoCajas["productosUltimaCaja"];

//|--------------------------------------------------------------------------
//| EXTRACCIÓN DE DATOS - CONTENEDOR
//|--------------------------------------------------------------------------
$tipoContenedor = $data["contenedor"]["tipo"] ?? "";
$contenedorMedidaIntLargo = (float)($data["contenedor"]["medidaInt"]["largo"] ?? 0);
$contenedorMedidaIntAncho = (float)($data["contenedor"]["medidaInt"]["ancho"] ?? 0);
$contenedorMedidaIntAlto = (float)($data["contenedor"]["medidaInt"]["alto"] ?? 0);
$contenedorMedidaExtLargo = (float)($data["contenedor"]["medidaExt"]["largo"] ?? 0);
$contenedorMedidaExtAncho = (float)($data["contenedor"]["medidaExt"]["ancho"] ?? 0);
$contenedorMedidaExtAlto = (float)($data["contenedor"]["medidaExt"]["alto"] ?? 0);
$contenedorVolumen = (float)($data["contenedor"]["volumen"] ?? 0);
$contenedorPesoBruto = (float)($data["contenedor"]["peso"] ?? 0);
$contenedorTara = (float)($data["contenedor"]["tara"] ?? 0);

//|--------------------------------------------------------------------------
//| CÁLCULO DE ESPACIO LIBRE DEL CONTENEDOR
//|--------------------------------------------------------------------------
$gapEntrePallets = $config['gapEntrePallets'] ?? 0.7;
$contenedorInteriorCm = [
    "largo" => $contenedorMedidaIntLargo * 100,
    "ancho" => $contenedorMedidaIntAncho * 100,
    "alto" => $contenedorMedidaIntAlto * 100
];

$margenLateral = $config['margenLateral'] ?? 5;
$margenFrontal = $config['margenFrontal'] ?? 5;
$margenSuperior = $config['margenSuperior'] ?? 10;

$espacioLibreLargo = $contenedorInteriorCm["largo"] - (2 * $margenLateral);
$espacioLibreAncho = $contenedorInteriorCm["ancho"] - (2 * $margenFrontal);
$espacioLibreAlto = $contenedorInteriorCm["alto"] - $margenSuperior;

//|--------------------------------------------------------------------------
//| CÁLCULO DE ALTURA MÁXIMA
//|--------------------------------------------------------------------------
if ($excederPeso && $excederAltura) {
    $alturaMaximaPermitida = $config['alturaMaximaExceder'] ?? 200;
} elseif ($excederAltura) {
    $alturaMaximaPermitida = (int)$espacioLibreAlto;
} else {
    $alturaMaximaPermitida = $config['alturaMaximaDefault'] ?? 150;
}

//|--------------------------------------------------------------------------
//| CÁLCULO DE ORIENTACIÓN DE CAJAS EN PALLET
//|--------------------------------------------------------------------------
$cajasSinRotar = floor($largoPallet / $largoCaja) * floor($anchoPallet / $anchoCaja);
$cajasConRotar = floor($largoPallet / $anchoCaja) * floor($anchoPallet / $largoCaja);
$rotarCajas = $cajasConRotar > $cajasSinRotar;

if ($rotarCajas) {
    $cajasX = (int)floor($largoPallet / $anchoCaja);
    $cajasY = (int)floor($anchoPallet / $largoCaja);
} else {
    $cajasX = (int)floor($largoPallet / $largoCaja);
    $cajasY = (int)floor($anchoPallet / $anchoCaja);
}

$cajasX = max(0, $cajasX);
$cajasY = max(0, $cajasY);
$cajasPorNivel = $cajasX * $cajasY;

$validacion = Validador::validarCajasPorNivel($cajasPorNivel);
if (!$validacion["valido"]) {
    $msg = $validacion['mensaje'] ?? ($validacion['message'] ?? 'Cajas por nivel inválidas');
    Respuesta::error($msg, 400, $validacion);
}

//|--------------------------------------------------------------------------
//| CÁLCULO DE CAPAS Y VALIDACIÓN DE PESO
//|--------------------------------------------------------------------------
$alturaDisponible = $alturaMaximaPermitida - $alturaPallet;
$capasPorAltura = floor($alturaDisponible / $altoCaja);
$maxCajasPorPeso = floor($pesoMaximoPallet / $pesoTotalCaja);
$capasPorPeso = $cajasPorNivel > 0 ? floor($maxCajasPorPeso / $cajasPorNivel) : 0;
$capas = max(0, min($capasPorAltura, $capasPorPeso));

$totalAlturaPallet = $alturaPallet + ($capas * $altoCaja);
$contenedorCabePallet = $largoPallet <= $espacioLibreLargo && $anchoPallet <= $espacioLibreAncho && $totalAlturaPallet <= $espacioLibreAlto;

//|--------------------------------------------------------------------------
//| CÁLCULO DE DISTRIBUCIÓN EN CONTENEDOR
//|--------------------------------------------------------------------------
$palletLargoCm = $largoPallet;
$palletAnchoCm = $anchoPallet;

$palletesNormalX = max(0, (int)floor($espacioLibreLargo / ($palletLargoCm + $gapEntrePallets)));
$palletesNormalY = max(0, (int)floor($espacioLibreAncho / ($palletAnchoCm + $gapEntrePallets)));
$palletesRotadaX = max(0, (int)floor($espacioLibreLargo / ($palletAnchoCm + $gapEntrePallets)));
$palletesRotadaY = max(0, (int)floor($espacioLibreAncho / ($palletLargoCm + $gapEntrePallets)));

if (($palletesRotadaX * $palletesRotadaY) > ($palletesNormalX * $palletesNormalY)) {
    $contenedorPalletesX = $palletesRotadaX;
    $contenedorPalletesY = $palletesRotadaY;
    $palletLargoUsado = $palletAnchoCm;
    $palletAnchoUsado = $palletLargoCm;
    $contenedorOrientacion = "rotada";
} else {
    $contenedorPalletesX = $palletesNormalX;
    $contenedorPalletesY = $palletesNormalY;
    $palletLargoUsado = $palletLargoCm;
    $palletAnchoUsado = $palletAnchoCm;
    $contenedorOrientacion = "normal";
}

$contenedorPalletesBase = max(0, $contenedorPalletesX * $contenedorPalletesY);

//|--------------------------------------------------------------------------
//| CÁLCULO DE PESOS Y CANTIDADES TOTALES
//|--------------------------------------------------------------------------
$totalCajas = $cajasPorNivel * $capas;
$cajasUsadas = 0;
$productosEnPallet = 0;
$pesoTotalCajas = 0;
$palletesNecesarios = 1;
$cajasEnUltimoPallet = 0;
$pesoTotalCajasTodos = 0;
$pesoTotalTodosPalets = 0;

if ($cantidadProducto > 0) {
    $cajasUsadas = min($totalCajas, $cajasNecesarias);
    $productosEnPallet = min($cantidadProducto, $cajasUsadas * $productosPorCaja);
    $cajasCompletas = (int)floor($productosEnPallet / $productosPorCaja);
    $productosUltimaCaja = $productosEnPallet % $productosPorCaja;
    $pesoPorCajaLlena = $pesoTotalCajaMaster;
    $pesoTotalCajas = $cajasCompletas * $pesoPorCajaLlena;

    if ($productosUltimaCaja > 0) {
        $pesoTotalCajas += $pesoCaja + ($productosUltimaCaja * $pesoProducto);
    } else {
        $productosUltimaCaja = $cajasCompletas > 0 ? $productosPorCaja : 0;
    }

    if ($totalCajas > 0) {
        $palletesNecesarios = (int)ceil($cajasNecesarias / $totalCajas);
        $cajasEnUltimoPallet = $cajasNecesarias % $totalCajas;
        if ($cajasEnUltimoPallet === 0) {
            $cajasEnUltimoPallet = $totalCajas;
        }
    }

    $pesoTotalCajasTodos = ($cantidadProducto * $pesoProducto) + ($cajasNecesarias * $pesoCaja);
    $pesoTotalTodosPalets = ($palletesNecesarios * $pesoPallet) + $pesoTotalCajasTodos;
}

$pesoTotalUnidadCarga = $pesoTotalCajas + $pesoPallet;
$valido = $pesoTotalUnidadCarga <= $pesoMaximoPallet;

//|--------------------------------------------------------------------------
//| VALIDACIÓN DE CONTENEDOR
//|--------------------------------------------------------------------------
$pesoNetoContenedor = max(0, $contenedorPesoBruto - $contenedorTara);
$palletVolumen = ($largoPallet / 100) * ($anchoPallet / 100) * ($totalAlturaPallet / 100);
$volumenTotalPalletes = $palletVolumen * $palletesNecesarios;
$cabePorVolumen = $volumenTotalPalletes <= $contenedorVolumen;
$cabePorPesoContenedor = $pesoTotalTodosPalets <= $pesoNetoContenedor;
$cabePorArea = $palletesNecesarios <= $contenedorPalletesBase;
$contenedorValido = $contenedorCabePallet && $cabePorVolumen && $cabePorPesoContenedor && $cabePorArea;

$capasPalletEnContenedor = $totalAlturaPallet > 0 ? (int)floor($espacioLibreAlto / $totalAlturaPallet) : 0;
$capasPalletEnContenedor = max(0, $capasPalletEnContenedor);
$maxPalletesEnContenedor = $contenedorPalletesBase * $capasPalletEnContenedor;

$palletesEnContenedor = min($palletesNecesarios, $maxPalletesEnContenedor);
$cajasPorPallet = $totalCajas;
$cajasColocadasEnContenedor = min($cajasNecesarias, $palletesEnContenedor * $cajasPorPallet);
$productosEnContenedor = min($cantidadProducto, $cajasColocadasEnContenedor * $productosPorCaja);

$pesoProductosDentro = $productosEnContenedor * $pesoProducto;
$pesoCajasDentro = $cajasColocadasEnContenedor * $pesoCaja;
$pesoPalletsDentro = $palletesEnContenedor * $pesoPallet;
$pesoTotalCargaDentro = $pesoProductosDentro + $pesoCajasDentro + $pesoPalletsDentro;
$pesoTotalContenedorConCarga = $pesoTotalCargaDentro + $contenedorTara;

$productosFuera = max(0, $cantidadProducto - $productosEnContenedor);
$palletesFuera = max(0, $palletesNecesarios - $palletesEnContenedor);
$cajasFuera = max(0, $cajasNecesarias - $cajasColocadasEnContenedor);

//|--------------------------------------------------------------------------
//| DETERMINACIÓN DE DISTRIBUCIÓN Y COORDENADAS
//|--------------------------------------------------------------------------
$coordsResult = [];
$palletes_en_contenedor = [];
$palletes_fuera = [];
$coordenadas = [];
$contenedorOrientacion = "normal";
$palletLayoutWidth = 0;
$palletLayoutDepth = 0;
$palletStartX = 0;
$palletStartZ = 0;

if ($tipoDistribucion === 'doubleline') {
    $doubleResult = Calculadora::calcularDistribucionDoubleLine(
        $espacioLibreLargo,
        $espacioLibreAncho,
        $espacioLibreAlto,
        $largoPallet,
        $anchoPallet,
        $alturaPallet,
        $palletesNecesarios,
        $gapEntrePallets
    );

    $palletes_en_contenedor = $doubleResult['palletes_en_contenedor'];
    $palletes_fuera = $doubleResult['palletes_fuera'];
    $palletesEnContenedor = $doubleResult['pallets_colocados'];

    $cajasColocadasEnContenedor = min($cajasNecesarias, $palletesEnContenedor * $cajasPorPallet);
    $productosEnContenedor = min($cantidadProducto, $cajasColocadasEnContenedor * $productosPorCaja);
    $productosFuera = max(0, $cantidadProducto - $productosEnContenedor);
    $palletesFuera = count($palletes_fuera);
    $cajasFuera = max(0, $cajasNecesarias - $cajasColocadasEnContenedor);

    $pesoProductosDentro = $productosEnContenedor * $pesoProducto;
    $pesoCajasDentro = $cajasColocadasEnContenedor * $pesoCaja;
    $pesoPalletsDentro = $palletesEnContenedor * $pesoPallet;
    $pesoTotalCargaDentro = $pesoProductosDentro + $pesoCajasDentro + $pesoPalletsDentro;
    $pesoTotalContenedorConCarga = $pesoTotalCargaDentro + $contenedorTara;

    $coordenadas = Calculadora::calcularCoordenadasDoubleLine(
        $palletes_en_contenedor,
        $largoPallet,
        $anchoPallet,
        $largoCaja,
        $anchoCaja,
        $altoCaja,
        $capas,
        $alturaPallet,
        $cajasColocadasEnContenedor,
        $rotarCajas
    );

    $contenedorOrientacion = "doubleline";

} elseif ($tipoDistribucion === 'rectangular') {
    $rectResult = Calculadora::calcularDistribucionRectangular(
        $espacioLibreLargo,
        $espacioLibreAncho,
        $espacioLibreAlto,
        $largoPallet,
        $anchoPallet,
        $alturaPallet,
        $palletesNecesarios,
        $gapEntrePallets
    );

    $palletes_en_contenedor = $rectResult['palletes_en_contenedor'];
    $palletes_fuera = $rectResult['palletes_fuera'];
    $palletesEnContenedor = $rectResult['pallets_colocados'];

    $cajasColocadasEnContenedor = min($cajasNecesarias, $palletesEnContenedor * $cajasPorPallet);
    $productosEnContenedor = min($cantidadProducto, $cajasColocadasEnContenedor * $productosPorCaja);
    $productosFuera = max(0, $cantidadProducto - $productosEnContenedor);
    $palletesFuera = count($palletes_fuera);
    $cajasFuera = max(0, $cajasNecesarias - $cajasColocadasEnContenedor);

    $pesoProductosDentro = $productosEnContenedor * $pesoProducto;
    $pesoCajasDentro = $cajasColocadasEnContenedor * $pesoCaja;
    $pesoPalletsDentro = $palletesEnContenedor * $pesoPallet;
    $pesoTotalCargaDentro = $pesoProductosDentro + $pesoCajasDentro + $pesoPalletsDentro;
    $pesoTotalContenedorConCarga = $pesoTotalCargaDentro + $contenedorTara;

    $coordenadas = Calculadora::calcularCoordenadasRectangular(
        $palletes_en_contenedor,
        $largoPallet,
        $anchoPallet,
        $largoCaja,
        $anchoCaja,
        $altoCaja,
        $cajasX,
        $cajasY,
        $capas,
        $alturaPallet,
        $cajasColocadasEnContenedor,
        $rotarCajas
    );

    $contenedorOrientacion = "rectangular";

} else {
    $palletesCols = max(1, min($palletesEnContenedor, $contenedorPalletesX));
    $palletesRows = (int)ceil($palletesEnContenedor / $palletesCols);
    $palletLayoutWidth = $palletesCols * $palletLargoUsado;
    $palletLayoutDepth = $palletesRows * $palletAnchoUsado;
    $palletStartX = -($espacioLibreLargo / 2) + ($palletLargoUsado / 2);
    $palletStartZ = -($espacioLibreAncho / 2) + ($palletAnchoUsado / 2);

    $coordsResult = Calculadora::calcularCoordenadas(
        $palletesEnContenedor,
        $contenedorPalletesX,
        $espacioLibreLargo,
        $espacioLibreAncho,
        $palletLargoUsado,
        $palletAnchoUsado,
        $alturaPallet,
        $capas,
        $totalCajas,
        $cajasX,
        $cajasY,
        $rotarCajas,
        $largoCaja,
        $anchoCaja,
        $altoCaja,
        $cajasColocadasEnContenedor,
        $palletesNecesarios,
        $gapEntrePallets
    );

    $coordenadas = $coordsResult['coordenadas'];
    $palletes_en_contenedor = $coordsResult['palletes_en_contenedor'];
    $palletes_fuera = $coordsResult['palletes_fuera'];
}

if (empty($palletes_fuera) && !empty($coordsResult['palletes_fuera'])) {
    $palletes_fuera = $coordsResult['palletes_fuera'];
}

$palletesCols = max(1, min($palletesEnContenedor, $contenedorPalletesX));
$palletesRows = (int)ceil($palletesEnContenedor / $palletesCols);

//|--------------------------------------------------------------------------
//| INFORMACIÓN DE PRODUCTOS POR PALLET
//|--------------------------------------------------------------------------
$capacidadMaximaPallet = $totalCajas * $productosPorCaja;

if ($cantidadProducto > 0 && $totalCajas > 0) {
    $productosPrimerPallet = min($totalCajas, $cajasNecesarias) * $productosPorCaja;
    $productosUltimoPallet = $cajasEnUltimoPallet * $productosPorCaja;
} else {
    $productosPrimerPallet = 0;
    $productosUltimoPallet = 0;
}

$faltanUltimoPallet = max(0, $capacidadMaximaPallet - $productosUltimoPallet);
$estadoUltimoPallet = $faltanUltimoPallet > 0 ? 'Incompleto' : 'Completo';

//|--------------------------------------------------------------------------
//| RESPUESTA
//|--------------------------------------------------------------------------
Respuesta::ok([
    "resultado" => [
        "tipo_distribucion" => $tipoDistribucion,
        "tipo_pallet" => $tipoPallet,
        "distribucion_orientacion" => $contenedorOrientacion,
        "cajas_x" => $cajasX,
        "cajas_y" => $cajasY,
        "rotar_cajas" => $rotarCajas ? 1 : 0,
        "cajas_por_nivel" => $cajasPorNivel,
        "capas_por_altura" => $capasPorAltura,
        "capas_por_peso" => $capasPorPeso,
        "capas" => $capas,
        "total_cajas" => $totalCajas,
        "peso_total_cajas" => $pesoTotalCajas,
        "peso_pallet" => $pesoPallet,
        "peso_total_unidad_carga" => $pesoTotalUnidadCarga,
        "peso_total_todos_los_pallets" => $pesoTotalTodosPalets,
        "peso_maximo" => $pesoMaximoPallet,
        "altura_disponible" => $alturaDisponible,
        "altura_maxima_permitida" => $alturaMaximaPermitida,
        "pallet_valido" => $valido,
        "productos_totales" => $cantidadProducto,
        "productos_por_caja" => $productosPorCaja,
        "productos_ultima_caja" => $productosUltimaCaja,
        "cajas_necesarias" => $cajasNecesarias,
        "cajas_usadas" => $cajasUsadas,
        "cajas_disponibles" => max(0, $totalCajas - $cajasUsadas),
        "palletes_necesarios" => $palletesNecesarios,
        "cajas_en_ultimo_pallet" => $cajasEnUltimoPallet,
        "palletes_cols" => $palletesCols,
        "palletes_rows" => $palletesRows,
        "palletes_gap" => $gapEntrePallets,
        "pallet_layout_width" => $palletLayoutWidth ?? null,
        "pallet_layout_depth" => $palletLayoutDepth ?? null,
        "pallet_layout_center_x" => $palletStartX ?? null,
        "pallet_start_z" => $palletStartZ ?? null,
        "palletes_en_contenedor" => $palletes_en_contenedor,
        "palletes_fuera" => $palletes_fuera
    ],
    "caja_interna" => [
        "largo" => $cajaInternaLargo,
        "ancho" => $cajaInternaAncho,
        "alto" => $cajaInternaAlto,
        "peso_empaque" => $pesoEmpaqueInterno,
        "peso_llena" => $pesoCajaInternaLlena,
        "productos_por_caja_interna" => $productosPorCajaInterna,
        "cajas_internas_por_master" => $cajasInternasPorMaster,
        "productos_por_caja_master" => $productosPorCajaMaster
    ],
    "caja" => [
        "largo" => $largoCaja,
        "ancho" => $anchoCaja,
        "alto" => $altoCaja,
        "peso" => $pesoCaja,
        "peso_total_master" => $pesoTotalCajaMaster,
        "carga_maxima" => $pesoMaximoCaja
    ],
    "pallet" => [
        "tipo" => $tipoPallet,
        "largo" => $largoPallet,
        "ancho" => $anchoPallet,
        "alto" => $alturaPallet,
        "peso" => $pesoPallet,
        "capacidad" => $pesoMaximoPallet,
        "apilado" => $apiladoPallet
    ],
    "contenedor" => [
        "tipo" => $tipoContenedor,
        "medida_int" => [
            "largo" => $contenedorMedidaIntLargo,
            "ancho" => $contenedorMedidaIntAncho,
            "alto" => $contenedorMedidaIntAlto
        ],
        "medida_ext" => [
            "largo" => $contenedorMedidaExtLargo,
            "ancho" => $contenedorMedidaExtAncho,
            "alto" => $contenedorMedidaExtAlto
        ],
        "volumen" => $contenedorVolumen,
        "peso" => $contenedorPesoBruto,
        "tara" => $contenedorTara,
        "peso_neto_disponible" => $pesoNetoContenedor,
        "peso_total_carga" => $pesoTotalTodosPalets,
        "peso_total_contenedor" => $pesoTotalTodosPalets + $contenedorTara,
        "ocupacion_volumen" => $contenedorVolumen > 0 ? ($volumenTotalPalletes / $contenedorVolumen) : 0,
        "medida_int_cm" => $contenedorInteriorCm,
        "total_altura_pallet" => $totalAlturaPallet,
        "cabe_en_contenedor" => $contenedorCabePallet,
        "cabe_por_volumen" => $cabePorVolumen,
        "cabe_por_peso_contenedor" => $cabePorPesoContenedor,
        "cabe_por_area" => $cabePorArea,
        "contenedor_valido" => $contenedorValido,
        "pallet_volumen" => $palletVolumen,
        "volumen_total_palletes" => $volumenTotalPalletes,
        "palletes_por_base" => $contenedorPalletesBase,
        "palletes_x" => $contenedorPalletesX,
        "palletes_y" => $contenedorPalletesY,
        "orientacion_pallet" => $contenedorOrientacion,
        "palletes_en_contenedor" => $palletesEnContenedor,
        "cajas_en_contenedor" => $cajasColocadasEnContenedor,
        "productos_en_contenedor" => $productosEnContenedor,
        "peso_total_carga_dentro" => $pesoTotalCargaDentro,
        "peso_total_contenedor_con_carga" => $pesoTotalContenedorConCarga,
        "productos_fuera" => $productosFuera,
        "palletes_fuera" => $palletesFuera,
        "cajas_fuera" => $cajasFuera,
        "espacio_libre_largo_cm" => round($espacioLibreLargo, 1),
        "espacio_libre_ancho_cm" => round($espacioLibreAncho, 1),
        "espacio_libre_alto_cm" => round($espacioLibreAlto, 1),
        "margen_lateral_cm" => $margenLateral,
        "margen_frontal_cm" => $margenFrontal,
        "margen_superior_cm" => $margenSuperior,
        "gap_entre_pallets_cm" => $gapEntrePallets,
        "gap_entre_cajas_cm" => 0
    ],
    "coordenadas" => $coordenadas,
    "info_pallet" => [
        "primer_pallet" => [
            "productos" => $productosPrimerPallet
        ],
        "ultimo_pallet" => [
            "productos" => $productosUltimoPallet,
            "capacidad_maxima" => $capacidadMaximaPallet,
            "faltan" => $faltanUltimoPallet,
            "estado" => $estadoUltimoPallet
        ]
    ]
]);
