-- Interruptor de la pantalla Cartera: con 1, cada persona ve solo sus clientes (Administrador y Socio ven todos). Empieza apagado.
ALTER TABLE empresa ADD COLUMN IF NOT EXISTS cartera_restringida TINYINT(1) NOT NULL DEFAULT 0;
