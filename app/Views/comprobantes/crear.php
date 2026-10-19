<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="row mb-4">
    <div class="col-12">
        <div>
            <h4 class="fw-bold">Nuevo comprobante</h4>
            <p class="text-muted mb-0">Emisión manual de facturas y boletas electrónicas</p>
        </div>
    </div>
</div>

<div id="ambienteBanner" class="mb-3"></div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div id="formAlert"></div>

                <form id="comprobanteForm">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Sede <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" name="sede_id" id="f_sede" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($sedes as $i => $s): ?>
                                <option value="<?= $s->id ?>" data-envio="<?= $s->tipo_envio ?>" <?= $i === 0 ? 'selected' : '' ?>><?= esc($s->nombre) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipo Comprobante <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" name="tipo_comprobante_id" id="f_tipo" required disabled>
                                <option value="">Primero seleccione sede</option>
                            </select>
                        </div>
                        <input type="hidden" name="serie" id="f_serie">
                        <input type="hidden" name="numero" id="f_numero">
                        <input type="hidden" name="tipo_envio" id="f_tipo_envio_hidden">
                        <div class="col-12">
                            <small class="text-muted">Serie y número a emitir: <strong class="text-body" id="serieNumeroLabel">—</strong> (se asigna al guardar)</small>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">Moneda</label>
                            <select class="form-select form-select-sm" name="moneda" id="f_moneda">
                                <option value="PEN">PEN - Soles</option>
                                <option value="USD">USD - Dólares</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6 position-relative">
                            <label class="form-label">Cliente <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="f_cliente_text" placeholder="Buscar o escribir cliente..." autocomplete="off">
                                <input type="hidden" name="cliente_id" id="f_cliente">
                                <button type="button" class="btn btn-outline-primary" id="btnNuevoCliente" title="Nuevo cliente">
                                    <i data-lucide="plus" style="width:14px;height:14px;"></i>
                                </button>
                            </div>
                            <div id="clienteDropdown" class="list-group list-group-flush" style="display:none;position:absolute;z-index:1000;width:calc(100% - 40px);max-height:200px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;"></div>
                            <div class="mt-1">
                                <small class="text-muted" id="clienteInfo">Escribe para buscar o agrega uno nuevo</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Fecha Emisión <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" name="fecha_emision" id="f_fecha" value="<?= (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d') ?>">
                            <small class="text-muted" id="fechaAyuda"></small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Período del servicio</label>
                            <input type="month" class="form-control form-control-sm" name="periodo" id="f_periodo" value="<?= (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m') ?>">
                            <small class="text-muted">Mes que se factura</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-3" id="serviciosContainer" style="display:none;">
                        <div class="col-12">
                            <label class="form-label">Servicios del Cliente</label>
                            <div id="serviciosLista" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Detalle / Items</label>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:45%;">Descripción</th>
                                        <th style="width:10%;">Cant.</th>
                                        <th style="width:15%;">Precio Unit.</th>
                                        <th style="width:15%;">Total</th>
                                        <th style="width:15%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody"></tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-soft-primary mt-1" id="agregarItem">
                            <i data-lucide="plus" style="width:14px;height:14px;"></i> Agregar Item
                        </button>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 ms-auto">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label fs-xxs">Tipo IGV</label>
                                    <select class="form-select form-select-sm" name="tasa_igv" id="f_tipo_igv">
                                        <option value="0">Exonerado (0%)</option>
                                        <option value="18">Gravado (18%)</option>
                                        <option value="10.5">Gravado (10.5% restaurantes y hoteles, 2026)</option>
                                    </select>
                                </div>
                            </div>
                            <table class="table table-sm table-borderless text-end">
                                <tr>
                                    <td style="width:50%;">Subtotal:</td>
                                    <td class="fw-bold" id="resSubtotal">0.00</td>
                                </tr>
                                <tr>
                                    <td>IGV (<span id="igvLabel">0</span>%):</td>
                                    <td class="fw-bold" id="resIgv">0.00</td>
                                </tr>
                                <tr class="fs-5">
                                    <td><strong>TOTAL:</strong></td>
                                    <td><strong id="resTotal">0.00</strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <input type="hidden" name="subtotal" id="f_subtotal">
                    <input type="hidden" name="igv" id="f_igv">
                    <input type="hidden" name="total" id="f_total">
                    <input type="hidden" name="detalle" id="f_detalle">

                    <div class="mb-3">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-control form-control-sm" name="observaciones" rows="2"></textarea>
                    </div>

                    <div class="mb-3 border rounded p-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="registrar_pago" value="1" id="f_registrar_pago">
                            <label class="form-check-label fw-semibold" for="f_registrar_pago">El cliente ya pagó: registrar el pago ahora</label>
                        </div>
                        <div id="pagoPanel" class="row g-2 mt-1" style="display:none;">
                            <div class="col-md-4">
                                <label class="form-label">Método de pago <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" name="pago_metodo_id" id="f_pago_metodo">
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($metodos as $m): ?>
                                    <option value="<?= $m->id ?>"><?= esc($m->nombre) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Fecha de pago</label>
                                <input type="date" class="form-control form-control-sm" name="pago_fecha" id="f_pago_fecha">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Monto</label>
                                <input type="number" class="form-control form-control-sm" name="pago_monto" id="f_pago_monto" min="0.01" step="0.01">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">N° operación</label>
                                <input type="text" class="form-control form-control-sm" name="pago_operacion" maxlength="80">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Banco</label>
                                <input type="text" class="form-control form-control-sm" name="pago_banco" maxlength="80">
                            </div>
                            <div class="col-12"><small class="text-muted">Si el monto es menor al total, el comprobante queda con pago parcial.</small></div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="btnGuardar">
                            <span class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                            <i data-lucide="save" style="width:16px;height:16px;"></i> Guardar Comprobante
                        </button>
                        <button type="button" class="btn btn-soft-secondary" id="btnLimpiar">
                            <i data-lucide="refresh-cw" style="width:16px;height:16px;"></i> Limpiar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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
    <script src="<?= base_url() ?>js/comprobantes_crear.js?v=1.2"></script>
<?= $this->endSection() ?>
