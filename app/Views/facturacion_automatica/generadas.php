<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
    <link href="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.css" rel="stylesheet" type="text/css">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold" id="tituloGenerado">Facturas Generadas</h4>
            <p class="text-muted mb-0">Comprobantes emitidos automáticamente por el cron, agrupados por período</p>
        </div>
        <div class="d-flex align-items-end gap-3">
            <div>
                <label class="form-label mb-0 fs-xxs">Monto Total</label>
                <p class="fw-bold fs-4 mb-0" id="montoTotalGenerado">—</p>
            </div>
            <div>
                <label class="form-label mb-0 fs-xxs">Por Cobrar</label>
                <p class="fw-bold fs-4 mb-0 text-danger" id="saldoTotalGenerado">—</p>
            </div>
            <div>
                <label class="form-label mb-0 fs-xxs">Período</label>
                <select class="form-select form-select-sm" id="filtroPeriodoCron" style="width:160px;">
                    <?php if (empty($periodos)): ?>
                    <option value="<?= esc($defaultPeriodo) ?>"><?= esc($defaultPeriodo) ?></option>
                    <?php endif; ?>
                    <?php foreach ($periodos as $p): ?>
                    <option value="<?= esc($p->periodo) ?>" <?= $p->periodo === $defaultPeriodo ? 'selected' : '' ?>><?= esc($periodosLabels[$p->periodo]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <table id="tablaGeneradas" class="table table-striped dt-responsive align-middle mb-0">
                    <thead class="thead-sm text-uppercase fs-xxs">
                        <tr>
                            <th>Comprobante</th>
                            <th>Tipo</th>
                            <th>Emisión</th>
                            <th>Período</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Pago</th>
                            <th>Saldo</th>
                            <th>Archivos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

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

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script>var PERIODOS_LABELS = <?= json_encode($periodosLabels) ?>; var TIPO_ENVIO_ACTUAL = <?= json_encode($tipoEnvio) ?>;</script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>js/facturacion_automatica_generadas.js?v=1.1"></script>
<?= $this->endSection() ?>
