(function () {
    'use strict';

    var form = document.getElementById('comprobanteForm');
    var btnGuardar = document.getElementById('btnGuardar');
    var spinner = btnGuardar.querySelector('.spinner-border');
    var alertBox = document.getElementById('formAlert');
    var itemsBody = document.getElementById('itemsBody');

    // Create initial item row
    agregarItem('', 1, 0);

    // Sede change: enable tipo dropdown, load correlativos info
    function cargarTiposDeSede() {
        var sedeSelect = document.getElementById('f_sede');
        var sedeId = sedeSelect.value;
        var fTipo = document.getElementById('f_tipo');

        document.getElementById('f_serie').value = '';
        document.getElementById('f_numero').value = '';
        document.getElementById('serieNumeroLabel').textContent = '—';

        if (!sedeId) {
            fTipo.disabled = true;
            fTipo.innerHTML = '<option value="">Primero seleccione sede</option>';
            document.getElementById('f_tipo_envio_hidden').value = '';
            mostrarAmbiente('');
            return;
        }

        var opt = sedeSelect.options[sedeSelect.selectedIndex];
        var envio = opt.getAttribute('data-envio') || 'prueba';
        document.getElementById('f_tipo_envio_hidden').value = envio;
        mostrarAmbiente(envio);

        fTipo.disabled = true;
        fTipo.innerHTML = '<option value="">Cargando...</option>';
        tipoSegmentos.innerHTML = '<span class="text-muted fs-xxs">Cargando tipos…</span>';

        fetch('/comprobantes/tipos-por-sede?sede_id=' + sedeId)
            .then(function (r) { return r.json(); })
            .then(function (tipos) {
                // Desde aquí solo se emiten facturas y boletas (las notas de crédito salen del comprobante original).
                tipos = tipos.filter(function (t) { return t.abreviatura === 'FAC' || t.abreviatura === 'BOL'; });
                fTipo.innerHTML = '<option value="">Seleccionar...</option>';
                if (tipos.length === 0) {
                    fTipo.disabled = true;
                    tipoSegmentos.innerHTML = '<span class="text-danger fs-xxs">No hay series activas de factura o boleta en este ambiente.</span>';
                    return;
                }
                tipos.forEach(function (t) {
                    fTipo.innerHTML += '<option value="' + t.id + '" data-abrev="' + t.abreviatura + '">' + t.abreviatura + ' - ' + t.nombre + '</option>';
                });
                fTipo.disabled = false;
                renderTipoSegmentos();
                seleccionarTipo(fTipo.options[1].value); // factura primero
            })
            .catch(function () {
                fTipo.innerHTML = '<option value="">Error al cargar</option>';
                tipoSegmentos.innerHTML = '<span class="text-danger fs-xxs">No se pudieron cargar los tipos.</span>';
            });
    }

    // Tipo de comprobante como botones (el <select> oculto conserva el valor que se envía).
    var tipoSegmentos = document.getElementById('tipoSegmentos');
    var etiquetasTipo = { FAC: 'Factura', BOL: 'Boleta' };

    function renderTipoSegmentos() {
        var fTipo = document.getElementById('f_tipo');
        tipoSegmentos.innerHTML = '';
        Array.prototype.forEach.call(fTipo.options, function (opt) {
            if (!opt.value) return;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-primary px-3';
            btn.setAttribute('data-valor', opt.value);
            btn.textContent = etiquetasTipo[opt.getAttribute('data-abrev')] || opt.textContent;
            btn.addEventListener('click', function () { seleccionarTipo(opt.value); });
            tipoSegmentos.appendChild(btn);
        });
    }

    function seleccionarTipo(valor) {
        var fTipo = document.getElementById('f_tipo');
        fTipo.value = valor;
        fTipo.dispatchEvent(new Event('change'));
        Array.prototype.forEach.call(tipoSegmentos.querySelectorAll('button'), function (b) {
            b.classList.toggle('active', b.getAttribute('data-valor') === String(valor));
        });
    }

    document.getElementById('f_sede').addEventListener('change', cargarTiposDeSede);

    // La sede viene preseleccionada (la primera) al cargar la página: disparar la carga de una vez
    if (document.getElementById('f_sede').value) {
        cargarTiposDeSede();
    }

    // Tipo change: load correlativo
    document.getElementById('f_tipo').addEventListener('change', function () {
        var tipoId = this.value;
        var sedeId = document.getElementById('f_sede').value;
        document.getElementById('f_serie').value = '';
        document.getElementById('f_numero').value = '';
        document.getElementById('serieNumeroLabel').textContent = '—';
        if (!tipoId || !sedeId) return;

        fetch('/comprobantes/obtener-correlativo?sede_id=' + sedeId + '&tipo_comprobante_id=' + tipoId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.length === 0) {
                    document.getElementById('serieNumeroLabel').textContent = 'sin serie activa en este ambiente';
                    return;
                }
                // El servidor asigna el número al guardar; aquí solo se muestra cuál será.
                var corr = data[0];
                document.getElementById('f_serie').value = corr.serie || '';
                document.getElementById('serieNumeroLabel').textContent =
                    (corr.serie || '') + '-' + String(corr.correlativo_actual || 1);
            });
    });

    // Rango de fecha de emisión (SUNAT): factura hasta 3 días atrás, boleta hasta 7; nunca futura.
    var inputFecha = document.getElementById('f_fecha');
    function fechaISO(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function actualizarRangoFecha() {
        var tipo = document.getElementById('f_tipo');
        var abrev = tipo.selectedIndex >= 0 && tipo.options[tipo.selectedIndex] ? tipo.options[tipo.selectedIndex].getAttribute('data-abrev') : '';
        var dias = abrev === 'BOL' ? 7 : 3;
        var hoy = new Date();
        var minimo = new Date();
        minimo.setDate(hoy.getDate() - dias);
        inputFecha.max = fechaISO(hoy);
        inputFecha.min = fechaISO(minimo);
        document.getElementById('fechaAyuda').textContent = (abrev === 'BOL' ? 'Boleta' : 'Factura') + ': hasta ' + dias + ' días atrás';
        if (inputFecha.value && (inputFecha.value < inputFecha.min || inputFecha.value > inputFecha.max)) {
            inputFecha.value = inputFecha.max;
        }
    }
    document.getElementById('f_tipo').addEventListener('change', actualizarRangoFecha);
    actualizarRangoFecha();

    // El período del servicio sigue al mes de la fecha de emisión mientras no se edite a mano.
    var inputPeriodo = document.getElementById('f_periodo');
    var periodoEditado = false;
    inputPeriodo.addEventListener('input', function () { periodoEditado = true; });
    inputFecha.addEventListener('change', function () {
        if (!periodoEditado && inputFecha.value) inputPeriodo.value = inputFecha.value.slice(0, 7);
    });

    // Pago al crear: el monto propuesto es el total del comprobante mientras no se cambie a mano.
    var chkPago = document.getElementById('f_registrar_pago');
    var panelPago = document.getElementById('pagoPanel');
    var inputMontoPago = document.getElementById('f_pago_monto');
    var montoPagoEditado = false;
    inputMontoPago.addEventListener('input', function () { montoPagoEditado = true; });
    chkPago.addEventListener('change', function () {
        panelPago.style.display = chkPago.checked ? '' : 'none';
        if (chkPago.checked) {
            var fp = document.getElementById('f_pago_fecha');
            if (!fp.value) fp.value = fechaISO(new Date());
            fp.max = fechaISO(new Date());
            montoPagoEditado = false;
            sincronizarMontoPago(parseFloat(document.getElementById('f_total').value) || 0);
        }
    });
    function sincronizarMontoPago(total) {
        if (chkPago && chkPago.checked && !montoPagoEditado) inputMontoPago.value = total > 0 ? total.toFixed(2) : '';
        actualizarPagoResumen();
    }

    // Línea de resumen bajo el interruptor "Ya pagó": método · fecha · monto.
    function actualizarPagoResumen() {
        var resumen = document.getElementById('pagoResumen');
        if (!resumen) return;
        if (!chkPago || !chkPago.checked) { resumen.textContent = ''; return; }
        var metodo = document.getElementById('f_pago_metodo');
        var nombre = metodo.value ? metodo.options[metodo.selectedIndex].textContent : 'Elija el método';
        var fecha = document.getElementById('f_pago_fecha').value;
        var partes = [nombre];
        if (fecha) partes.push(fecha.split('-').reverse().join('-'));
        if (inputMontoPago.value) partes.push(parseFloat(inputMontoPago.value).toFixed(2));
        resumen.textContent = partes.join(' · ');
    }
    ['f_pago_metodo', 'f_pago_fecha', 'f_pago_monto'].forEach(function (id) {
        var el = document.getElementById(id);
        el.addEventListener('input', actualizarPagoResumen);
        el.addEventListener('change', actualizarPagoResumen);
    });

    // Aviso del ambiente de la sede: en prueba nada tiene validez tributaria.
    function mostrarAmbiente(envio) {
        var box = document.getElementById('ambienteBanner');
        if (!envio) { box.innerHTML = ''; return; }
        box.innerHTML = envio === 'produccion'
            ? '<div class="alert alert-danger py-2 mb-0"><strong>Ambiente: PRODUCCIÓN.</strong> El comprobante se enviará a SUNAT y tendrá validez tributaria.</div>'
            : '<div class="alert alert-warning py-2 mb-0"><strong>Ambiente: PRUEBA.</strong> El comprobante se envía a la SUNAT beta y no tiene validez tributaria.</div>';
    }

    // Client search with dropdown
    var clienteTexto = document.getElementById('f_cliente_text');
    var clienteHidden = document.getElementById('f_cliente');
    var clienteInfo = document.getElementById('clienteInfo');
    var clienteDropdown = document.getElementById('clienteDropdown');

    clienteTexto.addEventListener('input', function () {
        var val = this.value.trim().toLowerCase();
        clienteHidden.value = '';
        ocultarClienteCard();

        if (!val) {
            clienteDropdown.style.display = 'none';
            clienteInfo.textContent = 'Escribe para buscar o agrega uno nuevo';
            document.getElementById('serviciosContainer').style.display = 'none';
            return;
        }

        var matches = CLIENTES.filter(function (c) {
            return c.razon_social.toLowerCase().indexOf(val) !== -1 || (c.ruc && c.ruc.indexOf(val) !== -1);
        });

        if (matches.length) {
            clienteDropdown.innerHTML = '';
            matches.forEach(function (c) {
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action py-1 px-2';
                item.innerHTML = '<strong>' + escHtml(c.razon_social) + '</strong> <small class="text-muted">' + (c.ruc || '') + '</small>';
                item.addEventListener('click', function () {
                    seleccionarCliente(c);
                });
                clienteDropdown.appendChild(item);
            });
            clienteDropdown.style.display = 'block';
        } else {
            clienteDropdown.style.display = 'none';
            clienteInfo.textContent = /^\d{11}$/.test(val)
                ? 'RUC no registrado: use el botón + para consultarlo en SUNAT y agregarlo'
                : 'Cliente no registrado: use el botón + para agregarlo con su RUC';
        }
    });

    // Tarjeta del cliente elegido, con el estado del RUC en SUNAT (se verifica a pedido o al crearlo con la consulta).
    var clienteCard = document.getElementById('clienteCard');
    var clienteEstado = document.getElementById('clienteEstado');
    var btnVerificarRuc = document.getElementById('btnVerificarRuc');
    var estadosRuc = {};
    var rucDelCliente = '';

    function pintarEstadoRuc(ruc) {
        var e = estadosRuc[ruc];
        if (!e) {
            clienteEstado.className = 'badge badge-soft-secondary';
            clienteEstado.textContent = 'RUC registrado';
            return;
        }
        var activo = e.estado === 'ACTIVO' && e.condicion === 'HABIDO';
        clienteEstado.className = 'badge ' + (activo ? 'badge-soft-success' : 'badge-soft-warning');
        clienteEstado.textContent = (e.estado || '—') + ' · ' + (e.condicion || '—');
    }

    function ocultarClienteCard() {
        clienteCard.classList.add('d-none');
        clienteCard.classList.remove('d-flex');
        rucDelCliente = '';
    }

    function seleccionarCliente(c) {
        clienteTexto.value = c.razon_social;
        clienteHidden.value = c.id;
        clienteInfo.textContent = '';
        clienteDropdown.style.display = 'none';

        rucDelCliente = c.ruc || '';
        document.getElementById('clienteAvatar').textContent = (c.razon_social || '?').trim().split(/\s+/).slice(0, 2).map(function (p) { return p.charAt(0); }).join('').toUpperCase();
        document.getElementById('clienteNombre').textContent = c.razon_social;
        document.getElementById('clienteDetalle').textContent = 'RUC ' + (c.ruc || '—') + (c.direccion ? ' · ' + c.direccion : '');
        btnVerificarRuc.style.display = c.ruc ? '' : 'none';
        pintarEstadoRuc(rucDelCliente);
        clienteCard.classList.remove('d-none');
        clienteCard.classList.add('d-flex');

        cargarServicios(c.id);
    }

    btnVerificarRuc.addEventListener('click', function () {
        if (!rucDelCliente) return;
        var ruc = rucDelCliente;
        btnVerificarRuc.disabled = true;
        clienteEstado.className = 'badge badge-soft-info';
        clienteEstado.textContent = 'Consultando…';
        fetch('/consultas/api/ruc/' + ruc)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.encontrado && res.data) {
                    estadosRuc[ruc] = { estado: res.data.estado, condicion: res.data.condicion };
                    pintarEstadoRuc(ruc);
                } else {
                    clienteEstado.className = 'badge badge-soft-danger';
                    clienteEstado.textContent = res.mensaje || 'No encontrado';
                }
            })
            .catch(function () {
                clienteEstado.className = 'badge badge-soft-danger';
                clienteEstado.textContent = 'Sin conexión';
            })
            .finally(function () { btnVerificarRuc.disabled = false; });
    });

    // Hide dropdown on click outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#f_cliente_text') && !e.target.closest('#clienteDropdown')) {
            clienteDropdown.style.display = 'none';
        }
    });

    // Enter key to select first match
    clienteTexto.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !clienteHidden.value) {
            e.preventDefault();
            var first = clienteDropdown.querySelector('.list-group-item');
            if (first) first.click();
        }
    });

    function cargarServicios(clienteId) {
        var container = document.getElementById('serviciosContainer');
        var lista = document.getElementById('serviciosLista');
        lista.innerHTML = '';
        if (!clienteId) { container.style.display = 'none'; return; }

        fetch('/comprobantes/obtener-cliente?id=' + clienteId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.error) return;
                if (data.servicios && data.servicios.length) {
                    container.style.display = 'block';
                    data.servicios.forEach(function (s) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-sm btn-outline-primary';
                        btn.textContent = s.servicio + ' (S/ ' + (parseFloat(s.monto) || 0).toFixed(2) + ')';
                        btn.addEventListener('click', function () {
                            quitarFilasVacias();
                            agregarItem(s.servicio, 1, parseFloat(s.monto) || 0, s.codigo_sunat, s.unidad_medida, s.tipo_afectacion_igv);
                        });
                        lista.appendChild(btn);
                    });
                } else {
                    container.style.display = 'none';
                }
            });
    }

    // Quick-create client
    var nuevoClienteBtn = document.getElementById('btnNuevoCliente');
    var nuevoClienteModal = new bootstrap.Modal(document.getElementById('nuevoClienteModal'));
    var nuevoClienteForm = document.getElementById('nuevoClienteForm');
    var btnGuardarCliente = document.getElementById('btnGuardarCliente');
    var spinnerCliente = btnGuardarCliente.querySelector('.spinner-border');

    var inputRuc = document.getElementById('n_ruc');
    var btnConsultarRuc = document.getElementById('btnConsultarRuc');
    var rucEstado = document.getElementById('rucEstado');

    nuevoClienteBtn.addEventListener('click', function () {
        document.getElementById('clienteAlert').innerHTML = '';
        rucEstado.innerHTML = '';
        nuevoClienteForm.reset();
        document.getElementById('n_direccion').value = '';
        document.getElementById('n_ubigeo_id').value = '';
        nuevoClienteModal.show();

        // Si ya escribió un RUC de 11 dígitos en el buscador, se consulta de una vez.
        var escrito = clienteTexto.value.trim();
        if (/^\d{11}$/.test(escrito)) {
            inputRuc.value = escrito;
            consultarRuc();
        }
    });

    function rucMensaje(texto, tipo) {
        rucEstado.innerHTML = '';
        var div = document.createElement('div');
        div.className = 'alert alert-' + tipo + ' py-1 px-2 mb-0 fs-xxs';
        div.textContent = texto;
        rucEstado.appendChild(div);
    }

    // Consulta el RUC en el padrón de SUNAT (a través de la API de facturación) y completa los datos.
    function consultarRuc() {
        var ruc = inputRuc.value.trim();
        if (!/^\d{11}$/.test(ruc)) {
            rucMensaje('Ingrese un RUC de 11 dígitos.', 'warning');
            return;
        }

        btnConsultarRuc.disabled = true;
        rucMensaje('Consultando en SUNAT…', 'info');

        fetch('/consultas/api/ruc/' + ruc)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!(res.encontrado && res.data)) {
                    rucMensaje(res.mensaje || 'No se encontró el RUC.', 'danger');
                    return;
                }
                var d = res.data;
                document.getElementById('n_razon_social').value = d.razon_social || '';
                document.getElementById('n_direccion').value = d.direccion || '';
                document.getElementById('n_ubigeo_id').value = res.ubigeo_id || '';

                estadosRuc[ruc] = { estado: d.estado, condicion: d.condicion };
                var activo = d.estado === 'ACTIVO' && d.condicion === 'HABIDO';
                rucMensaje(
                    'Encontrado: ' + (d.estado || '—') + ' / ' + (d.condicion || '—') +
                    (d.direccion ? ' — ' + d.direccion : '') +
                    (activo ? '' : '. Revise el estado del contribuyente antes de emitirle comprobantes.'),
                    activo ? 'success' : 'warning'
                );
            })
            .catch(function () { rucMensaje('No se pudo consultar el RUC. Intente de nuevo o ingrese los datos a mano.', 'danger'); })
            .finally(function () { btnConsultarRuc.disabled = false; });
    }

    btnConsultarRuc.addEventListener('click', consultarRuc);
    inputRuc.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); consultarRuc(); }
    });

    nuevoClienteForm.addEventListener('submit', function (e) {
        e.preventDefault();
        btnGuardarCliente.disabled = true;
        spinnerCliente.classList.remove('d-none');

        var fd = new FormData(nuevoClienteForm);
        fetch('/comprobantes/guardar-cliente', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success && res.cliente) {
                    var nuevo = {
                        id: String(res.cliente.id),
                        razon_social: res.cliente.razon_social,
                        ruc: res.cliente.ruc || '',
                        direccion: document.getElementById('n_direccion').value || ''
                    };
                    CLIENTES.push(nuevo);
                    nuevoClienteModal.hide();
                    seleccionarCliente(nuevo);
                } else {
                    var msg = res.message || 'Error al guardar.';
                    document.getElementById('clienteAlert').innerHTML = '<div class="alert alert-danger py-1 fs-xxs">' + msg + '</div>';
                }
                btnGuardarCliente.disabled = false;
                spinnerCliente.classList.add('d-none');
            })
            .catch(function () {
                document.getElementById('clienteAlert').innerHTML = '<div class="alert alert-danger py-1 fs-xxs">Error de conexión.</div>';
                btnGuardarCliente.disabled = false;
                spinnerCliente.classList.add('d-none');
            });
    });

    // Add item row
    document.getElementById('agregarItem').addEventListener('click', function () {
        agregarItem('', 1, 0);
    });

    function agregarItem(desc, cant, precio, codigo, unidad, tipoAfectacion) {
        var tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.dataset.codigo = codigo || 'P001';
        tr.dataset.unidad = unidad || 'ZZ';
        tr.dataset.tipoAfectacion = tipoAfectacion || '20';
        tr.innerHTML =
            '<td><input type="text" class="form-control form-control-sm item-desc" value="' + escHtml(desc) + '" placeholder="Descripción"></td>' +
            '<td><input type="number" class="form-control form-control-sm item-cant" value="' + cant + '" min="0.01" step="any"></td>' +
            '<td><input type="number" class="form-control form-control-sm item-precio" value="' + precio + '" min="0" step="0.01"></td>' +
            '<td class="item-total text-end fw-bold align-middle">' + (cant * precio).toFixed(2) + '</td>' +
            '<td class="text-center align-middle">' +
            '<button type="button" class="btn btn-sm btn-soft-danger eliminar-item"><i data-lucide="trash-2" style="width:14px;height:14px;"></i></button>' +
            '</td>';
        itemsBody.appendChild(tr);
        calcular();
        bindItemEvents(tr);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    // Al agregar un servicio desde los botones, se descartan las filas que siguen vacías.
    function quitarFilasVacias() {
        itemsBody.querySelectorAll('.item-row').forEach(function (row) {
            var vacia = !row.querySelector('.item-desc').value.trim() && !(parseFloat(row.querySelector('.item-precio').value) > 0);
            if (vacia) row.remove();
        });
    }

    function bindItemEvents(row) {
        var inputs = row.querySelectorAll('.item-cant, .item-precio');
        inputs.forEach(function (inp) {
            inp.addEventListener('input', function () { calcular(); });
        });
        row.querySelector('.eliminar-item').addEventListener('click', function () {
            row.remove();
            calcular();
        });
    }

    function calcular() {
        var subtotal = 0;
        var igv = 0;
        var tasaIgv = parseFloat(document.getElementById('f_tipo_igv').value) || 0;
        var rows = itemsBody.querySelectorAll('.item-row');
        // Se redondea por línea, igual que el servidor, para que los totales coincidan.
        rows.forEach(function (row) {
            var cant = parseFloat(row.querySelector('.item-cant').value) || 0;
            var precio = parseFloat(row.querySelector('.item-precio').value) || 0;
            var linea = Math.round(cant * precio * 100) / 100;
            row.querySelector('.item-total').textContent = linea.toFixed(2);
            subtotal += linea;
            igv += Math.round(linea * tasaIgv) / 100;
        });
        var total = subtotal + igv;
        sincronizarMontoPago(total);
        document.getElementById('igvLabel').textContent = tasaIgv;
        document.getElementById('resSubtotal').textContent = subtotal.toFixed(2);
        document.getElementById('resIgv').textContent = igv.toFixed(2);
        document.getElementById('resTotal').textContent = total.toFixed(2);
        document.getElementById('f_subtotal').value = subtotal.toFixed(2);
        document.getElementById('f_igv').value = igv.toFixed(2);
        document.getElementById('f_total').value = total.toFixed(2);
    }

    // Recalculate on IGV type change
    document.getElementById('f_tipo_igv').addEventListener('change', calcular);

    // Bind first row
    bindItemEvents(itemsBody.querySelector('.item-row'));

    // Form submit
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        btnGuardar.disabled = true;
        spinner.classList.remove('d-none');

        // Build detalle JSON
        var items = [];
        itemsBody.querySelectorAll('.item-row').forEach(function (row) {
            var desc = row.querySelector('.item-desc').value.trim();
            var cant = parseFloat(row.querySelector('.item-cant').value) || 0;
            var precio = parseFloat(row.querySelector('.item-precio').value) || 0;
            if (desc && cant > 0) {
                items.push({
                    codigo: row.dataset.codigo || 'P001',
                    descripcion: desc,
                    unidad: row.dataset.unidad || 'ZZ',
                    cantidad: cant,
                    precio_unitario: precio,
                    tipo_afectacion: row.dataset.tipoAfectacion || '10',
                    total: cant * precio,
                });
            }
        });
        document.getElementById('f_detalle').value = items.length ? JSON.stringify(items) : '';

        calcular();

        var fd = new FormData(form);
        fetch('/comprobantes/guardar', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) {
                    limpiarForm();
                    mostrarResultado(res);
                } else {
                    var msg = res.message || 'Error al guardar.';
                    if (res.errors) msg = Object.values(res.errors).join('<br>');
                    mostrarAlerta(msg, 'danger');
                    btnGuardar.disabled = false;
                    spinner.classList.add('d-none');
                }
            })
            .catch(function () {
                mostrarAlerta('Error de conexión.', 'danger');
                btnGuardar.disabled = false;
                spinner.classList.add('d-none');
            });
    });

    document.getElementById('btnLimpiar').addEventListener('click', function () {
        limpiarForm();
    });

    function limpiarForm() {
        form.reset();
        alertBox.innerHTML = '';
        btnGuardar.disabled = false;
        spinner.classList.add('d-none');
        var hoy = new Date();
        document.getElementById('f_fecha').value = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
        document.getElementById('f_serie').value = '';
        document.getElementById('f_numero').value = '';
        document.getElementById('f_tipo_envio_hidden').value = '';
        document.getElementById('f_tipo').disabled = true;
        document.getElementById('f_tipo').innerHTML = '<option value="">Primero seleccione sede</option>';
        if (document.getElementById('f_sede').value) {
            cargarTiposDeSede();
        }
        document.getElementById('serviciosContainer').style.display = 'none';
        document.getElementById('serviciosLista').innerHTML = '';
        clienteTexto.value = '';
        clienteHidden.value = '';
        clienteInfo.textContent = 'Escribe para buscar o agrega uno nuevo';
        document.getElementById('f_tipo_igv').value = '0';
        panelPago.style.display = 'none';
        ocultarClienteCard();
        actualizarPagoResumen();
        periodoEditado = false;
        montoPagoEditado = false;
        actualizarRangoFecha();
        // Reset items to one empty row
        itemsBody.innerHTML = '';
        agregarItem('', 1, 0);
        calcular();
    }

    function mostrarAlerta(msg, tipo) {
        alertBox.innerHTML = '<div class="alert alert-' + tipo + ' alert-dismissible fade show py-2" role="alert">' + msg +
            '<button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>';
    }

    // Resultado del guardado: número asignado, respuesta de SUNAT y enlace al PDF.
    function mostrarResultado(res) {
        var sunat = res.sunat || {};
        var estado = sunat.estado_sunat || 'pendiente';
        var clase = estado === 'aceptado' ? 'success' : (estado === 'rechazado' ? 'danger' : 'warning');

        var box = document.createElement('div');
        box.className = 'alert alert-' + clase + ' alert-dismissible fade show';
        box.setAttribute('role', 'alert');

        var titulo = document.createElement('div');
        titulo.className = 'fw-bold';
        titulo.textContent = 'Comprobante ' + res.comprobante + ' creado (' + (res.ambiente === 'produccion' ? 'producción' : 'prueba') + ')';
        box.appendChild(titulo);

        var detalle = document.createElement('div');
        detalle.textContent = 'SUNAT: ' + estado + (sunat.mensaje ? ' — ' + sunat.mensaje : '');
        box.appendChild(detalle);

        if (res.estado_pago === 'pagado' || res.estado_pago === 'parcial') {
            var pagoLinea = document.createElement('div');
            pagoLinea.textContent = 'Pago registrado: ' + (res.estado_pago === 'pagado' ? 'pagado por completo' : 'pago parcial');
            box.appendChild(pagoLinea);
        }

        if (estado !== 'aceptado') {
            var ayuda = document.createElement('div');
            ayuda.className = 'fs-xxs mt-1';
            ayuda.textContent = 'El comprobante quedó guardado. Puede reintentar el envío desde Servicios / Ventas.';
            box.appendChild(ayuda);
        }

        if (res.pdf_url) {
            var enlace = document.createElement('a');
            enlace.href = res.pdf_url;
            enlace.target = '_blank';
            enlace.className = 'btn btn-sm btn-soft-danger mt-2';
            enlace.textContent = 'Ver PDF';
            box.appendChild(enlace);
        }

        var cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'btn-close';
        cerrar.setAttribute('data-bs-dismiss', 'alert');
        box.appendChild(cerrar);

        alertBox.innerHTML = '';
        alertBox.appendChild(box);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function escHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Init
    if (typeof lucide !== 'undefined') lucide.createIcons();
})();
