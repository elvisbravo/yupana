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
        <div class="d-flex flex-wrap align-items-end gap-3">
            <div>
                <label class="form-label mb-0 fs-xxs">Monto Total</label>
                <p class="fw-bold fs-4 mb-0 font-monospace text-nowrap" id="montoTotalGenerado">—</p>
            </div>
            <div>
                <label class="form-label mb-0 fs-xxs">Por Cobrar</label>
                <p class="fw-bold fs-4 mb-0 text-danger font-monospace text-nowrap" id="saldoTotalGenerado">—</p>
            </div>
            <div class="flex-fill">
                <label class="form-label mb-0 fs-xxs" for="filtroPeriodoCron">Período</label>
                <select class="form-select form-select-sm" id="filtroPeriodoCron" style="min-width:160px;">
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

<?= view('comprobantes/_modal_pagos', ['metodos' => $metodos]) ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script>var PERIODOS_LABELS = <?= json_encode($periodosLabels) ?>; var TIPO_ENVIO_ACTUAL = <?= json_encode($tipoEnvio) ?>;</script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>js/comprobante_pagos.js?v=1.0"></script>
    <script src="<?= base_url() ?>js/facturacion_automatica_generadas.js?v=1.8"></script>
<?= $this->endSection() ?>
