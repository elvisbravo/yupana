// Modal compartido para registrar / ver / eliminar pagos de un comprobante.
// Requiere el parcial app/Views/comprobantes/_modal_pagos.php en la página.
var ComprobantePagos = (function () {
    'use strict';

    var SIMBOLOS_MONEDA = { PEN: 'S/', USD: '$' };
    var modalEl, modal, form, btnGuardar, spinner, alerta, tbodyPagos, actual = null, onChange = function () {};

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

    function mensaje(texto, tipo) {
        alerta.innerHTML = '';
        if (!texto) return;
        var div = document.createElement('div');
        div.className = 'alert alert-' + tipo + ' py-2';
        div.textContent = texto;
        alerta.appendChild(div);
    }

    function render(res) {
        var c = res.comprobante;
        actual = c;
        document.getElementById('pcTitulo').textContent = 'Pagos — ' + c.comprobante;
        document.getElementById('pcCliente').textContent = c.cliente || '';
        document.getElementById('pcTotal').textContent = fmt(c.total, c.moneda);
        document.getElementById('pcPagado').textContent = fmt(c.pagado, c.moneda);
        document.getElementById('pcSaldo').textContent = fmt(c.saldo, c.moneda);

        var puedePagar = c.saldo > 0 && ['anulado', 'baja'].indexOf(c.estado_sunat) === -1;
        form.classList.toggle('d-none', !puedePagar);
        if (puedePagar) {
            document.getElementById('pcMonto').value = c.saldo.toFixed(2);
            document.getElementById('pcMonto').max = c.saldo.toFixed(2);
        }

        tbodyPagos.innerHTML = '';
        if (!res.pagos.length) {
            var vacio = document.createElement('tr');
            var td = celda(vacio, 'Aún no hay pagos registrados.', 'text-muted text-center');
            td.colSpan = 6;
            tbodyPagos.appendChild(vacio);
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
            tbodyPagos.appendChild(tr);
        });
    }

    function cargar(id, abrir) {
        return fetch('/comprobantes/pagos/' + id)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) { alert(res.message || 'No se pudo cargar el comprobante.'); return; }
                render(res);
                if (abrir) modal.show();
            })
            .catch(function () { alert('Error de conexión.'); });
    }

    function abrir(id) {
        form.reset();
        mensaje('');
        document.getElementById('pcFecha').value = hoy();
        document.getElementById('pcFecha').max = hoy();
        cargar(id, true);
    }

    function init(callback) {
        if (typeof callback === 'function') onChange = callback;
        if (modalEl) return;

        modalEl = document.getElementById('pagoComprobanteModal');
        modal = new bootstrap.Modal(modalEl);
        form = document.getElementById('pcForm');
        btnGuardar = document.getElementById('pcGuardar');
        spinner = btnGuardar.querySelector('.spinner-border');
        alerta = document.getElementById('pcAlert');
        tbodyPagos = document.getElementById('pcPagos');

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!actual) return;
            btnGuardar.disabled = true;
            spinner.classList.remove('d-none');
            mensaje('');
            fetch('/comprobantes/pagos/' + actual.id + '/guardar', { method: 'POST', body: new FormData(form) })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success) {
                        form.reset();
                        document.getElementById('pcFecha').value = hoy();
                        mensaje(res.message, 'success');
                        cargar(actual.id, false);
                        onChange();
                    } else {
                        mensaje(res.errors ? Object.values(res.errors).join(' ') : (res.message || 'No se pudo registrar el pago.'), 'danger');
                    }
                })
                .catch(function () { mensaje('Error de conexión.', 'danger'); })
                .finally(function () { btnGuardar.disabled = false; spinner.classList.add('d-none'); });
        });

        tbodyPagos.addEventListener('click', function (e) {
            var btn = e.target.closest('.eliminar-pago-comprobante');
            if (!btn || !confirm('¿Eliminar este pago? El saldo del comprobante se recalculará.')) return;
            btn.disabled = true;
            fetch('/comprobantes/pagos/eliminar/' + btn.getAttribute('data-id'), { method: 'POST' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success) {
                        mensaje(res.message, 'success');
                        cargar(actual.id, false);
                        onChange();
                    } else {
                        mensaje(res.message || 'No se pudo eliminar el pago.', 'danger');
                        btn.disabled = false;
                    }
                })
                .catch(function () { mensaje('Error de conexión.', 'danger'); btn.disabled = false; });
        });
    }

    return { init: init, abrir: abrir };
})();
