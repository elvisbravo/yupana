<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<a href="<?= base_url('buzon-sunat') ?>" class="d-inline-flex align-items-center text-body mb-2" id="bz_volver"><i class="ti ti-arrow-left me-1"></i>Todos los clientes</a>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
    <div style="min-width:0;">
        <h4 class="fw-bold"><?= esc($cliente->razon_social) ?></h4>
        <p class="text-muted mb-0">
            <span class="font-monospace"><?= esc($cliente->ruc) ?></span>
            <?php if ($cliente->revisado_at): ?> · Última revisión: <?= date('d/m/Y H:i', strtotime($cliente->revisado_at)) ?><?php endif; ?>
        </p>
    </div>
    <?php if ($puedeEntrar): ?>
    <button type="button" class="btn btn-primary text-nowrap" id="bz_entrar"><i class="ti ti-login me-1"></i>Entrar a SOL</button>
    <?php endif; ?>
</div>

<?php if ($cliente->motivo !== null): ?>
<div class="alert alert-warning py-2">
    <i class="ti ti-alert-triangle me-1"></i><?= esc($cliente->motivo) ?> Puede haber avisos que no aparezcan aquí.
</div>
<?php endif; ?>
<div id="bz_alerta" role="status"></div>

<div class="d-flex flex-wrap gap-2 mb-3" id="bz_vistas" role="group" aria-label="Qué avisos mostrar">
    <button type="button" class="btn btn-sm btn-primary" data-vista="pendientes" aria-pressed="true">Pendientes <span class="font-monospace ms-1"></span></button>
    <button type="button" class="btn btn-sm btn-light" data-vista="anteriores" aria-pressed="false">Atendidas y anteriores <span class="font-monospace ms-1"></span></button>
</div>

<div id="bz_avisos" data-cliente="<?= (int) $cliente->id ?>">
    <?php foreach (['notificaciones' => 'Notificaciones', 'mensajes' => 'Mensajes'] as $bandeja => $titulo): ?>
    <div class="card mb-3">
        <div class="card-header py-2"><h5 class="mb-0"><?= $titulo ?> <span class="font-monospace text-muted ms-1" id="bz_total_<?= $bandeja ?>"></span></h5></div>
        <ul class="list-group list-group-flush" id="bz_<?= $bandeja ?>"><li class="list-group-item text-muted">Cargando...</li></ul>
    </div>
    <?php endforeach; ?>
</div>

<p class="text-muted small">Aquí se ven el asunto y la fecha. Para leer el contenido completo, entra a SOL.</p>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>js/entrar-sol.js?v=1.0"></script>
    <script src="<?= base_url() ?>js/buzon-sunat-cliente.js?v=1.0"></script>
<?= $this->endSection() ?>
