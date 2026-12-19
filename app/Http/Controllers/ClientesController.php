<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Models\Cliente;
use App\Models\Contador;
use App\Models\Folio;
use App\Models\Paquete;
use App\Services\ContratoPdfService;
use App\Support\FiltroClientes;
use Yajra\DataTables\Facades\DataTables;

class ClientesController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Ver clientes')->only([
            'index', 'data', 'show', 'contrato', 'contratoBlanco', 'foliosDisponibles',
            'estadoClientes', 'reporteClientes',
        ]);
        $this->middleware('permission:Crear clientes')->only(['create', 'store', 'contratoBlanco']);
        $this->middleware('permission:Editar clientes')->only([
            'edit', 'update', 'toggleEstado', 'updateTipo', 'deshabilitar',
        ]);
        $this->middleware('permission:Eliminar clientes')->only('destroy');
    }

    public function index()
    {
        $paquetes = Paquete::orderBy('nombre')->get();
        $folios = Folio::whereNull('cliente_id')->orderBy('numero')->get();

        return view('clientes.index', [
            'paquetes' => $paquetes,
            'folios' => $folios,
            'zonas' => $this->zonasDisponibles(),
            'torres' => $this->torresDisponibles(),
        ]);
    }

    /** Zonas dadas de alta, para poblar los selectores de filtro. */
    private function zonasDisponibles()
    {
        return Cliente::whereNotNull('zona')
            ->where('zona', '!=', '')
            ->distinct()
            ->orderBy('zona')
            ->pluck('zona');
    }

    /** Torres dadas de alta, para poblar los selectores de filtro. */
    private function torresDisponibles()
    {
        return Cliente::whereNotNull('torre')
            ->where('torre', '!=', '')
            ->distinct()
            ->orderBy('torre')
            ->pluck('torre');
    }

    public function foliosDisponibles()
    {
        $folios = Folio::whereNull('cliente_id')
            ->orderBy('numero')
            ->get(['id', 'numero', 'impreso_at']);

        return response()->json($folios);
    }

    public function data(Request $request)
    {
        $filtros = $request->only(FiltroClientes::FILTROS);

        return DataTables::eloquent(FiltroClientes::paraTabla($filtros))
            ->editColumn('folio', fn($cliente) => '<p class="text-xs mb-0 text-center">'
                . ($cliente->folio ? 'GD' . str_pad($cliente->folio, 4, '0', STR_PAD_LEFT) : '—')
                . '</p>')
            ->addColumn('paquete', fn($cliente) => '<p class="text-xs mb-0">'
                . e($cliente->paquete_nombre ?: 'Sin paquete')
                . ($cliente->paquete_precio ? '<br><small class="text-secondary">$' . number_format($cliente->paquete_precio, 2) . '</small>' : '')
                . '</p>')
            ->editColumn('nombre', function ($cliente) {
                $colorClass = $cliente->tipo === 'A' ? 'text-danger' : ($cliente->tipo === 'C' ? 'text-info' : '');
                return '<h6 class="mb-0 text-xs ' . $colorClass . '">' . e($cliente->nombre) . '</h6>';
            })
            ->editColumn('telefono1', fn($cliente) => '<p class="text-xs mb-0">' . e($cliente->telefono1) . '</p>')
            ->editColumn('dia_cobro', fn($cliente) => '<p class="text-xs mb-0 text-warning">' . e($cliente->dia_cobro) . '</p>')
            ->editColumn('referencias', fn($cliente) => '<p class="text-xs mb-0" style="white-space: normal;">' . e($cliente->referencias) . '</p>')
            ->addColumn('acciones', function ($cliente) {
                $html = '<a class="btn btn-link text-dark p-0 mx-1" title="Imprimir contrato" href="'
                    . route('clientes.contrato', $cliente->id) . '" target="_blank">'
                    . '<span class="material-icons">description</span></a>';

                $html .= '<button class="btn btn-link text-success p-0 mx-1 btn-modal" title="Editar" data-url="'
                    . route('clientes.edit-modal', $cliente->id) . '">'
                    . '<span class="material-icons">edit</span></button>';

                if (auth()->user()->can('Eliminar clientes')) {
                    $html .= '<button class="btn btn-link text-danger p-0 mx-1 btn-modal" title="Eliminar" data-url="'
                        . route('clientes.delete-modal', $cliente->id) . '">'
                        . '<span class="material-icons">delete</span></button>';
                }

                return $html;
            })
            ->addColumn('estado', fn($cliente) => $cliente->activo
                ? '<span class="badge bg-success text-white text-xs">Activo</span>'
                : '<span class="badge bg-secondary text-white text-xs">Inactivo</span>')
            ->orderColumn('estado', 'clientes.activo $1')
            ->rawColumns([
                'folio', 'nombre', 'paquete', 'telefono1',
                'dia_cobro', 'referencias', 'acciones', 'estado',
            ])
            ->with('resumen', FiltroClientes::resumen($filtros))
            ->make(true);
    }

    public function create()
    {
        $paquetes = Paquete::all();

        return view('clientes.create', compact('paquetes'));
    }

    public function editModal($id)
    {
        $cliente = Cliente::findOrFail($id);
        $paquetes = Paquete::select('id', 'nombre', 'precio')->get();

        return view('clientes.partials.modal-edit', compact('cliente', 'paquetes'));
    }

    public function deleteModal($id)
    {
        $cliente = Cliente::findOrFail($id);

        return view('clientes.partials.modal-delete', compact('cliente'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'tipo' => 'B',
            'folio_id' => $request->boolean('sin_folio') ? null : $request->folio_id,
        ]);

        $request->validate([
            'sin_folio' => 'nullable|boolean',
            'folio_id' => [
                Rule::requiredIf(!$request->boolean('sin_folio')),
                'nullable',
                Rule::exists('folios', 'id')->whereNull('cliente_id'),
            ],
            'nombre' => 'required|string|max:120',
            'telefono1' => 'nullable|string|max:20',
            'telefono2' => 'nullable|string|max:20',
            'fecha_contrato' => 'required|date',
            'dia_cobro' => 'required|integer|min:1|max:31',
            'paquete_id' => 'nullable|exists:paquetes,id',
            'Mac' => 'nullable|string|max:255',
            'IP' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'coordenadas' => 'nullable|string|max:60',
            'referencias' => 'nullable|string',
            'torre' => 'nullable|string|max:255',
            'panel' => 'nullable|string|max:255',
            'activo' => 'nullable|boolean',
            'zona' => 'nullable|string|max:255',
            'tipo' => 'required|in:A,B,C',
            'documento' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
        ], [
            'folio_id.required' => 'Selecciona el folio del contrato impreso.',
            'folio_id.exists' => 'El folio seleccionado ya no está disponible, elige otro.',
        ]);

        $data = $request->except(['documento', 'folio_id', 'sin_folio']);
        $data['activo'] = true;

        $cliente = DB::transaction(function () use ($request, $data) {
            if ($request->boolean('sin_folio')) {
                $folio = Folio::create(['numero' => Contador::siguienteFolioCliente()]);
            } else {
                $folio = Folio::whereNull('cliente_id')->lockForUpdate()->findOrFail($request->folio_id);
            }

            $data['folio'] = $folio->numero;
            $cliente = Cliente::create($data);

            $folio->update(['cliente_id' => $cliente->id]);

            return $cliente;
        });

        if ($request->hasFile('documento')) {

            $archivo = $request->file('documento');

            $nombre = pathinfo(
                $archivo->getClientOriginalName(),
                PATHINFO_FILENAME
            );

            $nombre = Str::slug($nombre);

            $extension = $archivo->getClientOriginalExtension();

            $nombreFinal = time() . '_' . $nombre . '.' . $extension;

            $path = $archivo->storeAs(
                "documentos/{$cliente->id}",
                $nombreFinal,
                'public'
            );

            $cliente->update([
                'documento' => $path
            ]);
        }

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente creado exitosamente.')
            ->with('contrato_url', route('clientes.contrato', $cliente->id));
    }

    public function contrato(Cliente $cliente, ContratoPdfService $contratoPdfService)
    {
        $pdf = $contratoPdfService->generar($cliente);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="contrato-' . $cliente->id . '.pdf"',
        ]);
    }

    public function contratoBlanco(ContratoPdfService $contratoPdfService)
    {
        $folio = DB::transaction(function () {
            return Folio::create([
                'numero' => Contador::siguienteFolioCliente(),
                'impreso_at' => now(),
            ]);
        });

        $pdf = $contratoPdfService->generarBlanco($folio->numero);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="contrato-en-blanco.pdf"',
        ]);
    }

    public function edit($id)
    {
        $cliente = Cliente::findOrFail($id);
        $paquetes = Paquete::all();

        return view('clientes.edit', compact('cliente', 'paquetes'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre' => 'required|string|max:120',
            'telefono1' => 'nullable|string|max:20',
            'telefono2' => 'nullable|string|max:20',
            'fecha_contrato' => 'required|date',
            'dia_cobro' => 'required|integer|min:1|max:31',
            'paquete_id' => 'nullable|exists:paquetes,id',
            'Mac' => 'nullable|string|max:255',
            'IP' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'coordenadas' => 'nullable|string|max:60',
            'referencias' => 'nullable|string',
            'torre' => 'nullable|string|max:255',
            'panel' => 'nullable|string|max:255',
            'activo' => 'nullable|boolean',
            'zona' => 'nullable|string|max:255',
            'tipo' => 'required|in:A,B,C',
            'documento' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'recibo_luz' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'credencial_elector' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
        ]);

        $cliente = Cliente::findOrFail($id);
        $diaCobroAnterior = (int) $cliente->dia_cobro;

        $cliente->update($request->only([
            'nombre',
            'telefono1',
            'telefono2',
            'fecha_contrato',
            'dia_cobro',
            'paquete_id',
            'Mac',
            'IP',
            'direccion',
            'coordenadas',
            'referencias',
            'torre',
            'panel',
            'activo',
            'zona',
            'tipo',
        ]));

        $nuevoDiaCobro = (int) $cliente->dia_cobro;

        if ($nuevoDiaCobro !== $diaCobroAnterior) {
            $ultimaVenta = $cliente->ventas()->orderByDesc('fecha_venta')->first();

            if ($ultimaVenta && $ultimaVenta->periodo_fin) {
                $periodoFin = Carbon::parse($ultimaVenta->periodo_fin);
                $diaAjustado = min($nuevoDiaCobro, $periodoFin->daysInMonth);

                $ultimaVenta->periodo_fin = $periodoFin->copy()->day($diaAjustado);
                $ultimaVenta->save();
            }
        }

        $this->guardarDocumentoCliente($request, $cliente, 'documento', 'documento', 'contrato');
        $this->guardarDocumentoCliente($request, $cliente, 'recibo_luz', 'documento_recibo_luz', 'recibo_luz');
        $this->guardarDocumentoCliente($request, $cliente, 'credencial_elector', 'documento_credencial_elector', 'credencial_elector');

        if ($request->has('equipo')) {

            $equipoData = $request->input('equipo');

            $filteredEquipo = array_map(function ($value) {
                return $value === '' ? null : $value;
            }, $equipoData);

            $hasData = collect($filteredEquipo)
                ->filter(function ($value) {
                    return !is_null($value);
                })
                ->isNotEmpty();

            if ($hasData) {

                $cliente->equipos()->updateOrCreate(
                    ['cliente_id' => $cliente->id],
                    array_merge(
                        $filteredEquipo,
                        ['cliente_id' => $cliente->id]
                    )
                );

            } else {

                $equipoExistente = $cliente->equipos()
                    ->where('cliente_id', $cliente->id)
                    ->first();

                if ($equipoExistente) {
                    $equipoExistente->delete();
                }
            }
        }

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente y equipo actualizados correctamente.');
    }

    private function guardarDocumentoCliente(Request $request, Cliente $cliente, string $campoInput, string $columna, string $prefijo): void
    {
        if (!$request->hasFile($campoInput)) {
            return;
        }

        if ($cliente->{$columna} && Storage::disk('public')->exists($cliente->{$columna})) {
            Storage::disk('public')->delete($cliente->{$columna});
        }

        $archivo = $request->file($campoInput);

        $nombre = Str::slug(pathinfo(
            $archivo->getClientOriginalName(),
            PATHINFO_FILENAME
        ));

        $extension = $archivo->getClientOriginalExtension();

        $nombreFinal = $prefijo . '_' . time() . '_' . $nombre . '.' . $extension;

        $path = $archivo->storeAs(
            "documentos/{$cliente->id}",
            $nombreFinal,
            'public'
        );

        $cliente->update([$columna => $path]);
    }

    public function destroy($id)
    {
        $cliente = Cliente::findOrFail($id);

        if ($cliente->ventas()->exists()) {

            return back()->with(
                'error',
                'No se puede eliminar el cliente porque tiene ventas registradas.'
            );
        }

        foreach (['documento', 'documento_recibo_luz', 'documento_credencial_elector'] as $columna) {
            if ($cliente->{$columna} && Storage::disk('public')->exists($cliente->{$columna})) {
                Storage::disk('public')->delete($cliente->{$columna});
            }
        }

        $cliente->delete();

        return back()->with(
            'success',
            'Cliente eliminado correctamente.'
        );
    }

    public function deshabilitar(Cliente $cliente)
    {
        $cliente->update([
            'activo' => 0
        ]);

        return back()->with(
            'success',
            'Cliente deshabilitado correctamente.'
        );
    }
    public function estadoClientes(Request $request)
    {
        $query = Cliente::query();

        // Filtro por rango de fechas de alta (fecha_contrato)
        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $query->whereBetween('fecha_contrato', [$request->fecha_inicio, $request->fecha_fin]);
        }

        // Filtro por estado (activo/inactivo)
        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $activo = $request->estado === 'Activos' ? 1 : 0;
            $query->where('activo', $activo);
        }

        // Filtro por tipo de cliente (A/B/C)
        if ($request->filled('tipo') && $request->tipo !== 'Todos') {
            $query->where('tipo', $request->tipo);
        }

        $clientes = $query->get();

        // Métricas rápidas
        $total = $clientes->count();
        $activos = $clientes->where('activo', 1)->count();
        $inactivos = $clientes->where('activo', 0)->count();

        // Solo contar clientes activos por tipo
        $tipoA = $clientes->where('activo', 1)->where('tipo', 'A')->count();
        $tipoB = $clientes->where('activo', 1)->where('tipo', 'B')->count();
        $tipoC = $clientes->where('activo', 1)->where('tipo', 'C')->count();

        return view('estado_clientes.index', compact(
            'clientes',
            'total',
            'activos',
            'inactivos',
            'tipoA',
            'tipoB',
            'tipoC'
        ));
    }
    public function toggleEstado(Cliente $cliente)
    {
        $cliente->update(['activo' => !$cliente->activo]);
        return response()->json(['success' => true]);
    }

    public function updateTipo(Request $request, Cliente $cliente)
    {
        $request->validate(['tipo' => 'required|in:A,B,C']);
        $cliente->update(['tipo' => $request->tipo]);
        return response()->json(['success' => true]);
    }
    public function reporteClientes(Request $request)
    {
        $fechaInicio = $request->fecha_inicio;
        $fechaFin = $request->fecha_fin;
        $tipo = $request->tipo;
        $nuevosQuery = Cliente::query();
        if ($fechaInicio && $fechaFin) {
            $nuevosQuery->whereBetween('fecha_contrato', [
                $fechaInicio,
                $fechaFin
            ]);
        }
        if ($tipo && $tipo !== 'Todos') {
            $nuevosQuery->where('tipo', $tipo);
        }

        $clientesNuevos = $nuevosQuery->count();
        $inactivosQuery = Cliente::where('activo', 0);

        if ($fechaInicio && $fechaFin) {
            $inactivosQuery->whereBetween('updated_at', [
                $fechaInicio,
                $fechaFin
            ]);
        }
        if ($tipo && $tipo !== 'Todos') {
            $inactivosQuery->where('tipo', $tipo);
        }

        $clientesInactivos = $inactivosQuery->count();
        $tiposInactivos = Cliente::selectRaw('tipo, COUNT(*) as total')
            ->where('activo', 0)
            ->when($fechaInicio && $fechaFin, function ($query) use ($fechaInicio, $fechaFin) {
                $query->whereBetween('updated_at', [
                    $fechaInicio,
                    $fechaFin
                ]);
            })
            ->groupBy('tipo')
            ->pluck('total', 'tipo');
        $activos = Cliente::where('activo', 1)
            ->when($tipo && $tipo !== 'Todos', function ($query) use ($tipo) {
                $query->where('tipo', $tipo);
            })
            ->count();
        $clientes = Cliente::query()
            ->when($tipo && $tipo !== 'Todos', function ($query) use ($tipo) {
                $query->where('tipo', $tipo);
            })
            ->latest()
            ->get();

        return view('estado_clientes.index', [
            'clientes' => $clientes,

            'clientesNuevos' => $clientesNuevos,
            'clientesInactivos' => $clientesInactivos,
            'activos' => $activos,

            'tipoAInactivos' => $tiposInactivos['A'] ?? 0,
            'tipoBInactivos' => $tiposInactivos['B'] ?? 0,
            'tipoCInactivos' => $tiposInactivos['C'] ?? 0,
        ]);
    }

}