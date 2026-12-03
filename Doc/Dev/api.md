El plugin Servicios amplía la API REST del programa de dos formas: añade dos **endpoints propios** para las acciones de la ficha del servicio que no son un CRUD (generar un presupuesto, albarán o factura y calcular las horas de un trabajo) y deja todos sus modelos disponibles como **recursos CRUD** de la API, como cualquier otro modelo.

Los endpoints están en `Controller/ApiServiciosAT.php` (clase `FacturaScripts\Plugins\Servicios\Controller\ApiServiciosAT`, que extiende `FacturaScripts\Core\Template\ApiController`) y se registran en el `init()` del plugin con `Kernel::addRoute()` y `ApiRoot::addCustomResource()`. Requieren la versión 4.42 o posterior del plugin.

## 1. Activar la API y crear una clave

La API debe estar activada y hay que enviar una clave en cada petición:

1. Activa la API en **menú Administrador** → **Panel de control**, sección **Avanzado**, casilla **Activar API**. Con la API desactivada, todas las peticiones fallan con el código `409`.
2. En la pestaña **Claves API** del panel de control crea una clave. Si no tiene **acceso completo**, añade en su pestaña **Reglas** el recurso que vayas a usar y marca el método (`POST` para los dos endpoints). Los dos endpoints del plugin aparecen en esa lista con los nombres `generarDocumentoServicioAT` y `calcularHorasTrabajoAT`.
3. Envía la clave en la cabecera `Token` (también se acepta `X-Auth-Token`):

```bash
curl -X POST 'https://tu-sitio.com/api/3/calcularHorasTrabajoAT' \
  -H 'Token: TU_CLAVE_API' \
  -d 'idtrabajo=40'
```

Sin clave o con una clave no válida la respuesta es `401`; con una clave sin regla para el recurso o el método, `403`. Cinco respuestas `401` o `403` seguidas desde la misma IP la bloquean durante diez minutos.

⚠️ Los endpoints propios leen los parámetros como un formulario (`application/x-www-form-urlencoded`, el que usa `curl -d`), no como un cuerpo JSON.

## 2. Generar un documento: `generarDocumentoServicioAT`

`POST /api/3/generarDocumentoServicioAT` genera un documento de venta con los trabajos del servicio, igual que los botones **Hacer presupuesto**, **Hacer albarán** y **Hacer factura** de la ficha. Admite también el método `PUT`; cualquier otro método responde `405`.

| Parámetro | Obligatorio | Descripción |
|---|---|---|
| `idservicio` | Sí | Identificador del servicio. |
| `tipo` | Sí | `presupuesto`, `albaran` o `factura`. |

El documento incluye solo los trabajos cuya **acción** (campo `estado` del trabajo) corresponde al tipo pedido:

| `tipo` | Acción de los trabajos que incluye | Acción que reciben después |
|---|---|---|
| `presupuesto` | `5` (`TrabajoAT::STATUS_MAKE_ESTIMATION`) | `6` (`STATUS_ESTIMATION`) |
| `albaran` | `3` (`TrabajoAT::STATUS_MAKE_DELIVERY_NOTE`) | `4` (`STATUS_DELIVERY_NOTE`) |
| `factura` | `1` (`TrabajoAT::STATUS_MAKE_INVOICE`) | `2` (`STATUS_INVOICED`) |

Además de una línea por trabajo, el documento lleva una línea de cabecera con el código del servicio y los datos que activen los ajustes de documentos generados. Todo ocurre en una transacción: si algo falla, no se crea nada.

Ejemplo, con un servicio cuyo trabajo `40` tiene la acción `5`:

```bash
curl -X POST 'https://tu-sitio.com/api/3/generarDocumentoServicioAT' \
  -H 'Token: TU_CLAVE_API' \
  -d 'idservicio=24' \
  -d 'tipo=presupuesto'
```

Respuesta (`200`):

```json
{
    "ok": "Registro actualizado correctamente.",
    "data": {
        "idservicio": 24,
        "tipo": "presupuesto",
        "documentos": [
            {
                "modelo": "PresupuestoCliente",
                "id": 46,
                "codigo": "PRE0026A1",
                "fecha": "03-12-2026",
                "neto": 100,
                "total": 121
            }
        ]
    }
}
```

`documentos` contiene el documento creado (o los creados, si un plugin añade más) con su modelo, su identificador, su código, su fecha, el neto y el total.

### Errores

Las respuestas de error de estos endpoints tienen el formato `{"status": "error", "message": "..."}`, el mismo que los endpoints propios del core (por ejemplo, `exportarFacturaCliente`). Los recursos CRUD de la sección 4 responden en cambio `{"error": "..."}`. El mensaje sale traducido al idioma de la instalación:

| Código | Cuándo | `message` |
|---|---|---|
| `400` | `tipo` no es uno de los tres valores. Se comprueba antes de buscar el servicio. | `Tipo no válido`, y además `allowed` con la lista de tipos válidos. |
| `404` | El servicio no existe o falta `idservicio`. | `Registro no encontrado` |
| `403` | El servicio no es editable, es decir, su estado es de los cerrados. | `No tiene permiso para modificar` |
| `405` | El método no es `POST` ni `PUT`. | `Método no permitido` |
| `422` | No se pudo generar el documento: por ejemplo, ningún trabajo tiene la acción pedida. | Los avisos del proceso, y `warnings` con la lista. |

Por ejemplo, al pedir una factura cuando ningún trabajo tiene la acción `1`:

```json
{
    "status": "error",
    "message": "No hay trabajos para facturar",
    "warnings": ["No hay trabajos para facturar"]
}
```

Si el cliente del servicio ya no existe, no hay aviso y el mensaje es `Ha ocurrido un error mientras se guardaban los datos`.

## 3. Calcular las horas de un trabajo: `calcularHorasTrabajoAT`

`POST /api/3/calcularHorasTrabajoAT` (también `PUT`) calcula las horas de un trabajo a partir de sus fechas y horas de inicio y fin y las guarda en su cantidad, igual que el botón **Calcular horas** de la ficha. El cálculo es el de `TrabajoAT::calculateHours()`: los días entre `fechainicio` y `fechafin` por 24, más la diferencia entre `horainicio` y `horafin` en horas.

| Parámetro | Obligatorio | Descripción |
|---|---|---|
| `idtrabajo` | Sí | Identificador del trabajo. |

```bash
curl -X POST 'https://tu-sitio.com/api/3/calcularHorasTrabajoAT' \
  -H 'Token: TU_CLAVE_API' \
  -d 'idtrabajo=40'
```

Para un trabajo de 09:00 a 11:30 del mismo día con cantidad `1`, la respuesta (`200`) es el trabajo ya guardado con `cantidad_anterior` añadido:

```json
{
    "ok": "Registro actualizado correctamente.",
    "data": {
        "cantidad": 2.5,
        "descripcion": "Revisión y limpieza del equipo",
        "estado": 5,
        "fechafin": "03-12-2026",
        "fechainicio": "03-12-2026",
        "horafin": "11:30:00",
        "horainicio": "09:00:00",
        "idservicio": 24,
        "idtrabajo": 40,
        "precio": 40,
        "cantidad_anterior": 1
    }
}
```

La respuesta real incluye también el resto de campos del trabajo (`codagente`, `nick`, `observaciones`, `referencia` y los que añadan otros plugins), que aquí se omiten.

Si el trabajo no tiene ni fecha ni hora de fin, el resultado es `0`. Guardar el trabajo recalcula el neto del servicio y anota el cambio de cantidad en su historial.

Errores: `404` con `Registro no encontrado` si el trabajo no existe o falta `idtrabajo`; `403` con `No tiene permiso para modificar` si su servicio no es editable; `405` con `Método no permitido` si el método no es `POST` ni `PUT`; y `500` con `Ha ocurrido un error mientras se guardaban los datos` si no se puede guardar.

## 4. Los modelos como recursos CRUD

Todos los modelos de `Model/` están disponibles en la API como recursos, sin configurar nada. El nombre del recurso es el del modelo en minúsculas y en plural: el core añade `es` a los nombres que no acaban en vocal ni en `s`, y como todos acaban en `AT`, el resultado es `...ates`.

| Modelo | Recurso | Contenido |
|---|---|---|
| `ServicioAT` | `servicioates` | Servicios. |
| `TrabajoAT` | `trabajoates` | Trabajos de un servicio. |
| `MaquinaAT` | `maquinaates` | Máquinas. |
| `EstadoAT` | `estadoates` | Estados de servicio. |
| `PrioridadAT` | `prioridadates` | Prioridades. |
| `TipoAT` | `tipoates` | Tipos de servicio. |
| `CategoriaAT` | `categoriaates` | Categorías. |
| `CheckAT` | `checkates` | Comprobaciones de una categoría. |
| `ServicioCategoriaAT` | `serviciocategoriaates` | Categorías asignadas a un servicio. |
| `ServicioCheckAT` | `serviciocheckates` | Comprobaciones asignadas a un servicio. |
| `ServicioATLog` | `servicioatloges` | Historial de un servicio. |

El resultado de `GET /api/3` incluye la lista completa de recursos de tu instalación. Los nombres de las tablas (`serviciosat`, `serviciosat_trabajos`, `serviciosat_maquinas`...) no son recursos: usa los nombres de la tabla anterior.

Las operaciones son las habituales de la API:

- `GET /api/3/servicioates`: lista paginada. Admite `limit` (50 por defecto), `offset`, `sort[campo]=ASC|DESC` y `filter[campo]=valor`; devuelve el total en la cabecera `X-Total-Count`.
- `GET /api/3/servicioates/24`: un registro. `GET /api/3/servicioates/schema` devuelve los campos del modelo con su tipo.
- `POST /api/3/servicioates`: crea un registro con los campos del formulario.
- `PUT /api/3/servicioates/24`: modifica los campos enviados.
- `DELETE /api/3/servicioates/24`: elimina el registro. Al eliminar un servicio se eliminan sus trabajos.

Las respuestas de estos recursos usan `{"ok": "...", "data": {...}}` si todo va bien y `{"error": "..."}` si falla, a diferencia de los dos endpoints propios, que devuelven `{"status": "error", "message": "..."}`.

Ejemplo: crear un servicio y añadirle un trabajo.

```bash
curl -X POST 'https://tu-sitio.com/api/3/servicioates' \
  -H 'Token: TU_CLAVE_API' \
  -d 'codcliente=00018' \
  -d 'codalmacen=1' \
  -d 'descripcion=Servicio de prueba'
```

```json
{
    "ok": "Registro actualizado correctamente.",
    "data": {
        "codigo": "SER2026-24",
        "codalmacen": "1",
        "codcliente": "00018",
        "descripcion": "Servicio de prueba",
        "editable": true,
        "fecha": "03-12-2026",
        "hora": "09:11:29",
        "idempresa": 2,
        "idestado": 1,
        "idprioridad": 1,
        "idservicio": 24,
        "idtipo": 1,
        "neto": 0
    }
}
```

Al crearlo, el modelo rellena solo el código con el patrón de los ajustes, el estado, la prioridad y el tipo predeterminados, la fecha, la hora y la empresa del almacén. La respuesta real trae además el resto de campos del servicio, que aquí se omiten. Ahora el trabajo:

```bash
curl -X POST 'https://tu-sitio.com/api/3/trabajoates' \
  -H 'Token: TU_CLAVE_API' \
  -d 'idservicio=24' \
  -d 'descripcion=Revisión y limpieza del equipo' \
  -d 'fechainicio=2026-12-03' -d 'horainicio=09:00:00' \
  -d 'fechafin=2026-12-03' -d 'horafin=11:30:00' \
  -d 'precio=40' \
  -d 'estado=5'
```

El campo `estado` de un trabajo es su acción de facturación (`0` a `6`, ver el apartado 2; `-1` existe como constante pero no se usa). Con las acciones `0`, `1` y `3`, un trabajo con referencia de producto descuenta stock del almacén del servicio, salvo que la gestión de stock esté desactivada en los ajustes del plugin. Al guardar un trabajo se recalcula el neto del servicio.

⚠️ Para generar documentos desde la API, prepara antes los trabajos con la acción correcta: sin acción `5`, `3` o `1` según el documento, el endpoint responde `422`.

## Flujo completo

1. `POST /api/3/servicioates` crea el servicio.
2. `POST /api/3/trabajoates` crea cada trabajo con su acción (`5`, `3` o `1`).
3. `POST /api/3/calcularHorasTrabajoAT` calcula las horas de los trabajos que tengan fecha y hora de fin.
4. `POST /api/3/generarDocumentoServicioAT` genera el documento.
5. `PUT /api/3/servicioates/24` con `idestado` cambia el estado del servicio, por ejemplo a uno cerrado. Con un servicio cerrado, los dos endpoints propios responden `403`.

## Ver también

- [Cómo extender el plugin Servicios](extender-servicios.md)
- [Cómo registrar los trabajos y facturar un servicio](../User/trabajos-y-facturacion.md)
- [Los estados de servicios, prioridades y tipos](../User/estados-prioridades-tipos.md)
