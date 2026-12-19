<?php

namespace App\Support;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta base del listado de clientes con todos sus filtros.
 *
 * Mismo criterio que HistorialVentas: vive aparte del controlador porque la
 * comparten la tabla paginada, las tarjetas de resumen y la pantalla de
 * estado de clientes. Si la logica estuviera duplicada los numeros dejarian
 * de cuadrar con lo que se ve en la tabla.
 */
class FiltroClientes
{
    /** Filtros que acepta el listado. */
    public const FILTROS = [
        'buscar', 'activo', 'tipo', 'zona', 'paquete_id', 'torre', 'dia_cobro',
        'fecha_inicio', 'fecha_fin', 'sin_telefono', 'sin_documentos', 'sin_zona',
    ];

    public static function query(array $filtros): Builder
    {
        $query = Cliente::query()->leftJoin('paquetes', 'paquetes.id', '=', 'clientes.paquete_id');

        $valor = fn (string $campo) => self::limpio($filtros[$campo] ?? null);
        $bandera = fn (string $campo) => filter_var($filtros[$campo] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Busqueda amplia: es lo que mas se usa para localizar un cliente en
        // campo (por folio impreso, por telefono que marco, o por IP/MAC).
        if ($buscar = $valor('buscar')) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $buscar) . '%';

            $query->where(function (Builder $q) use ($like, $buscar) {
                $q->where('clientes.nombre', 'like', $like)
                  ->orWhere('clientes.telefono1', 'like', $like)
                  ->orWhere('clientes.telefono2', 'like', $like)
                  ->orWhere('clientes.direccion', 'like', $like)
                  ->orWhere('clientes.referencias', 'like', $like)
                  ->orWhere('clientes.IP', 'like', $like)
                  ->orWhere('clientes.Mac', 'like', $like)
                  ->orWhere('clientes.torre', 'like', $like);

                if (ctype_digit($buscar)) {
                    $q->orWhere('clientes.folio', $buscar);
                }
            });
        }

        // 'activo' llega como '1' o '0': el 0 es un filtro valido, no un vacio,
        // por eso se compara contra null y no con un if normal.
        if (($activo = $valor('activo')) !== null) {
            $query->where('clientes.activo', (int) $activo);
        }

        if ($tipo = $valor('tipo')) {
            $query->where('clientes.tipo', $tipo);
        }

        if ($zona = $valor('zona')) {
            $query->where('clientes.zona', $zona);
        }

        if ($paquete = $valor('paquete_id')) {
            $query->where('clientes.paquete_id', $paquete);
        }

        if ($torre = $valor('torre')) {
            $query->where('clientes.torre', $torre);
        }

        if (($dia = $valor('dia_cobro')) !== null) {
            $query->where('clientes.dia_cobro', (int) $dia);
        }

        if ($desde = $valor('fecha_inicio')) {
            $query->where('clientes.fecha_contrato', '>=', $desde);
        }

        if ($hasta = $valor('fecha_fin')) {
            $query->where('clientes.fecha_contrato', '<=', $hasta);
        }

        // Banderas de calidad de datos: sirven para ir cerrando huecos del
        // padron. Todas contemplan '' ademas de NULL porque la base tiene las
        // dos formas de "vacio" mezcladas.
        if ($bandera('sin_telefono')) {
            $query->where(fn (Builder $q) => $q->whereNull('clientes.telefono1')->orWhere('clientes.telefono1', ''))
                  ->where(fn (Builder $q) => $q->whereNull('clientes.telefono2')->orWhere('clientes.telefono2', ''));
        }

        if ($bandera('sin_documentos')) {
            $query->where(fn (Builder $q) => $q->whereNull('clientes.documento')->orWhere('clientes.documento', ''));
        }

        if ($bandera('sin_zona')) {
            $query->where(fn (Builder $q) => $q->whereNull('clientes.zona')->orWhere('clientes.zona', ''));
        }

        return $query;
    }

    /** Consulta con las columnas que necesita la tabla de clientes. */
    public static function paraTabla(array $filtros): Builder
    {
        return self::query($filtros)->select([
            'clientes.id',
            'clientes.folio',
            'clientes.nombre',
            'clientes.tipo',
            'clientes.telefono1',
            'clientes.telefono2',
            'clientes.dia_cobro',
            'clientes.referencias',
            'clientes.zona',
            'clientes.torre',
            'clientes.direccion',
            'clientes.fecha_contrato',
            'clientes.documento',
            'clientes.activo',
            'clientes.updated_at',
            'paquetes.nombre as paquete_nombre',
            'paquetes.precio as paquete_precio',
        ]);
    }

    /**
     * Totales del conjunto filtrado completo, en una sola consulta agregada.
     *
     * "mensual" es la facturacion recurrente estimada: suma el precio del
     * paquete solo de los clientes activos del filtro.
     */
    public static function resumen(array $filtros): array
    {
        $fila = self::query($filtros)
            ->selectRaw('
                COUNT(*) as total,
                COALESCE(SUM(clientes.activo = 1), 0) as activos,
                COALESCE(SUM(clientes.activo = 0), 0) as inactivos,
                COALESCE(SUM(CASE WHEN clientes.activo = 1 THEN paquetes.precio ELSE 0 END), 0) as mensual,
                COALESCE(SUM(
                    (clientes.telefono1 IS NULL OR clientes.telefono1 = ?)
                    AND (clientes.telefono2 IS NULL OR clientes.telefono2 = ?)
                ), 0) as sin_telefono
            ', ['', ''])
            ->first();

        return [
            'total'          => (int) $fila->total,
            'activos'        => (int) $fila->activos,
            'inactivos'      => (int) $fila->inactivos,
            'mensual'        => (float) $fila->mensual,
            'sin_telefono'   => (int) $fila->sin_telefono,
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
