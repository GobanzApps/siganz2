<?php

namespace App\Http\Controllers;

use App\Ajustescompromiso;
use App\Compromiso;
use App\Detallescompromiso;
use App\Detallesajuste;
use App\Ejecucione;
use PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // Importante para las transacciones

/**
 * Class AjustescompromisoController
 * @package App\Http\Controllers
 */
class AjustescompromisoController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:admin.ajustecompromiso')->only('index', 'edit', 'update', 'pdf', 'create', 'store', 'indexanuladas', 'indexprocesadas');
    }

    public function index()
    {
        $ajustescompromisos = Ajustescompromiso::query()
        ->when(request('search'), function($query){
            return $query->where('documento', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'EP')
                ->orWhere('concepto', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'EP')
                ->orWhereHas('compromiso', function($q){
                    $q->where('ncompromiso', 'like', '%'.request('search').'%');
                })
                ->where('status', 'like', 'EP');
        },
        function ($query) {
            $query->where('status', 'like', 'EP')->orderBy('id', 'ASC');
        })
        ->paginate(20)
        ->withQueryString();

        return view('ajustescompromiso.index', compact('ajustescompromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $ajustescompromisos->perPage());
    }

    public function indexprocesadas()
    {
        $ajustescompromisos = Ajustescompromiso::query()
        ->when(request('search'), function($query){
            return $query->where('documento', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'PR')
                ->orWhere('concepto', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'PR')
                ->orWhereHas('compromiso', function($q){
                    $q->where('ncompromiso', 'like', '%'.request('search').'%');
                })
                ->where('status', 'like', 'PR');
        },
        function ($query) {
            $query->where('status', 'like', 'PR')->orderBy('id', 'DESC');
        })
        ->paginate(20)
        ->withQueryString();

        return view('ajustescompromiso.procesadas', compact('ajustescompromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $ajustescompromisos->perPage());
    }

    public function indexanuladas()
    {
        $ajustescompromisos = Ajustescompromiso::query()
        ->when(request('search'), function($query){
            return $query->where('documento', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'AN')
                ->orWhere('concepto', 'like', '%'.request('search').'%')
                ->where('status', 'like', 'AN')
                ->orWhereHas('compromiso', function($q){
                    $q->where('ncompromiso', 'like', '%'.request('search').'%');
                })
                ->where('status', 'like', 'AN');
        },
        function ($query) {
            $query->where('status', 'like', 'AN')->orderBy('id', 'DESC');
        })
        ->paginate(20)
        ->withQueryString();

        return view('ajustescompromiso.anuladas', compact('ajustescompromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $ajustescompromisos->perPage());
    }

    public function agregar()
    {
        $compromisos = Compromiso::query()
        ->when(request('search'), function($query){
            return $query->where ('ncompromiso', 'like', '%'.request('search').'%')
                ->orWhereHas('unidadadministrativa', function($q){
                    $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                })
                ->orWhereHas('beneficiario', function($qa){
                    $qa->where('nombre', 'like', '%'.request('search').'%');
                });
        },
        function ($query) {
            $query->orderBy('id', 'DESC');
        })
        ->paginate(25)
        ->withQueryString();

        return view('ajustescompromiso.agregar', compact('compromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compromisos->perPage());
    }

    public function create()
    {
        $ajustescompromiso = new Ajustescompromiso();
        return view('ajustescompromiso.create', compact('ajustescompromiso'));
    }

    public function store(Request $request)
    {
        request()->validate(Ajustescompromiso::$rules);

        // CORREGIDO: -> en lugar de -
        $id_usuario = $request->user()->id;
        $request->merge(['usuario_id' => $id_usuario]);

        $ajustescompromiso = Ajustescompromiso::create($request->all());
        
        // CORREGIDO: -> en lugar de -
        $ultimo = Ajustescompromiso::latest('id')->first();
        $ajuste_id = $ultimo->id;

        $compromiso_id = $request->compromiso_id;
        $detalles_compromisos = Detallescompromiso::where('compromiso_id', $compromiso_id)->get();

        foreach($detalles_compromisos as $rows){
            $insertar_datos = [
                'montoajuste' => 0,
                'ajustes_id' => $ajuste_id,
                'unidadadministrativa_id' => $rows->unidadadministrativa_id,
                'ejecucion_id' => $rows->ejecucion_id
            ];
            Detallesajuste::create($insertar_datos);
        }

        return redirect()->route('ajustescompromisos.index')
            ->with('success', 'Ajustes de compromiso creado.');
    }

    public function show($id)
    {
        $ajustescompromiso = Ajustescompromiso::find($id);
        $detallesajustes = Detallesajuste::where('ajustes_id', $id)->paginate();

        session(['ajustecompromiso' => $id]);

        return view('ajustescompromiso.show', compact('detallesajustes', 'ajustescompromiso'))
            ->with('i', (request()->input('page', 1) - 1) * $detallesajustes->perPage());
    }

    public function edit($id)
    {
        $ajustescompromiso = Ajustescompromiso::find($id);
        $compromiso = Compromiso::find($ajustescompromiso->compromiso_id); 
        return view('ajustescompromiso.edit', compact('ajustescompromiso', 'compromiso')); 
    } 

    public function update(Request $request, Ajustescompromiso $ajustescompromiso) 
    { 
        request()->validate(Ajustescompromiso::$rules); 
        $ajustescompromiso->update($request->all()); 
        return redirect()->route('ajustescompromisos.index')->with('success', 'Ajustes compromiso editado'); 
    } 

    public function destroy($id) 
    { 
        Ajustescompromiso::find($id)->delete(); 
        return redirect()->route('ajustescompromisos.index')->with('success', 'Ajustes compromiso deleted successfully'); 
    } 

    public function agregarcompromiso($id) 
    { 
        $compromiso = Compromiso::find($id);
        $ajustescompromiso = new Ajustescompromiso();
        return view('ajustescompromiso.create', compact('ajustescompromiso', 'compromiso'));
    }

    // ==========================================
    // MÉTODO APROBAR (CORREGIDO Y SEGURO)
    // ==========================================
    public function aprobar($id)
    {
        DB::beginTransaction();
        try {
            $aprobado = 1;
            $ajustescompromiso = Ajustescompromiso::findOrFail($id);
            $detallesajustes = Detallesajuste::where('ajustes_id', $ajustescompromiso->id)->get();

            if($ajustescompromiso->tipo == 1){
                foreach($detallesajustes as $rows){
                    $ejecucion = Ejecucione::find($rows->ejecucion_id);
                    if($ejecucion && $rows->montoajuste > $ejecucion->monto_por_comprometer){
                        $aprobado = 0;
                    }
                }
            }

            if($aprobado == 0){
                DB::rollBack();
                return redirect()->route('ajustescompromisos.index')->with('success', 'No hay disponibilidad presupuestaria suficiente.');
            }

            $compromiso = Compromiso::findOrFail($ajustescompromiso->compromiso_id);
            
            foreach($detallesajustes as $rows){
                $ejecucion = Ejecucione::find($rows->ejecucion_id);
                if($ejecucion){
                    if($ajustescompromiso->tipo == 1){
                        $ejecucion->increment('monto_comprometido', $rows->montoajuste);
                        $ejecucion->decrement('monto_por_comprometer', $rows->montoajuste);
                        $ejecucion->increment('monto_por_causar', $rows->montoajuste);
                    } else {
                        $ejecucion->decrement('monto_comprometido', $rows->montoajuste);
                        $ejecucion->increment('monto_por_comprometer', $rows->montoajuste);
                        $ejecucion->decrement('monto_por_causar', $rows->montoajuste);
                    }
                }

                $detallescompromisos = Detallescompromiso::where('compromiso_id',$compromiso->id)->where('ejecucion_id',$rows->ejecucion_id)->first();
                if($detallescompromisos){
                    if($ajustescompromiso->tipo == 1){
                        $detallescompromisos->increment('montocompromiso', $rows->montoajuste);
                    } else {
                        $detallescompromisos->decrement('montocompromiso', $rows->montoajuste);
                    }
                }
            }
            
            $totalajustar = $detallesajustes->sum('montoajuste');
            
            if($ajustescompromiso->tipo == 1){
                $compromiso->increment('monto_ajustes', $totalajustar);
            } else {
                $compromiso->decrement('monto_ajustes', $totalajustar);
            }

            $ajustescompromiso->montoajuste = $totalajustar;
            $ajustescompromiso->status = 'PR';
            $ajustescompromiso->save();

            DB::commit();
            return redirect()->route('ajustescompromisos.index')->with('success', 'Compromiso Aprobado Exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('ajustescompromisos.index')->with('success', 'Error al aprobar: ' . $e->getMessage());
        }
    }

    // ==========================================
    // MÉTODO REVERSAR (CORREGIDO Y SEGURO)
    // ==========================================
    public function reversar($id)
    {
        DB::beginTransaction();
        try {
            $ajustescompromiso = Ajustescompromiso::findOrFail($id);
            $detallesajustes = Detallesajuste::where('ajustes_id', $ajustescompromiso->id)->get();
            $compromiso = Compromiso::findOrFail($ajustescompromiso->compromiso_id);
            
            foreach($detallesajustes as $rows){
                $ejecucion = Ejecucione::find($rows->ejecucion_id);
                if($ejecucion){
                    if($ajustescompromiso->tipo == 1){
                        $ejecucion->decrement('monto_comprometido', $rows->montoajuste);
                        $ejecucion->increment('monto_por_comprometer', $rows->montoajuste);
                        $ejecucion->decrement('monto_por_causar', $rows->montoajuste); 
                    } else {
                        $ejecucion->increment('monto_comprometido', $rows->montoajuste);
                        $ejecucion->decrement('monto_por_comprometer', $rows->montoajuste);
                        $ejecucion->increment('monto_por_causar', $rows->montoajuste); 
                    }
                }

                $detallescompromisos = Detallescompromiso::where('compromiso_id',$compromiso->id)->where('ejecucion_id',$rows->ejecucion_id)->first();
                if($detallescompromisos){
                    if($ajustescompromiso->tipo == 1){
                        $detallescompromisos->decrement('montocompromiso', $rows->montoajuste);
                    } else {
                        $detallescompromisos->increment('montocompromiso', $rows->montoajuste);
                    }
                }
            }
            
            $totalajustar = $detallesajustes->sum('montoajuste');
            
            if($ajustescompromiso->tipo == 1){
                $compromiso->decrement('monto_ajustes', $totalajustar);
            } else {
                $compromiso->increment('monto_ajustes', $totalajustar);
            }

            $ajustescompromiso->status = 'EP';
            $ajustescompromiso->save(); 

            DB::commit();
            return redirect()->route('ajustescompromisos.index')->with('success', 'Ajuste Reversado Exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('ajustescompromisos.index')->with('success', 'Error al reversar: ' . $e->getMessage());
        }
    }

    public function pdf($id)
    {
        $ajustescompromiso = Ajustescompromiso::find($id);
        $detallesajustes = Detallesajuste::where('ajustes_id', $id)->get();
        $total = $detallesajustes->sum('montoajuste');

        $pdf = PDF::loadView('ajustescompromiso.pdf', ['total' => $total, 'ajustescompromiso' => $ajustescompromiso,'detallesajustes' => $detallesajustes]);
        $pdf->setPaper('letter', 'portrait');
        return $pdf->stream();
    }
}