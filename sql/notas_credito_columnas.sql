-- Columnas que usa el flujo de notas de credito (Comprobantes::guardarNotaCredito y SunatClient).
ALTER TABLE comprobantes_emitidos
    ADD COLUMN comprobante_referencia_id INT UNSIGNED NULL AFTER tipo_comprobante_id,
    ADD COLUMN motivo_nota_credito_id TINYINT UNSIGNED NULL AFTER comprobante_referencia_id,
    ADD KEY idx_comprobante_referencia (comprobante_referencia_id);
