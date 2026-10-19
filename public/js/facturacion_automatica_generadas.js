(function () {
    'use strict';

    var filtroPeriodo = document.getElementById('filtroPeriodoCron');
    var titulo = document.getElementById('tituloGenerado');
    var montoTotalEl = document.getElementById('montoTotalGenerado');
    var saldoTotalEl = document.getElementById('saldoTotalGenerado');

    function actualizarTitulo() {
        var periodo = filtroPeriodo.value;
        var label = (typeof PERIODOS_LABELS !== 'undefined' && PERIODOS_LABELS[periodo]) ? PERIODOS_LABELS[periodo] : periodo;
        titulo.textContent = 'Facturas Generadas — Período: ' + label;
    }

    var SIMBOLOS_MONEDA = { PEN: 'S/', USD: '$' };

    function sumarPorMoneda(rows, idx) {
        var totales = {};
        (rows || []).forEach(function (row) {
            var moneda = row[9] || 'PEN';
            var monto = parseFloat(String(row[idx]).replace(/,/g, '')) || 0;
            totales[moneda] = (totales[moneda] || 0) + monto;
        });
        var monedas = Object.keys(totales);
        if (monedas.length === 0) return 'S/ 0.00';
        return monedas.map(function (m) {
            var simbolo = SIMBOLOS_MONEDA[m] || m;
            return simbolo + ' ' + totales[m].toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }).join(' + ');
    }

    function actualizarMontoTotal(rows) {
        montoTotalEl.textContent = sumarPorMoneda(rows, 8);
        saldoTotalEl.textContent = sumarPorMoneda(rows, 15);
    }

    var tabla = new DataTable('#tablaGeneradas', {
        ajax: function (data, cb) {
            var params = new URLSearchParams({ origen: 'cron' });
            if (filtroPeriodo.value) params.set('periodo', filtroPeriodo.value);
            if (typeof TIPO_ENVIO_ACTUAL !== 'undefined' && TIPO_ENVIO_ACTUAL) params.set('tipo_envio', TIPO_ENVIO_ACTUAL);
            fetch('/comprobantes/ventas/listar?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    actualizarMontoTotal(res.data);
                    cb(res);
                })
                .catch(function () {
                    actualizarMontoTotal([]);
                    cb({ data: [] });
                });
        },
        responsive: true,
        order: [[2, 'desc']],
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        dom: "<'d-md-flex justify-content-between align-items-center my-2'lf>rt<'d-md-flex justify-content-between align-items-center mt-2'ip>",
        columns: [
            { data: 0 }, { data: 1 },
            { data: 2, render: function (data, type, row) {
                if (type !== 'display' || !data) return data;
                var p = data.split('-');
                return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : data;
            } },
            { data: 3, render: function (data, type, row) {
                if (type !== 'display' || !data) return data;
                var p = data.split('-');
                return p.length === 2 ? (p[1] + '-' + p[0]) : data;
            } },
            { data: 4, render: function (data, type, row) {
                if (type !== 'display') return data;
                return data + '<br><small class="text-dark fw-semibold" style="font-size: 0.95em;">' + (row[5] || '') + '</small>';
            } },
            { data: 8, className: 'text-end fw-bold' },
            { data: 11, orderable: false },
            { data: 15, className: 'text-end' },
            { data: 13, orderable: false, className: 'text-end' },
            { data: 14, orderable: false, className: 'text-end' },
        ],
        columnDefs: [
            { responsivePriority: 1, targets: [0, 5] },
            { responsivePriority: 2, targets: [4] },
        ],
        language: {
            paginate: { first: '<i class="ti ti-chevrons-left"></i>', previous: '<i class="ti ti-chevron-left"></i>', next: '<i class="ti ti-chevron-right"></i>', last: '<i class="ti ti-chevrons-right"></i>' },
            search: 'Buscar:', info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 registros',
            infoFiltered: '(filtrado de _MAX_ registros totales)', lengthMenu: 'Mostrar _MENU_ registros',
            emptyTable: 'No hay datos disponibles', zeroRecords: 'No se encontraron registros'
        }
    });

    filtroPeriodo.addEventListener('change', function () {
        actualizarTitulo();
        tabla.ajax.reload();
    });

    tabla.on('draw', function () { if (typeof lucide !== 'undefined') lucide.createIcons(); });

    document.querySelector('#tablaGeneradas tbody').addEventListener('click', function (e) {
        var btn = e.target.closest('.enviar-sunat');
        if (!btn) return;
        e.preventDefault();
        btn.classList.add('disabled');
        fetch('/comprobantes/enviar-sunat/' + btn.getAttribute('data-id'), { method: 'POST' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                alert(res.mensaje || (res.success ? 'Enviado correctamente.' : 'No se pudo enviar.'));
                tabla.ajax.reload(null, false);
            })
            .catch(function () {
                alert('Error de conexión al enviar a SUNAT.');
                btn.classList.remove('disabled');
            });
    });

    // ---- Pagos del comprobante ----
    var pcModalEl = document.getElementById('pagoComprobanteModal');
    var pcModal = new bootstrap.Modal(pcModalEl);
    var pcForm = document.getElementById('pcForm');
    var pcGuardar = document.getElementById('pcGuardar');
    var pcSpinner = pcGuardar.querySelector('.spinner-border');
    var pcAlert = document.getElementById('pcAlert');
    var pcPagos = document.getElementById('pcPagos');
    var pcActual = null;

    function fmt(n, moneda) {
        return (SIMBOLOS_MONEDA[moneda] || moneda) + ' ' + Number(n).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function hoy() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function fechaDMY(f) {
        var p = String(f || '').split('-');
        return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : f;
    }

    function celda(tr, texto, clase) {
        var td = document.createElement('td');
        td.textContent = texto;
        if (clase) td.className = clase;
        tr.appendChild(td);
        return td;
    }

    function pcMensaje(texto, tipo) {
        pcAlert.innerHTML = '';
        if (!texto) return;
        var div = document.createElement('div');
        div.className = 'alert alert-' + tipo + ' py-2';
        div.textContent = texto;
        pcAlert.appendChild(div);
    }

    function pcRender(res) {
        var c = res.comprobante;
        pcActual = c;
        document.getElementById('pcTitulo').textContent = 'Pagos — ' + c.comprobante;
        document.getElementById('pcCliente').textContent = c.cliente || '';
        document.getElementById('pcTotal').textContent = fmt(c.total, c.moneda);
        document.getElementById('pcPagado').textContent = fmt(c.pagado, c.moneda);
        document.getElementById('pcSaldo').textContent = fmt(c.saldo, c.moneda);

        var puedePagar = c.saldo > 0 && ['anulado', 'baja'].indexOf(c.estado_sunat) === -1;
        pcForm.classList.toggle('d-none', !puedePagar);
        if (puedePagar) {
            document.getElementById('pcMonto').value = c.saldo.toFixed(2);
            document.getElementById('pcMonto').max = c.saldo.toFixed(2);
        }

        pcPagos.innerHTML = '';
        if (!res.pagos.length) {
            var vacio = document.createElement('tr');
            var td = celda(vacio, 'Aún no hay pagos registrados.', 'text-muted text-center');
            td.colSpan = 6;
            pcPagos.appendChild(vacio);
            return;
        }
        res.pagos.forEach(function (p) {
            var tr = document.createElement('tr');
            celda(tr, fechaDMY(p.fecha_pago));
            celda(tr, p.metodo_nombre);
            celda(tr, p.numero_operacion || '—');
            celda(tr, p.banco || '—');
            celda(tr, fmt(p.monto, p.moneda), 'text-end fw-semibold');
            var acc = document.createElement('td');
            acc.className = 'text-end';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-soft-danger eliminar-pago-comprobante';
            btn.setAttribute('data-id', p.id);
            btn.title = 'Eliminar pago';
            btn.textContent = 'Eliminar';
            acc.appendChild(btn);
            tr.appendChild(acc);
            pcPagos.appendChild(tr);
        });
    }

    function pcCargar(id, abrir) {
        return fetch('/comprobantes/pagos/' + id)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) { alert(res.message || 'No se pudo cargar el comprobante.'); return; }
                pcRender(res);
                if (abrir) pcModal.show();
            })
            .catch(function () { alert('Error de conexión.'); });
    }

    function pcAbrir(id) {
        pcForm.reset();
        pcMensaje('');
        document.getElementById('pcFecha').value = hoy();
        document.getElementById('pcFecha').max = hoy();
        pcCargar(id, true);
    }

    pcForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!pcActual) return;
        pcGuardar.disabled = true;
        pcSpinner.classList.remove('d-none');
        pcMensaje('');
        fetch('/comprobantes/pagos/' + pcActual.id + '/guardar', { method: 'POST', body: new FormData(pcForm) })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) {
                    pcForm.reset();
                    document.getElementById('pcFecha').value = hoy();
                    pcMensaje(res.message, 'success');
                    pcCargar(pcActual.id, false);
                    tabla.ajax.reload(null, false);
                } else {
                    pcMensaje(res.errors ? Object.values(res.errors).join(' ') : (res.message || 'No se pudo registrar el pago.'), 'danger');
                }
            })
            .catch(function () { pcMensaje('Error de conexión.', 'danger'); })
            .finally(function () { pcGuardar.disabled = false; pcSpinner.classList.add('d-none'); });
    });

    pcPagos.addEventListener('click', function (e) {
        var btn = e.target.closest('.eliminar-pago-comprobante');
        if (!btn || !confirm('¿Eliminar este pago? El saldo del comprobante se recalculará.')) return;
        btn.disabled = true;
        fetch('/comprobantes/pagos/eliminar/' + btn.getAttribute('data-id'), { method: 'POST' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) {
                    pcMensaje(res.message, 'success');
                    pcCargar(pcActual.id, false);
                    tabla.ajax.reload(null, false);
                } else {
                    pcMensaje(res.message || 'No se pudo eliminar el pago.', 'danger');
                    btn.disabled = false;
                }
            })
            .catch(function () { pcMensaje('Error de conexión.', 'danger'); btn.disabled = false; });
    });

    document.querySelector('#tablaGeneradas tbody').addEventListener('click', function (e) {
        var btn = e.target.closest('.registrar-pago, .ver-pagos');
        if (!btn) return;
        e.preventDefault();
        pcAbrir(btn.getAttribute('data-id'));
    });

    actualizarTitulo();
})();
