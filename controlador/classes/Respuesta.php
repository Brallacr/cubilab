<?php

class Respuesta
{
    //|--------------------------------------------------------------------------
    //| RESPUESTA DE ERROR
    //|--------------------------------------------------------------------------
    public static function error($mensaje, $codigo = 400, $extra = [])
    {
        http_response_code($codigo);

        $payload = array_merge([
            "success" => false,
            "message" => $mensaje,
            "mensaje" => $mensaje
        ], $extra);

        echo json_encode($payload, JSON_PRETTY_PRINT);
        exit;
    }

    //|--------------------------------------------------------------------------
    //| RESPUESTA EXITOSA
    //|--------------------------------------------------------------------------
    public static function ok($data = [])
    {
        $payload = array_merge(["success" => true], $data);
        echo json_encode($payload, JSON_PRETTY_PRINT);
        exit;
    }
}
