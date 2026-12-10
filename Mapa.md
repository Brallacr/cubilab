
# Mapa de Integración — CubiLab3D v5.0

## Arquitectura

```
visualizador/index.php
  └── assets/js/app.js (module, fetch POST)
        └── controlador/calcularController.php
              ├── controlador/classes/Validador.php
              ├── controlador/classes/Calculadora.php
              ├── controlador/classes/Respuesta.php
              └── controlador/config.php

Sistema externo (POST JSON)
  └── bridge.php (valida estructura → delega al controlador)
        └── controlador/calcularController.php
```




## Responsabilidades

| Archivo | Responsabilidad |
|---------|-----------------|
| `visualizador/index.php` | Shell HTML — 3 paneles (izquierdo: configuración, central: resultados+3D, derecho: pallet/contenedor) |
| `assets/js/app.js` | Frontend: forma el JSON, envía POST, renderiza resultados y escena Three.js |
| `controlador/calcularController.php` | Orquesta: validación → cálculo → respuesta JSON |
| `controlador/classes/Validador.php` | Valida: presencia de datos, tipos de distribución, dimensiones, capacidad |
| `controlador/classes/Calculadora.php` | Algoritmos matemáticos: cajas por dimensión, coordenadas 3D por estrategia |
| `controlador/classes/Respuesta.php` | Helpers estáticos: `ok()` y `error()` para respuestas JSON normalizadas |
| `controlador/config.php` | Constantes físicas (márgenes, alturas) y CORS |
| `controlador/informacion-inicial.php` | Endpoint auxiliar para persistencia de config (no usado por el frontend) |
| `bridge.php` | Punto de integración universal para sistemas externos |

## Estrategias de Distribución

| Tipo | Descripción | Método de coordenadas |
|------|-------------|----------------------|
| `horizontal` | Grid simple de pallets en el contenedor | `calcularCoordenadas()` |
| `rectangular` | Bloques de 4 pallets con hueco central + relleno | `calcularCoordenadasRectangular()` |
| `doubleline` | Dos filas longitudinales (verticales arriba, horizontales abajo) | `calcularCoordenadasDoubleLine()` |


