{{-- Botones de cada fila. Lo renderiza historialData() por fila, asi que
     aqui no se abren modales por data-bs-toggle: los eventos van delegados
     en scripts.blade.php porque las filas se crean despues del load. --}}
<div class="text-center text-nowrap">
    <button type="button" class="btn btn-link text-info p-0 mx-1 btn-ver-venta"
            title="Ver detalle" data-id="{{ $venta->id }}">
        <span class="material-icons">visibility</span>
    </button>

    <a href="{{ route('ventas.ticket', $venta->id) }}" target="_blank"
       class="btn btn-link text-secondary p-0 mx-1" title="Ver ticket">
        <span class="material-icons">receipt_long</span>
    </a>

    @can('Eliminar ventas')
        <button type="button" class="btn btn-link text-danger p-0 mx-1 btn-modalEliminarVenta"
                title="Eliminar" data-id="{{ $venta->id }}"
                data-cliente="{{ $venta->cliente ?? 'Cliente eliminado' }}">
            <span class="material-icons">delete_forever</span>
        </button>
    @endcan
</div>
