<?php

namespace App\Http\Controllers;

use App\Exports\VentasExport;
use App\Support\HistorialVentas;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ExportarVentasController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Ver ventas')->only('exportar');
    }

    public function exportar(Request $request)
    {
        // Las fechas son opcionales: el boton "Exportar lo filtrado" puede
        // venir sin rango (atajo "Todo") y con otros filtros en su lugar.
        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'total_min' => 'nullable|numeric|min:0',
            'total_max' => 'nullable|numeric|min:0',
            'usuario_id' => 'nullable|integer|exists:users,id',
            'estado' => 'nullable|in:pendiente,pagado,atrasado,cancelado',
            'tipo_pago' => 'nullable|in:Efectivo,Transferencia,sin_registrar',
            'cliente_tipo' => 'nullable|in:A,B,C',
        ]);

        return Excel::download(
            new VentasExport($request->only(HistorialVentas::FILTROS)),
            'ventas_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}
