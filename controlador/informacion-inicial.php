<?php

//|--------------------------------------------------------------------------
//| ENDPOINT DE INFORMACIÓN INICIAL
//|--------------------------------------------------------------------------
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$input = file_get_contents("php://input");
$data = json_decode($input, true);

$rutaJson = dirname(__DIR__) . '/json/informacion_inicial.json';
file_put_contents(
    $rutaJson,
    json_encode($data)
);

echo json_encode([
    "success" => true,
    "data" => $data
], JSON_PRETTY_PRINT);
