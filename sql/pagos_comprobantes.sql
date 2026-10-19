-- Pagos aplicados directamente a comprobantes emitidos (facturas automaticas).
-- Un pago pertenece a un cobro mensual (cobro_id) O a un comprobante (comprobante_id).
ALTER TABLE pagos
    MODIFY cobro_id INT UNSIGNED NULL,
    ADD COLUMN comprobante_id INT UNSIGNED NULL AFTER cobro_id,
    ADD KEY idx_pagos_comprobante (comprobante_id, activo);
