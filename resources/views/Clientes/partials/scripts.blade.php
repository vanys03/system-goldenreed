@push('scripts')
@if(session('contrato_url'))
<script>
    window.open('{{ session('contrato_url') }}', '_blank');
</script>
@endif
<script>
    const $formClientes = $('#form-filtros-clientes');
    const tablaClientes = $('#tabla-clientes');

    /**
     * Lee el panel de filtros como objeto plano.
     * Los checkboxes se resuelven aparte porque serializeArray() los omite
     * cuando estan apagados y el backend espera 1 u omision, no "on".
     */
    function filtrosClientes() {
        const datos = {};

        $formClientes.serializeArray().forEach(campo => {
            if (campo.value !== '') datos[campo.name] = campo.value;
        });

        ['sin_telefono', 'sin_documentos', 'sin_zona'].forEach(nombre => {
            if ($formClientes.find('[name="' + nombre + '"]').is(':checked')) {
                datos[nombre] = 1;
            } else {
                delete datos[nombre];
            }
        });

        return datos;
    }

    if (tablaClientes.length) {
        const dtClientes = tablaClientes.DataTable({
            processing: true,
            serverSide: true,
            searching: false,          // el buscador propio va en el encabezado
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            deferRender: true,
            order: [],

            ajax: {
                url: '{{ route('clientes.data') }}',
                data: d => Object.assign(d, filtrosClientes()),
            },

            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-MX.json'
            },

            columns: [
                { data: 'folio', name: 'clientes.folio', className: 'text-center' },
                { data: 'nombre', name: 'clientes.nombre' },
                { data: 'paquete', name: 'paquetes.nombre' },
                { data: 'telefono1', name: 'clientes.telefono1' },
                { data: 'dia_cobro', name: 'clientes.dia_cobro', className: 'text-center' },
                { data: 'referencias', name: 'clientes.referencias' },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' },
                { data: 'estado', name: 'estado', searchable: false, className: 'text-center' }
            ],
        });

        // El resumen viaja dentro del mismo JSON de la tabla.
        tablaClientes.on('xhr.dt', function (e, settings, json) {
            if (!json || !json.resumen) return;

            $('#resumen-clientes [data-resumen]').each(function () {
                const valor = json.resumen[$(this).data('resumen')];

                $(this).text($(this).data('dinero') === 1
                    ? '$' + Number(valor || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                    : Number(valor || 0).toLocaleString('es-MX'));
            });
        });

        // ---- Filtros ----
        let debounceClientes = null;

        function recargarClientes() {
            dtClientes.ajax.reload();
            pintarContadorClientes();
        }

        $formClientes.on('input', 'input[type="text"]', function () {
            clearTimeout(debounceClientes);
            debounceClientes = setTimeout(recargarClientes, 400);
        });

        $formClientes.on('change', 'select, input[type="date"], input[type="checkbox"]', recargarClientes);

        // El badge cuenta solo lo que esta dentro del panel plegado: el
        // buscador vive en el encabezado y siempre se ve, asi que incluirlo
        // haria que el contador hablara de algo que no esta escondido.
        function pintarContadorClientes() {
            const filtros = filtrosClientes();
            delete filtros.buscar;

            const total = Object.keys(filtros).length;
            const $chip = $('#chip-filtros-clientes');

            if (total === 0) {
                $chip.addClass('d-none');
                return;
            }

            $chip.removeClass('d-none').text(total + (total === 1 ? ' filtro activo' : ' filtros activos'));
        }

        // Se arma a mano y no con toISOString(), que convierte a UTC y en
        // Mexico (UTC-6) adelanta un dia cuando ya pasaron las 18:00.
        const isoLocal = fecha => fecha.getFullYear() + '-'
            + String(fecha.getMonth() + 1).padStart(2, '0') + '-'
            + String(fecha.getDate()).padStart(2, '0');

        $('.preset-alta').on('click', function () {
            const hoy = new Date();

            const rangos = {
                mes: [new Date(hoy.getFullYear(), hoy.getMonth(), 1),
                      new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0)],
                anio: [new Date(hoy.getFullYear(), 0, 1),
                       new Date(hoy.getFullYear(), 11, 31)],
                todo: null,
            };

            const rango = rangos[$(this).data('preset')];

            $formClientes.find('[name="fecha_inicio"]').val(rango ? isoLocal(rango[0]) : '');
            $formClientes.find('[name="fecha_fin"]').val(rango ? isoLocal(rango[1]) : '');

            $('.preset-alta').removeClass('active');
            if (rango) $(this).addClass('active');

            recargarClientes();
        });

        $('#btn-limpiar-filtros-clientes').on('click', function () {
            $formClientes[0].reset();
            $formClientes.find('input[type="date"]').val('');
            $formClientes.find('input[type="checkbox"]').prop('checked', false);
            $('.preset-alta').removeClass('active');
            recargarClientes();
        });

        pintarContadorClientes();
    }

    document.getElementById('btn-confirmar-contrato-blanco')?.addEventListener('click', function () {
        document.getElementById('form-contrato-blanco').submit();
        setTimeout(refrescarFoliosDisponibles, 1500);
    });

    function actualizarEstadoFolio() {
        const checkbox = document.getElementById('check-sin-folio');
        const select = document.getElementById('select-folio-cliente');
        const aviso = document.getElementById('sin-folios-disponibles');
        const btnGuardar = document.getElementById('btn-guardar-cliente');

        if (!select) {
            return;
        }

        const sinFolio = checkbox?.checked ?? false;
        const hayFolios = select.options.length > 1;

        select.disabled = sinFolio || !hayFolios;
        select.required = !sinFolio;

        if (aviso) {
            aviso.classList.toggle('d-none', sinFolio || hayFolios);
        }
        if (btnGuardar) {
            btnGuardar.disabled = !sinFolio && !hayFolios;
        }
    }

    function refrescarFoliosDisponibles() {
        const select = document.getElementById('select-folio-cliente');

        if (!select) {
            return;
        }

        fetch('{{ route('clientes.folios-disponibles') }}')
            .then(response => response.json())
            .then(folios => {
                const seleccionActual = select.value;

                select.innerHTML = '<option value="">-- Selecciona un folio --</option>';
                folios.forEach(folio => {
                    const option = document.createElement('option');
                    option.value = folio.id;
                    const numero = 'GD' + String(folio.numero).padStart(4, '0');
                    const impreso = folio.impreso_at
                        ? ' — impreso ' + new Date(folio.impreso_at).toLocaleString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
                        : '';
                    option.textContent = numero + impreso;
                    select.appendChild(option);
                });

                if (folios.some(f => String(f.id) === seleccionActual)) {
                    select.value = seleccionActual;
                }

                actualizarEstadoFolio();
            });
    }

    document.getElementById('check-sin-folio')?.addEventListener('change', actualizarEstadoFolio);
    document.getElementById('modalCrearCliente')?.addEventListener('show.bs.modal', refrescarFoliosDisponibles);
</script>
@endpush
