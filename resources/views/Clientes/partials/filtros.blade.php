{{-- ==========================================================
     FILTROS DEL PADRON DE CLIENTES
     Los name= coinciden con FiltroClientes::FILTROS, asi que el JS
     los serializa tal cual y el backend los lee con $request->only().
     ========================================================== --}}
@include('components.estilos-filtros')

@php
    $tarjetasClientes = [
        ['clave' => 'total',          'titulo' => 'Clientes',         'color' => 'text-dark',    'dinero' => false],
        ['clave' => 'activos',        'titulo' => 'Activos',          'color' => 'text-success', 'dinero' => false],
        ['clave' => 'inactivos',      'titulo' => 'Inactivos',        'color' => 'text-secondary', 'dinero' => false],
        ['clave' => 'mensual',        'titulo' => 'Mensual estimado', 'color' => 'text-primary', 'dinero' => true],
        ['clave' => 'sin_telefono',   'titulo' => 'Sin teléfono',     'color' => 'text-warning', 'dinero' => false],
    ];
@endphp

{{-- Fila de tarjetas al ancho de su contenido (no en grilla): en columnas
     iguales el titulo y la cifra quedaban separados por el hueco sobrante. --}}
<div class="d-flex flex-wrap gap-2 mx-4 mt-4 mb-2" id="resumen-clientes">
    @foreach ($tarjetasClientes as $tarjeta)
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
    <form id="form-filtros-clientes" onsubmit="return false;">

        {{-- Encabezado: el buscador siempre visible a la izquierda y el
             acceso al resto de filtros pegado a la derecha. --}}
        <div class="card-header pb-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-7">
                    <label class="form-label text-xs mb-1" for="clientes-buscar">Buscar</label>
                    <input type="text" id="clientes-buscar" name="buscar"
                           class="form-control form-control-sm"
                           placeholder="Nombre, folio, teléfono, dirección, IP, MAC o torre"
                           autocomplete="off">
                </div>

                <div class="col-md-5 text-md-end">
                    <div class="filtros-toggle d-inline-flex align-items-center gap-2"
                         data-bs-toggle="collapse" data-bs-target="#panel-filtros-clientes"
                         role="button" aria-expanded="false" aria-controls="panel-filtros-clientes">
                        <i class="material-icons text-sm">filter_alt</i>
                        <h6 class="mb-0">Más filtros</h6>
                        <span id="chip-filtros-clientes" class="badge bg-gradient-primary d-none"></span>
                        <small class="text-secondary filtros-aviso-abrir">desplegar</small>
                        <small class="text-secondary filtros-aviso-cerrar">plegar</small>
                        <i class="material-icons text-sm filtros-chevron">expand_more</i>
                    </div>
                </div>
            </div>
        </div>

        <div class="collapse" id="panel-filtros-clientes">
            <div class="card-body pt-3">

                {{-- Fila 1: clasificacion --}}
                <div class="row g-3 filtros-grupo">
                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Estado</label>
                        <select name="activo" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="1">Activos</option>
                            <option value="0">Inactivos</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Tipo</label>
                        <select name="tipo" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Día de cobro</label>
                        <select name="dia_cobro" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @for ($dia = 1; $dia <= 31; $dia++)
                                <option value="{{ $dia }}">{{ $dia }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Zona</label>
                        <select name="zona" class="form-control form-control-sm">
                            <option value="">Todas</option>
                            @foreach ($zonas as $zona)
                                <option value="{{ $zona }}">{{ $zona }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Fila 2: infraestructura, paquete y alta --}}
                <div class="row g-3 mt-1 filtros-grupo">
                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Torre</label>
                        <select name="torre" class="form-control form-control-sm">
                            <option value="">Todas</option>
                            @foreach ($torres as $torre)
                                <option value="{{ $torre }}">{{ $torre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1">Paquete</label>
                        <select name="paquete_id" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @foreach ($paquetes as $paquete)
                                <option value="{{ $paquete->id }}">
                                    {{ $paquete->nombre }} — ${{ number_format($paquete->precio, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Alta desde</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Alta hasta</label>
                        <input type="date" name="fecha_fin" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-xs mb-1">Atajos de alta</label>
                        <div class="btn-group btn-group-sm d-flex" role="group">
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-alta" data-preset="mes">Mes</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-alta" data-preset="anio">Año</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-alta" data-preset="todo">Todo</button>
                        </div>
                    </div>
                </div>

                {{-- Fila 3: huecos del padron y acciones --}}
                <div class="row g-3 mt-1 align-items-end filtros-grupo">
                    <div class="col-md-7">
                        <label class="form-label text-xs mb-1 d-block">Datos incompletos</label>

                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="sin_telefono" value="1" id="f-sin-telefono">
                            <label class="form-check-label text-xs" for="f-sin-telefono">Sin teléfono</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="sin_documentos" value="1" id="f-sin-documentos">
                            <label class="form-check-label text-xs" for="f-sin-documentos">Sin contrato firmado</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="sin_zona" value="1" id="f-sin-zona">
                            <label class="form-check-label text-xs" for="f-sin-zona">Sin zona</label>
                        </div>
                    </div>

                    <div class="col-md-5 text-md-end">
                        <button type="button" id="btn-limpiar-filtros-clientes" class="btn btn-outline-secondary btn-sm mb-0">
                            <i class="material-icons text-sm align-middle">restart_alt</i> Limpiar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- ==========================================================
     RESUMEN - se recalcula sobre TODO el conjunto filtrado.
     "Mensual estimado" suma el precio del paquete de los activos.
     ========================================================== --}}
