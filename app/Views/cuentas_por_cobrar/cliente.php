<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $simbolos = ['PEN' => 'S/', 'USD' => '$']; ?>
<?php $pagoBadges = ['pagado' => 'badge-soft-success', 'parcial' => 'badge-soft-warning', 'no_pagado' => 'badge-soft-danger']; ?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <a href="<?= base_url('cobros/cuentas') ?>" class="text-muted fs-xxs">&larr; Cuentas por cobrar</a>
            <h4 class="fw-bold mb-0"><?= esc($cliente->razon_social) ?></h4>
            <p class="text-muted mb-0">RUC <?= esc($cliente->ruc ?? '—') ?><?= !empty($cliente->telefono) ? ' · Tel. ' . esc($cliente->telefono) : '' ?> · Ambiente: <?= esc($ambiente) ?></p>
        </div>
        <div class="d-flex gap-4">
            <?php foreach ($resumen as $moneda => $r): ?>
            <div class="text-end">
                <small class="text-muted d-block">Facturado <?= esc($moneda) ?></small><span class="fw-bold"><?= $simbolos[$moneda] ?? $moneda ?> <?= number_format($r['facturado'], 2) ?></span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block">Pagado</small><span class="fw-bold text-success"><?= $simbolos[$moneda] ?? $moneda ?> <?= number_format($r['pagado'], 2) ?></span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block">Saldo</small><span class="fw-bold fs-4 text-danger font-monospace"><?= $simbolos[$moneda] ?? $moneda ?> <?= number_format($r['saldo'], 2) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Facturas</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="thead-sm text-uppercase fs-xxs">
                    <tr>
                        <th>Comprobante</th><th>Emisión</th><th>Período</th><th>Antigüedad</th>
                        <th class="text-end">Total</th><th class="text-end">Pagado</th><th class="text-end">Saldo</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$facturas): ?>
                    <tr><td colspan="9" class="text-center text-muted">Este cliente no tiene facturas en este ambiente.</td></tr>
                <?php endif; ?>
                <?php foreach ($facturas as $f): $s = $simbolos[$f->moneda] ?? $f->moneda; ?>
                    <tr>
                        <td class="fw-semibold"><?= esc(numero_comprobante($f->serie, $f->numero)) ?></td>
                        <td><?= esc(date('d-m-Y', strtotime($f->fecha_emision))) ?></td>
                        <td><?= esc($f->periodo ?? '—') ?></td>
                        <td><?= $badgeAntiguedad($f->dias) ?></td>
                        <td class="text-end"><?= $s ?> <?= number_format($f->total, 2) ?></td>
                        <td class="text-end"><?= $s ?> <?= number_format($f->pagado, 2) ?></td>
                        <td class="text-end fw-bold"><?= $s ?> <?= number_format($f->saldo, 2) ?></td>
                        <td><span class="badge <?= $pagoBadges[$f->estado_pago] ?? 'badge-soft-secondary' ?>"><?= esc(ucfirst(str_replace('_', ' ', $f->estado_pago))) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($f->saldo > 0.005): ?>
                            <button class="btn btn-sm btn-primary registrar-pago" data-id="<?= $f->id ?>">Registrar pago</button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-soft-secondary ver-pagos" data-id="<?= $f->id ?>">Ver pagos</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Pagos recibidos</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="thead-sm text-uppercase fs-xxs">
                    <tr><th>Fecha</th><th>Comprobante</th><th>Método de pago</th><th>N° operación</th><th>Banco</th><th class="text-end">Monto</th></tr>
                </thead>
                <tbody>
                <?php if (!$pagos): ?>
                    <tr><td colspan="6" class="text-center text-muted">Aún no hay pagos registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($pagos as $p): ?>
                    <tr>
                        <td><?= esc(date('d-m-Y', strtotime($p->fecha_pago))) ?></td>
                        <td><?= esc(numero_comprobante($p->serie, $p->numero)) ?></td>
                        <td><?= esc($p->metodo_nombre) ?></td>
                        <td><?= esc($p->numero_operacion ?: '—') ?></td>
                        <td><?= esc($p->banco ?: '—') ?></td>
                        <td class="text-end fw-semibold"><?= $simbolos[$p->moneda] ?? $p->moneda ?> <?= number_format($p->monto, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= view('comprobantes/_modal_pagos', ['metodos' => $metodos]) ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>js/comprobante_pagos.js?v=1.0"></script>
    <script>
        var huboCambios = false;
        ComprobantePagos.init(function () { huboCambios = true; });
        document.getElementById('pagoComprobanteModal').addEventListener('hidden.bs.modal', function () {
            if (huboCambios) location.reload();
        });
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.registrar-pago, .ver-pagos');
            if (!btn) return;
            e.preventDefault();
            ComprobantePagos.abrir(btn.getAttribute('data-id'));
        });
    </script>
<?= $this->endSection() ?>
