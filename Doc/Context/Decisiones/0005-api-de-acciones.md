# 0005. Acciones de la ficha disponibles por API

- Fecha: 2026-11-25 (`f3713c6`)
- Commits: `f3713c6`, `43d18f5`, `e20a380`
- Estado: vigente

## Contexto

Generar documentos de un servicio y calcular las horas de un trabajo solo se podían hacer con botones de la ficha.

## Decisión

`Controller/ApiServiciosAT.php` expone `generarDocumentoServicioAT` y `calcularHorasTrabajoAT` (rutas registradas en
`Init::init()`), que aceptan `POST` y `PUT`. Los errores siguen el formato de los endpoints propios del core
(`{"status":"error","message":...}`) con el mensaje traducido. El cálculo de horas se movió a `TrabajoAT::calculateHours()` y lo usan la ficha y la API. Los
servicios no editables se rechazan, igual que en la ficha.

## Consecuencias

Toda regla nueva de estas acciones debe aplicarse en la ficha y en la API. La API devuelve como mensaje los avisos del
proceso (por ejemplo, que no hay trabajos que facturar).
