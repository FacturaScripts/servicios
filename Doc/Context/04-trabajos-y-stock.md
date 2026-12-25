# Trabajos y stock

Cada trabajo de un servicio puede llevar una referencia de producto. Según su acción (`estado`), el trabajo descuenta
stock y, con StockAvanzado, genera un movimiento de stock.

## Cómo es hoy

- `TrabajoAT::test()`: con referencia, si falta el precio o la descripción los toma de la línea que tendría un
  presupuesto del cliente (`PresupuestoCliente::getNewProductLine`). `horafin` vacía se guarda como null y la cantidad
  vacía como 0.
- **Stock básico** (`TrabajoAT::updateStock()`): descuenta del almacén del servicio cuando el estado es 0, 1 o 3 y el
  producto controla stock. En alta resta; en borrado devuelve; en actualización (`saveUpdate()`) devuelve lo anterior y
  resta lo nuevo, una sola vez aunque cambien varios campos a la vez. Se desactiva con el ajuste
  `disablestockmanagement`.
- **Stock avanzado** (solo si StockAvanzado está activo): `Extension/Model/TrabajoAT.php` crea, actualiza o borra un
  `MovimientoStock` con `docmodel = 'TrabajoAT'` y `docid = idtrabajo`. Al cambiar la referencia del trabajo, el mismo
  movimiento pasa a la referencia y al producto nuevos. `Mod/StockMovementMod.php` regenera esos movimientos cuando
  StockAvanzado reconstruye el stock de un producto o de todos.
- **Migración** (`Migration/RebuildDuplicatedWorkMovements.php`): encola la reconstrucción de los productos con más de
  un movimiento para el mismo trabajo.
- `TrabajoAT::calculateHours()`: días entre fechas por 24 más la diferencia de horas. La usan el botón de la ficha
  (`auto-quantity`) y la API.
- `ServicioAT::calculatePriceNet()` se llama al insertar, actualizar o borrar un trabajo.

## Por qué

- El descuento de stock nació en junio de 2022 (`d631e12`) y la integración con StockAvanzado un día después
  (`1e91a96`). Se corrigió varias veces: trabajos con la misma referencia en un servicio (`9005d95`), fecha y hora del
  movimiento (`fb24961`), productos que no controlan stock (`e609ae1`).
- En 2026 el mod duplicaba movimientos al reconstruir el stock de otro producto; se corrigió y se añadió la migración
  porque la corrección no limpia lo ya duplicado (`22a4779`, `c1feffd`, `585f535`).
- Hasta diciembre de 2026 la extensión solo asignaba la referencia y el producto al crear el movimiento: si cambiaba la
  referencia del trabajo, el stock pasaba al producto nuevo pero el movimiento seguía en el antiguo. La corrección no
  arregla los movimientos ya descuadrados; hay que reconstruir los del producto antiguo y después los del nuevo.
- La extensión `Extension/Model/TrabajoAT.php` existe aunque el modelo es del propio plugin porque el plugin Vemax
  necesita extensiones y no herencia (`3ec7ec9`).
- Ver [Decisión 0001](Decisiones/0001-stock-de-trabajos.md).

## Al cambiarlo

- El stock se mueve en `saveUpdate()` y no en `onChange()` a propósito (se llamaría una vez por campo).
- Probar con y sin StockAvanzado: `Test/main/TrabajoAtTest.php` y `Test/StockAvanzado/StockAvanzadoTest.php`.
- Con el ajuste `disablestockmanagement` ni el stock básico ni los movimientos deben generarse.
