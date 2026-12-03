# Evolución

Cronología resumida de los ~499 commits (2020-07 a 2026-11).

## Etapas

1. **Origen (jul-sep 2020).** Servicios, máquinas (llamadas antes «equipment»), trabajos, pestaña de servicios en el
   cliente, controlador para elegir cliente y máquina, y primera generación de facturas (`15163b9`).
2. **Documentos y archivos (2021).** Presupuestos y albaranes desde el servicio (`7cd9d17`), archivos adjuntos
   (`24e0af5`), PDF propio (`2c2f3ce`), ajustes en la administración (`a0b0ba9`), Randomizer (`e9c0b01`) y rol propio
   (`d35011e`).
3. **Stock, historial y notificaciones (2022).** Descuento de stock e integración con StockAvanzado (junio), historial
   (`697bfae`), neto del servicio (`27c53c8`), usuario asignado, avisos por correo y colores de estado (julio-agosto).
4. **Mantenimiento (2023).** Cliente y proyecto en el documento, tipo de servicio (`b9b46e2`), listado dividido en
   activos y cerrados (`28c82be`) y adaptación a FacturaScripts 2023.06. En junio el recálculo del neto pasó al cron
   (`0651eb4`); más tarde se eliminó del cron y hoy se recalcula al guardar los trabajos (`bd1f94a`, `a372fe4`).
5. **Rediseño y calidad (2024).** Ticket del servicio (`96407c3`), join model de trabajos (`9348749`), compatibilidad
   con PlantillasPDF (`b6961ea`), copiar servicios (`8db5623`), nuevo asistente de alta (`62c6d01`) y primeros tests.
6. **Categorías y tests (2025).** Categorías y comprobaciones (`6c265db`), batería de tests y acciones de GitHub,
   aviso un día antes (`8a6325e`), `idtrabajo` en líneas (`437966f`).
7. **Versión 4 (2026).** Rediseño del código al core 2026 (`467571c`, `db31abf`), informe de servicios, máquinas
   activas/inactivas, historial atómico, migración de stock duplicado, revisión de seguridad de las acciones y API de
   acciones (4.42, `f3713c6`).

## Partes abandonadas o sin uso

- `STATUS_SUBTRACT_STOCK` (-1) no se usa, pero se conserva por compatibilidad. `EditServicioAT::TimeDifferenceInHours()`
  y `daysBetween()` ya no los usa el plugin (el cálculo se movió a `TrabajoAT::calculateHours()`), pero no se borran
  porque los llama la extensión de `EditServicioAT` del plugin ServiciosFabricacion.
- `package.json` se borró (`82d86ef`).

## Límites de esta lectura

Los commits antiguos (2020-2023) tienen mensajes breves y no explican siempre el motivo. No consta por qué las
máquinas del servicio son columnas fijas ni por qué no hay `require` para StockAvanzado y Proyectos.
