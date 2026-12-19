{{-- ==========================================================
     EXPORTAR VENTAS A EXCEL

     Los name= coinciden con HistorialVentas::FILTROS, igual que el panel
     de filtros, asi que el mismo GET sirve para la tabla y para el Excel.
     ========================================================== --}}
@include('components.estilos-filtros')

<div class="modal fade" id="modalExportarVentas" tabindex="-1" aria-labelledby="modalExportarVentasLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('ventas.exportar') }}" method="GET" class="modal-content panel-filtros"
              id="form-exportar-ventas" target="_blank">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="modalExportarVentasLabel">
                        <i class="material-icons align-middle text-success">download</i>
                        Exportar ventas a Excel
                    </h5>
                    <small class="text-secondary">
                        Fechas e importes salen como fecha y número, listos para sumar o filtrar.
                    </small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">

                {{-- Periodo --}}
                <div class="row g-3 filtros-grupo">
                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1" for="exp-fecha-inicio">Desde</label>
                        <input type="date" id="exp-fecha-inicio" name="fecha_inicio" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-xs mb-1" for="exp-fecha-fin">Hasta</label>
                        <input type="date" id="exp-fecha-fin" name="fecha_fin" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-xs mb-1">Atajos</label>
                        <div class="btn-group btn-group-sm d-flex flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="hoy">Hoy</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="ayer">Ayer</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="semana">Semana</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="mes">Mes</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="mes_pasado">Mes pasado</button>
                            <button type="button" class="btn btn-outline-secondary mb-0 preset-exportar" data-preset="todo">Todo</button>
                        </div>
                    </div>
                </div>

                {{-- Acotar el contenido --}}
                <div class="row g-3 mt-1 filtros-grupo">
                    <div class="col-md-4">
                        <label class="form-label text-xs mb-1" for="exp-usuario">Vendedor</label>
                        <select id="exp-usuario" name="usuario_id" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-xs mb-1" for="exp-tipo-pago">Método de pago</label>
                        <select id="exp-tipo-pago" name="tipo_pago" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="sin_registrar">Sin registrar</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label text-xs mb-1" for="exp-estado">Estado</label>
                        <select id="exp-estado" name="estado" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="pagado">Pagado</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="atrasado">Atrasado</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>
                </div>

                {{-- Atajo para no volver a capturar lo que ya esta en pantalla --}}
                <div class="filtros-grupo mt-1">
                    <button type="button" id="btn-copiar-filtros" class="btn btn-outline-primary btn-sm mb-0">
                        <i class="material-icons text-sm align-middle">content_copy</i>
                        Copiar los filtros de la pantalla
                    </button>

                    <small class="text-secondary d-block mt-2" id="aviso-exportar">
                        Sin periodo se exporta el historial completo.
                    </small>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary mb-0" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success mb-0">
                    <i class="material-icons text-sm align-middle">download</i> Descargar Excel
                </button>
            </div>
        </form>
    </div>
</div>
