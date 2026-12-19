{{-- ==========================================================
     ESTILOS DE LOS PANELES DE FILTRO

     Material Dashboard deja los .form-control practicamente sin
     delimitar: padding horizontal 0, fondo transparente y, lo peor,
     .form-control:focus pone border-color:transparent, asi que el borde
     desaparece justo al hacer clic. Sobre el fondo gris de las tarjetas
     no se distingue donde empieza y donde termina cada campo.

     Se corrige solo dentro de .panel-filtros para no alterar los
     formularios del resto del sistema (altas, modales, etc.).

     Va en @once porque la pagina puede incluir mas de un panel.
     ========================================================== --}}
@once
    @push('styles')
        <style>
            .panel-filtros .form-control,
            .panel-filtros .form-select {
                background-color: #fff;
                border: 1px solid #c7ccd1;
                border-radius: .5rem;
                padding: .45rem .75rem;
                color: #344767;
            }

            /* El tema borra el borde en :focus. Aqui se mantiene y se
               refuerza con un halo para que el campo activo sea obvio. */
            .panel-filtros .form-control:focus,
            .panel-filtros .form-select:focus {
                background-color: #fff;
                border-color: #e91e63;
                box-shadow: 0 0 0 .18rem rgba(233, 30, 99, .18);
                outline: 0;
            }

            .panel-filtros .form-control:hover:not(:focus),
            .panel-filtros .form-select:hover:not(:focus) {
                border-color: #8f99a3;
            }

            .panel-filtros .form-control::placeholder {
                color: #9aa3ab;
                opacity: 1;
            }

            /* Los date nativos traen el icono de calendario pegado al borde. */
            .panel-filtros input[type="date"] {
                padding-right: .5rem;
            }

            .panel-filtros .form-label {
                font-weight: 600;
                color: #344767;
                letter-spacing: .02em;
            }

            /* Casillas: el cuadro tambien venia sin contorno visible. */
            .panel-filtros .form-check-input {
                border: 1px solid #8f99a3;
            }

            .panel-filtros .form-check-input:checked {
                border-color: #e91e63;
            }

            /* Encabezado plegable: toda la barra es clickeable y la flecha
               indica si el panel esta abierto o cerrado. */
            .panel-filtros .filtros-toggle {
                cursor: pointer;
                user-select: none;
            }

            .panel-filtros .filtros-toggle .filtros-chevron {
                transition: transform .2s ease;
            }

            .panel-filtros .filtros-toggle[aria-expanded="false"] .filtros-chevron {
                transform: rotate(-90deg);
            }

            /* El panel arranca plegado, asi que el aviso del encabezado tiene
               que decir lo que hara el siguiente clic. Se resuelve con CSS
               sobre aria-expanded, que Bootstrap mantiene al alternar. */
            .panel-filtros .filtros-toggle .filtros-aviso-abrir,
            .panel-filtros .filtros-toggle .filtros-aviso-cerrar {
                display: none;
            }

            .panel-filtros .filtros-toggle[aria-expanded="false"] .filtros-aviso-abrir,
            .panel-filtros .filtros-toggle[aria-expanded="true"] .filtros-aviso-cerrar {
                display: inline;
            }

            /* Plegado, el encabezado es toda la tarjeta: se le quita el hueco
               que solo tiene sentido cuando el cuerpo esta visible. */
            .panel-filtros .filtros-toggle:has(+ .collapse:not(.show)) {
                padding-bottom: .75rem;
            }

            /* Separa visualmente los bloques de filtros entre si. */
            .panel-filtros .filtros-grupo + .filtros-grupo {
                border-top: 1px dashed #e3e6e9;
                margin-top: .85rem;
                padding-top: .85rem;
            }
        </style>
    @endpush
@endonce
