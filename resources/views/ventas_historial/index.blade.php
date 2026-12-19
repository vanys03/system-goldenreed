@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
@endpush

<x-layout bodyClass="g-sidenav-show bg-gray-200">
    <x-navbars.sidebar activePage='ventas_historial' />

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg" translate="no">
        <!-- Navbar -->
        <x-navbars.navs.auth titlePage="Historial de ventas" />
        <!-- End Navbar -->

        @include('ventas_historial.partials.filtros')

        <div class="card m-4">
            <div class="d-flex justify-content-between align-items-center p-3 pb-0">
                <h6 class="mb-0">Pagos registrados</h6>

                <button class="btn btn-success btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalExportarVentas">
                    <i class="material-icons text-sm align-middle">download</i> Exportar por fechas
                </button>
            </div>

            {{-- La tabla llega vacia: las filas las trae historialData() por AJAX --}}
            <div class="table-responsive p-3">
                <table id="tabla-ventas" class="table align-items-center w-100">
                    <thead>
                        <tr>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Cliente</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Vendedor</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Fecha</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Periodo</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Pago</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Estado</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Total</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </main>

    @include('ventas_historial.partials.modal-confirmacion')
    @include('ventas_historial.partials.modal-eliminar')
    @include('ventas_historial.partials.modal-exportar-ventas')
    @include('ventas_historial.partials.scripts')
</x-layout>
