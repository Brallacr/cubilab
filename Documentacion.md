# CubiLab3D v5.0 — Documentación del Sistema

## Resumen

Sistema de cálculos de empaque y paletización 3D. El usuario ingresa datos de productos, cajas y contenedores; el backend calcula la distribución óptima y el frontend renderiza el resultado en 3D con Three.js.

**Stack:** PHP 8+ (backend), HTML5/JS/CSS (frontend), Three.js v0.179.1 (visualización 3D).


## Estructura del Proyecto

```
packaging3d-v5/
├── controlador/                    # Backend — lógica de cálculo
│   ├── calcularController.php      # Endpoint principal (POST)
│   ├── config.php                  # Constantes físicas y CORS
│   ├── informacion-inicial.php     # Endpoint auxiliar (persistencia de config)
│   └── classes/
│       ├── Calculadora.php         # Motor matemático y coordenadas 3D
│       ├── Respuesta.php           # Helpers para respuestas JSON normalizadas
│       └── Validador.php           # Validaciones de regla de negocio
├── assets/
│   ├── css/visualizador.css        # Estilos del layout y resultados
│   └── js/app.js                   # Lógica frontend (formularios, API, Three.js)
├── visualizador/index.php          # Página HTML principal (SPA)
├── bridge.php                        # Punto de integración para sistemas externos
├── DOCUMENTACION.md                # Este archivo
└── Mapa.md                           # Mapa de integración (diagramas)
```

## Flujo de Funcionamiento

```
Frontend (index.php + app.js)
  │  POST JSON → controlador/calcularController.php
  │
  ▼
calcularController.php
  │  require → Validador.php, Calculadora.php, Respuesta.php, config.php
  │  1. Validar datos de entrada
  │  2. Calcular cajas por dimensión, espacio libre, capas, pallets
  │  3. Generar coordenadas 3D según estrategia (horizontal / rectangular / doubleline)
  │  4. Responder con JSON (Respuesta::ok o Respuesta::error)
  │
  ▼
Frontend recibe JSON → renderiza panel de resultados + escena Three.js
```

### Paso a paso

| Paso | Qué ocurre | Dónde |
|------|-------------|-------|
| 1 | Usuario completa el formulario (producto, caja, pallet, contenedor) | `visualizador/index.php` |
| 2 | `app.js` serializa los datos y envía POST a `../controlador/calcularController.php` | `assets/js/app.js` |
| 3 | El controlador incluye `config.php`, `Validador.php`, `Calculadora.php`, `Respuesta.php` | `controlador/calcularController.php` |
| 4 | `Validador` verifica: presencia de datos, tipos de distribución, dimensiones positivas, capacidad de caja, cajas por nivel | `controlador/classes/Validador.php` |
| 5 | `Calculadora` ejecuta algoritmos según `tipoDistribucion` y genera coordenadas `{x, y, z, nivel, rotacion, pallet, orientacion_pallet}` | `controlador/classes/Calculadora.php` |
| 6 | `Respuesta::ok()` envía JSON con `resultado`, datos físicos, `coordenadas` y `info_pallet` | `controlador/classes/Respuesta.php` |
| 7 | `app.js` renderiza el panel de resultados y dibuja pallets/cajas/contenedor en la escena Three.js | `assets/js/app.js` |

## Integración Externa (Bridge)

`bridge.php` recibe JSON de sistemas externos, valida los campos `distribucion`, `caja`, `pallet` y `contenedor`, y delega al controlador principal. La respuesta es idéntica al flujo del frontend.

## Comunicación entre Archivos (diagrama)

```
visualizador/index.php
  └── carga assets/css/visualizador.css
  └── carga assets/js/app.js (module)
  └── importmap Three.js

assets/js/app.js
  └── POST ../controlador/calcularController.php
  └── consume respuesta JSON → actualiza DOM + escena Three.js

controlador/calcularController.php
  └── require classes/Validador.php
  └── require classes/Calculadora.php
  └── require classes/Respuesta.php
  └── require config.php

controlador/classes/Validador.php      → métodos estáticos puros
controlador/classes/Calculadora.php    → métodos estáticos puros
controlador/classes/Respuesta.php      → helpers estáticos para JSON
controlador/config.php                   → constantes físicas y CORS
controlador/informacion-inicial.php  → endpoint auxiliar (no usado por frontend)

bridge.php
  └── valida estructura básica del JSON
  └── require controlador/calcularController.php
  └── devuelve misma respuesta JSON
```

## Recomendaciones para el Desarrollador

1. **Nuevos endpoints:** Residirán en `/controlador/`. Usar `Respuesta::ok()` / `Respuesta::error()`.
2. **Nuevas estrategias de distribución:** Agregar `calcularDistribucionNueva()` y `calcularCoordenadasNueva()` en `Calculadora.php`, y un `case` en `calcularController.php`. No modificar métodos existentes.
3. **Nuevas validaciones:** Agregar método estático en `Validador.php` y consumirlo desde `calcularController.php`.
4. **Configuración:** Constantes físicas en `controlador/config.php`. Nunca hardcodear en el endpoint.
5. **Estado Three.js:** Variables globales al inicio de `app.js`. Limpiar grupos en `limpiarFormulario()`.
6. **Integraciones externas:** Usar `bridge.php`. No necesitan conocer la arquitectura interna.
7. **Contrato JSON:** No renombrar claves ni cambiar estructuras sin actualizar `app.js` en paralelo. Los campos nuevos (`info_pallet`) se agregan al final del objeto para preservar compatibilidad.
8. **CORS en producción:** Reemplazar `['*']` en `controlador/config.php` por el dominio real.