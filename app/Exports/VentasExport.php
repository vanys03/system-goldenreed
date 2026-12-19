<?php

namespace App\Exports;

use App\Support\HistorialVentas;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exporta el historial de ventas aplicando los mismos filtros que la tabla.
 *
 * Cada celda lleva su tipo real: las fechas salen como fecha de Excel y los
 * importes como numero, no como texto ya formateado. Eso permite ordenar,
 * sumar y hacer tablas dinamicas sobre el archivo; con texto no se puede.
 *
 * Tambien se separa fecha de hora en columnas distintas: juntas en una sola
 * celda no se puede agrupar por dia ni filtrar por horario.
 *
 * Usa FromQuery (no FromCollection) para que Excel pagine la consulta en
 * lugar de hidratar miles de modelos de golpe en memoria.
 */
class VentasExport extends DefaultValueBinder implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithColumnFormatting,
    WithColumnWidths,
    WithCustomValueBinder,
    WithStrictNullComparison,
    WithStyles,
    WithEvents,
    WithTitle
{
    /**
     * Columnas que deben quedarse como texto aunque su contenido sean digitos.
     * Los telefonos pierden los ceros de la izquierda si Excel los toma como
     * numero, y los mas largos los pasa a notacion cientifica.
     */
    private const COLUMNAS_TEXTO = ['A', 'C'];

    /** Columnas en el orden en que salen, para no repetir letras a mano. */
    private const COLUMNAS = [
        'A' => 'Folio',
        'B' => 'Cliente',
        'C' => 'Teléfono',
        'D' => 'Zona',
        'E' => 'Vendedor',
        'F' => 'Fecha de venta',
        'G' => 'Fecha de registro',
        'H' => 'Hora de registro',
        'I' => 'Periodo inicio',
        'J' => 'Periodo fin',
        'K' => 'Meses',
        'L' => 'Método de pago',
        'M' => 'Estado',
        'N' => 'Subtotal',
        'O' => 'Descuento',
        'P' => 'Recargos',
        'Q' => 'Total',
    ];

    public function __construct(private array $filtros = [])
    {
    }

    public function title(): string
    {
        return 'Ventas';
    }

    public function query(): Builder
    {
        return HistorialVentas::paraTabla($this->filtros)
            ->addSelect('ventas.subtotal')
            ->orderBy('ventas.fecha_venta', 'desc')
            ->orderBy('ventas.id', 'desc');
    }

    /** @param \App\Models\Venta $venta */
    public function map($venta): array
    {
        return [
            $venta->cliente_folio
                ? 'GD' . str_pad($venta->cliente_folio, 4, '0', STR_PAD_LEFT)
                : null,
            $venta->cliente ?? 'Cliente eliminado',
            $venta->cliente_telefono ?: null,
            $venta->cliente_zona ?: null,
            $venta->usuario ?? 'N/A',
            self::fechaExcel($venta->fecha_venta),
            self::fechaExcel($venta->created_at),
            self::horaExcel($venta->created_at),
            self::fechaExcel($venta->periodo_inicio),
            self::fechaExcel($venta->periodo_fin),
            (int) $venta->meses,
            filled($venta->tipo_pago) ? $venta->tipo_pago : 'Sin registrar',
            ucfirst($venta->estado),
            (float) $venta->subtotal,
            (float) $venta->descuento,
            (float) ($venta->recargo_domicilio + $venta->recargo_atraso),
            (float) $venta->total,
        ];
    }

    public function headings(): array
    {
        return array_values(self::COLUMNAS);
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (in_array($cell->getColumn(), self::COLUMNAS_TEXTO, true) && $value !== null) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        $fecha = 'dd/mm/yyyy';

        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'F' => $fecha,
            'G' => $fecha,
            'H' => 'hh:mm AM/PM',
            'I' => $fecha,
            'J' => $fecha,
            'K' => NumberFormat::FORMAT_NUMBER,
            'N' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'O' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'P' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'Q' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10, 'B' => 34, 'C' => 14, 'D' => 20, 'E' => 16,
            'F' => 14, 'G' => 15, 'H' => 14, 'I' => 14, 'J' => 14,
            'K' => 8,  'L' => 16, 'M' => 12, 'N' => 12, 'O' => 12,
            'P' => 12, 'Q' => 13,
        ];
    }

    public function styles(Worksheet $hoja): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '344767']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            // El encabezado se congela y se le pone autofiltro para que el
            // archivo se pueda usar de una vez, sin prepararlo a mano.
            AfterSheet::class => function (AfterSheet $evento) {
                $hoja = $evento->sheet->getDelegate();
                $ultima = $hoja->getHighestRow();
                $ultimaColumna = array_key_last(self::COLUMNAS);

                $hoja->freezePane('A2');
                $hoja->setAutoFilter('A1:' . $ultimaColumna . '1');
                $hoja->getRowDimension(1)->setRowHeight(22);

                // Importes y conteo a la derecha, texto a la izquierda.
                foreach (['K', 'N', 'O', 'P', 'Q'] as $columna) {
                    $hoja->getStyle($columna . '2:' . $columna . $ultima)
                        ->getAlignment()->setHorizontal('right');
                }

                foreach (['F', 'G', 'H', 'I', 'J'] as $columna) {
                    $hoja->getStyle($columna . '2:' . $columna . $ultima)
                        ->getAlignment()->setHorizontal('center');
                }
            },
        ];
    }

    /**
     * Fecha como serial de Excel, truncada a dia.
     *
     * Se trunca porque la parte decimal es la hora: aunque el formato la
     * oculte, al agrupar por fecha en una tabla dinamica cada registro caeria
     * en su propio grupo. La hora va en su columna aparte.
     *
     * null se queda vacio, no como "01/01/1970".
     */
    private static function fechaExcel($valor): ?float
    {
        return $valor ? floor(ExcelDate::dateTimeToExcel($valor)) : null;
    }

    /** Solo la parte horaria, como fraccion de dia (lo que Excel espera). */
    private static function horaExcel($valor): ?float
    {
        if (!$valor) {
            return null;
        }

        return ($valor->hour * 3600 + $valor->minute * 60 + $valor->second) / 86400;
    }
}
