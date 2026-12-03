# 0001. Stock de los trabajos: descuento propio y movimientos con StockAvanzado

- Fecha: 2022-06-13 (`d631e12`)
- Commits: `d631e12`, `b73a87d`, `1e91a96`, `9005d95`, `22a4779`, `c1feffd`
- Estado: vigente

## Contexto

Los trabajos pueden llevar una referencia de producto. Había que descontar el stock sin esperar a facturar y, si el
negocio usa StockAvanzado, dejar un movimiento de stock trazable.

## Decisión

- `TrabajoAT` descuenta el stock directamente cuando la acción es no hacer nada, hacer factura o hacer albarán
  (`Model/TrabajoAT.php`).
- Con StockAvanzado activo, `Extension/Model/TrabajoAT.php` mantiene un `MovimientoStock` por trabajo y
  `Mod/StockMovementMod.php` lo regenera al reconstruir el stock.
- El ajuste `disablestockmanagement` (2022, `f2948f9`) apaga ambos.
- En 2026 se añadió `Migration/RebuildDuplicatedWorkMovements.php` para limpiar duplicados.

## Consecuencias

El stock se mueve en `saveUpdate()` para hacerlo una sola vez por guardado. Cualquier cambio debe probarse con
`Test/StockAvanzado/`. El historial no explica por qué hay dos vías en lugar de usar solo los movimientos.
