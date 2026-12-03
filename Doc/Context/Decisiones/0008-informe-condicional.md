# 0008. Informe de servicios dentro de `Controller/Informes`

- Fecha: 2026-04-21 (`0c192f8`)
- Commits: `0c192f8`, `df2d32f`, `ec0f67f`, `df63cd9`
- Estado: vigente

## Contexto

Quería un panel de estadísticas de servicios sin obligar a instalar el plugin Informes.

## Decisión

`ReportServicioAT` está en `Controller/Informes/`: el core solo lo despliega a `Dinamic` cuando el plugin Informes está
activo (según el docblock de la clase). Usa los gráficos del core en lugar de apexcharts y admite extensiones.

## Consecuencias

No hay que referenciarlo desde código que se ejecute sin Informes. Sus tests están en `Test/main/ReportServicioAtTest.php`.
