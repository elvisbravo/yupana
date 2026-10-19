-- Cuentas por Cobrar pasa a ser el unico modulo de cobranza.
-- Se desactivan (no se borran) las pantallas basadas en cobros_mensuales; para volver atras: activo = 1.
UPDATE modulos SET activo = 0 WHERE id IN (37, 38, 39, 87);
-- 37 Cobros Mensuales, 38 Pagos Aplicados, 39 Reporte Morosidad, 87 Deuda Acumulada
