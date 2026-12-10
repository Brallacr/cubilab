<?php

class Calculadora
{
    //|--------------------------------------------------------------------------
    //| CAJAS INTERNAS POR DIMENSIÓN
    //|--------------------------------------------------------------------------
    public static function calcularCajasInternasDimension($largoCaja, $anchoCaja, $altoCaja, $largoInterna, $anchoInterna, $altoInterna)
    {
        $cajasInternasX = (int)floor($largoCaja / $largoInterna);
        $cajasInternasY = (int)floor($anchoCaja / $anchoInterna);
        $cajasInternasZ = (int)floor($altoCaja / $altoInterna);
        return $cajasInternasX * $cajasInternasY * $cajasInternasZ;
    }

    //|--------------------------------------------------------------------------
    //| ESPACIO LIBRE DEL CONTENEDOR
    //|--------------------------------------------------------------------------
    public static function calcularEspacioLibre($largoInt, $anchoInt, $altoInt, $margenLateral = 5, $margenFrontal = 5, $margenSuperior = 10)
    {
        $largoCm = $largoInt * 100;
        $anchoCm = $anchoInt * 100;
        $altoCm = $altoInt * 100;

        return [
            "largo" => $largoCm - (2 * $margenLateral),
            "ancho" => $anchoCm - (2 * $margenFrontal),
            "alto" => $altoCm - $margenSuperior
        ];
    }

    //|--------------------------------------------------------------------------
    //| PALLETS EN CONTENEDOR (DISTRIBUCIÓN HORIZONTAL)
    //|--------------------------------------------------------------------------
    public static function calcularPalletsEnContenedor($espacioLibreLargo, $espacioLibreAncho, $largoPallet, $anchoPallet, $gap = 0.7)
    {
        $orientacionNormal = [
            "x" => max(0, (int)floor($espacioLibreLargo / ($largoPallet + $gap))),
            "y" => max(0, (int)floor($espacioLibreAncho / ($anchoPallet + $gap)))
        ];

        $orientacionRotada = [
            "x" => max(0, (int)floor($espacioLibreLargo / ($anchoPallet + $gap))),
            "y" => max(0, (int)floor($espacioLibreAncho / ($largoPallet + $gap)))
        ];

        if (($orientacionRotada["x"] * $orientacionRotada["y"]) > ($orientacionNormal["x"] * $orientacionNormal["y"])) {
            return ["x" => $orientacionRotada["x"], "y" => $orientacionRotada["y"], "orientacion" => "rotada"];
        }

        return ["x" => $orientacionNormal["x"], "y" => $orientacionNormal["y"], "orientacion" => "normal"];
    }

    //|--------------------------------------------------------------------------
    //| CAJAS NECESARIAS
    //|--------------------------------------------------------------------------
    public static function calcularCajasNecesarias($cantidadProducto, $productosPorCaja)
    {
        if ($cantidadProducto <= 0) {
            return ["cajas" => null, "productosUltimaCaja" => null];
        }

        $cajasNecesarias = (int)ceil($cantidadProducto / $productosPorCaja);
        $productosUltimaCaja = $cantidadProducto % $productosPorCaja;
        if ($productosUltimaCaja === 0) {
            $productosUltimaCaja = $productosPorCaja;
        }

        return ["cajas" => $cajasNecesarias, "productosUltimaCaja" => $productosUltimaCaja];
    }

    //|--------------------------------------------------------------------------
    //| COORDENADAS - DISTRIBUCIÓN HORIZONTAL
    //|--------------------------------------------------------------------------
    public static function calcularCoordenadas(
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
        $gapEntrePallets = 0.7
    )
    {
        $coordenadas = [];
        $palletes_en_contenedor = [];
        $palletes_fuera = [];

        $palletesCols = max(1, min($palletesEnContenedor, $contenedorPalletesX));
        $palletesRows = (int)ceil($palletesEnContenedor / $palletesCols);
        $palletLayoutWidth = $palletesCols * $palletLargoUsado;
        $palletLayoutDepth = $palletesRows * $palletAnchoUsado;
        $palletStartX = -($espacioLibreLargo / 2) + ($palletLargoUsado / 2);
        $palletStartZ = -($espacioLibreAncho / 2) + ($palletAnchoUsado / 2);

        if ($palletesEnContenedor > 0) {
            $boxesRemaining = $cajasColocadasEnContenedor;

            for ($palletIndex = 0; $palletIndex < $palletesEnContenedor; $palletIndex++) {
                $row = (int)floor($palletIndex / $palletesCols);
                $col = $palletIndex % $palletesCols;

                $originX = $palletStartX + $col * $palletLargoUsado;
                $originZ = $palletStartZ + $row * $palletAnchoUsado;

                $palletes_en_contenedor[] = [
                    "x" => $originX,
                    "y" => $alturaPallet / 2,
                    "z" => $originZ
                ];

                $boxesInThisPallet = min($totalCajas, $boxesRemaining);
                $boxesPlaced = 0;

                for ($nivel = 0; $nivel < $capas && $boxesPlaced < $boxesInThisPallet; $nivel++) {
                    for ($x = 0; $x < $cajasX && $boxesPlaced < $boxesInThisPallet; $x++) {
                        for ($z = 0; $z < $cajasY && $boxesPlaced < $boxesInThisPallet; $z++) {
                            $cajaLadoX = $rotarCajas ? $anchoCaja : $largoCaja;
                            $cajaLadoZ = $rotarCajas ? $largoCaja : $anchoCaja;

                            $worldX = $originX - ($palletLargoUsado / 2) + ($x * $cajaLadoX) + ($cajaLadoX / 2);
                            $worldZ = $originZ - ($palletAnchoUsado / 2) + ($z * $cajaLadoZ) + ($cajaLadoZ / 2);

                            $coordenadas[] = [
                                "x" => $worldX,
                                "y" => ($nivel * $altoCaja) + $alturaPallet + ($altoCaja / 2),
                                "z" => $worldZ,
                                "nivel" => $nivel + 1,
                                "rotacion" => 0,
                                "pallet" => $palletIndex + 1
                            ];

                            $boxesPlaced++;
                        }
                    }
                }

                $boxesRemaining -= $boxesPlaced;
            }
        }

        $fueraCount = max(0, $palletesNecesarios - $palletesEnContenedor);
        for ($i = 0; $i < $fueraCount; $i++) {
            $offsetX = ($espacioLibreLargo / 2) + 50 + ($i * ($palletLargoUsado + $gapEntrePallets));
            $palletes_fuera[] = [
                "x" => $offsetX,
                "y" => $alturaPallet / 2,
                "z" => 0
            ];
        }

        return [
            'coordenadas' => $coordenadas,
            'palletes_en_contenedor' => $palletes_en_contenedor,
            'palletes_fuera' => $palletes_fuera
        ];
    }

    //|--------------------------------------------------------------------------
    //| DISTRIBUCIÓN RECTANGULAR (BLOQUES DE 4)
    //|--------------------------------------------------------------------------
    public static function calcularDistribucionRectangular(
        $espacioLibreLargo,
        $espacioLibreAncho,
        $espacioLibreAlto,
        $largoPallet,
        $anchoPallet,
        $alturaPallet,
        $palletesNecesarios,
        $gapEntrePallets = 0.7
    ) {
        $palletes_en_contenedor = [];
        $palletes_fuera = [];
        $palletesColocados = 0;

        $halfX = $espacioLibreLargo / 2.0;
        $halfZ = $espacioLibreAncho / 2.0;

        $L = (float)$largoPallet;
        $A = (float)$anchoPallet;
        $S = $L + $A;

        $addPallet = function(&$list, $x, $z, $halfW, $halfD, $orientacion, $indice) use ($alturaPallet) {
            $list[] = [
                'x' => $x,
                'y' => $alturaPallet / 2,
                'z' => $z,
                'orientacion' => $orientacion,
                'indice' => $indice,
                'left' => $x - $halfW,
                'right' => $x + $halfW,
                'back' => $z - $halfD,
                'front' => $z + $halfD
            ];
        };

        $bloque = [
            0 => ['ox' => $A / 2,      'oz' => $A + $L / 2, 'hw' => $A / 2, 'hd' => $L / 2, 'orientacion' => 'vertical'],
            1 => ['ox' => $L / 2,      'oz' => $A / 2,      'hw' => $L / 2, 'hd' => $A / 2, 'orientacion' => 'horizontal'],
            2 => ['ox' => $L + $A / 2, 'oz' => $L / 2,      'hw' => $A / 2, 'hd' => $L / 2, 'orientacion' => 'vertical'],
            3 => ['ox' => $A + $L / 2, 'oz' => $L + $A / 2, 'hw' => $L / 2, 'hd' => $A / 2, 'orientacion' => 'horizontal'],
        ];

        $paso = $S + $gapEntrePallets;
        $cols = (int)floor(($espacioLibreLargo + $gapEntrePallets) / $paso);
        $filas = (int)floor(($espacioLibreAncho + $gapEntrePallets) / $paso);

        for ($fila = 0; $fila < $filas && $palletesColocados < $palletesNecesarios; $fila++) {
            for ($col = 0; $col < $cols && $palletesColocados < $palletesNecesarios; $col++) {
                $X0 = -$halfX + $col * $paso;
                $Z0 = -$halfZ + $fila * $paso;

                if (($X0 + $S) > $halfX || ($Z0 + $S) > $halfZ) {
                    continue;
                }

                foreach ($bloque as $p) {
                    if ($palletesColocados >= $palletesNecesarios) {
                        break;
                    }
                    $cx = $X0 + $p['ox'];
                    $cz = $Z0 + $p['oz'];
                    $addPallet(
                        $palletes_en_contenedor,
                        $cx, $cz, $p['hw'], $p['hd'],
                        $p['orientacion'],
                        $palletesColocados + 1
                    );
                    $palletesColocados++;
                }
            }
        }

        $seSuperpone = function($list, $left, $right, $back, $front) use ($halfX, $halfZ) {
            if ($left < -$halfX || $right > $halfX || $back < -$halfZ || $front > $halfZ) {
                return true;
            }
            foreach ($list as $p) {
                if (!($right <= $p['left'] || $p['right'] <= $left || $front <= $p['back'] || $p['back'] <= $front)) {
                    return true;
                }
            }
            return false;
        };

        $bordeDerechoReal = -$halfX;
        $bordeFrenteReal  = -$halfZ;
        foreach ($palletes_en_contenedor as $p) {
            if ($p['right'] > $bordeDerechoReal) $bordeDerechoReal = $p['right'];
            if ($p['front'] > $bordeFrenteReal)  $bordeFrenteReal  = $p['front'];
        }

        if ($palletesColocados < $palletesNecesarios) {
            $hw = $A / 2;
            $hd = $L / 2;
            $origenXRelleno = $bordeDerechoReal + $gapEntrePallets + $hw;
            $candidatos = [
                [ $origenXRelleno, -$halfZ + $hd ],
                [ -$halfX + $hw, $bordeFrenteReal + $gapEntrePallets + $hd ],
            ];
            foreach ($candidatos as $c) {
                $cx = $c[0];
                $cz = $c[1];
                if (!$seSuperpone($palletes_en_contenedor, $cx - $hw, $cx + $hw, $cz - $hd, $cz + $hd)) {
                    $addPallet($palletes_en_contenedor, $cx, $cz, $hw, $hd, 'vertical', $palletesColocados + 1);
                    $palletesColocados++;
                    if ($cx + $hw > $bordeDerechoReal) $bordeDerechoReal = $cx + $hw;
                    if ($cz + $hd > $bordeFrenteReal)  $bordeFrenteReal  = $cz + $hd;
                    break;
                }
            }
        }

        if ($palletesColocados < $palletesNecesarios) {
            $h = end($palletes_en_contenedor);
            $hw = $L / 2;
            $hd = $A / 2;
            $candidatos = [
                [ $h['right'] + $gapEntrePallets + $hw, -$halfZ + $hd ],
                [ $h['x'], $h['front'] + $gapEntrePallets + $hd ],
                [ -$halfX + $hw, $bordeFrenteReal + $gapEntrePallets + $hd ],
            ];
            foreach ($candidatos as $c) {
                $cx = $c[0];
                $cz = $c[1];
                if (!$seSuperpone($palletes_en_contenedor, $cx - $hw, $cx + $hw, $cz - $hd, $cz + $hd)) {
                    $addPallet($palletes_en_contenedor, $cx, $cz, $hw, $hd, 'horizontal', $palletesColocados + 1);
                    $palletesColocados++;
                    break;
                }
            }
        }

        $palletsFueraCount = max(0, $palletesNecesarios - $palletesColocados);
        $offsetXFuera = $halfX + 50;
        for ($i = 0; $i < $palletsFueraCount; $i++) {
            $palletes_fuera[] = [
                'x' => $offsetXFuera + ($i * ($L + $gapEntrePallets)),
                'y' => $alturaPallet / 2,
                'z' => 0,
                'orientacion' => 'fuera',
                'indice' => $palletesColocados + $i + 1
            ];
        }

        return [
            'palletes_en_contenedor' => $palletes_en_contenedor,
            'palletes_fuera' => $palletes_fuera,
            'pallets_colocados' => $palletesColocados,
            'pallets_totales_necesarios' => $palletesNecesarios
        ];
    }

    //|--------------------------------------------------------------------------
    //| DISTRIBUCIÓN DOUBLE LINE PACK
    //|--------------------------------------------------------------------------
    public static function calcularDistribucionDoubleLine(
        $espacioLibreLargo,
        $espacioLibreAncho,
        $espacioLibreAlto,
        $largoPallet,
        $anchoPallet,
        $alturaPallet,
        $palletesNecesarios,
        $gapEntrePallets = 0.7
    ) {
        $palletes_en_contenedor = [];
        $palletes_fuera = [];
        $palletesColocados = 0;

        $halfX = $espacioLibreLargo / 2.0;
        $halfZ = $espacioLibreAncho / 2.0;

        $L = (float)$largoPallet;
        $A = (float)$anchoPallet;

        if ($espacioLibreLargo <= 600) {
            $topRowCount = 7;
            $bottomRowCount = 4;
        } else {
            $topRowCount = 15;
            $bottomRowCount = 10;
        }

        $topRowGap = ($espacioLibreLargo > 600) ? 0 : $gapEntrePallets;
        $topRowWidth = $topRowCount * $A + ($topRowCount - 1) * $topRowGap;
        $topRowStartX = -$halfX + ($espacioLibreLargo - $topRowWidth) / 2 + $A / 2;
        $topRowZ = -$halfZ + $L / 2;

        for ($i = 0; $i < $topRowCount && $palletesColocados < $palletesNecesarios; $i++) {
            $x = $topRowStartX + $i * ($A + $topRowGap);
            $palletes_en_contenedor[] = [
                'x' => $x,
                'y' => $alturaPallet / 2,
                'z' => $topRowZ,
                'orientacion' => 'vertical',
                'indice' => $palletesColocados + 1
            ];
            $palletesColocados++;
        }

        $bottomRowWidth = $bottomRowCount * $L;
        $totalGapSpace = $espacioLibreLargo - $bottomRowWidth;
        $gapBetween = $totalGapSpace / ($bottomRowCount + 1);
        $bottomRowZ = $halfZ - $A / 2;

        for ($i = 0; $i < $bottomRowCount && $palletesColocados < $palletesNecesarios; $i++) {
            $x = -$halfX + $gapBetween * ($i + 1) + $L / 2 + $i * $L;
            $palletes_en_contenedor[] = [
                'x' => $x,
                'y' => $alturaPallet / 2,
                'z' => $bottomRowZ,
                'orientacion' => 'horizontal',
                'indice' => $palletesColocados + 1
            ];
            $palletesColocados++;
        }

        $palletsFueraCount = max(0, $palletesNecesarios - $palletesColocados);
        $offsetXFuera = $halfX + 50;
        for ($i = 0; $i < $palletsFueraCount; $i++) {
            $palletes_fuera[] = [
                'x' => $offsetXFuera + ($i * ($L + $gapEntrePallets)),
                'y' => $alturaPallet / 2,
                'z' => 0,
                'orientacion' => 'fuera',
                'indice' => $palletesColocados + $i + 1
            ];
        }

        return [
            'palletes_en_contenedor' => $palletes_en_contenedor,
            'palletes_fuera' => $palletes_fuera,
            'pallets_colocados' => $palletesColocados,
            'pallets_totales_necesarios' => $palletesNecesarios
        ];
    }

    //|--------------------------------------------------------------------------
    //| COORDENADAS - DISTRIBUCIÓN RECTANGULAR
    //|--------------------------------------------------------------------------
    public static function calcularCoordenadasRectangular(
        $palletesInfo,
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
        $rotarCajas = false
    ) {
        $coordenadas = [];
        $cajasColocadas = 0;

        foreach ($palletesInfo as $palletIndex => $palletData) {
            if ($cajasColocadas >= $cajasColocadasEnContenedor) {
                break;
            }

            $originX = $palletData['x'];
            $originZ = $palletData['z'];
            $esVertical = $palletData['orientacion'] === 'vertical';

            $pfX = $esVertical ? $anchoPallet : $largoPallet;
            $pfZ = $esVertical ? $largoPallet : $anchoPallet;

            if ($esVertical) {
                $cajaLadoX = $rotarCajas ? $largoCaja : $anchoCaja;
                $cajaLadoZ = $rotarCajas ? $anchoCaja : $largoCaja;
            } else {
                $cajaLadoX = $rotarCajas ? $anchoCaja : $largoCaja;
                $cajaLadoZ = $rotarCajas ? $largoCaja : $anchoCaja;
            }

            $cajasX = (int)floor($pfX / $cajaLadoX);
            $cajasY = (int)floor($pfZ / $cajaLadoZ);
            $cajasPorPallet = $cajasX * $cajasY;

            for ($nivel = 0; $nivel < $capas && $cajasColocadas < $cajasColocadasEnContenedor; $nivel++) {
                for ($x = 0; $x < $cajasX && $cajasColocadas < $cajasColocadasEnContenedor; $x++) {
                    for ($z = 0; $z < $cajasY && $cajasColocadas < $cajasColocadasEnContenedor; $z++) {
                        $worldX = $originX - ($pfX / 2) + ($x * $cajaLadoX) + ($cajaLadoX / 2);
                        $worldZ = $originZ - ($pfZ / 2) + ($z * $cajaLadoZ) + ($cajaLadoZ / 2);

                        $coordenadas[] = [
                            "x" => $worldX,
                            "y" => ($nivel * $altoCaja) + $alturaPallet + ($altoCaja / 2),
                            "z" => $worldZ,
                            "nivel" => $nivel + 1,
                            "rotacion" => $esVertical ? 90 : 0,
                            "pallet" => $palletIndex + 1,
                            "orientacion_pallet" => $esVertical ? "vertical" : "horizontal"
                        ];

                        $cajasColocadas++;
                    }
                }
            }
        }

        return $coordenadas;
    }

    //|--------------------------------------------------------------------------
    //| COORDENADAS - DISTRIBUCIÓN DOUBLE LINE
    //|--------------------------------------------------------------------------
    public static function calcularCoordenadasDoubleLine(
        $palletesInfo,
        $largoPallet,
        $anchoPallet,
        $largoCaja,
        $anchoCaja,
        $altoCaja,
        $capas,
        $alturaPallet,
        $cajasColocadasEnContenedor,
        $rotarCajas = false
    ) {
        $coordenadas = [];
        $cajasColocadas = 0;

        foreach ($palletesInfo as $palletIndex => $palletData) {
            if ($cajasColocadas >= $cajasColocadasEnContenedor) {
                break;
            }

            $originX = $palletData['x'];
            $originZ = $palletData['z'];
            $esVertical = $palletData['orientacion'] === 'vertical';

            $pfX = $esVertical ? $anchoPallet : $largoPallet;
            $pfZ = $esVertical ? $largoPallet : $anchoPallet;

            if ($esVertical) {
                $cajaLadoX = $rotarCajas ? $largoCaja : $anchoCaja;
                $cajaLadoZ = $rotarCajas ? $anchoCaja : $largoCaja;
            } else {
                $cajaLadoX = $rotarCajas ? $anchoCaja : $largoCaja;
                $cajaLadoZ = $rotarCajas ? $largoCaja : $anchoCaja;
            }

            $cajasX = (int)floor($pfX / $cajaLadoX);
            $cajasY = (int)floor($pfZ / $cajaLadoZ);

            for ($nivel = 0; $nivel < $capas && $cajasColocadas < $cajasColocadasEnContenedor; $nivel++) {
                for ($x = 0; $x < $cajasX && $cajasColocadas < $cajasColocadasEnContenedor; $x++) {
                    for ($z = 0; $z < $cajasY && $cajasColocadas < $cajasColocadasEnContenedor; $z++) {
                        $worldX = $originX - ($pfX / 2) + ($x * $cajaLadoX) + ($cajaLadoX / 2);
                        $worldZ = $originZ - ($pfZ / 2) + ($z * $cajaLadoZ) + ($cajaLadoZ / 2);

                        $coordenadas[] = [
                            "x" => $worldX,
                            "y" => ($nivel * $altoCaja) + $alturaPallet + ($altoCaja / 2),
                            "z" => $worldZ,
                            "nivel" => $nivel + 1,
                            "rotacion" => $esVertical ? 90 : 0,
                            "pallet" => $palletIndex + 1,
                            "orientacion_pallet" => $esVertical ? "vertical" : "horizontal"
                        ];

                        $cajasColocadas++;
                    }
                }
            }
        }

        return $coordenadas;
    }
}
