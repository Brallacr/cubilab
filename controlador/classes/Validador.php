<?php

class Validador
{
    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE DATOS DE ENTRADA
    //|--------------------------------------------------------------------------
    public static function validarDatosEntrada($data)
    {
        if (!$data) {
            return ["valido" => false, "mensaje" => "No se recibieron datos válidos"];
        }

        if (!isset($data["distribucion"]) || !isset($data["caja"]) || !isset($data["pallet"]) || !isset($data["contenedor"])) {
            return ["valido" => false, "mensaje" => "Faltan datos de distribución, caja, pallet o contenedor"];
        }

        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE TIPO DE DISTRIBUCIÓN
    //|--------------------------------------------------------------------------
    public static function validarTipoDistribucion($tipoDistribucion)
    {
        $tiposValidos = ['horizontal', 'rectangular', 'doubleline'];

        if (empty($tipoDistribucion)) {
            return ["valido" => false, "mensaje" => "Debe seleccionar un Tipo de Distribución"];
        }

        if (!in_array($tipoDistribucion, $tiposValidos)) {
            return ["valido" => false, "mensaje" => "Tipo de distribución inválido. Opciones válidas: " . implode(", ", $tiposValidos)];
        }

        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE DIMENSIONES DE PRODUCTO
    //|--------------------------------------------------------------------------
    public static function validarDimensionesProducto($largo, $ancho, $alto)
    {
        if ($largo <= 0 || $ancho <= 0 || $alto <= 0) {
            return ["valido" => false, "mensaje" => "Las dimensiones del producto deben ser mayores a cero"];
        }
        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE CAJA MASTER
    //|--------------------------------------------------------------------------
    public static function validarCajaMaster($largo, $ancho, $alto, $peso, $cargaMaxima)
    {
        if ($largo <= 0 || $ancho <= 0 || $alto <= 0 || $peso <= 0 || $cargaMaxima <= 0) {
            return ["valido" => false, "mensaje" => "Las dimensiones y peso de la caja deben ser mayores a cero"];
        }
        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE PRODUCTOS POR CAJA
    //|--------------------------------------------------------------------------
    public static function validarProductoCaja($productosPorCaja)
    {
        if ($productosPorCaja <= 0) {
            return ["valido" => false, "mensaje" => "La cantidad de productos por caja interna debe ser mayor a cero"];
        }
        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE CAPACIDAD DE CAJA
    //|--------------------------------------------------------------------------
    public static function validarCapacidadCaja($productosPorCaja, $capacidadUtil, $pesoProducto)
    {
        if ($productosPorCaja <= 0) {
            $maxProductosPeso = 0;
            if ($pesoProducto > 0 && $capacidadUtil > 0) {
                $maxProductosPeso = (int)floor($capacidadUtil / $pesoProducto);
            }
            return [
                "valido" => false,
                "mensaje" => "La caja no puede soportar el peso del producto o no tiene capacidad útil",
                "message" => "La caja no puede soportar el peso del producto o no tiene capacidad útil",
                "max_productos_dimension" => $productosPorCaja,
                "max_productos_peso" => $maxProductosPeso
            ];
        }

        if ($pesoProducto > 0 && ($productosPorCaja * $pesoProducto) > $capacidadUtil) {
            $maxProductosPeso = (int)floor($capacidadUtil / $pesoProducto);
            return [
                "valido" => false,
                "mensaje" => "La capacidad útil de la caja no soporta la cantidad de productos indicada",
                "message" => "La capacidad útil de la caja no soporta la cantidad de productos indicada",
                "max_productos_dimension" => $productosPorCaja,
                "max_productos_peso" => $maxProductosPeso
            ];
        }

        return ["valido" => true];
    }

    //|--------------------------------------------------------------------------
    //| VALIDACIÓN DE CAJAS POR NIVEL
    //|--------------------------------------------------------------------------
    public static function validarCajasPorNivel($cajasPorNivel)
    {
        if ($cajasPorNivel <= 0) {
            return ["valido" => false, "mensaje" => "La caja es demasiado grande para el pallet seleccionado"];
        }
        return ["valido" => true];
    }
}
