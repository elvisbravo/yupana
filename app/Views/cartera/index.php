<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
    <style>
        .ca-personas { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; }
        .ca-persona { text-align: left; padding: 12px 16px; border: 1px solid var(--ins-border-color); border-radius: 12px; background: var(--ins-card-bg, var(--ins-body-bg)); color: var(--ins-body-color); }
        .ca-persona:hover, .ca-persona[aria-pressed="true"] { border-color: var(--ins-primary); }
        .ca-persona[aria-pressed="true"] { box-shadow: inset 0 0 0 1px var(--ins-primary); }
        .ca-fila { display: grid; grid-template-columns: 24px minmax(0, 2fr) minmax(0, 1.2fr) minmax(0, 1.5fr); gap: 8px 16px; align-items: center; padding: 12px 16px; border-top: 1px solid var(--ins-border-color); }
        .ca-campo { flex: 1 1 180px; width: auto; min-width: 0; }
        .ca-chip { display: inline-flex; align-items: center; gap: 4px; max-width: 100%; }
        .ca-quitar { border: 0; background: none; color: inherit; padding: 4px; line-height: 1; opacity: .7; }
        .ca-quitar:hover, .ca-quitar:focus-visible { opacity: 1; }
        @media (max-width: 767.98px) {
            .ca-personas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ca-fila { grid-template-columns: 24px minmax(0, 1fr); }
            .ca-fila > :nth-child(n+3) { grid-column: 2; }
            .ca-fila.ca-cabecera > :nth-child(n+3) { display: none; }
        }
    </style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
    <div>
        <h4 class="fw-bold">Cartera de clientes</h4>
        <p class="text-muted mb-0">Quién lleva a cada cliente contable</p>
    </div>
    <button type="button" class="btn btn-light text-nowrap" data-bs-toggle="modal" data-bs-target="#ca_modal">
        <i class="ti ti-arrows-exchange me-1"></i> Pasar cartera
    </button>
</div>

<div id="ca_aviso" role="status"></div>
<div class="card mb-3">
    <div class="p-3 form-check form-switch d-flex align-items-start gap-2 m-0">
        <input class="form-check-input m-0 mt-1 flex-shrink-0" type="checkbox" role="switch" id="ca_restringir" aria-describedby="ca_restringir_ayuda" <?= $restringida ? 'checked' : '' ?>>
        <div>
            <label class="fw-semibold" for="ca_restringir">Cada persona ve solo sus clientes</label>
            <div class="text-muted small" id="ca_restringir_ayuda">Se aplica en todas las pantallas: clientes, claves SOL, buzón, comprobantes, cobros, tareas, WhatsApp y reportes. Administrador y Socio siempre ven todo.</div>
        </div>
    </div>
</div>

<div class="ca-personas mb-3" id="ca_personas" role="group" aria-label="Filtrar por persona"></div>

<div class="card">
    <div class="p-3 d-flex flex-wrap align-items-center gap-2">
        <input type="search" class="form-control ca-campo" id="ca_buscar" placeholder="Buscar por nombre o RUC" aria-label="Buscar cliente" autocomplete="off">
        <span class="text-muted small" id="ca_cuenta"></span>
    </div>
    <form class="p-3 border-top d-flex flex-wrap align-items-center gap-2" id="ca_form">
        <span class="fw-semibold me-2" id="ca_marcados">0 marcados</span>
        <select class="form-select ca-campo" id="ca_tipo" aria-label="Asignar como">
            <option value="responsable">Responsable</option>
            <option value="apoyo">Apoyo</option>
        </select>
        <select class="form-select ca-campo" id="ca_quien" aria-label="Persona"></select>
        <button type="submit" class="btn btn-primary flex-fill flex-md-grow-0">Asignar</button>
    </form>
    <div class="ca-fila ca-cabecera text-muted small fw-semibold">
        <input type="checkbox" class="form-check-input m-0" id="ca_todos" aria-label="Marcar todos los que se ven">
        <label for="ca_todos">Cliente</label><span>Responsable</span><span>Apoyo</span>
    </div>
    <div id="ca_lista"><div class="p-3 text-muted border-top">Cargando…</div></div>
</div>

<div class="modal fade" id="ca_modal" tabindex="-1" aria-labelledby="ca_modal_titulo">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="ca_form_pasar">
            <div class="modal-header">
                <h5 class="modal-title" id="ca_modal_titulo">Pasar cartera</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="ca_de">De</label>
                <select class="form-select mb-3" id="ca_de"></select>
                <label class="form-label" for="ca_a">A</label>
                <select class="form-select mb-3" id="ca_a"></select>
                <p class="mb-0" id="ca_resumen" role="status"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Pasar clientes</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>js/cartera.js?v=1.1"></script>
<?= $this->endSection() ?>
