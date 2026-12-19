{{-- ==========================================================
     FILTROS DEL HISTORIAL
     Los name= de cada control coinciden con HistorialVentas::FILTROS,
     asi que el JS los serializa tal cual y el backend los lee con
     $request->only(). Para agregar un filtro basta con sumarlo en
     los dos lados con el mismo nombre.
     ========================================================== --}}
@include('components.estilos-filtros')

{{-- ==========================================================
     RESUMEN - se recalcula en cada peticion sobre TODO el
     conjunto filtrado, no solo sobre la pagina visible.
     ========================================================== --}}
@php
    $tarjetasResumen = [
        ['clave' => 'pagos',         'titulo' => 'Pagos',         'color' => 'text-dark',    'dinero' => false],
        ['clave' => 'total',         'titulo' => 'Total cobrado', 'color' => 'text-success', 'dinero' => true],
        ['clave' => 'efectivo',      'titulo' => 'Efectivo',      'color' => 'text-success', 'dinero' => true],
        ['clave' => 'transferencia', 'titulo' => 'Transferencia', 'color' => 'text-info',    'dinero' => true],
        ['clave' => 'descuentos',    'titulo' => 'Descuentos',    'color' => 'text-warning', 'dinero' => true],
        ['clave' => 'recargos',      'titulo' => 'Recargos',      'color' => 'text-danger',  'dinero' => true],
    ];
@endphp

<div class="d-flex flex-wrap gap-2 mx-4 mt-4 mb-2" id="resumen-historial">
    @foreach ($tarjetasResumen as $tarjeta)
        <div class="card shadow-sm border-0">
                {{-- Titulo y cifra en la misma linea: la tarjeta mide la mitad
                     de alto que apilandolos uno sobre otro. --}}
                <div class="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <span class="text-xs text-secondary text-truncate">{{ $tarjeta['titulo'] }}</span>
                    <h6 class="mb-0 text-nowrap {{ $tarjeta['color'] }}"
                        data-resumen="{{ $tarjeta['clave'] }}"
                        data-dinero="{{ $tarjeta['dinero'] ? '1' : '0' }}">&mdash;</h6>
                </div>
            </div>
    @endforeach
</div>

<div class="card mx-4 mt-2 mb-3 panel-filtros">
    <form id="form-filtros-historial" onsubmit="return false;">

        {{-- Encabezado: el buscador siempre visible a la izquierda y el
             acceso al resto de filtros pegado a la derecha. --}}
        <div class="card-header pb-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-7">
                    <label class="form-label text-xs mb-1" for="historial-buscar">Buscar</label>
                    <input type="text" id="historial-buscar" name="buscar"
                           class="form-control form-control-sm"
                           placeholder="Nombre, folio, teléfono o vendedor" autocomplete="off">
                </div>

                <div class="col-md-5 text-md-end">
                    <div class="filtros-toggle d-inline-flex align-items-center gap-2"
                         data-bs-toggle="collapse" data-bs-target="#panel-filtros"
                         role="button" aria-expanded="false" aria-controls="panel-filtros">
                        <i class="material-icons text-sm">filter_alt</i>
                        <h6 class="mb-0">Más filtros</h6>
                        <span id="chip-filtros-activos" class="badge bg-gradient-primary d-none"></span>
                        <small class="text-secondary filtros-aviso-abrir">desplegar</small>
                        <small class="text-secondary filtros-aviso-cerrar">plegar</small>
                        <i class="material-icons text-sm filtros-chevron">expand_more</i>
                    </div>
                </div>
            </div>
        </div>

        <div class="collapse" id="panel-filtros">
            <div class="card-body pt-3">

                {{-- Fila 1: rango de fechas. Sin rango por defecto: el
                     historial abre completo y los atajos lo acotan en un
                     clic, que con paginado server-side ya no cuesta nada. --}}
                <div class="row g-3 align-items-end filtros-grupo">
                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Desde</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Hasta</label>
                        <input type="date" name="fecha_fin" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-xs mb-1">Atajos</label>
                        <div class="btn-group btn-group-sm d-flex flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="hoy">Hoy</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="ayer">Ayer</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="semana">Semana</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="mes">Mes</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="mes_pasado">Mes pasado</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="anio">Año</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-fecha" data-preset="todo">Todo</button>
                        </div>
                    </div>
                </div>

                {{-- Fila 2: quien, como y de quien --}}
                <div class="row g-3 mt-1 filtros-grupo">
                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Vendedor</label>
                        <select name="usuario_id" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Método de pago</label>
                        <select name="tipo_pago" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="sin_registrar">Sin registrar</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Estado</label>
                        <select name="estado" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="pagado">Pagado</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="atrasado">Atrasado</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Tipo de cliente</label>
                        <select name="cliente_tipo" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Zona</label>
                        <select name="zona" class="form-control form-control-sm">
                            <option value="">Todas</option>
                            @foreach ($zonas as $zona)
                                <option value="{{ $zona }}">{{ $zona }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Fila 3: montos, banderas y acciones --}}
                <div class="row g-3 mt-1 align-items-end filtros-grupo">
                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Monto mínimo</label>
                        <input type="number" name="total_min" step="0.01" min="0"
                               class="form-control form-control-sm" placeholder="0.00">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Monto máximo</label>
                        <input type="number" name="total_max" step="0.01" min="0"
                               class="form-control form-control-sm" placeholder="Sin límite">
                    </div>

                    <div class="col-md-4">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="con_descuento" value="1" id="f-con-descuento">
                            <label class="form-check-label text-xs" for="f-con-descuento">Solo con descuento</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="con_recargo" value="1" id="f-con-recargo">
                            <label class="form-check-label text-xs" for="f-con-recargo">Solo con recargo</label>
                        </div>
                    </div>

                    <div class="col-md-4 text-md-end">
                        <button type="button" id="btn-limpiar-filtros" class="btn btn-outline-secondary btn-sm mb-0">
                            <i class="material-icons text-sm align-middle">restart_alt</i> Limpiar
                        </button>
                        <button type="button" id="btn-exportar-filtrado" class="btn btn-success btn-sm mb-0">
                            <i class="material-icons text-sm align-middle">download</i> Exportar lo filtrado
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
