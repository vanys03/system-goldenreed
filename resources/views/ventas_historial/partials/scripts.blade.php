@push('scripts')
<script>
$(function () {

    const $form  = $('#form-filtros-historial');
    const $tabla = $('#tabla-ventas');

    if (!$tabla.length) return;

    const dinero = valor => '$' + Number(valor || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    /**
     * Lee el formulario de filtros como objeto plano.
     * Los checkboxes no se serializan cuando estan apagados, por eso se
     * resuelven aparte: el backend espera 1 u omision, no "on"/"off".
     */
    function filtrosActuales() {
        const datos = {};

        $form.serializeArray().forEach(campo => {
            if (campo.value !== '') datos[campo.name] = campo.value;
        });

        ['con_descuento', 'con_recargo'].forEach(nombre => {
            if ($form.find('[name="' + nombre + '"]').is(':checked')) {
                datos[nombre] = 1;
            } else {
                delete datos[nombre];
            }
        });

        return datos;
    }

    // ================================================================
    // TABLA - server-side: MySQL devuelve solo la pagina visible
    // ================================================================
    const tabla = $tabla.DataTable({
        serverSide: true,
        processing: true,
        deferRender: true,
        searching: false,          // el buscador propio va en el encabezado
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[2, 'desc']],

        ajax: {
            url: '{{ route("ventas.historial.data") }}',
            data: d => Object.assign(d, filtrosActuales()),
        },

        columns: [
            { data: 'cliente',     name: 'clientes.nombre' },
            { data: 'usuario',     name: 'users.name' },
            { data: 'fecha_venta', name: 'ventas.fecha_venta', className: 'text-center' },
            { data: 'periodo',     name: 'ventas.periodo_inicio', className: 'text-center' },
            { data: 'tipo_pago',   name: 'ventas.tipo_pago', className: 'text-center' },
            { data: 'estado',      name: 'ventas.estado', className: 'text-center' },
            { data: 'total',       name: 'ventas.total', className: 'text-center' },
            { data: 'acciones',    orderable: false, searchable: false, className: 'text-center' },
        ],

        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-MX.json',
        },
    });

    // El resumen viaja dentro del mismo JSON de la tabla, no en otra peticion.
    $tabla.on('xhr.dt', function (e, settings, json) {
        if (!json || !json.resumen) return;

        $('#resumen-historial [data-resumen]').each(function () {
            const valor = json.resumen[$(this).data('resumen')];
            $(this).text($(this).data('dinero') === 1 ? dinero(valor) : Number(valor || 0).toLocaleString('es-MX'));
        });
    });

    // ================================================================
    // FILTROS
    // ================================================================
    let debounce = null;

    function recargar() {
        tabla.ajax.reload();
        pintarContador();
    }

    // El texto se escribe caracter por caracter: se espera a que pare.
    $form.on('input', 'input[type="text"], input[type="number"]', function () {
        clearTimeout(debounce);
        debounce = setTimeout(recargar, 400);
    });

    $form.on('change', 'select, input[type="date"], input[type="checkbox"]', recargar);

    /**
     * Cuenta los filtros activos para el badge del encabezado.
     * Excluye el buscador: vive fuera del panel y siempre se ve, asi que
     * incluirlo haria que el contador hablara de algo que no esta escondido.
     */
    function pintarContador() {
        const filtros = filtrosActuales();
        delete filtros.buscar;

        const total = Object.keys(filtros).length;
        const $chip = $('#chip-filtros-activos');

        if (total === 0) {
            $chip.addClass('d-none');
            return;
        }

        $chip.removeClass('d-none').text(total + (total === 1 ? ' filtro activo' : ' filtros activos'));
    }

    // ---- Atajos de fecha ----
    // Se arma a mano y no con toISOString(), que convierte a UTC y en
    // Mexico (UTC-6) adelanta un dia cuando ya pasaron las 18:00.
    const iso = fecha => formatFechaLocal(fecha);

    const rangos = {
        hoy: () => { const h = new Date(); return [h, h]; },

        ayer: () => {
            const a = new Date();
            a.setDate(a.getDate() - 1);
            return [a, a];
        },

        semana: () => {
            const hoy = new Date();
            const dia = hoy.getDay();                       // 0 = domingo
            const lunes = new Date(hoy);
            lunes.setDate(hoy.getDate() - (dia === 0 ? 6 : dia - 1));
            const domingo = new Date(lunes);
            domingo.setDate(lunes.getDate() + 6);
            return [lunes, domingo];
        },

        mes: () => {
            const h = new Date();
            return [new Date(h.getFullYear(), h.getMonth(), 1),
                    new Date(h.getFullYear(), h.getMonth() + 1, 0)];
        },

        mes_pasado: () => {
            const h = new Date();
            return [new Date(h.getFullYear(), h.getMonth() - 1, 1),
                    new Date(h.getFullYear(), h.getMonth(), 0)];
        },

        anio: () => {
            const h = new Date();
            return [new Date(h.getFullYear(), 0, 1), new Date(h.getFullYear(), 11, 31)];
        },

        todo: () => null,
    };

    $('.preset-fecha').on('click', function () {
        const rango = rangos[$(this).data('preset')]();

        $form.find('[name="fecha_inicio"]').val(rango ? iso(rango[0]) : '');
        $form.find('[name="fecha_fin"]').val(rango ? iso(rango[1]) : '');

        $('.preset-fecha').removeClass('active');
        $(this).addClass('active');

        recargar();
    });

    $('#btn-limpiar-filtros').on('click', function () {
        $form[0].reset();
        $form.find('input[type="date"]').val('');
        $form.find('input[type="checkbox"]').prop('checked', false);
        $('.preset-fecha').removeClass('active');
        recargar();
    });

    // Exporta exactamente lo que se esta viendo, no un rango suelto.
    $('#btn-exportar-filtrado').on('click', function () {
        const query = $.param(filtrosActuales());
        window.location = '{{ route("ventas.exportar") }}' + (query ? '?' + query : '');
    });

    pintarContador();

    // ================================================================
    // VENTANA DE EXPORTAR
    // ================================================================
    const $formExportar = $('#form-exportar-ventas');

    $('.preset-exportar').on('click', function () {
        const rango = rangos[$(this).data('preset')]();

        $('#exp-fecha-inicio').val(rango ? iso(rango[0]) : '');
        $('#exp-fecha-fin').val(rango ? iso(rango[1]) : '');

        $('.preset-exportar').removeClass('active');
        if (rango) $(this).addClass('active');

        describirExportacion();
    });

    // Evita recapturar a mano lo que ya se eligio en el panel de filtros.
    $('#btn-copiar-filtros').on('click', function () {
        const filtros = filtrosActuales();

        $('#exp-fecha-inicio').val(filtros.fecha_inicio || '');
        $('#exp-fecha-fin').val(filtros.fecha_fin || '');
        $('#exp-usuario').val(filtros.usuario_id || '');
        $('#exp-tipo-pago').val(filtros.tipo_pago || '');
        $('#exp-estado').val(filtros.estado || '');

        $('.preset-exportar').removeClass('active');
        describirExportacion();
    });

    /** Dice en claro que va a salir en el archivo antes de descargarlo. */
    function describirExportacion() {
        const desde = $('#exp-fecha-inicio').val();
        const hasta = $('#exp-fecha-fin').val();
        const bonita = valor => valor.split('-').reverse().join('/');

        const partes = [];

        if (desde && hasta) {
            partes.push(desde === hasta ? 'Del ' + bonita(desde) : bonita(desde) + ' al ' + bonita(hasta));
        } else if (desde) {
            partes.push('Desde el ' + bonita(desde));
        } else if (hasta) {
            partes.push('Hasta el ' + bonita(hasta));
        } else {
            partes.push('Historial completo');
        }

        const texto = nombre => $('#' + nombre + ' option:selected').text().trim();

        if ($('#exp-usuario').val()) partes.push('vendedor: ' + texto('exp-usuario'));
        if ($('#exp-tipo-pago').val()) partes.push('pago: ' + texto('exp-tipo-pago'));
        if ($('#exp-estado').val()) partes.push('estado: ' + texto('exp-estado'));

        $('#aviso-exportar').text(partes.join(' · '));
    }

    $formExportar.on('change', 'input, select', describirExportacion);

    $formExportar.on('submit', function (e) {
        const desde = $('#exp-fecha-inicio').val();
        const hasta = $('#exp-fecha-fin').val();

        if (desde && hasta && hasta < desde) {
            e.preventDefault();
            alert('La fecha "Hasta" no puede ser anterior a "Desde".');
            return;
        }

        $('#modalExportarVentas').modal('hide');
    });

    $('#modalExportarVentas').on('show.bs.modal', describirExportacion);

    // ================================================================
    // ACCIONES POR FILA - delegadas, las filas se crean tras el AJAX
    // ================================================================
    let ventaIdActual = null;

    $tabla.on('click', '.btn-ver-venta', function () {
        ventaIdActual = $(this).data('id');

        fetch(`{{ url('/api/ventas') }}/${ventaIdActual}`)
            .then(respuesta => {
                if (!respuesta.ok) throw new Error('Error de red');
                return respuesta.json();
            })
            .then(datos => {
                const texto = (id, valor) => {
                    const nodo = document.getElementById(id);
                    if (nodo) nodo.textContent = valor;
                };

                texto('detalle_cliente', datos.cliente ?? '—');
                texto('detalle_paquete', datos.paquete ?? '—');
                texto('detalle_meses', datos.meses ?? '—');
                texto('detalle_descuento', `$${datos.descuento ?? '0.00'}`);
                texto('detalle_recargo_domicilio', `$${datos.recargo_domicilio ?? '0.00'}`);
                texto('detalle_recargo_atraso', `$${datos.recargo_atraso ?? '0.00'}`);
                texto('detalle_total', `$${datos.total ?? '0.00'}`);

                new bootstrap.Modal(document.getElementById('modalDetalleVenta')).show();
            })
            .catch(error => {
                console.error('Error al cargar la venta:', error);
                alert('Hubo un problema al cargar los datos.');
            });
    });

    $tabla.on('click', '.btn-modalEliminarVenta', function () {
        const nodoNombre = document.getElementById('nombreClienteEliminar');
        if (nodoNombre) nodoNombre.textContent = $(this).data('cliente');

        $('#formEliminarVenta').attr('action', `{{ url('/ventas') }}/${$(this).data('id')}`);

        new bootstrap.Modal(document.getElementById('modalEliminarVenta')).show();
    });

    $('#btnReimprimirTicket').on('click', function () {
        if (!ventaIdActual) {
            alert('Primero selecciona una venta válida.');
            return;
        }

        $('.iframe-impresion-ticket').remove();

        const iframe = document.createElement('iframe');
        iframe.src = `{{ url('/ventas') }}/${ventaIdActual}/ticket`;
        iframe.className = 'iframe-impresion-ticket';
        iframe.style.cssText = 'width:0;height:0;border:0;visibility:hidden;';

        document.body.appendChild(iframe);
    });

    // Bootstrap a veces deja el backdrop pegado al cerrar desde AJAX.
    $('#modalDetalleVenta').on('hidden.bs.modal', function () {
        document.body.classList.remove('modal-open');
        document.body.removeAttribute('style');
        $('.modal-backdrop').remove();
    });
});

// Fuera del $(function(){}) porque el calculo de rangos lo usa al definirse.
// Se arma a mano y no con toISOString(), que convierte a UTC y en Mexico
// (UTC-6) adelanta un dia cuando ya pasaron las 18:00.
function formatFechaLocal(fecha) {
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');
    return `${fecha.getFullYear()}-${mes}-${dia}`;
}
</script>
@endpush
