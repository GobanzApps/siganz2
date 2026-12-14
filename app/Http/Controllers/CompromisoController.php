<?php

namespace App\Http\Controllers;

use App\Compromiso;
use App\Analisi;
use App\Requisicione;
use App\Precompromiso;
use App\Clasificadorpresupuestario;
use App\Detallescompromiso;
use App\Compra;
use App\Comprascp;
use App\Tipodecompromiso;
use App\Detallesanalisi;
use App\Ejecucione;
use App\Ayudassociale;
use App\Detallesayuda;
use App\Detallesprecompromiso;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PDF;

/**
 * Class CompromisoController
 * @package App\Http\Controllers
 */
class CompromisoController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:admin.compromisos')->only('index', 'edit', 'update', 'pdf', 'create', 'store', 'indexanuladas', 'indexprocesadas', 'indexaprobadas', 'indexcompras');
    }

    public function index()
    {
        $compromisos = Compromiso::query()
       ->when(request('search'), function($query){
           return $query->where ('ncompromiso', 'like', '%'.request('search').'%')
                        ->where('status', 'like', 'EP')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                         })->where('status', 'like', 'EP')
                          ->orWhereHas('beneficiario', function($qa){
                            $qa->where('nombre', 'like', '%'.request('search').'%');
                        })
                        ->where('status', 'like', 'EP');
        },
        function ($query) {
            $query->where('status', 'like', 'EP')
            ->orderBy('id', 'DESC');
        })
       ->paginate(25)
       ->withQueryString();

        return view('compromiso.index', compact('compromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compromisos->perPage());
    }

    public function indexcompras()
    {
        $compras = Compra::where('status', 'PR')->paginate();
        $ayudassociales = Ayudassociale::where('status', 'PR')->paginate();
        $precompromisos = Precompromiso::where('status', 'PR')->paginate();

        return view('compromiso.compras', compact('compras', 'ayudassociales', 'precompromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compras->perPage());
    }

    public function create()
    {
        $compromiso = new Compromiso();
        return view('compromiso.create', compact('compromiso'));
    }

    public function store(Request $request)
    {
        request()->validate(Compromiso::$rules);
        $max_correlativo = DB::table('compromisos')->max('ncompromiso');
        $numero_correlativo = $max_correlativo + 1;
        $request->merge(['ncompromiso'=>$numero_correlativo]);

        $id_usuario = $request->user()->id;
        $request->merge(['usuario_id'=>$id_usuario]);

        $compromiso = Compromiso::create($request->all());
        $ultimo = Compromiso::latest('id')->first();
        $compromiso_id = $ultimo->id;

        $compra_id = $request->compra_id;
        $compra = Compra::find($compra_id);
        $compra->status = 'AP';
        $compra->save();
        
        $detalles_comprascp = Comprascp::where('compra_id', $compra_id)->get();

        foreach($detalles_comprascp as $row){
            $detalles_compromisos=[
                'montocompromiso'=> $row->monto,
                'compromiso_id'=> $compromiso_id,
                'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                'ejecucion_id'=> $row->ejecucion_id,
            ];
            Detallescompromiso::create($detalles_compromisos);
        }

        return redirect()->route('compromisos.index')->with('success', 'Compromiso creado satisfactoriamente.');
    }

    public function show($id)
    {
        $compromiso = Compromiso::find($id);
        $detallescompromisos = Detallescompromiso::where('compromiso_id', $id)->paginate();
        $concepto = '';
        $status=null;
        
        if($compromiso->status=='AP'){ $status='APROBADO'; }
        elseif($compromiso->status=='PR'){ $status='PROCESADO'; }
        elseif($compromiso->status=='EP'){ $status='EN PROCESO'; }
        elseif($compromiso->status=='AN'){ $status='ANULADO'; }
        elseif($compromiso->status=='RV '){ $status='RESERVADO'; }

        if($compromiso->precompromiso_id != NULL){
            $concepto = $compromiso->precompromiso->concepto;
        }
        elseif($compromiso->ayuda_id != NULL){
            $concepto = $compromiso->ayudassociale->concepto;
        }
        elseif($compromiso->compra_id != NULL){
            $compra_id = $compromiso->compra_id;
            $rs_compra = Compra::find($compra_id);
            $analisis_id = $rs_compra->analisis_id;
            $rs_analisis = Analisi::find($analisis_id);
            $requisicion_id = $rs_analisis->requisicion_id;
            $rs_requisicion = Requisicione::find($requisicion_id);
            $concepto = $rs_requisicion->concepto;   
        }

        return view('compromiso.show', compact('status', 'detallescompromisos', 'compromiso', 'concepto'))
            ->with('i', (request()->input('page', 1) - 1) * $detallescompromisos->perPage());
    }

    public function edit($id)
    {
        $compromiso = Compromiso::find($id);
        
       if($compromiso->precompromiso_id != NULL){
            $precomp = Precompromiso::find($compromiso->precompromiso_id);
            $proveedor = $precomp->beneficiario_id;
            $unidadadministrativa = $precomp->unidadadministrativa_id;
            $montototal = $precomp->montototal;
         }
         elseif($compromiso->ayuda_id != NULL){
            $ayudass = Ayudassociale::find($compromiso->ayuda_id);
            $proveedor = $ayudass->beneficiario_id;
            $unidadadministrativa = $ayudass->unidadadministrativa_id;
            $montototal = $ayudass->montototal;
         }
         elseif($compromiso->compra_id != NULL){
            $compra = Compra::find($compromiso->compra_id);
            $detallesanalisi = Detallesanalisi::find($compra->analisis_id);
            $analisis = Analisi::find($compra->analisis_id);
            $proveedor = $detallesanalisi->proveedor_id;
            $unidadadministrativa = $analisis->unidadadministrativa_id;
            $montototal = $compra->montototal;
        }
   
        $tipocompromisos = Tipodecompromiso::pluck('nombre', 'id');
        return view('compromiso.edit', compact('montototal','compromiso', 'unidadadministrativa', 'tipocompromisos', 'proveedor'));
    }

    public function update(Request $request, Compromiso $compromiso)
    {
        $validated = $request->validate(Compromiso::$rules);
        $compromiso->update($validated);

        return redirect()->route('compromisos.index')->with('success', 'Compromiso editado satisfactoriamente');
    }

    public function destroy($id)
    {
        Compromiso::find($id)->delete();
        return redirect()->route('compromisos.index')->with('success', 'Compromiso deleted successfully');
    }

    public function agregarcompromiso($id)
    {
        $compra_id = $id;
        $compromiso = new Compromiso();
        $compra = Compra::find($compra_id);
        $detallesanalisi = Detallesanalisi::where('analisis_id',$compra->analisis_id)->first();
        $beneficiario = $detallesanalisi->beneficiario_id;
        $tipocompromisos = Tipodecompromiso::pluck('nombre', 'id');

        return view('compromiso.agregarcompromiso', compact('compra', 'compromiso', 'tipocompromisos', 'beneficiario'));
    }

    public function reversar($id)
    {
        $compromiso = Compromiso::find($id);
        
        if($compromiso->precompromiso_id != NULL){
            $precompromiso = Precompromiso::find($compromiso->precompromiso_id);
            $precompromiso->status = 'PR';
            $precompromiso->save();
        }
        elseif($compromiso->ayuda_id != NULL){
            $ayuda = Ayudassociale::find($compromiso->ayuda_id);
            $ayuda->status = 'PR';
            $ayuda->save();
        }
        elseif($compromiso->compra_id != NULL){
            $compra = Compra::find($compromiso->compra_id);
            $compra->status = 'PR';
            $compra->save();
        }

        return redirect()->route('compromisos.index')->with('success', 'Se ha reversado exitosamente.');
    }

    /* =====================================================================================================================================*/
    // METODO PDF CORREGIDO
    // =====================================================================================================================================*/
    public function pdf($id)
    {
        $compromiso = Compromiso::find($id);
        $concepto = 'Es Null';
        $datos = array();
        
        // 1. Obtenemos los detalles
        $detallescompromisos = Detallescompromiso::where('compromiso_id',$id)->get();
        
        // 2. Buscamos el concepto
        if($compromiso->precompromiso_id != NULL){
            $concepto = $compromiso->precompromiso->concepto;
        }
        elseif($compromiso->ayuda_id != NULL){
            $concepto = $compromiso->ayudassociale->concepto;
        }
        elseif($compromiso->compra_id != NULL){
            $compra_id = $compromiso->compra_id;
            $rs_compra = Compra::find($compra_id);
            $analisis_id = $rs_compra->analisis_id;
            $rs_analisis = Analisi::find($analisis_id);
            $requisicion_id = $rs_analisis->requisicion_id;
            $rs_requisicion = Requisicione::find($requisicion_id);
            $concepto = $rs_requisicion->concepto;   
        }

        // 3. CALCULAMOS EL MONTO ORIGINAL A PRUEBA DE BALAS (Usando JOIN directo)
        $totalcompromiso = 0; 
        foreach($detallescompromisos as $rows){
            $ejecucion = Ejecucione::find($rows->ejecucion_id);
            $cuenta = Clasificadorpresupuestario::where('cuenta', $ejecucion->clasificadorpresupuestario)->first();
            $datos = Arr::add($datos, $rows->ejecucion_id, $cuenta->denominacion);

            // Consulta directa a la BD para sumar los ajustes de esta partida
            $ajustes = DB::table('detallesajustes')
                ->join('ajustescompromisos', 'detallesajustes.ajustes_id', '=', 'ajustescompromisos.id')
                ->where('detallesajustes.ejecucion_id', $rows->ejecucion_id)
                ->where('ajustescompromisos.compromiso_id', $id)
                ->where('ajustescompromisos.status', 'PR')
                ->select('ajustescompromisos.tipo', 'detallesajustes.montoajuste')
                ->get();

            $total_ajuste_partida = 0;
            foreach($ajustes as $aj) {
                if($aj->tipo == 1) {
                    $total_ajuste_partida += $aj->montoajuste;
                } else {
                    $total_ajuste_partida -= $aj->montoajuste;
                }
            }
            
            // El monto original es el actual menos el ajuste (0 - (-1000) = 1000)
            $rows->monto_original = $rows->montocompromiso - $total_ajuste_partida;
            $totalcompromiso += $rows->monto_original;
        }

        // 4. Status
        $status=null;
        if($compromiso->status=='AP'){ $status='Aprobado'; }
        elseif($compromiso->status=='PR'){ $status='Procesado'; }
        elseif($compromiso->status=='EP'){ $status='En proceso'; }
        elseif($compromiso->status=='AN'){ $status='Anulado'; }
        elseif($compromiso->status=='RV '){ $status='Reservado'; }

        $pdf = PDF::loadView('compromiso.pdf', ['compromiso'=>$compromiso, 'detallescompromisos'=>$detallescompromisos, 'datos'=>$datos, 'totalcompromiso'=>$totalcompromiso, 'concepto'=>$concepto, 'status'=> $status]);
        $pdf->setPaper('letter', 'portrait');
        return $pdf->stream();
    }

    /* =====================================================================================================================================*/
    // METODOS RESTANTES SIN CAMBIOS...
    // =====================================================================================================================================*/
    public function pdf_old($id)
    {
        $compromiso = Compromiso::find($id);
        $concepto = 'Es Null';
        $detallescompromisos = Detallescompromiso::where('compromiso_id', $id)
        ->join('ejecuciones', 'ejecuciones.id', '=', 'detallescompromisos.ejecucion_id') 
        ->join('clasificadorpresupuestarios', 'clasificadorpresupuestarios.cuenta', '=', 'ejecuciones.clasificadorpresupuestario')
        ->orderBy('clasificadorpresupuestarios.cuenta','ASC')
        ->get();

        $totalcompromiso = $detallescompromisos->sum('montocompromiso');
        $datos = array();

        if($compromiso->precompromiso_id != NULL){ $concepto = $compromiso->precompromiso->concepto; }
        elseif($compromiso->ayuda_id != NULL){ $concepto = $compromiso->ayudassociale->concepto; }
        elseif($compromiso->compra_id != NULL){
            $compra_id = $compromiso->compra_id;
            $rs_compra = Compra::find($compra_id);
            $analisis_id = $rs_compra->analisis_id;
            $rs_analisis = Analisi::find($analisis_id);
            $requisicion_id = $rs_analisis->requisicion_id;
            $rs_requisicion = Requisicione::find($requisicion_id);
            $concepto = $rs_requisicion->concepto;   
        }
        foreach($detallescompromisos as $rows){
            $ejecucion = Ejecucione::find($rows->ejecucion_id);
            $cuenta = Clasificadorpresupuestario::where('cuenta', $ejecucion->clasificadorpresupuestario)->first();
            $datos = Arr::add($datos, $rows->ejecucion_id, $cuenta->denominacion);
        }

        $status=null;
        if($compromiso->status=='AP'){ $status='Aprobado'; }
        elseif($compromiso->status=='PR'){ $status='Procesado'; }
        elseif($compromiso->status=='EP'){ $status='En proceso'; }
        elseif($compromiso->status=='AN'){ $status='Anulado'; }
        elseif($compromiso->status=='RV '){ $status='Reservado'; }

        $pdf = PDF::loadView('compromiso.pdf', ['compromiso'=>$compromiso, 'detallescompromisos'=>$detallescompromisos, 'datos'=>$datos, 'totalcompromiso'=>$totalcompromiso, 'concepto'=>$concepto, 'status'=> $status]);
        $pdf->setPaper('letter', 'portrait');
        return $pdf->stream();
    }

    public function aprobar($id)
    {
        $aprobado = 1;
        $compromiso = Compromiso::find($id);

        if($compromiso->status == 'PR'){
            return redirect()->route('compromisos.index')->with('success', 'El Compromiso que esta intentando aprobar, ya usted lo ha aprobado previamente.');
        } else { 
            $compromiso->status = 'PR';
            $compromiso->save();

            if($compromiso->precompromiso_id != NULL){
                $precompromiso = Precompromiso::find($compromiso->precompromiso_id);
                $precompromiso->status = 'AP';
                $precompromiso->save();
            }
            elseif($compromiso->ayuda_id != NULL){
                $ayuda = Ayudassociale::find($compromiso->ayuda_id);
                $ayuda->status = 'AP';
                $ayuda->save();
            }
            elseif($compromiso->compra_id != NULL){
                $compra = Compra::find($compromiso->compra_id);
                $compra->status = 'AP';
                $compra->save();
            }

            $detallescompromisos = Detallescompromiso::where('compromiso_id','=',$id)->get();
            foreach($detallescompromisos as $rows){
                $ejecucion = Ejecucione::find($rows->ejecucion_id);
                if($rows->montocompromiso > $ejecucion->monto_por_comprometer){ $aprobado = 0; }
            }

            if($aprobado == 1){
                foreach($detallescompromisos as $rows){
                    $ejecucion = Ejecucione::find($rows->ejecucion_id);
                    $ejecucion->increment('monto_comprometido', $rows->montocompromiso);
                    $ejecucion->increment('monto_por_causar', $rows->montocompromiso);
                    $ejecucion->decrement('monto_por_comprometer', $rows->montocompromiso);
                    $ejecucion->decrement('monto_precomprometido', $rows->montocompromiso);
                }
            } else {
                $compromiso->status = 'EP';
                $compromiso->save();
                if($compromiso->precompromiso_id != NULL){
                    $precompromiso = Precompromiso::find($compromiso->precompromiso_id);
                    $precompromiso->status = 'PR';
                    $precompromiso->save();
                }
                elseif($compromiso->ayuda_id != NULL){
                    $ayuda = Ayudassociale::find($compromiso->ayuda_id);
                    $ayuda->status = 'PR';
                    $ayuda->save();
                }
                elseif($compromiso->compra_id != NULL){
                    $compra = Compra::find($compromiso->compra_id);
                    $compra->status = 'PR';
                    $compra->save();
                }
            }

            if($aprobado == 1){
                return redirect()->route('compromisos.index')->with('success', 'Compromiso Aprobado Exitosamente. ');
            }else{
                return redirect()->route('compromisos.index')->with('success', 'No Aprobado. No hay Disponibilidad presupuestaria, corrija e intetelo nuevamentes');
            }
        }
    }

    public function indexprocesadas()
    {
       $compromisos = Compromiso::query()
       ->when(request('search'), function($query){
           return $query->where ('ncompromiso', 'like', '%'.request('search').'%')
                        ->where('status', 'like', 'PR')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                         })->where('status', 'like', 'PR')
                          ->orWhereHas('beneficiario', function($qa){
                            $qa->where('nombre', 'like', '%'.request('search').'%');
                        })
                        ->where('status', 'like', 'PR');
        },
        function ($query) {
            $query->where('status', 'like', 'PR')
            ->orderBy('id', 'DESC');
        })
       ->paginate(25)
       ->withQueryString();

        return view('compromiso.procesados', compact('compromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compromisos->perPage());
    }

    public function indexaprobadas()
    {
       $compromisos = Compromiso::query()
       ->when(request('search'), function($query){
           return $query->where ('ncompromiso', 'like', '%'.request('search').'%')
                        ->where('status', 'like', 'AP')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                         })->where('status', 'like', 'AP')
                          ->orWhereHas('beneficiario', function($qa){
                            $qa->where('nombre', 'like', '%'.request('search').'%');
                        })
                        ->where('status', 'like', 'AP');
        },
        function ($query) {
            $query->where('status', 'like', 'AP')
            ->orderBy('id', 'DESC');
        })
       ->paginate(25)
       ->withQueryString();

        return view('compromiso.aprobadas', compact('compromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compromisos->perPage());
    }

    public function indexanuladas()
    {
       $compromisos = Compromiso::query()
       ->when(request('search'), function($query){
           return $query->where ('ncompromiso', 'like', '%'.request('search').'%')
                        ->where('status', 'like', 'AN')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                         })->where('status', 'like', 'AN')
                          ->orWhereHas('beneficiario', function($qa){
                            $qa->where('nombre', 'like', '%'.request('search').'%');
                        })
                        ->where('status', 'like', 'AN');
        },
        function ($query) {
            $query->where('status', 'like', 'AN')
            ->orderBy('id', 'DESC');
        })
       ->paginate(25)
       ->withQueryString();

        return view('compromiso.anulados', compact('compromisos'))
            ->with('i', (request()->input('page', 1) - 1) * $compromisos->perPage());
    }

    public function anular($id)
    {
        $compromiso = Compromiso::find($id);
        if($compromiso->status == 'AN'){
            return redirect()->route('compromisos.index')->with('success', 'El Compromiso que esta intentando Anular, ya usted lo ha anulado previamente.');
        } else { 
            $fecha = Carbon::now();
            $compromiso->fechaanulacion = $fecha;
            $compromiso->status = 'AN';
            $compromiso->save();
            return redirect()->route('compromisos.index')->with('success', 'Compromiso Anulado exitosamente.');
        }
    }

    public function modificar($id)
    {
        $compromiso = Compromiso::find($id);
        if($compromiso->status == 'EP'){
            return redirect()->route('compromisos.index')->with('success', 'El Compromiso que esta intentando restaurar, ya usted lo ha restaurado previamente.');
        } else { 
            $detallescompromisos = Detallescompromiso::where('compromiso_id','=',$id)->get();
            foreach($detallescompromisos as $rows){
                $ejecucion = Ejecucione::find($rows->ejecucion_id);
                $ejecucion->decrement('monto_comprometido', $rows->montocompromiso);
                $ejecucion->decrement('monto_por_causar', $rows->montocompromiso);
                $ejecucion->increment('monto_por_comprometer', $rows->montocompromiso);
                $ejecucion->increment('monto_precomprometido', $rows->montocompromiso);
            }
            $compromiso->status = 'EP';
            $compromiso->save();
            return redirect()->route('compromisos.index')->with('success', 'Compromiso Restaurado exitosamente.');
        }
    }

    public function agregarayuda($id)
    {
        $ayuda_id = $id;
        $compromiso = new Compromiso();
        $ayuda = Ayudassociale::find($ayuda_id);
        $beneficiario = $ayuda->beneficiario_id;
        $tipocompromisos = Tipodecompromiso::orderBy('nombre','ASC')->pluck('nombre', 'id');

        return view('compromiso.agregarayuda', compact('ayuda', 'compromiso', 'tipocompromisos', 'beneficiario'));
    }

    public function storeayuda(Request $request)
    {
        request()->validate(Compromiso::$rules);
        $max_correlativo = DB::table('compromisos')->max('ncompromiso');
        $numero_correlativo = $max_correlativo + 1;
        $request->merge(['ncompromiso'=>$numero_correlativo]);

        $id_usuario = $request->user()->id;
        $request->merge(['usuario_id'=>$id_usuario]);

        $compromiso = Compromiso::create($request->all());
        $ultimo = Compromiso::latest('id')->first();
        $compromiso_id = $ultimo->id;

        $ayuda_id = $request->ayuda_id;
        $ayuda = Ayudassociale::find($ayuda_id);
        $ayuda->status = 'AP';
        $ayuda->save();

        $detalles_ayudacp = Detallesayuda::where('ayuda_id', $ayuda_id)->get();

        foreach($detalles_ayudacp as $row){
            $detalles_compromisos=[
                'montocompromiso'=> $row->montocompromiso,
                'compromiso_id'=> $compromiso_id,
                'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                'ejecucion_id'=> $row->ejecucion_id,
                'financiamiento'=> $row->financiamiento,
            ];
            Detallescompromiso::create($detalles_compromisos);
        }

        return redirect()->route('compromisos.index')->with('success', 'Compromiso creado satisfactoriamente.');
    }

    public function storeprecompromiso(Request $request)
    {
        request()->validate(Compromiso::$rules);
        $max_correlativo = DB::table('compromisos')->max('ncompromiso');
        $numero_correlativo = $max_correlativo + 1;
        $request->merge(['ncompromiso'=>$numero_correlativo]);

        $id_usuario = $request->user()->id;
        $request->merge(['usuario_id'=>$id_usuario]);

        $compromiso = Compromiso::create($request->all());
        $ultimo = Compromiso::latest('id')->first();
        $compromiso_id = $ultimo->id;

        $precompromiso_id = $request->precompromiso_id;
        $precompromiso = Precompromiso::find($precompromiso_id);
        $precompromiso->status = 'AP';
        $precompromiso->save();

        $detalles_precompromisocp = Detallesprecompromiso::where('precompromiso_id', $precompromiso_id)->get();

        foreach($detalles_precompromisocp as $row){
            $detalles_compromisos=[
                'montocompromiso'=> $row->montocompromiso,
                'compromiso_id'=> $compromiso_id,
                'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                'ejecucion_id'=> $row->ejecucion_id,
                'financiamiento'=> $row->financiamiento,
            ];
            Detallescompromiso::create($detalles_compromisos);
        }

        return redirect()->route('compromisos.index')->with('success', 'Compromiso creado satisfactoriamente.');
    }

    public function agregarprecompromiso($id)
    {
        $precompromiso_id = $id;
        $compromiso = new Compromiso();
        $precompromiso = Precompromiso::find($precompromiso_id);
        $precompromiso_tipo = $precompromiso->tipocompromiso_id;
        $beneficiario = $precompromiso->beneficiario_id;
        $tipocompromisos = Tipodecompromiso::pluck('nombre', 'id');

        return view('compromiso.agregarprecompromiso', compact('precompromiso_tipo','precompromiso', 'compromiso', 'tipocompromisos', 'beneficiario'));
    }

    public function actualizar($id)
    {
        $compromiso = Compromiso::find($id);
        
        if($compromiso->precompromiso_id != NULL){
            $precomp = Precompromiso::find($compromiso->precompromiso_id);
            $proveedor = $precomp->beneficiario_id;
            $unidadadministrativa = $precomp->unidadadministrativa_id;
            $montototal = $precomp->montototal;
            
            $datos_compromiso = [
                'unidadadministrativa_id'=>$unidadadministrativa,
                'beneficiario_id'=>$proveedor,
                'montocompromiso'=>$montototal,
                'status'=>'PR',
                'precompromiso_id'=>$compromiso->precompromiso_id
            ];
            $compromiso->update($datos_compromiso);
            
            $eliminar_detalles = Detallescompromiso::where('compromiso_id', $id)->delete();
            
            $detalles_precompromisocp = Detallesprecompromiso::where('precompromiso_id', $compromiso->precompromiso_id)->get();
            foreach($detalles_precompromisocp as $row){
                $detalles_compromisos=[
                    'montocompromiso'=> $row->montocompromiso,
                    'compromiso_id'=> $id,
                    'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                    'ejecucion_id'=> $row->ejecucion_id,
                ];
                Detallescompromiso::create($detalles_compromisos);
            }
            $compromiso->status = 'EP';
            $compromiso->save();
            $precomp->status = 'AP';
            $precomp->save();
    
        } elseif($compromiso->ayuda_id != NULL){
            $ayudass = Ayudassociale::find($compromiso->ayuda_id);
            $proveedor = $ayudass->beneficiario_id;
            $unidadadministrativa = $ayudass->unidadadministrativa_id;
            $montototal = $ayudass->montototal;
            
            $datos_compromiso = [
                'unidadadministrativa_id'=>$unidadadministrativa,
                'beneficiario_id'=>$proveedor,
                'montocompromiso'=>$montototal,
                'status'=>'PR',
                'ayuda_id'=>$compromiso->ayuda_id
            ];
            $compromiso->update($datos_compromiso);
            $eliminar_detalles = Detallescompromiso::where('compromiso_id', $id)->delete();
            $detalles_ayudacp = Detallesayuda::where('ayuda_id', $compromiso->ayuda_id)->get();

            foreach($detalles_ayudacp as $row){
                $detalles_compromisos=[
                    'montocompromiso'=> $row->montocompromiso,
                    'compromiso_id'=> $id,
                    'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                    'ejecucion_id'=> $row->ejecucion_id,
                ];
                Detallescompromiso::create($detalles_compromisos);
            }
            $compromiso->status = 'EP';
            $compromiso->save();
            $ayudass->status = 'AP';
            $ayudass->save();
            
         } elseif($compromiso->compra_id != NULL){
            $compra = Compra::find($compromiso->compra_id);
            $detallesanalisi = Detallesanalisi::find($compra->analisis_id);
            $analisis = Analisi::find($compra->analisis_id);
            $proveedor = $detallesanalisi->beneficiario_id;
            $unidadadministrativa = $analisis->unidadadministrativa_id;
            $montototal = $compra->montototal;
           
            $datos_compromiso = [
                'unidadadministrativa_id'=>$unidadadministrativa,
                'beneficiario_id'=>$proveedor,
                'montocompromiso'=>$montototal,
                'status'=>'PR',
                'ayuda_id'=>$compromiso->compra_id
            ];
            $compromiso->update($datos_compromiso);
            $eliminar_detalles = Detallescompromiso::where('compromiso_id', $id)->delete();
            $detalles_comprascp = Comprascp::where('compra_id', $compromiso->compra_id)->get();

            foreach($detalles_comprascp as $row){
                $detalles_compromisos=[
                    'montocompromiso'=> $row->monto,
                    'compromiso_id'=> $id,
                    'unidadadministrativa_id'=> $row->unidadadministrativa_id,
                    'ejecucion_id'=> $row->ejecucion_id,
                ];
                Detallescompromiso::create($detalles_compromisos);
            }
            $compromiso->status = 'EP';
            $compromiso->save();
            $compra->status = 'AP';
            $compra->save();
        }

        return redirect()->route('compromisos.index')->with('success', 'Compromiso Actualizado exitosamente.');
    }
}