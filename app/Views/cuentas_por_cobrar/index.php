<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
    <link href="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.css" rel="stylesheet" type="text/css">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold">Cuentas por Cobrar</h4>
            <p class="text-muted mb-0">Saldo pendiente de facturas por cliente. La antigüedad cuenta los días desde la emisión.</p>
        </div>
        <div class="d-flex align-items-end gap-3 flex-wrap">
            <div>
                <label class="form-label mb-0 fs-xxs">Total por cobrar</label>
                <p class="fw-bold fs-4 mb-0 text-danger" id="totalPorCobrar">—</p>
            </div>
            <div>
                <label class="form-label mb-0 fs-xxs">Ambiente</label>
                <select class="form-select form-select-sm" id="filtroAmbiente" style="width:140px;">
                    <option value="produccion">Producción</option>
                    <option value="prueba">Prueba</option>
                    <option value="todos">Todos</option>
                </select>
            </div>
            <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" id="incluirAlDia">
                <label class="form-check-label fs-xxs" for="incluirAlDia">Incluir clientes al día</label>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <table id="tablaCuentas" class="table table-striped dt-responsive align-middle mb-0">
                    <thead class="thead-sm text-uppercase fs-xxs">
                        <tr>
                            <th>Cliente</th>
                            <th>RUC</th>
                            <th>Períodos adeudados</th>
                            <th class="text-end">Fact. pendientes</th>
                            <th class="text-end">Facturado</th>
                            <th class="text-end">Pagado</th>
                            <th class="text-end">Saldo</th>
                            <th>Moneda</th>
                            <th>Antigüedad</th>
                            <th>Último pago</th>
                            <th></th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>js/cuentas_por_cobrar.js?v=1.1"></script>
<?= $this->endSection() ?>
