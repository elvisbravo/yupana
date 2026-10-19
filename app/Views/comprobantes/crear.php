<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="row mb-3">
    <div class="col-12">
        <h4 class="fw-bold">Nuevo comprobante</h4>
        <p class="text-muted mb-0">Emisión manual de facturas y boletas electrónicas</p>
    </div>
</div>

<div id="ambienteBanner" class="mb-3"></div>
<div id="formAlert"></div>

<form id="comprobanteForm">
    <input type="hidden" name="serie" id="f_serie">
    <input type="hidden" name="numero" id="f_numero">
    <input type="hidden" name="tipo_envio" id="f_tipo_envio_hidden">
    <input type="hidden" name="subtotal" id="f_subtotal">
    <input type="hidden" name="igv" id="f_igv">
    <input type="hidden" name="total" id="f_total">
    <input type="hidden" name="detalle" id="f_detalle">

    <div class="row g-3">
        <div class="col-xl-9 col-lg-8">

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2" style="width:22px;height:22px;font-size:12px;background:var(--bs-primary-bg-subtle,#e7f1ff);color:var(--bs-primary-text-emphasis,#0a58ca);">1</span>Comprobante</h6>

                    <div class="btn-group mb-3" role="group" aria-label="Tipo de comprobante" id="tipoSegmentos">
                        <span class="text-muted fs-xxs">Cargando tipos…</span>
                    </div>
                    <select class="d-none" name="tipo_comprobante_id" id="f_tipo" required disabled>
                        <option value="">Primero seleccione sede</option>
                    </select>

                    <div class="row g-3">
                        <div class="col-sm-6 col-xl-3">
                            <label class="form-label fs-xxs mb-1">Sede <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" name="sede_id" id="f_sede" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($sedes as $i => $s): ?>
                                <option value="<?= $s->id ?>" data-envio="<?= $s->tipo_envio ?>" <?= $i === 0 ? 'selected' : '' ?>><?= esc($s->nombre) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <label class="form-label fs-xxs mb-1">Fecha de emisión <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" name="fecha_emision" id="f_fecha" value="<?= (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d') ?>">
                            <small class="text-muted" id="fechaAyuda"></small>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <label class="form-label fs-xxs mb-1">Período del servicio</label>
                            <input type="month" class="form-control form-control-sm" name="periodo" id="f_periodo" value="<?= (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m') ?>">
                            <small class="text-muted">Mes que se factura</small>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <label class="form-label fs-xxs mb-1">Moneda</label>
                            <select class="form-select form-select-sm" name="moneda" id="f_moneda">
                                <option value="PEN">PEN - Soles</option>
                                <option value="USD">USD - Dólares</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2" style="width:22px;height:22px;font-size:12px;background:var(--bs-primary-bg-subtle,#e7f1ff);color:var(--bs-primary-text-emphasis,#0a58ca);">2</span>Cliente</h6>

                    <div class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i data-lucide="search" style="width:14px;height:14px;"></i></span>
                            <input type="text" class="form-control" id="f_cliente_text" placeholder="Buscar por nombre o RUC…" autocomplete="off">
                            <input type="hidden" name="cliente_id" id="f_cliente">
                            <button type="button" class="btn btn-outline-primary" id="btnNuevoCliente" title="Nuevo cliente con consulta de RUC">
                                <i data-lucide="plus" style="width:14px;height:14px;"></i> Nuevo con RUC
                            </button>
                        </div>
                        <div id="clienteDropdown" class="list-group list-group-flush" style="display:none;position:absolute;z-index:1000;width:100%;max-height:220px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;"></div>
                    </div>
                    <small class="text-muted d-block mt-1" id="clienteInfo">Escribe para buscar o agrega uno nuevo</small>

                    <div id="clienteCard" class="d-none align-items-center gap-3 rounded p-2 mt-2" style="background: var(--bs-tertiary-bg, #f8f9fa);">
                        <div id="clienteAvatar" class="rounded-circle d-flex align-items-center justify-content-center fw-semibold flex-shrink-0" style="width:38px;height:38px;background: var(--bs-primary-bg-subtle, #e7f1ff);color: var(--bs-primary-text-emphasis, #0a58ca);"></div>
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="fw-semibold text-truncate" id="clienteNombre"></div>
                            <div class="text-muted fs-xxs text-truncate" id="clienteDetalle"></div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span id="clienteEstado" class="badge badge-soft-secondary">RUC registrado</span>
                            <div><button type="button" class="btn btn-link btn-sm p-0 fs-xxs" id="btnVerificarRuc">Verificar en SUNAT</button></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2" style="width:22px;height:22px;font-size:12px;background:var(--bs-primary-bg-subtle,#e7f1ff);color:var(--bs-primary-text-emphasis,#0a58ca);">3</span>Detalle</h6>

                    <div id="serviciosContainer" class="mb-2" style="display:none;">
                        <div class="fs-xxs text-muted mb-1">Servicios del cliente (clic para agregar)</div>
                        <div id="serviciosLista" class="d-flex flex-wrap gap-2"></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0" id="itemsTable">
                            <thead class="thead-sm text-uppercase fs-xxs">
                                <tr>
                                    <th style="width:48%;">Descripción</th>
                                    <th style="width:12%;">Cant.</th>
                                    <th style="width:16%;">Precio unit.</th>
                                    <th style="width:16%;" class="text-end">Total</th>
                                    <th style="width:8%;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody"></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-soft-primary mt-2" id="agregarItem">
                        <i data-lucide="plus" style="width:14px;height:14px;"></i> Agregar ítem
                    </button>

                    <div class="mt-3">
                        <label class="form-label fs-xxs mb-1">Observaciones</label>
                        <textarea class="form-control form-control-sm" name="observaciones" rows="2"></textarea>
                    </div>

                    <div class="mt-3 text-end">
                        <button type="button" class="btn btn-sm btn-soft-secondary" id="btnLimpiar">
                            <i data-lucide="refresh-cw" style="width:14px;height:14px;"></i> Limpiar formulario
                        </button>
                    </div>
                </div>
            </div>

            <div id="pagoPanel" class="card mb-3" style="display:none;">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><span class="d-inline-flex align-items-center justify-content-center rounded-circle me-2" style="width:22px;height:22px;font-size:12px;background:var(--bs-primary-bg-subtle,#e7f1ff);color:var(--bs-primary-text-emphasis,#0a58ca);">4</span>Pago</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fs-xxs mb-1">Método de pago <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" name="pago_metodo_id" id="f_pago_metodo">
                                <option value="">Seleccionar...</option>
                                <?php foreach ($metodos as $m): ?>
                                <option value="<?= $m->id ?>"><?= esc($m->nombre) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-xxs mb-1">Fecha de pago</label>
                            <input type="date" class="form-control form-control-sm" name="pago_fecha" id="f_pago_fecha">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-xxs mb-1">Monto</label>
                            <input type="number" class="form-control form-control-sm" name="pago_monto" id="f_pago_monto" min="0.01" step="0.01">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-xxs mb-1">N° operación</label>
                            <input type="text" class="form-control form-control-sm" name="pago_operacion" id="f_pago_operacion" maxlength="80">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-xxs mb-1">Banco</label>
                            <input type="text" class="form-control form-control-sm" name="pago_banco" maxlength="80">
                        </div>
                        <div class="col-12"><small class="text-muted">Si el monto es menor al total, el comprobante queda con pago parcial.</small></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4">
            <div class="position-sticky" style="top: 80px;">
                <div class="card">
                    <div class="card-body">
                        <div class="text-muted fs-xxs">Se emitirá como</div>
                        <div class="fs-4 fw-bold mb-3" id="serieNumeroLabel">—</div>

                        <label class="form-label fs-xxs mb-1">Tipo de IGV</label>
                        <select class="form-select form-select-sm mb-3" name="tasa_igv" id="f_tipo_igv">
                            <option value="0">Exonerado (0%)</option>
                            <option value="18">Gravado (18%)</option>
                            <option value="10.5">Gravado (10.5% restaurantes y hoteles, 2026)</option>
                        </select>

                        <div class="d-flex justify-content-between text-muted py-1">
                            <span>Subtotal</span><span id="resSubtotal">0.00</span>
                        </div>
                        <div class="d-flex justify-content-between text-muted py-1">
                            <span>IGV (<span id="igvLabel">0</span>%)</span><span id="resIgv">0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline border-top mt-2 pt-2">
                            <span>Total</span><span class="fs-3 fw-bold" id="resTotal">0.00</span>
                        </div>

                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="registrar_pago" value="1" id="f_registrar_pago">
                            <label class="form-check-label" for="f_registrar_pago">Ya pagó</label>
                        </div>
                        <div class="text-muted fs-xxs" id="pagoResumen"></div>

                        <button type="submit" class="btn btn-primary w-100 mt-3" id="btnGuardar">
                            <span class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                            <i data-lucide="send" style="width:16px;height:16px;"></i> Emitir comprobante
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="nuevoClienteModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm modal-dialog-scrollable">
        <div class="modal-content">
            <form id="nuevoClienteForm">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="clienteAlert"></div>
                    <div class="mb-2">
                        <label class="form-label">RUC <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" name="ruc" id="n_ruc" maxlength="11" inputmode="numeric" placeholder="20123456789">
                            <button type="button" class="btn btn-outline-primary" id="btnConsultarRuc" title="Consultar en el padrón de SUNAT">
                                <i data-lucide="search" style="width:14px;height:14px;"></i> Consultar
                            </button>
                        </div>
                        <div id="rucEstado" class="mt-1"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Razón Social <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="razon_social" id="n_razon_social" placeholder="Nombre del cliente">
                    </div>
                    <input type="hidden" name="direccion" id="n_direccion">
                    <input type="hidden" name="ubigeo_id" id="n_ubigeo_id">
                    <div class="mb-2">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control form-control-sm" name="email" placeholder="correo@ejemplo.com">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-soft-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-primary" id="btnGuardarCliente">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script>
        var CLIENTES = <?= json_encode($clientes) ?>;
    </script>
    <script src="<?= base_url() ?>js/comprobantes_crear.js?v=2.2"></script>
<?= $this->endSection() ?>
