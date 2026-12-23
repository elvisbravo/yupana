<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
    <link href="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.css" rel="stylesheet" type="text/css">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h4 class="fw-bold">Buzón SUNAT</h4>
            <p class="text-muted mb-0">Mensajes y notificaciones del buzón SOL de tus clientes</p>
        </div>
        <span class="text-muted small" id="bz_ultima"></span>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-4"><div class="card mb-0"><div class="card-body py-3">
        <p class="text-muted mb-1">Nuevas</p><h3 class="mb-0" id="bz_nuevas">—</h3>
    </div></div></div>
    <div class="col-4"><div class="card mb-0"><div class="card-body py-3">
        <p class="text-muted mb-1">Urgentes</p><h3 class="mb-0 text-danger" id="bz_urgentes">—</h3>
    </div></div></div>
    <div class="col-4"><div class="card mb-0"><div class="card-body py-3">
        <p class="text-muted mb-1">Clientes sin revisar</p><h3 class="mb-0 text-warning" id="bz_sin_revisar">—</h3>
    </div></div></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <select class="form-select form-select-sm" style="width:210px;" id="bz_estado" aria-label="Estado">
                <option value="nueva">Nuevas</option>
                <option value="atendida">Atendidas</option>
                <option value="todas">Todas (incluye historial)</option>
            </select>
            <select class="form-select form-select-sm" style="width:210px;" id="bz_bandeja" aria-label="Bandeja">
                <option value="">Mensajes y notificaciones</option>
                <option value="notificaciones">Solo notificaciones</option>
                <option value="mensajes">Solo mensajes</option>
            </select>
            <select class="form-select form-select-sm" style="width:280px;" id="bz_cliente" aria-label="Cliente">
                <option value="">Todos los clientes</option>
                <?php foreach ($clientes as $c): ?>
                <option value="<?= $c->id ?>"><?= esc($c->razon_social) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="bz_alerta"></div>
        <table id="tablaBuzon" data-puede-entrar="<?= $puedeEntrar ? '1' : '0' ?>" class="table table-striped dt-responsive align-middle mb-0 w-100">
            <thead class="thead-sm text-uppercase fs-xxs">
                <tr><th>Fecha</th><th>Cliente</th><th>Asunto</th><th>Bandeja</th><th>Acción</th></tr>
            </thead>
        </table>
    </div>
</div>

<div class="card d-none" id="bz_pendientes">
    <div class="card-body">
        <h6 class="fw-semibold mb-2"><i class="ti ti-alert-triangle text-warning me-1"></i>Clientes sin revisar</h6>
        <p class="text-muted small">Que no aparezcan arriba no significa que no tengan notificaciones.</p>
        <table class="table table-sm align-middle mb-0"><tbody id="bz_pendientes_lista"></tbody></table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/datatables/responsive.bootstrap5.min.js"></script>
    <script src="<?= base_url() ?>js/entrar-sol.js?v=1.0"></script>
    <script src="<?= base_url() ?>js/buzon-sunat.js?v=1.0"></script>
<?= $this->endSection() ?>
