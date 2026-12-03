# 0007. Categorías y comprobaciones de servicio

- Fecha: 2025-05-19 (`6c265db`)
- Commits: `6c265db`, `d29c1c5`, `5c84bd8`, `43eca13`
- Estado: vigente

## Contexto

Cada tipo de trabajo necesita su lista de tareas a verificar.

## Decisión

`CategoriaAT` agrupa varios `CheckAT`. Al asignar una categoría a un servicio (`ServicioCategoriaAT`), `saveInsert()`
crea una `ServicioCheckAT` por cada comprobación de la categoría. `ServicioCheckAT` solo admite checks de categorías ya
asignadas al servicio. La pestaña de categorías se oculta si no existe ninguna categoría (`43eca13`); la de
verificaciones se oculta cuando el servicio no tiene ni categorías ni verificaciones (`EditServicioAT::loadData()`).

## Consecuencias

No se puede repetir categoría en un servicio (`duplicate-service-category`). Las categorías se administran en
`AdminServicios`.
