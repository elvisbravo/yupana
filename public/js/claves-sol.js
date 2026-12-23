(function () {
    'use strict';

    var modal = document.getElementById('clavesModal');
    var bsModal = new bootstrap.Modal(modal);
    var form = document.getElementById('clavesForm');
    var alerta = document.getElementById('cs_alerta');
    var usuario = document.getElementById('cs_usuario');
    var actual = document.getElementById('cs_actual');
    var clave = document.getElementById('cs_clave');
    var btnMostrar = document.getElementById('cs_mostrar');
    var btnGuardar = document.getElementById('cs_guardar');
    var OCULTA = '••••••••';
    var clienteId = null;

    function pedir(url, datos) {
        var opciones = { headers: { 'X-Requested-With': 'XMLHttpRequest' } };
        if (datos) {
            opciones.method = 'POST';
            opciones.body = datos;
        }
        return fetch(url, opciones)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) throw new Error(res.message || 'No se pudo completar la operación.');
                return res;
            });
    }

    function avisar(mensaje, tipo) {
        alerta.innerHTML = '';
        var caja = document.createElement('div');
        caja.className = 'alert alert-' + tipo + ' py-2';
        caja.textContent = mensaje;
        alerta.appendChild(caja);
    }

    function visible(selector, mostrar) {
        modal.querySelectorAll(selector).forEach(function (el) { el.classList.toggle('d-none', !mostrar); });
    }

    function ocultarClave() {
        actual.value = OCULTA;
        btnMostrar.textContent = 'Mostrar';
    }

    function limpiar() {
        clienteId = null;
        form.reset();
        alerta.innerHTML = '';
        ocultarClave();
        document.getElementById('cs_cliente').textContent = '';
        document.getElementById('cs_actualizado').textContent = '';
    }

    function cargar(id) {
        return pedir('/clientes/claves-sol/' + id).then(function (res) {
            limpiar();
            clienteId = id;
            document.getElementById('cs_cliente').textContent = res.cliente.razon_social;
            document.getElementById('cs_ruc').value = res.cliente.ruc || '';
            usuario.value = res.usuario;
            usuario.readOnly = res.tiene_clave;
            visible('.cs-guardada', res.tiene_clave);
            visible('.cs-edicion', !res.tiene_clave);
            btnGuardar.textContent = res.tiene_clave ? 'Editar' : 'Guardar';
            btnGuardar.dataset.modo = res.tiene_clave ? 'ver' : 'editar';
            document.getElementById('cs_clave_label').textContent = 'Clave SOL';
            if (res.actualizado_at) {
                document.getElementById('cs_actualizado').textContent = 'Actualizado el ' + res.actualizado_at
                    + (res.actualizado_por ? ' por ' + res.actualizado_por : '');
            }
        });
    }

    function revelar(accion) {
        var datos = new FormData();
        datos.append('accion', accion);
        return pedir('/clientes/claves-sol/' + clienteId + '/revelar', datos).then(function (res) { return res.clave; });
    }

    // La extensión "Yupana - Entrar a SOL" (carpeta extension-sol) marca la página al cargarse.
    function entrarASol(id) {
        if (!document.documentElement.dataset.yupanaSol) {
            return Promise.reject(new Error('Falta la extensión "Yupana - Entrar a SOL" en este navegador. '
                + 'Instálala y recarga la página, o usa los botones Copiar.'));
        }
        var datos = new FormData();
        datos.append('accion', 'ingresar');
        return pedir('/clientes/claves-sol/' + id + '/revelar', datos).then(function (res) {
            window.postMessage({
                tipo: 'YUPANA_SOL_ENTRAR',
                datos: { ruc: res.ruc, usuario: res.usuario, clave: res.clave },
            }, location.origin);
        });
    }

    function copiar(texto, boton) {
        return navigator.clipboard.writeText(texto).then(function () {
            var original = boton.textContent;
            boton.textContent = 'Copiado';
            setTimeout(function () { boton.textContent = original; }, 1200);
        });
    }

    document.querySelector('#tablaClientes tbody').addEventListener('click', function (e) {
        var opcion = e.target.closest('.entrar-sol-cliente');
        if (!opcion) return;
        e.preventDefault();
        if (opcion.dataset.ocupado) return; // un doble clic abriría dos pestañas de SUNAT
        opcion.dataset.ocupado = '1';
        entrarASol(opcion.getAttribute('data-id'))
            .catch(function (err) { alert(err.message); })
            .finally(function () { setTimeout(function () { delete opcion.dataset.ocupado; }, 2000); });
    });

    document.getElementById('cs_entrar').addEventListener('click', function () {
        entrarASol(clienteId).catch(function (err) { avisar(err.message, 'warning'); });
    });

    document.querySelector('#tablaClientes tbody').addEventListener('click', function (e) {
        var opcion = e.target.closest('.claves-sol-cliente');
        if (!opcion) return;
        e.preventDefault();
        cargar(opcion.getAttribute('data-id'))
            .then(function () { bsModal.show(); })
            .catch(function (err) { alert(err.message); });
    });

    modal.querySelectorAll('[data-copiar]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            copiar(document.getElementById(boton.dataset.copiar).value, boton)
                .catch(function () { avisar('El navegador no permitió copiar.', 'warning'); });
        });
    });

    btnMostrar.addEventListener('click', function () {
        if (btnMostrar.textContent === 'Ocultar') return ocultarClave();
        revelar('ver')
            .then(function (valor) {
                actual.value = valor;
                btnMostrar.textContent = 'Ocultar';
            })
            .catch(function (err) { avisar(err.message, 'danger'); });
    });

    document.getElementById('cs_copiar_clave').addEventListener('click', function () {
        var boton = this;
        revelar('copiar')
            .then(function (valor) { return copiar(valor, boton); })
            .catch(function (err) { avisar(err.message, 'danger'); });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (btnGuardar.dataset.modo === 'ver') {
            ocultarClave();
            usuario.readOnly = false;
            visible('.cs-guardada', false);
            visible('.cs-edicion', true);
            document.getElementById('cs_clave_label').textContent = 'Nueva clave (déjala vacía para conservar la actual)';
            btnGuardar.textContent = 'Guardar';
            btnGuardar.dataset.modo = 'editar';
            usuario.focus();
            return;
        }

        var id = clienteId;
        btnGuardar.disabled = true;
        pedir('/clientes/claves-sol/' + id, new FormData(form))
            .then(function (res) {
                return cargar(id).then(function () {
                    avisar(res.message, 'success');
                    new DataTable.Api('#tablaClientes').ajax.reload(null, false);
                });
            })
            .catch(function (err) { avisar(err.message, 'danger'); })
            .finally(function () { btnGuardar.disabled = false; });
    });

    // Al cerrar no debe quedar nada en la página.
    modal.addEventListener('hidden.bs.modal', limpiar);
})();
