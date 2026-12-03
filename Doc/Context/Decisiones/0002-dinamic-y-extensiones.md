# 0002. Clases de Dinamic y extensiones para que otros plugins personalicen

- Fecha: 2022-02-14 (`1113c5d`)
- Commits: `1113c5d`, `774adf7`, `547da5d`, `3ec7ec9`
- Estado: vigente

## Contexto

Otros plugins (por ejemplo Vemax) necesitan cambiar el comportamiento de los servicios sin modificar el código.

## Decisión

- Controladores y librerías usan las clases de `FacturaScripts\Dinamic` (modelos, `ServiceToInvoice`, exportadores).
- Los puntos de personalización son `pipe()` (en `ServiceToInvoice`, `NewServicioAT`, `ReportServicioAT`,
  `ServicioAT::calculatePriceNet`) y extensiones por `Closure` (`774adf7`).
- Excepción: `install()` de los modelos usa las clases del propio plugin, porque `Dinamic` puede no existir todavía
  al actualizar (`547da5d`).

## Consecuencias

Un método con `pipe()` forma parte de la API para otros plugins: no cambies su nombre ni sus parámetros sin avisar.
