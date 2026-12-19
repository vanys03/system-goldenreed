<?php

namespace App\Support;

use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta base del historial de ventas con todos sus filtros.
 *
 * Vive aparte del controlador porque la comparten tres consumidores que
 * tienen que coincidir siempre: las filas paginadas de la tabla, el resumen
 * de totales que se muestra arriba, y la exportacion a Excel. Si la logica
 * estuviera duplicada, los totales dejarian de cuadrar con lo que se ve.
 */
class HistorialVentas
{
    /** Filtros que acepta el historial, en el orden en que se aplican. */
    public const FILTROS = [
        'fecha_inicio', 'fecha_fin', 'usuario_id', 'estado', 'tipo_pago',
        'cliente_tipo', 'zona', 'total_min', 'total_max', 'buscar',
        'con_descuento', 'con_recargo',
    ];

    /**
     * Arma la consulta con joins y filtros aplicados.
     *
     * Las fechas van contra fecha_venta (la fecha contable del pago) con
     * comparacion directa, no whereDate, para que use el indice.
     */
    public static function query(array $filtros): Builder
    {
        $query = Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('users', 'users.id', '=', 'ventas.usuario_id');

        $valor = fn (string $campo) => self::limpio($filtros[$campo] ?? null);

        if ($desde = $valor('fecha_inicio')) {
            $query->where('ventas.fecha_venta', '>=', $desde);
        }

        if ($hasta = $valor('fecha_fin')) {
            $query->where('ventas.fecha_venta', '<=', $hasta);
        }

        if ($usuario = $valor('usuario_id')) {
            $query->where('ventas.usuario_id', $usuario);
        }

        if ($estado = $valor('estado')) {
            $query->where('ventas.estado', $estado);
        }

        // "sin_registrar" cubre las ventas viejas que se guardaron sin tipo de
        // pago. Hay que contemplar la cadena vacia ademas de NULL: en esta
        // base la mayoria quedo como '' (enum invalido aceptado por MySQL en
        // modo no estricto), no como NULL.
        if ($tipoPago = $valor('tipo_pago')) {
            $tipoPago === 'sin_registrar'
                ? $query->where(fn (Builder $q) => $q
                    ->whereNull('ventas.tipo_pago')
                    ->orWhere('ventas.tipo_pago', ''))
                : $query->where('ventas.tipo_pago', $tipoPago);
        }

        if ($tipo = $valor('cliente_tipo')) {
            $query->where('clientes.tipo', $tipo);
        }

        if ($zona = $valor('zona')) {
            $query->where('clientes.zona', $zona);
        }

        if (($min = $valor('total_min')) !== null) {
            $query->where('ventas.total', '>=', $min);
        }

        if (($max = $valor('total_max')) !== null) {
            $query->where('ventas.total', '<=', $max);
        }

        // Busqueda propia en lugar del buscador global de DataTables: asi el
        // resumen de totales puede aplicar exactamente el mismo filtro.
        if ($buscar = $valor('buscar')) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $buscar) . '%';

            $query->where(function (Builder $q) use ($like, $buscar) {
                $q->where('clientes.nombre', 'like', $like)
                  ->orWhere('clientes.telefono1', 'like', $like)
                  ->orWhere('clientes.telefono2', 'like', $like)
                  ->orWhere('users.name', 'like', $like);

                if (ctype_digit($buscar)) {
                    $q->orWhere('clientes.folio', $buscar);
                }
            });
        }

        if (filter_var($filtros['con_descuento'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('ventas.descuento', '>', 0);
        }

        if (filter_var($filtros['con_recargo'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where(function (Builder $q) {
                $q->where('ventas.recargo_domicilio', '>', 0)
                  ->orWhere('ventas.recargo_atraso', '>', 0);
            });
        }

        return $query;
    }

    /** Consulta con las columnas que necesita la tabla del historial. */
    public static function paraTabla(array $filtros): Builder
    {
        return self::query($filtros)->select([
            'ventas.id',
            'ventas.estado',
            'ventas.meses',
            'ventas.descuento',
            'ventas.recargo_domicilio',
            'ventas.recargo_atraso',
            'ventas.tipo_pago',
            'ventas.total',
            'ventas.fecha_venta',
            'ventas.periodo_inicio',
            'ventas.periodo_fin',
            'ventas.created_at',
            'clientes.nombre as cliente',
            'clientes.folio as cliente_folio',
            'clientes.telefono1 as cliente_telefono',
            'clientes.zona as cliente_zona',
            'users.name as usuario',
        ]);
    }

    /**
     * Totales del conjunto filtrado completo, no solo de la pagina visible.
     * Es una sola consulta agregada: no trae filas.
     */
    public static function resumen(array $filtros): array
    {
        $fila = self::query($filtros)
            ->selectRaw('
                COUNT(*)                        as pagos,
                COALESCE(SUM(ventas.total), 0)  as total,
                COALESCE(SUM(CASE WHEN ventas.tipo_pago = ? THEN ventas.total ELSE 0 END), 0) as efectivo,
                COALESCE(SUM(CASE WHEN ventas.tipo_pago = ? THEN ventas.total ELSE 0 END), 0) as transferencia,
                COALESCE(SUM(ventas.descuento), 0) as descuentos,
                COALESCE(SUM(ventas.recargo_domicilio + ventas.recargo_atraso), 0) as recargos,
                COUNT(DISTINCT ventas.cliente_id) as clientes
            ', ['Efectivo', 'Transferencia'])
            ->first();

        return [
            'pagos'         => (int) $fila->pagos,
            'clientes'      => (int) $fila->clientes,
            'total'         => (float) $fila->total,
            'efectivo'      => (float) $fila->efectivo,
            'transferencia' => (float) $fila->transferencia,
            'descuentos'    => (float) $fila->descuentos,
            'recargos'      => (float) $fila->recargos,
            'promedio'      => $fila->pagos > 0 ? round($fila->total / $fila->pagos, 2) : 0.0,
        ];
    }

    /** Normaliza un valor de filtro: '' y 'todos' cuentan como "sin filtro". */
    private static function limpio($valor): ?string
    {
        if ($valor === null || $valor === '' || $valor === 'todos') {
            return null;
        }

        return is_string($valor) ? trim($valor) : (string) $valor;
    }
}
