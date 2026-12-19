<x-layout bodyClass="g-sidenav-show bg-gray-200">
    <x-navbars.sidebar activePage='clientes' />
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg" translate="no">
        <x-navbars.navs.auth titlePage="Clientes" />

        @include('clientes.partials.filtros')

        <div class="card m-4">
            <div class="d-flex justify-content-between align-items-center p-3 pb-0 flex-wrap gap-2">
                <h5 class="mb-0">Lista de Clientes</h5>
                <div>
                    @can('Crear clientes')
                        <button class="btn btn-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalCrearCliente">
                            <span class="material-icons align-middle text-sm">add</span> Agregar Cliente
                        </button>
                    @endcan

                    <form id="form-contrato-blanco" action="{{ route('clientes.contrato-blanco') }}" method="POST" target="_blank" class="d-inline">
                        @csrf
                    </form>

                    <button type="button" class="btn btn-outline-dark btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalContratoBlanco">
                        <span class="material-icons align-middle text-sm">description</span> Imprimir contrato en blanco
                    </button>
                </div>
            </div>

            <div class="table-responsive p-3">
                <table id="tabla-clientes" class="table align-items-center mb-0 w-100">
                    <thead>
                        <tr>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Folio</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Nombre</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Paquete</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Teléfono</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Día de cobro</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder">Referencias</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Acciones</th>
                            <th class="text-uppercase text-dark text-xxs font-weight-bolder text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- Modal Crear Cliente --}}
        @include('clientes.partials.modal-create')

        {{-- Modal Confirmar Contrato en Blanco --}}
        @include('clientes.partials.modal-contrato-blanco')

        {{-- Toast --}}
        @include('components.alert-toast')
        @include('clientes.partials.scripts')
        @include('components.modales')

        {{-- Modal dinámico --}}
        <div class="modal fade" id="modalDinamico" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog" id="modal-dialog-dinamico">
                <div class="modal-content" id="contenido-modal"></div>
            </div>
        </div>
    </main>
</x-layout>
