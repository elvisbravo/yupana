<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$filtros = ['todos' => 'Todos', 'urgentes' => 'Urgentes', 'novedades' => 'Con novedades', 'sin_revisar' => 'Sin revisar'];
$cantidad = fn (int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
?>

<div class="mb-3">
    <h4 class="fw-bold">Buzón SUNAT</h4>
    <p class="text-muted mb-0">Elige un cliente para ver sus notificaciones y mensajes</p>
</div>

<div class="d-flex flex-wrap gap-2 mb-2" id="bz_filtros" role="group" aria-label="Filtrar clientes">
    <?php foreach ($filtros as $clave => $texto): ?>
    <button type="button" class="btn btn-sm <?= $clave === 'todos' ? 'btn-primary' : 'btn-light' ?>" data-filtro="<?= $clave ?>" aria-pressed="<?= $clave === 'todos' ? 'true' : 'false' ?>">
        <?= $texto ?> <span class="font-monospace ms-1"><?= $totales[$clave] ?></span>
    </button>
    <?php endforeach; ?>
</div>

<input type="search" class="form-control mb-3" id="bz_buscar" placeholder="Buscar por nombre o RUC" aria-label="Buscar cliente" autocomplete="off">

<div class="card">
    <div class="list-group list-group-flush rounded" id="bz_clientes">
        <?php foreach ($clientes as $c): ?>
        <a href="<?= base_url('buzon-sunat/' . $c->id) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3"
            data-texto="<?= esc(mb_strtolower($c->razon_social . ' ' . $c->ruc), 'attr') ?>"
            data-urgentes="<?= (int) ($c->urgentes > 0) ?>" data-novedades="<?= (int) ($c->nuevas > 0) ?>" data-sin_revisar="<?= (int) ($c->motivo !== null) ?>">
            <div class="flex-grow-1 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2" style="min-width:0;">
                <div style="min-width:0;">
                    <div class="<?= $c->nuevas ? 'fw-semibold' : '' ?>"><?= esc($c->razon_social) ?></div>
                    <div class="text-muted small">
                        <span class="font-monospace"><?= esc($c->ruc) ?></span> ·
                        <?= $c->motivo !== null ? esc($c->motivo) : 'Revisado el ' . date('d/m/Y H:i', strtotime($c->revisado_at)) ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 flex-shrink-0">
                    <?php if ($c->urgentes): ?><span class="badge badge-soft-danger"><?= $cantidad($c->urgentes, 'urgente', 'urgentes') ?></span><?php endif; ?>
                    <?php if ($c->notificaciones): ?><span class="badge badge-soft-primary"><?= $cantidad($c->notificaciones, 'notificación', 'notificaciones') ?></span><?php endif; ?>
                    <?php if ($c->mensajes): ?><span class="badge text-bg-light"><?= $cantidad($c->mensajes, 'mensaje', 'mensajes') ?></span><?php endif; ?>
                    <?php if ($c->motivo !== null): ?><span class="badge badge-soft-warning">Sin revisar</span>
                    <?php elseif (!$c->nuevas): ?><span class="text-muted small">Sin novedades</span><?php endif; ?>
                </div>
            </div>
            <i class="ti ti-chevron-right text-muted fs-lg"></i>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="card-body text-center text-muted <?= $clientes ? 'd-none' : '' ?>" id="bz_vacio">
        <?= $clientes ? 'Ningún cliente coincide.' : 'Todavía no hay clientes con clave SOL registrada. Agrégalas en Clientes.' ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>js/buzon-sunat.js?v=2.0"></script>
<?= $this->endSection() ?>
