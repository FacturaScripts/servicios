# 0006. Máquinas activas e inactivas

- Fecha: 2026-08-14 (`6bf8dc8`)
- Commits: `6bf8dc8`
- Estado: vigente

## Contexto

Había máquinas que ya no se atienden y seguían apareciendo al crear servicios.

## Decisión

Campo `activo` en `MaquinaAT` (por defecto verdadero). `NewServicioAT::checkMachine()` no permite crear servicios sobre
máquinas inactivas ni de otro cliente, y `EditServicioAT::autocompleteAction()` solo ofrece máquinas activas.

## Consecuencias

Una máquina desactivada no se puede elegir en servicios nuevos, pero los servicios existentes la conservan.
