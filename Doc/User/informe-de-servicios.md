El informe de servicios reúne en una sola pantalla cuántos servicios hay, cuántos siguen abiertos, cuánto importan y cómo se reparten por estado, usuario, agente, asignado y cliente. Sirve para ver de un vistazo la carga de trabajo del taller y detectar dónde se acumulan los servicios.

El informe solo cuenta los servicios de **una empresa**: la que elijas en el selector de la cabecera. Un servicio se considera **abierto** cuando su estado permite seguir modificándolo; los servicios en un estado cerrado (por ejemplo, **Completado**) cuentan en el total, pero no como abiertos.

## ⚙️ Antes de empezar

El informe aparece en el menú **Informes** solo si tienes activado el plugin de informes del programa. Si no ves la entrada **Servicios** dentro de ese menú, actívalo desde **menú Administrador** → **Plugins**.

## 📊 Abrir el informe

1. Pulsa el **menú Informes** (1).
2. Elige **Servicios** (2).

![Menú Informes con la opción Servicios marcada](../Assets/informe-de-servicios/01-menu-informes-servicios.png)

El informe se abre con los datos de la empresa predeterminada.

## 🏢 Elegir la empresa

En la parte superior derecha hay un selector con las empresas (1). Al elegir una, la página se recarga y todos los números, gráficos y tablas pasan a ser los de esa empresa. El informe no tiene filtros por fechas: los periodos están fijados (último mes, último año, últimos 12 meses y años naturales), como se explica más abajo.

## 🔢 Indicadores y gráficos de importes

Bajo el título hay cuatro indicadores:

- **Total de servicios** (2): todos los servicios de la empresa, estén abiertos o cerrados.
- **Servicios abiertos** (3): los que están en un estado que permite modificarlos.
- **Abiertos último mes** (4): los abiertos cuya fecha es de hace un mes o menos.
- **Abiertos último año** (5): los abiertos cuya fecha es de hace un año o menos.

Debajo, dos gráficos de barras muestran el **importe**, es decir, la suma del neto de los servicios:

- **Importe — Servicios por mes (últimos 12 meses)** (6): una barra por mes, desde hace doce meses hasta el mes actual. Los meses sin servicios aparecen a cero para que no haya huecos.
- **Importe — Servicios por año** (7): una barra por cada año con servicios.

![Cabecera del informe con el selector de empresa, los cuatro indicadores y los dos gráficos de importes marcados](../Assets/informe-de-servicios/02-cabecera-indicadores-y-graficos.png)

Los gráficos incluyen todos los servicios, abiertos o no, y el importe es el neto de cada servicio, que se calcula con los trabajos que tiene registrados.

## 📋 Servicios por estado

La tabla **Por estado** tiene una fila por cada estado de servicio, con su color y sus columnas:

1. **Estado** (1): el nombre del estado. Al pulsarlo se abre el listado de servicios, en la pestaña **Abiertos** si el estado permite modificar o en la pestaña **Cerrado** si no.
2. **Cantidad** (2): cuántos servicios tiene ese estado.
3. **Porcentaje %** (3): la parte que supone sobre el **Total de servicios** de la empresa.
4. **Neto** (4): la suma del neto de esos servicios.

![Tabla Por estado con sus cuatro columnas marcadas](../Assets/informe-de-servicios/03-tabla-por-estado.png)

Los estados sin servicios aparecen igualmente, con cantidad cero. Como cada servicio tiene un único estado, los porcentajes suman el 100 % (salvo por el redondeo a un decimal).

## 👥 Desglose por usuario, agente, asignado y cliente

La última fila reúne cuatro gráficos de anillo, ordenados de más a menos servicios:

- **Por usuario creador** (1): quién dio de alta cada servicio.
- **Por agente** (2): el agente de cada servicio.
- **Por asignado** (3): el usuario al que está asignado.
- **Por cliente** (4): el cliente de cada servicio.

Cada anillo muestra los cinco valores con más servicios y agrupa el resto en **Otros**. Los servicios sin usuario, agente o asignado aparecen como `---`.

Para ver todos los valores, pulsa **Ver detalle** (5) debajo del gráfico: se despliega una tabla con la **Cantidad** de cada uno y un enlace a su ficha.

![Cuatro gráficos de anillo, con el detalle del usuario creador desplegado y el enlace Ver detalle marcado](../Assets/informe-de-servicios/04-desgloses.png)

## 🔍 Cómo leerlo

- Si **Servicios abiertos** se acerca al **Total de servicios**, se está acumulando trabajo sin cerrar. Mira la tabla **Por estado** para ver en qué estado se quedan.
- Si **Abiertos último año** es mucho menor que **Servicios abiertos**, hay servicios antiguos sin resolver.
- Un anillo dominado por `---` en **Por asignado** indica servicios sin responsable: asígnalos desde la ficha de cada servicio.
- El gráfico de importes por mes ayuda a ver estacionalidad: los meses con más servicios facturables aparecen como barras más altas.

## Ver también

- [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)
- [Cómo hacer una orden de servicio](crear-servicio.md)
- [Configuración de Servicios](configuracion.md)
