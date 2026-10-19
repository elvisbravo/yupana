-- Distingue a los clientes contables (los del estudio, con tarifa, regimen, contratos...) de los
-- compradores que solo se registran para emitirles un comprobante ("facturacion").
ALTER TABLE clientes
    ADD COLUMN tipo ENUM('contable','facturacion') NOT NULL DEFAULT 'contable' AFTER estado,
    ADD KEY idx_clientes_tipo (tipo, estado);
