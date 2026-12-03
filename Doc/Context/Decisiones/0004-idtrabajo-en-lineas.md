# 0004. Las líneas de los documentos guardan el trabajo del que vienen

- Fecha: 2025-09-16 (`437966f`)
- Commits: `437966f`, `ac6af92`
- Estado: vigente

## Contexto

Al generar un documento desde un servicio no quedaba rastro de qué trabajo originó cada línea, y al convertir un
presupuesto en pedido se perdía la relación.

## Decisión

Columna `idtrabajo` con clave ajena en las líneas de presupuesto, pedido, albarán y factura
(`Extension/Table/lineas*cli.xml`). `ServiceToInvoice::addLineWork()` la rellena; la línea de cabecera del servicio no
queda ligada a ningún trabajo.

## Consecuencias

Los generadores de documentos del core conservan la relación en presupuesto, pedido, albarán y factura
(`Test/main/TrabajoAtTest.php`). Un documento nuevo de venta que reciba líneas de trabajos necesita su extensión de tabla.
