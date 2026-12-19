@push('styles')
    <style>
        .corte-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.78rem;
            letter-spacing: .2px;
            border: 1px solid transparent;
        }
        .corte-badge i.fa-circle { font-size: 8px; }

        .corte-badge-danger   { background:#fdecea; color:#a5222f; border-color:#f3b8bd; }
        .corte-badge-warning  { background:#fff6df; color:#8a6410; border-color:#f4dfa0; }
        .corte-badge-info     { background:#e5f6fb; color:#0b6577; border-color:#aee3f0; }
        .corte-badge-secondary{ background:#f1f2f4; color:#5a6169; border-color:#dfe1e4; }

        .corte-row-danger  { background:#fdf4f4; border-left: 4px solid #e35d6a; }
        .corte-row-warning { background:#fefaf0; border-left: 4px solid #f2b90c; }
        .corte-row-info    { background:#f2fafd; border-left: 4px solid #23c1e0; }

        .corte-row-danger:hover,
        .corte-row-warning:hover,
        .corte-row-info:hover {
            filter: brightness(0.98);
        }
    </style>
@endpush

<x-layout bodyClass="g-sidenav-show bg-gray-200">
    <x-navbars.sidebar activePage='ventas_corte' />

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg" translate="no">
        <x-navbars.navs.auth titlePage="Corte de ventas" />
        @if(isset($bloquearCorte) && $bloquearCorte)
            <div class="modal fade show d-block" tabindex="-1"
                style="background: rgba(0,0,0,.7); backdrop-filter: blur(4px);">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">

                        <div
                            class="modal-header bg-white border-bottom-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                            <h5 class="modal-title fw-bold text-dark d-flex align-items-center">
                                <span class="badge bg-warning text-dark me-2 p-2">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </span>
                                Clientes con Pagos Pendientes
                            </h5>

                            <a href="{{ route('ventas.corte', array_merge(request()->all(), ['forzar_corte' => 1])) }}"
                                class="btn btn-outline-danger btn-sm d-flex align-items-center fw-bold"
                                style="border-radius: 20px; padding: 5px 15px;">
                                <i class="fas fa-times me-2"></i> Cerrar
                            </a>
                        </div>

                        <div class="modal-body px-4">
                            <p class="text-muted small">
                                Marca los clientes que <strong>sí realizaron pago por transferencia</strong> antes de cerrar
                                el corte.
                            </p>

                            {{-- Leyenda de colores --}}
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="corte-badge corte-badge-danger">
                                    <i class="fas fa-circle"></i> Meses sin pagar (&ge;30 días)
                                </span>
                                <span class="corte-badge corte-badge-warning">
                                    <i class="fas fa-circle"></i> Semanas sin pagar (7–29 días)
                                </span>
                                <span class="corte-badge corte-badge-info">
                                    <i class="fas fa-circle"></i> Pocos días de atraso (1–6 días)
                                </span>
                            </div>

                            <form method="POST" action="{{ route('ventas.pago.transferencia') }}">
                                @csrf
                                <input type="hidden" name="fecha" value="{{ request('fecha') }}">
                                <input type="hidden" name="fecha_inicio" value="{{ request('fecha_inicio') }}">
                                <input type="hidden" name="fecha_fin" value="{{ request('fecha_fin') }}">
                                <input type="hidden" name="usuario_id" value="{{ request('usuario_id') }}">
                                <input type="hidden" name="tipo_cliente" value="{{ request('tipo_cliente') }}">

                                @if(isset($clientesPendientesAyer) && $clientesPendientesAyer->count())
                                    <h6 class="text-danger fw-bold mt-3 mb-2">
                                        <i class="fas fa-clock me-1"></i> Todos los pendientes
                                    </h6>

                                    <div class="table-responsive mb-4">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Cliente</th>
                                                    <th class="text-center">Último mes pagado</th>
                                                    <th class="text-center">Días de atraso</th>
                                                    <th class="text-center">Día de cobro</th>
                                                    <th class="text-center">¿Pagó?</th>
                                                    <th class="text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($clientesPendientesAyer as $cliente)
                                                    @php
                                                        $periodoFin = $cliente->ventas->first()?->periodo_fin;
                                                        $diasAtraso = $periodoFin
                                                            ? (int) \Carbon\Carbon::parse($periodoFin)->diffInDays(now())
                                                            : 999;
                                                        if ($diasAtraso >= 30) {
                                                            $rowClass = 'corte-row-danger';
                                                            $badgeClass = 'corte-badge-danger';
                                                        } elseif ($diasAtraso >= 7) {
                                                            $rowClass = 'corte-row-warning';
                                                            $badgeClass = 'corte-badge-warning';
                                                        } else {
                                                            $rowClass = 'corte-row-info';
                                                            $badgeClass = 'corte-badge-info';
                                                        }
                                                    @endphp
                                                    <tr class="{{ $rowClass }}">
                                                        <td class="fw-bold">{{ $cliente->nombre }}</td>
                                                        <td class="text-center">
                                                            @if($cliente->ventas->first())
                                                                <span class="corte-badge {{ $badgeClass }}">
                                                                    {{ \Carbon\Carbon::parse($cliente->ventas->first()->periodo_fin)->translatedFormat('F Y') }}
                                                                </span>
                                                            @else
                                                                <span class="corte-badge corte-badge-secondary">
                                                                    Sin pagos registrados
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="corte-badge {{ $badgeClass }}">
                                                                {{ $diasAtraso >= 999 ? '—' : "{$diasAtraso} día" . ($diasAtraso !== 1 ? 's' : '') }}
                                                            </span>
                                                        </td>
                                                        <td class="text-center">{{ $cliente->dia_cobro }}</td>
                                                        <td class="text-center">
                                                            <input class="form-check-input" type="checkbox" name="clientes[]"
                                                                value="{{ $cliente->id }}"
                                                                style="cursor:pointer; transform: scale(1.2);">
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button" class="btn btn-outline-secondary btn-sm btn-abrir-deshabilitar"
                                                                data-modal-id="modalDeshabilitarCliente{{ $cliente->id }}">
                                                                <i class="fas fa-user-slash"></i> Deshabilitar
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <div
                                            class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center py-3">
                                            <div class="text-muted small">
                                                Página {{ $clientesPendientesAyer->currentPage() }} de
                                                {{ $clientesPendientesAyer->lastPage() }}
                                            </div>
                                            <div class="pagination-custom">
                                                {{ $clientesPendientesAyer->withQueryString()->links('pagination::bootstrap-5') }}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if(isset($clientesPendientesHoy) && $clientesPendientesHoy->count())
                                    <h6 class="fw-bold mt-3 mb-2" style="color:#055160;">
                                        <i class="fas fa-calendar-day me-1"></i> Pendientes de HOY
                                    </h6>

                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Cliente</th>
                                                    <th>Paquete</th>
                                                    <th class="text-center">Precio</th>
                                                    <th class="text-center">¿Pagó?</th>
                                                    <th class="text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($clientesPendientesHoy as $cliente)
                                                    <tr class="corte-row-info">
                                                        <td class="fw-bold">{{ $cliente->nombre }}</td>
                                                        <td>
                                                            <span class="corte-badge corte-badge-secondary">
                                                                {{ $cliente->paquete->nombre ?? '—' }}
                                                            </span>
                                                        </td>
                                                        <td class="text-center fw-bold">
                                                            ${{ number_format($cliente->paquete->precio ?? 0, 2) }}
                                                        </td>
                                                        <td class="text-center">
                                                            <input class="form-check-input" type="checkbox" name="clientes[]"
                                                                value="{{ $cliente->id }}"
                                                                style="cursor:pointer; transform: scale(1.2);">
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button" class="btn btn-outline-secondary btn-sm btn-abrir-deshabilitar"
                                                                data-modal-id="modalDeshabilitarCliente{{ $cliente->id }}">
                                                                <i class="fas fa-user-slash"></i> Deshabilitar
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                                <div class="alert alert-light border-0 small text-muted mt-3">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Los clientes no marcados permanecerán con estatus <strong>Pendiente</strong>.
                                </div>

                                <div class="row g-2 pb-3">
                                    <div class="col-md-7">
                                        <button type="submit" class="btn btn-success w-100 fw-bold py-2">
                                            Registrar Pagos Seleccionados
                                        </button>
                                    </div>
                                    <div class="col-md-5">
                                        <a href="{{ route('ventas.corte.cerrar') }}"
                                            class="btn btn-link text-muted w-100 py-2">
                                            No hubo transferencias
                                        </a>
                                    </div>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modales de confirmación para deshabilitar clientes. Van fuera del modal de
             "Clientes con Pagos Pendientes" de arriba: Bootstrap no soporta modales anidados,
             lo que impedía que estas se abrieran. --}}
        @foreach((($clientesPendientesAyer ?? collect())->concat($clientesPendientesHoy ?? collect())) as $cliente)
            <x-confirm-modal
                id="modalDeshabilitarCliente{{ $cliente->id }}"
                title="Confirmar deshabilitación"
                title2="¿Estás seguro de que deseas deshabilitar a {{ $cliente->nombre }}?"
                message="El cliente quedará marcado como inactivo."
                icon="person_off"
                confirmText="Deshabilitar"
                cancelText="Cancelar"
                confirmClass="btn-exit"
                cancelClass="btn-cancel"
                :onConfirm="'document.getElementById(\'formDeshabilitarCliente' . $cliente->id . '\').submit();'"
            />
            <form id="formDeshabilitarCliente{{ $cliente->id }}"
                action="{{ route('clientes.deshabilitar', $cliente->id) }}" method="POST"
                class="d-none">
                @csrf
            </form>
        @endforeach


        <div class="card m-4 p-4">
            @include('components.estilos-filtros')

            {{-- Panel plegable: el corte dejo de ser de un solo dia, ahora el
                 rango va con sus dos campos etiquetados para que se vea de
                 donde a donde corta. --}}
            <div class="panel-filtros mb-3">
                <div class="filtros-toggle d-flex justify-content-between align-items-center pb-2"
                     data-bs-toggle="collapse" data-bs-target="#panel-filtros-corte"
                     role="button" aria-expanded="false" aria-controls="panel-filtros-corte">
                    <h6 class="mb-0 d-flex align-items-center gap-2">
                        <i class="material-icons text-sm filtros-chevron">expand_more</i>
                        <i class="material-icons text-sm">filter_alt</i>
                        Filtros del corte
                        <span id="chip-rango-corte" class="badge bg-gradient-primary"></span>
                    </h6>

                    <small class="text-secondary filtros-aviso-abrir">Clic para desplegar</small>
        <small class="text-secondary filtros-aviso-cerrar">Clic para plegar</small>
                </div>

                <div class="collapse" id="panel-filtros-corte">
                    <form onsubmit="return false;">
                        <div class="row g-3 filtros-grupo">
                            <div class="col-md-3">
                                <label class="form-label text-xs mb-1" for="corte-fecha-inicio">Desde</label>
                                <input type="date" id="corte-fecha-inicio" name="fecha_inicio"
                                       class="form-control form-control-sm"
                                       value="{{ now()->format('Y-m-d') }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label text-xs mb-1" for="corte-fecha-fin">Hasta</label>
                                <input type="date" id="corte-fecha-fin" name="fecha_fin"
                                       class="form-control form-control-sm"
                                       value="{{ now()->format('Y-m-d') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-xs mb-1">Atajos</label>
                                <div class="btn-group btn-group-sm d-flex flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary mb-0 preset-corte" data-preset="hoy">Hoy</button>
                                    <button type="button" class="btn btn-outline-secondary mb-0 preset-corte" data-preset="ayer">Ayer</button>
                                    <button type="button" class="btn btn-outline-secondary mb-0 preset-corte" data-preset="semana">Semana</button>
                                    <button type="button" class="btn btn-outline-secondary mb-0 preset-corte" data-preset="mes">Mes</button>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1 filtros-grupo">
                            <div class="col-md-6">
                                <label class="form-label text-xs mb-1" for="corte-usuario">Usuario</label>
                                <select id="corte-usuario" name="usuario_id" class="form-control form-control-sm">
                                    <option value="">Todos</option>
                                    @foreach($usuarios as $usuario)
                                        <option value="{{ $usuario->id }}">
                                            {{ $usuario->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-xs mb-1" for="corte-tipo-cliente">Tipo de cliente</label>
                                <select id="corte-tipo-cliente" name="tipo_cliente" class="form-control form-control-sm">
                                    <option value="">Todos</option>
                                    @foreach($tiposClientes as $tipo)
                                        <option value="{{ $tipo }}">
                                            {{ ucfirst($tipo) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <button type="button" class="btn btn-primary w-100 mt-3 mb-0" id="btnFiltrar">
                            Buscar
                        </button>
                    </form>
                </div>
            </div>

            <hr>

            <h5 class="mb-3">Ventas encontradas</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Tipo</th>
                            <th>Usuario</th>
                            <th>Total</th>
                            <th>Pago</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody id="tablaVentasBody">
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                Usa los filtros para consultar ventas
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="alert alert-success">
                        <strong>Efectivo</strong><br>
                        Ventas: <span id="conteoEfectivo">0</span><br>
                        Total: <span id="totalEfectivo">$0.00</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="alert alert-info">
                        <strong>Transferencia</strong><br>
                        Ventas: <span id="conteoTransferencia">0</span><br>
                        Total: <span id="totalTransferencia">$0.00</span>
                    </div>
                </div>
            </div>

            <div class="text-end mt-3">
                <strong>
                    Total del corte:
                    <span id="totalGeneral">$0.00</span>
                </strong>
            </div>

        </div>

    </main>

    @include('components.alert-toast')

    <script>
        // Los botones "Deshabilitar" NO usan data-bs-toggle="modal": el manejador
        // global de Bootstrap para ese atributo intenta cerrar cualquier ".modal.show"
        // que ya esté en la página (incluyendo el modal de "Clientes con Pagos
        // Pendientes", que se muestra a mano con clases y nunca tuvo una instancia
        // real de Bootstrap), y truena con "Cannot read properties of null (reading
        // 'hide')" antes de llegar a abrir la modal de confirmación. Por eso se abre
        // manualmente con la API de JS, evitando ese manejador por completo.
        document.querySelectorAll('.btn-abrir-deshabilitar').forEach(function (boton) {
            boton.addEventListener('click', function () {
                const modalEl = document.getElementById(boton.dataset.modalId);
                if (modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        });

        document.getElementById('btnFiltrar').addEventListener('click', filtrarCorte);

        // ---- Atajos del rango ----
        // Se arma a mano y no con toISOString(), que convierte a UTC y en
        // Mexico (UTC-6) adelanta un dia cuando ya pasaron las 18:00.
        function isoLocalCorte(fecha) {
            return fecha.getFullYear()
                + '-' + String(fecha.getMonth() + 1).padStart(2, '0')
                + '-' + String(fecha.getDate()).padStart(2, '0');
        }

        function rangoCorte(preset) {
            const hoy = new Date();

            if (preset === 'hoy') return [hoy, hoy];

            if (preset === 'ayer') {
                const ayer = new Date(hoy);
                ayer.setDate(hoy.getDate() - 1);
                return [ayer, ayer];
            }

            if (preset === 'semana') {
                const dia = hoy.getDay();                   // 0 = domingo
                const lunes = new Date(hoy);
                lunes.setDate(hoy.getDate() - (dia === 0 ? 6 : dia - 1));
                const domingo = new Date(lunes);
                domingo.setDate(lunes.getDate() + 6);
                return [lunes, domingo];
            }

            return [new Date(hoy.getFullYear(), hoy.getMonth(), 1),
                    new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0)];
        }

        document.querySelectorAll('.preset-corte').forEach(function (boton) {
            boton.addEventListener('click', function () {
                const rango = rangoCorte(this.dataset.preset);

                document.getElementById('corte-fecha-inicio').value = isoLocalCorte(rango[0]);
                document.getElementById('corte-fecha-fin').value = isoLocalCorte(rango[1]);

                document.querySelectorAll('.preset-corte').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                filtrarCorte();
            });
        });

        /** Deja visible en el encabezado el periodo que se esta cortando. */
        function pintarRangoCorte(inicio, fin) {
            const chip = document.getElementById('chip-rango-corte');
            if (!chip) return;

            const bonita = valor => valor.split('-').reverse().join('/');

            chip.textContent = inicio === fin
                ? bonita(inicio)
                : bonita(inicio) + ' → ' + bonita(fin);
        }

        function filtrarCorte() {
            const inicio = document.getElementById('corte-fecha-inicio').value;
            const fin = document.getElementById('corte-fecha-fin').value || inicio;
            const usuario = document.getElementById('corte-usuario').value;
            const tipo = document.getElementById('corte-tipo-cliente').value;

            if (fin < inicio) {
                alert('La fecha "Hasta" no puede ser anterior a "Desde".');
                return;
            }

            const parametros = new URLSearchParams({
                fecha_inicio: inicio,
                fecha_fin: fin,
                usuario_id: usuario,
                tipo_cliente: tipo,
            });

            pintarRangoCorte(inicio, fin);

            fetch(`{{ route('ventas.corte.filtrar') }}?${parametros}`)
                .then(res => res.json())
                .then(data => {
                    actualizarTabla(data.ventas);
                    actualizarTotales(data);
                });
        }

        function actualizarTabla(ventas) {
            const tbody = document.getElementById('tablaVentasBody');
            tbody.innerHTML = '';

            if (ventas.length === 0) {
                tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted">
                    No se encontraron ventas
                </td>
            </tr>
        `;
                return;
            }

            ventas.forEach(v => {
                tbody.innerHTML += `
            <tr>
                <td>${v.cliente?.nombre ?? '—'}</td>
                <td>${v.cliente?.tipo ?? '—'}</td>
                <td>${v.usuario?.name ?? '—'}</td>
                <td>$${Number(v.total).toFixed(2)}</td>
                <td>${v.tipo_pago}</td>
                <td>${new Date(v.created_at).toLocaleString()}</td>
            </tr>
        `;
            });
        }

        function actualizarTotales(data) {
            document.getElementById('conteoEfectivo').innerText = data.conteoEfectivo;
            document.getElementById('totalEfectivo').innerText = `$${data.totalEfectivo.toFixed(2)}`;

            document.getElementById('conteoTransferencia').innerText = data.conteoTransferencia;
            document.getElementById('totalTransferencia').innerText = `$${data.totalTransferencia.toFixed(2)}`;

            document.getElementById('totalGeneral').innerText = `$${data.totalGeneral.toFixed(2)}`;
        }
    </script>

</x-layout>