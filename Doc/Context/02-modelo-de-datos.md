# Modelo de datos

Un servicio (`serviciosat`) tiene trabajos (`serviciosat_trabajos`), hasta cuatro máquinas, un estado, una prioridad
y un tipo. Cada cambio importante queda en `serviciosat_logs`.

## Cómo es hoy

| Tabla | Modelo | Contenido |
|---|---|---|
| `serviciosat` | `ServicioAT` | Cabecera: cliente, agente, asignado, creador (`nick`), almacén, empresa, estado, prioridad, tipo, máquinas `idmaquina` a `idmaquina4`, textos (`descripcion`, `material`, `solucion`, `observaciones`), teléfonos, `neto`, `codigo`, `editable`, `fechagarantia` (opcional, se imprime si tiene valor) |
| `serviciosat_trabajos` | `TrabajoAT` | Línea de trabajo: referencia opcional, cantidad, precio, descuento (`dtopor`), fechas y horas, agente, usuario y `estado` (acción de facturación) |
| `serviciosat_estados` | `EstadoAT` | Estados con color, `editable`, `predeterminado`, usuario a asignar y qué notificar |
| `serviciosat_prioridades` | `PrioridadAT` | Prioridades, una predeterminada |
| `serviciosat_tipos` | `TipoAT` | Tipos de servicio; el campo es `default` |
| `serviciosat_maquinas` | `MaquinaAT` | Equipos del cliente: nombre, número de serie, fabricante, referencia y `activo` |
| `serviciosat_categorias`, `serviciosat_checks` | `CategoriaAT`, `CheckAT` | Categorías y sus tareas de verificación |
| `serviciosat_serviciocategorias`, `serviciosat_serviciochecks` | `ServicioCategoriaAT`, `ServicioCheckAT` | Categorías y comprobaciones asignadas a un servicio (`idservice`, `idcategory`, `idcheck`, `checked`, `completed`) |
| `serviciosat_logs` | `ServicioATLog` | Historial: mensaje, usuario, IP y copia del servicio en JSON (`context`) |

Columnas que el plugin añade a tablas del core (`Extension/Table/`): `idservicio` en presupuestos, pedidos, albaranes y
facturas de cliente (`ON DELETE SET NULL`), e `idtrabajo` en las líneas de presupuesto, pedido, albarán y factura.

### Valores con significado

- `ServicioAT::editable` no se edita a mano: se copia del estado en cada guardado (`test()` y `onChange('idestado')`).
  Si el estado trae un usuario `asignado`, también se copia al servicio.
- `ServicioAT::neto` es la suma de precio por cantidad, menos el `dtopor` de cada uno, de sus trabajos y se recalcula con `calculatePriceNet()`.
- `ServicioAT::codigo` se genera con el patrón de ajustes `patron` (por defecto `SER{ANYO}-{NUM}`) y la longitud
  `longnumero`, usando `CodePatterns`.
- `ServicioAT::telefono1/2` se rellenan con los del cliente si están vacíos y el servicio es editable; si cambia el
  cliente, solo se actualizan los que seguían igual que los del cliente anterior (`244cd8a`).
- `TrabajoAT::estado` (constantes `STATUS_*`):

| Valor | Constante | Significado |
|---|---|---|
| 0 | `STATUS_NONE` | No hacer nada |
| 1 / 2 | `STATUS_MAKE_INVOICE` / `STATUS_INVOICED` | Pendiente de factura / ya facturado |
| 3 / 4 | `STATUS_MAKE_DELIVERY_NOTE` / `STATUS_DELIVERY_NOTE` | Pendiente de albarán / ya en albarán |
| 5 / 6 | `STATUS_MAKE_ESTIMATION` / `STATUS_ESTIMATION` | Pendiente de presupuesto / ya en presupuesto |
| -1 | `STATUS_SUBTRACT_STOCK` | Sin uso en el código actual; se conserva por compatibilidad |

- Solo los estados 0, 1 y 3 descuentan stock (ver [04-trabajos-y-stock.md](04-trabajos-y-stock.md)). Los antiguos
  «estado de trabajo» se renombraron a «acción» en la interfaz (`ffcad69`).
- Un estado por defecto, una prioridad por defecto y un tipo por defecto: al guardar uno con la marca, se quita al
  resto; al borrar el predeterminado, otro pasa a serlo.

## Por qué

- Hay hasta cuatro máquinas como columnas fijas porque así nació (`cb4c6a8` añade la segunda) y se amplió a 3 y 4;
  el historial no explica por qué no es una tabla de relación.
- Las claves ajenas a agentes y clientes inexistentes se sanean en `Init` porque había datos huérfanos (`0651eb4`,
  `ca5407a`).
- `idtrabajo` en las líneas permite saber de qué trabajo viene cada línea (`437966f`); ver
  [Decisión 0004](Decisiones/0004-idtrabajo-en-lineas.md).

## Al cambiarlo

- Un campo nuevo exige tocar la tabla XML, el modelo (con su docblock) y los XMLView que lo muestren.
- Cambiar los valores de `estado` rompe los documentos ya generados y los filtros de `ServiceToInvoice`.
