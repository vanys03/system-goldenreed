{{-- Detalle de una venta + reimpresion del ticket.
     Se usa en ventas.index (ventas de hoy) y en ventas_historial.index, por
     eso su script vive aqui y no depende de la tabla del historial: cualquier
     boton con la clase .btn-ver-venta y data-id abre esta ventana. --}}
<div class="modal fade" id="modalDetalleVenta" tabindex="-1" aria-labelledby="tituloDetalleVenta" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">

            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center">
                    <div class="icon-shape-sm rounded-circle bg-light d-flex align-items-center justify-content-center me-3"
                         style="width:40px;height:40px;min-width:40px;">
                        <i class="material-icons text-secondary">receipt_long</i>
                    </div>
                    <div>
                        <p class="text-xs text-secondary text-uppercase mb-0">
                            Detalle de venta <span data-detalle="folio"></span>
                        </p>
                        <h6 class="fw-bold mb-0" id="tituloDetalleVenta" data-detalle="cliente">—</h6>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body px-4 pb-4 pt-3">

                {{-- Cargando --}}
                <div id="detalleVentaCargando" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-sm text-secondary mt-2 mb-0">Cargando venta…</p>
                </div>

                {{-- Error --}}
                <div id="detalleVentaError" class="alert alert-danger text-white text-sm d-none mb-0" role="alert">
                    No se pudo cargar la venta. Cierra la ventana e inténtalo de nuevo.
                </div>

                {{-- Contenido --}}
                <div id="detalleVentaContenido" class="d-none">
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <span class="badge bg-secondary" data-detalle="tipo_pago">—</span>
                        <span class="badge bg-secondary" data-detalle="estado">—</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <small class="text-secondary text-uppercase text-xs d-block">Paquete</small>
                            <span class="fw-bold text-dark" data-detalle="paquete">—</span>
                        </div>
                        <div class="col-md-4">
                            <small class="text-secondary text-uppercase text-xs d-block">Meses</small>
                            <span class="fw-bold text-dark" data-detalle="meses">—</span>
                        </div>
                        <div class="col-md-4">
                            <small class="text-secondary text-uppercase text-xs d-block">Cobrado por</small>
                            <span class="fw-bold text-dark" data-detalle="registrado_por">—</span>
                        </div>
                        <div class="col-md-4">
                            <small class="text-secondary text-uppercase text-xs d-block">Fecha de pago</small>
                            <span class="fw-bold text-dark" data-detalle="fecha">—</span>
                        </div>
                        <div class="col-md-8">
                            <small class="text-secondary text-uppercase text-xs d-block">Periodo cubierto</small>
                            <span class="fw-bold text-dark" data-detalle="periodo">—</span>
                        </div>
                    </div>

                    <hr class="my-3">

                    <h6 class="text-xs text-secondary text-uppercase fw-bold mb-2">Desglose</h6>
                    <div class="row g-3 mb-1">
                        <div class="col-6 col-md-3">
                            <small class="text-secondary text-uppercase text-xs d-block">Subtotal</small>
                            <small class="text-dark fw-bold" data-detalle="subtotal">$0.00</small>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-secondary text-uppercase text-xs d-block">Descuento</small>
                            <small class="text-danger fw-bold">− <span data-detalle="descuento">$0.00</span></small>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-secondary text-uppercase text-xs d-block">Recargo domicilio</small>
                            <small class="text-dark fw-bold">+ <span data-detalle="recargo_domicilio">$0.00</span></small>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-secondary text-uppercase text-xs d-block">Recargo por atraso</small>
                            <small class="text-dark fw-bold">+ <span data-detalle="recargo_atraso">$0.00</span></small>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">Total</span>
                        <span class="fs-4 fw-bold text-success" data-detalle="total">$0.00</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-outline-secondary mb-0" data-bs-dismiss="modal">
                    Cerrar
                </button>
                <button type="button" class="btn btn-primary mb-0" id="btnReimprimirTicket" disabled>
                    <i class="material-icons me-1" style="font-size:18px; vertical-align:middle;">print</i>
                    <span class="texto-boton">Reimprimir ticket</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modalEl = document.getElementById('modalDetalleVenta');
    if (!modalEl) return;

    const apiUrl    = @json(url('/api/ventas'));
    const ticketUrl = @json(url('/ventas'));

    const cargando  = document.getElementById('detalleVentaCargando');
    const error     = document.getElementById('detalleVentaError');
    const contenido = document.getElementById('detalleVentaContenido');
    const btnPrint  = document.getElementById('btnReimprimirTicket');
    const txtPrint  = btnPrint.querySelector('.texto-boton');

    const coloresEstado = {
        pagado: 'bg-gradient-success', pendiente: 'bg-gradient-warning',
        atrasado: 'bg-gradient-danger', cancelado: 'bg-gradient-dark',
    };
    const coloresPago = { Efectivo: 'bg-gradient-success', Transferencia: 'bg-gradient-info' };

    let ventaActual = null;
    let peticion    = 0;   // descarta respuestas de una venta abierta antes

    const dinero = valor => '$' + Number(valor || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2, maximumFractionDigits: 2,
    });

    function poner(campo, valor) {
        modalEl.querySelectorAll('[data-detalle="' + campo + '"]').forEach(n => n.textContent = valor);
    }

    function badge(campo, texto, clase) {
        const nodo = modalEl.querySelector('[data-detalle="' + campo + '"]');
        nodo.className = 'badge ' + (clase || 'bg-gradient-secondary');
        nodo.textContent = texto;
    }

    function mostrar(estado) {
        cargando.classList.toggle('d-none', estado !== 'cargando');
        error.classList.toggle('d-none', estado !== 'error');
        contenido.classList.toggle('d-none', estado !== 'listo');
        btnPrint.disabled = estado !== 'listo';
    }

    function pintar(d) {
        poner('folio', '#' + String(d.id).padStart(5, '0'));
        poner('cliente', d.cliente || 'Cliente eliminado');
        poner('paquete', d.paquete || 'N/A');
        poner('meses', d.meses + (Number(d.meses) === 1 ? ' mes' : ' meses'));
        poner('registrado_por', d.registrado_por || 'N/A');
        poner('fecha', [d.fecha_venta, d.hora_venta].filter(Boolean).join(' · ') || '—');
        poner('periodo', d.periodo_inicio && d.periodo_fin ? d.periodo_inicio + ' → ' + d.periodo_fin : '—');
        poner('subtotal', dinero(d.subtotal));
        poner('descuento', dinero(d.descuento));
        poner('recargo_domicilio', dinero(d.recargo_domicilio));
        poner('recargo_atraso', dinero(d.recargo_atraso));
        poner('total', dinero(d.total));

        badge('tipo_pago', d.tipo_pago || 'Pago sin registrar', coloresPago[d.tipo_pago]);
        badge('estado', d.estado ? d.estado.charAt(0).toUpperCase() + d.estado.slice(1) : 'Sin estado',
              coloresEstado[d.estado]);
    }

    function abrir(ventaId) {
        ventaActual = ventaId;
        const id = ++peticion;

        poner('cliente', '—');
        poner('folio', '');
        mostrar('cargando');
        restaurarBoton();
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        fetch(apiUrl + '/' + ventaId, { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(datos => {
                if (id !== peticion) return;
                pintar(datos);
                mostrar('listo');
            })
            .catch(err => {
                if (id !== peticion) return;
                console.error('Error al cargar la venta:', err);
                mostrar('error');
            });
    }

    function restaurarBoton() {
        txtPrint.textContent = 'Reimprimir ticket';
    }

    /**
     * Imprime el ticket en un iframe oculto. Cada clic crea un iframe nuevo
     * (y quita el anterior), asi se puede reimprimir las veces que haga falta.
     * El propio ticket llama a window.print() al terminar de cargar.
     */
    function reimprimir() {
        if (!ventaActual) return;

        document.querySelectorAll('.iframe-impresion-ticket').forEach(f => f.remove());

        btnPrint.disabled = true;
        txtPrint.textContent = 'Preparando…';

        const iframe = document.createElement('iframe');
        iframe.className = 'iframe-impresion-ticket';
        iframe.setAttribute('aria-hidden', 'true');
        // Fuera de pantalla y no display:none: algunos navegadores no
        // imprimen iframes ocultos con display:none.
        iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';

        const liberar = () => { btnPrint.disabled = false; restaurarBoton(); };
        const respaldo = setTimeout(liberar, 8000);

        iframe.onload = function () {
            clearTimeout(respaldo);
            // Si el servidor devolvio un error, el ticket no se imprime solo.
            let ok = true;
            try { ok = !!iframe.contentDocument.querySelector('.line'); } catch (e) {}
            if (!ok) alert('No se pudo generar el ticket de esta venta.');
            // Da tiempo a que aparezca el dialogo de impresion antes de reactivar.
            setTimeout(liberar, 1500);
        };

        iframe.src = ticketUrl + '/' + ventaActual + '/ticket?t=' + Date.now();
        document.body.appendChild(iframe);
    }

    document.addEventListener('click', function (e) {
        const boton = e.target.closest('.btn-ver-venta');
        if (!boton) return;
        e.preventDefault();
        abrir(boton.dataset.id);
    });

    btnPrint.addEventListener('click', reimprimir);

    modalEl.addEventListener('hidden.bs.modal', function () {
        ventaActual = null;
        peticion++;
    });
})();
</script>
@endpush
