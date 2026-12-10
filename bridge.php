<?php

//|--------------------------------------------------------------------------
//| BRIDGE - Punto de Integración para Sistemas Externos
//|--------------------------------------------------------------------------
//|
//| Este archivo actúa como puente entre aplicaciones externas y el
//| controlador principal de cálculo (controlador/calcularController.php).
//|
//| ¿Qué recibe?
//|   - Una petición POST con cuerpo JSON que contiene los datos de
//|     empaque y paletización.
//|
//| ¿Qué transforma?
//|   - Valida la estructura básica del JSON recibido.
//|   - Si la estructura es válida, delega el procesamiento al
//|     controlador principal sin modificar los datos.
//|   - Si la estructura es inválida, devuelve un error en el mismo
//|     formato JSON que el controlador.
//|
//| ¿Qué entrega?
//|   - La misma respuesta JSON que entrega controlador.php,
//|     garantizando compatibilidad total con el flujo actual.
//|
//| ¿Cómo reutilizarlo?
//|   - Cualquier sistema externo simplemente debe enviar un POST
//|     con JSON a este archivo. No necesita conocer la arquitectura
//|     interna del proyecto.
//|   - El Bridge puede extenderse para transformar datos de entrada
//|     de diferentes formatos externos sin modificar el controlador.
//|
//|--------------------------------------------------------------------------

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

$input = file_get_contents("php://input");
$data = json_decode($input, true);

//|--------------------------------------------------------------------------
//| VALIDACIÓN DE ESTRUCTURA BÁSICA
//|--------------------------------------------------------------------------

if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "No se recibieron datos válidos",
        "mensaje" => "No se recibieron datos válidos"
    ], JSON_PRETTY_PRINT);
    exit;
}

$camposRequeridos = ["distribucion", "caja", "pallet", "contenedor"];
$camposFaltantes = [];

foreach ($camposRequeridos as $campo) {
    if (!isset($data[$campo])) {
        $camposFaltantes[] = $campo;
    }
}

if (!empty($camposFaltantes)) {
    echo json_encode([
        "success" => false,
        "message" => "Faltan campos requeridos: " . implode(", ", $camposFaltantes),
        "mensaje" => "Faltan campos requeridos: " . implode(", ", $camposFaltantes)
    ], JSON_PRETTY_PRINT);
    exit;
}

//|--------------------------------------------------------------------------
//| DELEGACIÓN AL CONTROLADOR PRINCIPAL
//|--------------------------------------------------------------------------
//| El Bridge no modifica los datos. Simplemente incluye el controlador
//| principal que se encarga de toda la lógica de validación, cálculo
//| y respuesta. Esto garantiza que la respuesta sea idéntica a la del
//| flujo actual del frontend.
//|--------------------------------------------------------------------------

require __DIR__ . '/controlador/calcularController.php';