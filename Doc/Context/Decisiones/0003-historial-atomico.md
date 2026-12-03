# 0003. El historial del servicio es obligatorio al cambiar de estado

- Fecha: 2026-06-04 (`9633863`)
- Commits: `697bfae`, `70fa048`, `9633863`
- Estado: vigente

## Contexto

Cada cambio de un servicio se registra en `serviciosat_logs` desde 2022. Un estado podía guardarse sin que se
guardara su registro.

## Decisión

En `ServicioAT::onChange('idestado')`, si `log()` falla se devuelve `false` y el estado no se guarda. En el alta
(`onInsert`) y el borrado (`delete`) solo se registra el error en el log del sistema. Los cambios de asignado, agente,
cliente y creador tampoco abortan si el registro falla, pero desde 2026 avisan igual con `save-error` (`logOrWarn()`)
en lugar de ignorar el fallo en silencio.

## Consecuencias

Un fallo de la tabla de logs bloquea el cambio de estado. El mensaje de creación incluye el estado inicial.
