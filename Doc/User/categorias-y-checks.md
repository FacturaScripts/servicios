Las categorías organizan los servicios por temática (administración, mantenimiento, reparación...) y cada una puede llevar una lista de comprobaciones o «checks»: las tareas que hay que verificar en ese tipo de trabajo. Al asignar una categoría a un servicio, sus checks se añaden solos al servicio, listos para marcar.

## 🗂️ Crear una categoría

1. Entra en el **menú Administrador** → **Servicios** y abre la pestaña **Categorias** (1).
2. Pulsa el botón **+** (2).

![Pestaña Categorias de la configuración de servicios con el botón de añadir marcado](../Assets/categorias-y-checks/01-categorias-administrador.png)

3. Escribe la **Descripción** de la categoría y pulsa **Guardar**.

Desde esa misma pestaña puedes buscar categorías, ordenarlas por **Código** o por **Descripción**, abrir una para editarla y eliminarlas con la papelera.

⚠️ Si eliminas una categoría, también desaparece de los servicios que la tienen, junto con sus checks.

## ✅ Añadir checks a la categoría

Abre la categoría: arriba está su **Descripción** (1) y debajo, la lista de sus checks. Para añadir uno:

1. Pulsa **Añadir** (2).
2. Escribe su **Descripción** y, si quieres, su **Prioridad**.
3. Pulsa el botón de guardar de esa fila.

![Categoría Reparación con su descripción, el botón Añadir y la prioridad marcados](../Assets/categorias-y-checks/02-categoria-y-checks.png)

La **Prioridad** (3) es un número que ordena los checks en esta pantalla: los de número más alto salen primero. Cada fila tiene sus botones para guardar, deshacer y eliminar el check.

Los checks que añadas o cambies después solo afectan a los servicios a los que asignes la categoría a partir de ese momento: los servicios que ya la tenían conservan los suyos.

## ▶️ Usar una categoría en un servicio

1. Abre un servicio desde el **menú Ventas** → **Servicios**.
2. Entra en la pestaña **Categorias** y pulsa **Añadir** (1).
3. Elige la categoría y guarda la fila (2).

![Pestaña Categorias de un servicio con el botón Añadir y la categoría asignada marcados](../Assets/categorias-y-checks/03-servicio-categorias.png)

Puedes asignar varias categorías al mismo servicio, pero no repetir una: el programa avisa de que «Esta categoría ya está añadida al servicio». La pestaña **Categorias** solo aparece si existe alguna categoría creada.

### Verificaciones del servicio

Al asignar la categoría, el programa crea en la pestaña **Verificaciones** una fila por cada check, **sin marcar**. Si la categoría ya estaba asignada y vuelves a añadirla, no se duplican los checks que ya existen.

1. Marca la casilla **Comprobado** (1) de cada tarea que hayas hecho.
2. Pulsa el botón de guardar de esa fila. El campo **Completado** (2) muestra la fecha y la hora en que lo marcaste.

![Pestaña Verificaciones de un servicio con una comprobación marcada y su fecha de completado](../Assets/categorias-y-checks/04-servicio-verificaciones.png)

Si desmarcas **Comprobado** y guardas, la fecha de **Completado** se borra. Así ves de un vistazo qué falta por hacer en el servicio.

Cada verificación se puede eliminar de la lista con su papelera. Solo se pueden añadir manualmente verificaciones de las categorías que tenga el servicio; de otras, el programa avisa de que «La comprobación no pertenece a ninguna categoría del servicio».

### ⚠️ Quitar una categoría de un servicio

Si eliminas una categoría de la pestaña **Categorias** de un servicio, sus verificaciones **no se eliminan**: siguen en la pestaña **Verificaciones**, con lo que ya estuviera marcado. Elimínalas una a una con su papelera si no las quieres.

## Ver también

- [Cómo hacer una orden de servicio](crear-servicio.md)
- [Configuración de Servicios](configuracion.md)
- [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)
