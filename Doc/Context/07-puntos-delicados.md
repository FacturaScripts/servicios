# Puntos delicados

## Cómo es hoy

- **`Dinamic` durante la instalación.** `install()` de los modelos debe instanciar la clase del propio plugin, no la
  de `Dinamic`, porque `Init::update()` corre antes de regenerar `Dinamic` y la clase puede no existir. Fue un fatal
  error real (`547da5d`). `TrabajoAT` importa el modelo de `Dinamic` con alias (`DinServicioAT`) solo para los métodos normales.
- **Orden de creación de tablas.** `Init::update()` instancia los modelos en un orden fijo; cambiarlo da errores de
  columnas desconocidas (`70680d6`).
- **Stock duplicado.** El mod de StockAvanzado generó movimientos duplicados (`22a4779`); cualquier cambio en
  `Mod/StockMovementMod.php` debe comprobar si el trabajo ya tiene movimiento.
- **Stock en actualización.** Se mueve en `saveUpdate()`, no en `onChange()` (ver [04](04-trabajos-y-stock.md)).
- **Tablas y huérfanos.** `Init::fixMissingAgents()` y `fixMissingCustomers()` ponen a NULL referencias a agentes y
  clientes que ya no existen, antes de crear las claves ajenas. `fixMissingAgents()` salta (`continue`) las tablas que
  aún no existen; antes cortaba el bucle y, sin `serviciosat`, tampoco saneaba `serviciosat_trabajos`.
- **Orden de creación de tablas.** `pedidoscli`, `presupuestoscli`, `albaranescli` y `facturascli` llevan `idservicio`
  con clave ajena a `serviciosat`: ningún `install()` de los modelos de `serviciosat` debe crear esos documentos.
- **Métodos que parecen sin uso.** `EditServicioAT::daysBetween()` y `TimeDifferenceInHours()` los usa
  ServiciosFabricacion; no los borres sin revisar los plugins que extienden la ficha.
- **Compatibilidad con el core.** Hubo migraciones a las APIs nuevas del core (`Tools`, `Where`, `id()`, `tab()`,
  `mainTabName()`, `queryOrInput()`, `JoinModel` de `Core\Template`) entre 2023 y 2026: `7252529`, `c123c34`,
  `467571c`, `73ad489`. `min_version` subió a 2026.5 por las pestañas (`f8d07ab`).
- **Seguridad.** Se escapa el nombre de cliente en el mensaje de «no encontrado» (`7d4e07c`, XSS) y se valida token
  y propietario en acciones de la ficha.
- **Extensión de `TrabajoAT`.** Aunque el modelo es del plugin, se extiende por `Closure` en `Extension/Model/TrabajoAT.php` porque Vemax lo necesita (`3ec7ec9`).
- **Meses del informe.** `ReportServicioAT::loadServicesByMonth()` resta meses desde el día 1. Desde un día 29, 30 o 31,
  PHP se salta los meses más cortos (29/12 menos 10 meses da marzo, no febrero): faltaba un mes en el gráfico y los
  tests fallaban solo esos días.

## Al cambiarlo

- Ejecuta la batería completa de tests con y sin StockAvanzado y en MySQL y PostgreSQL (hubo un arreglo solo para
  PostgreSQL, `537de40`).
- Tras tocar `Table/*.xml` reconstruye `Dinamic` antes de probar.
