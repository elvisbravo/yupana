<div class="modal fade" id="pagoComprobanteModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="pcTitulo">Pagos del comprobante</h5>
                    <small class="text-muted" id="pcCliente"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="pcAlert"></div>

                <div class="row text-center mb-3">
                    <div class="col-4"><small class="text-muted d-block">Total</small><span class="fw-bold" id="pcTotal">—</span></div>
                    <div class="col-4"><small class="text-muted d-block">Pagado</small><span class="fw-bold text-success" id="pcPagado">—</span></div>
                    <div class="col-4"><small class="text-muted d-block">Saldo</small><span class="fw-bold text-danger" id="pcSaldo">—</span></div>
                </div>

                <form id="pcForm" class="border rounded p-3 mb-3">
                    <h6 class="fw-semibold mb-2">Registrar pago</h6>
                    <div class="row g-2 mb-2">
                        <div class="col-md-5">
                            <label class="form-label">Método de pago <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" name="metodo_pago_id" id="pcMetodo" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($metodos as $m): ?>
                                <option value="<?= $m->id ?>"><?= esc($m->nombre) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha de pago <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" name="fecha_pago" id="pcFecha" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Monto <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="monto" id="pcMonto" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label">N° de operación</label>
                            <input type="text" class="form-control form-control-sm" name="numero_operacion" maxlength="80">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Banco</label>
                            <input type="text" class="form-control form-control-sm" name="banco" maxlength="80">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-control form-control-sm" name="observaciones" rows="2"></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-sm btn-primary" id="pcGuardar">
                            <span class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>Registrar pago
                        </button>
                    </div>
                </form>

                <h6 class="fw-semibold mb-2">Pagos registrados</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="thead-sm text-uppercase fs-xxs">
                            <tr><th>Fecha</th><th>Método</th><th>N° operación</th><th>Banco</th><th class="text-end">Monto</th><th></th></tr>
                        </thead>
                        <tbody id="pcPagos"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-soft-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
