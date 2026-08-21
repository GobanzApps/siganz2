<?php

namespace App\Http\Controllers;

use App\Ejecucione;
use App\Ejercicio;
use App\Unidadadministrativa;
use App\Meta;
use App\Financiamiento;
use App\Poa;
use App\Detallescompromiso;
use App\Detalleordenpago;
use App\Detallepagado;
use App\Detallesmodificacione;
use App\Institucione;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use PDF;


/**
 * Class EjecucioneController
 * @package App\Http\Controllers
 */
class EjecucioneController extends Controller
{

    public function __construct()
    {
        $this->middleware('can:admin.ejecuciones')->only('index', 'edit', 'update', 'create', 'store', 'pdf');
        
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        

        $total_presupuestario = DB::table('ejecuciones')->sum('monto_inicial');
        $total_aumento = DB::table('ejecuciones')->sum('monto_aumento');
        $total_disminuye = DB::table('ejecuciones')->sum('monto_disminuye');
        $total_modificacion = $total_aumento - $total_disminuye;
        $total_ajustado = DB::table('ejecuciones')->sum('monto_actualizado');        
        $total_comprometido = DB::table('ejecuciones')->sum('monto_comprometido');
        $total_causado = DB::table('ejecuciones')->sum('monto_causado');
        $total_pagado = DB::table('ejecuciones')->sum('monto_pagado');
        $total_disponible = $total_ajustado - $total_comprometido;
        $total_financiero = $total_ajustado - $total_pagado;
        
        $porc_comprometido = ( $total_comprometido * 100 ) / $total_ajustado;
        $porc_causado = ( $total_causado * 100 ) / $total_ajustado;
        $porc_pagado = ( $total_pagado * 100 ) / $total_ajustado;
        $porc_disponible = ( $total_disponible * 100 ) / $total_ajustado;

        $tpcomprometido = $porc_comprometido;
        $tpcausado = $porc_causado;
        $tppagado = $porc_pagado;
        $tpdisponible = $porc_disponible;

        $total_presupuestario = number_format($total_presupuestario, 2, ",", ".");
        $total_modificacion = number_format($total_modificacion, 2, ",", ".");
        $total_ajustado = number_format($total_ajustado, 2, ",", ".");
        $total_comprometido = number_format($total_comprometido, 2, ",", ".");
        $total_causado = number_format($total_causado, 2, ",", ".");
        $total_pagado = number_format($total_pagado, 2, ",", ".");
        $total_disponible = number_format($total_disponible, 2, ",", ".");
        $total_financiero = number_format($total_financiero, 2, ",", ".");
        
        $porc_comprometido = number_format($porc_comprometido, 2, ",", ".");
        $porc_causado = number_format($porc_causado, 2, ",", ".");
        $porc_pagado = number_format($porc_pagado, 2, ",", ".");
        $porc_disponible = number_format($porc_disponible, 2, ",", ".");

        
        $datos = [
            'total_presupuestario'=>$total_presupuestario,
            'total_comprometido'=>$total_comprometido,
            'total_causado'=>$total_causado,
            'total_pagado'=>$total_pagado,
            'total_disponible'=>$total_disponible,
            'porc_comprometido'=>$porc_comprometido,
            'porc_causado'=>$porc_causado,
            'porc_pagado'=>$porc_pagado,
            'porc_disponible'=>$porc_disponible,
            'tpcomprometido'=>$tpcomprometido,
            'tpcausado'=>$tpcausado,
            'tppagado'=>$tppagado,
            'tpdisponible'=>$tpdisponible,
            'total_ajustado'=>$total_ajustado,
            'total_modificacion'=>$total_modificacion
        ];


        //Methodo para buscar
       // $ejecuciones = Ejecucione::orderBy('unidadadministrativa_id', 'asc')->paginate();
     /*  $ejecuciones = Ejecucione::query()
                        ->when(request('search'), function($query){
                            return $query->where ('clasificadorpresupuestario', 'like', '%'.request('search').'%');
                            //aqui se puede colocar otro orWhere para otra consulta a la misma tabla pero en otro campo
                            //->orWhere ('monto_inicial', 'like', '%'.request('search').'%');
                        })
                        ->orWhereHas('unidadadministrativa', function($q){
                            $q->where('unidadejecutora', 'like', '%'.request('search').'%');
                        })
                        ->paginate()
                        ->withQueryString();

    */

$ejecuciones = Ejecucione::query() 
       ->when(request('search'), function($query){
           return $query->where ('clasificadorpresupuestario', 'like', '%'.request('search').'%')
                        ->where('institucion_id', 'like', '13')
                        ->orWhereHas('unidadadministrativa', function($q){
                         $q->where('unidadejecutora', 'like', '%'.request('search').'%')
                         ->orderBy('unidadejecutora', 'ASC');
                         })->where('institucion_id', 'like', '13');
        },
        function ($query) {
            $query->where('institucion_id', 'like', '13')
            ->orWhereHas('unidadadministrativa', function($q){
                $q->orderBy('unidadejecutora', 'ASC');
                });
        })
        
       ->paginate(25)
       ->withQueryString();




        return view('ejecucione.index', compact('ejecuciones', 'datos'))
            ->with('i', (request()->input('page', 1) - 1) * $ejecuciones->perPage());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $ejecucione = new Ejecucione();
        $ejercicio = Ejercicio::pluck('nombreejercicio', 'id'); 
        $unidadadministrativa = Unidadadministrativa::select(
            DB::raw("CONCAT(sector,'.',programa,'.',subprograma,'.',proyecto,'.',actividad,' ',unidadejecutora) AS name"),'id')
            ->orderBy('name','ASC')
            ->pluck('name', 'id'); 
        $institucion = Institucione::pluck('institucion' , 'id');
        $meta = Meta::pluck('meta' , 'id'); 
        $financiamiento = Financiamiento::pluck('nombre', 'id'); 
        $poa = Poa::pluck('proyecto', 'id');

        return view('ejecucione.create', compact('institucion','ejecucione' , 'ejercicio' , 'unidadadministrativa' , 'meta' , 'financiamiento' , 'poa'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Ejecucione::$rules);

        //Agregar el id del usuario
        $id_usuario = $request->user()->id;
        $request->merge(['usuario_id'=>$id_usuario]);

        $ejecucione = Ejecucione::create($request->all());

        return redirect()->route('ejecuciones.index')
            ->with('success', 'Ejecución creada con éxito');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $ejecucione = Ejecucione::find($id);

        $detallescompromisos = Detallescompromiso::where('ejecucion_id', $id)->paginate();
        $detalleordenpagos = Detalleordenpago::where('ejecucion_id', $id)->paginate();
        $detallepagados = Detallepagado::where('ejecucion_id', $id)->paginate();
        $detallesmodificaciones = Detallesmodificacione::where('ejecucion_id', $id)->paginate();

        return view('ejecucione.show', compact('detallescompromisos', 'ejecucione', 'detalleordenpagos', 'detallepagados', 'detallesmodificaciones'))
            ->with('i', (request()->input('page', 1) - 1) * $detallescompromisos->perPage());
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $ejecucione = Ejecucione::find($id);
        $ejercicio = Ejercicio::pluck('nombreejercicio', 'id'); 
        $unidadadministrativa=Unidadadministrativa::select(
            DB::raw("CONCAT(sector,'.',programa,'.',subprograma,'.',proyecto,'.',actividad,' ',unidadejecutora) AS name"),'id')
            ->orderBy('name','ASC')
            ->pluck('name', 'id'); 
        $institucion = Institucione::pluck('institucion' , 'id');
        $meta = Meta::pluck('meta' , 'id'); 
        $financiamiento = Financiamiento::pluck('nombre', 'id'); 
        $poa = Poa::pluck('proyecto', 'id');

        return view('ejecucione.edit', compact('institucion','ejecucione' , 'ejercicio' , 'unidadadministrativa' , 'meta' , 'financiamiento' , 'poa'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Ejecucione $ejecucione
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Ejecucione $ejecucione)
    {
        request()->validate(Ejecucione::$rules);

        $ejecucione->update($request->all());

        return redirect()->route('ejecuciones.index')
            ->with('success', 'Ejecución actualizada con éxito');
    }

    /**
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function destroy($id)
    {
        $ejecucione = Ejecucione::find($id)->delete();

        return redirect()->route('ejecuciones.index')
            ->with('success', 'Ejecución eliminada con éxito');
    }

    /**
     * Crear pdf de la requisicion seleccionada
     *
     * @return \Illuminate\Http\Response
     */
    public function pdf()
    {
      
        $ejecuciones = Ejecucione::orderBy('unidadadministrativa_id', 'asc')->get();


        $pdf = PDF::loadView('ejecucione.pdf', ['ejecuciones'=>$ejecuciones]);
        return $pdf->stream();
 
    }

    public function pdfdpp06(Request $fechas)
    {
        
         $fecini = $fechas->fecini;
        $fecfin = $fechas->fecfin;

        $sectores = DB::select("(select ejercicio_id, sector, denominacion as denominacionsector   
from unidadadministrativas  
where programa='00' 
order by ejercicio_id, sector)"); 

        $programas = DB::select("(select ejercicio_id, sector, programa, denominacion as denominacionprograma  
from unidadadministrativas as u 
where programa != '00' and proyecto='00' and actividad='00' 
order by ejercicio_id, sector, programa)"); 

        $partidas = DB::select("(select id, substring(cuenta,1,4) as partida, denominacion as denominacionpartida 
from clasificadorpresupuestarios 
where substring(cuenta,3,2) != '00' and substring(cuenta,6,2) ='' 
order by cuenta)"); 

        $ejecucionesdpp06 = DB::select("(SELECT j.ejercicioejecucion, e.ejercicio_id, u.sector, u.programa, u.proyecto, u.actividad, 
concat(u.sector,'.',u.programa,'.',u.subprograma,u.proyecto,u.actividad) as cuentaunidad, 
u.denominacion as denominacionunidad, substring(c.cuenta,1,4) as partida, c.cuenta, concat(u.sector,'.',u.programa,'.',u.subprograma,u.proyecto,u.actividad,'.',c.cuenta) as cuentapresupuestaria, c.denominacion as denominacioncuenta, 
(case when sum(e.monto_inicial) is null then 0 else sum(e.monto_inicial) end) as total_monto_inicial, 
(case when sum(e.monto_aumento) is null then 0 else sum(e.monto_aumento) end) - (case when sum(e.monto_disminuye) is null then 0 else sum(e.monto_disminuye) end) as total_monto_modificado, 
((case when sum(e.monto_inicial) is null then 0 else sum(e.monto_inicial) end) + (case when sum(e.monto_aumento) is null then 0 else sum(e.monto_aumento) end) - (case when sum(e.monto_disminuye) is null then 0 else sum(e.monto_disminuye) end)) as total_monto_ajustado, 
(case when sum(e.monto_comprometido) is null then 0 else sum(e.monto_comprometido) end) as total_monto_comprometido, 
(case when sum(e.monto_causado) is null then 0 else sum(e.monto_causado) end) as total_monto_causado, 
(case when sum(e.monto_pagado) is null then 0 else sum(e.monto_pagado) end) as total_monto_pagado

  FROM ejecuciones as e 
 left join 
 clasificadorpresupuestarios as c on (c.cuenta = e.clasificadorpresupuestario) 
 left join 
 unidadadministrativas as u on (u.id = e.unidadadministrativa_id) 
 left join 
 ejercicios as j on (j.id=e.ejercicio_id)
 
WHERE (date(e.created_at) BETWEEN '".$fecini."' AND '".$fecfin."') 
  group by j.ejercicioejecucion, e.ejercicio_id, u.sector, u.programa, u.subprograma, u.proyecto, u.actividad, u.denominacion, c.cuenta, c.denominacion
ORDER BY cuentaunidad, c.cuenta ASC)"); 
      
        
        $pdfdpp06 = PDF::loadView('ejecucione.pdfdpp06', ['ejecuciones'=>$ejecucionesdpp06, 'sectores'=>$sectores, 'programas'=>$programas, 'partidas'=>$partidas], compact('fecini', 'fecfin'));
        
        return $pdfdpp06->setPaper('a4','landscape')->stream(); 
        
    }

    public function pdfdpp09(Request $fechas) 
    {
        
        $fecini = $fechas->fecini;
        $fecfin = $fechas->fecfin;

        $ejecucionesdpp09 = DB::select("(select a.ejercicioejecucion, d.ejercicio_id, s.sector, s.denominacion, 
(case when d.total_monto_inicial is null then 0 else d.total_monto_inicial end) as total_monto_inicial, 
(case when m.total_monto_acredita is null then 0 else m.total_monto_acredita end) - (case when m.total_monto_debita is null then 0 else m.total_monto_debita end) as total_monto_modificado, 
((case when d.total_monto_inicial is null then 0 else d.total_monto_inicial end) + (case when m.total_monto_acredita is null then 0 else m.total_monto_acredita end) - (case when m.total_monto_debita is null then 0 else m.total_monto_debita end)) as total_monto_ajustado, 
(case when x.total_monto_comprometido is null then 0 else x.total_monto_comprometido end) as total_monto_comprometido, 
(case when y.total_monto_causado is null then 0 else y.total_monto_causado end) as total_monto_causado, 
(case when z.total_monto_pagado is null then 0 else z.total_monto_pagado end) as total_monto_pagado
from unidadadministrativas as s 

left join 
(((SELECT e.`ejercicio_id`, u.sector, SUM(e.`monto_inicial`) as total_monto_inicial
  FROM `ejecuciones` as e, `unidadadministrativas` as u 
  WHERE u.ejercicio_id=e.ejercicio_id and u.id = e.unidadadministrativa_id and (date(e.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
  GROUP BY u.sector, e.`ejercicio_id`)) as d) on (d.sector = s.sector)  

  left join
(select u.ejercicio_id, u.sector, 
 sum(case when d.montoacredita is null then 0 else d.montoacredita end) as total_monto_acredita, 
 sum(case when d.montodebita is null then 0 else d.montodebita end) as total_monto_debita   
from modificaciones as c 
left join 
detallesmodificaciones as d on (d.modificacion_id=c.id) 
left join 
unidadadministrativas as u on (u.id=d.unidadadministrativa_id)
where c.status != 'AN' and u.sector is not null and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
 group by u.ejercicio_id, u.sector) as m on (m.sector = s.sector)

 left join 
 (select u.ejercicio_id, u.sector, sum(d.montocompromiso) as total_monto_comprometido 
from compromisos as c 
left join 
detallescompromisos as d on (d.compromiso_id=c.ncompromiso) 
left join 
unidadadministrativas as u on (u.id=d.unidadadministrativa_id)
where c.status != 'AN' and u.sector is not null 
group by u.ejercicio_id, u.sector) as x on (x.sector = s.sector) 

 left join 
 (select u.ejercicio_id, u.sector, sum(d.monto) as total_monto_causado 
from ordenpagos as o 
left join 
detalleordenpagos as d on (d.ordenpago_id=o.nordenpago) 
left join 
unidadadministrativas as u on (u.id=d.unidadadministrativa_id)
where o.status != 'AN' and u.sector is not null and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
group by u.ejercicio_id, u.sector) as y on (y.sector = s.sector) 

 left join 
 (select u.ejercicio_id, u.sector, sum(d.montopagado) as total_monto_pagado 
from pagados as p 
left join 
detallepagados as d on (d.pagado_id=p.id) 
left join 
unidadadministrativas as u on (u.id=d.unidadadministrativa_id)
where p.status = 'AP' and u.sector is not null and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
group by u.ejercicio_id, u.sector) as z on (z.sector = s.sector)

  left join 
 ejercicios as a on (a.id=d.ejercicio_id)
WHERE s.ejercicio_id = d.ejercicio_id and s.programa ='00')"); 
      
        $pdfdpp09 = PDF::loadView('ejecucione.pdfdpp09', ['ejecuciones'=>$ejecucionesdpp09], compact('fecini', 'fecfin'));
        
        return $pdfdpp09->setPaper('a4','landscape')->stream(); 
    }

    public function pdfdpp10(Request $fechas)
    {
        
        $fecini = $fechas->fecini;
        $fecfin = $fechas->fecfin;

        $ejecucionesdpp10 = DB::select("(select a.ejercicioejecucion, d.ejercicio_id, substring(r.cuenta,1,4) as partida, r.denominacion, 
(case when d.total_monto_inicial is null then 0 else d.total_monto_inicial end) as total_monto_inicial, 
(case when m.total_monto_acredita is null then 0 else m.total_monto_acredita end) - (case when m.total_monto_debita is null then 0 else m.total_monto_debita end) as total_monto_modificado, 
((case when d.total_monto_inicial is null then 0 else d.total_monto_inicial end) + (case when m.total_monto_acredita is null then 0 else m.total_monto_acredita end) - (case when m.total_monto_debita is null then 0 else m.total_monto_debita end)) as total_monto_ajustado, 
(case when x.total_monto_comprometido is null then 0 else x.total_monto_comprometido end) as total_monto_comprometido, 
(case when y.total_monto_causado is null then 0 else y.total_monto_causado end) as total_monto_causado, 
(case when z.total_monto_pagado is null then 0 else z.total_monto_pagado end) as total_monto_pagado
from clasificadorpresupuestarios r 

left join 
((SELECT e.`ejercicio_id`, substring(u.cuenta,1,4) as partida, SUM(e.`monto_inicial`) as total_monto_inicial 
  FROM `ejecuciones` as e, `clasificadorpresupuestarios` as u 
  WHERE u.cuenta = e.clasificadorpresupuestario and (date(e.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
  GROUP BY partida, e.`ejercicio_id`)) as d on (d.partida = substring(r.cuenta,1,4))
  
  left join
  (select e.ejercicio_id, substring(e.clasificadorpresupuestario,1,4) as partida, 
sum(case when d.montoacredita is null then 0 else d.montoacredita end) as total_monto_acredita, 
 sum(case when d.montodebita is null then 0 else d.montodebita end) as total_monto_debita 
from modificaciones as c 
left join 
detallesmodificaciones as d on (d.modificacion_id=c.id) 
left join 
ejecuciones as e on (e.id=d.ejecucion_id)
where c.status != 'AN' and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."')
group by e.ejercicio_id, partida) as m on (m.partida = substring(r.cuenta,1,4))

left join 
 (select e.ejercicio_id, substring(e.clasificadorpresupuestario,1,4) as partida, sum(d.montocompromiso) as total_monto_comprometido 
from compromisos as c 
left join 
detallescompromisos as d on (d.compromiso_id=c.ncompromiso) 
left join 
ejecuciones as e on (e.id=d.ejecucion_id)
where c.status != 'AN' 
group by e.ejercicio_id, partida) as x on (x.partida = substring(r.cuenta,1,4))

left join 
(select e.ejercicio_id, substring(e.clasificadorpresupuestario,1,4) as partida, sum(d.monto) as total_monto_causado 
from ordenpagos as o 
left join 
detalleordenpagos as d on (d.ordenpago_id=o.nordenpago) 
left join 
ejecuciones as e on (e.id=d.ejecucion_id)
where o.status != 'AN' and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."')
group by e.ejercicio_id, partida) as y on (y.partida = substring(r.cuenta,1,4)) 

left join 
(select e.ejercicio_id, substring(e.clasificadorpresupuestario,1,4) as partida, sum(d.montopagado) as total_monto_pagado 
from pagados as p 
left join 
detallepagados as d on (d.pagado_id=p.id) 
left join 
ejecuciones as e on (e.id=d.ejecucion_id)
where p.status = 'AP' and (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."')
group by e.ejercicio_id, partida) as z on (z.partida = substring(r.cuenta,1,4))

left join 
 ejercicios as a on (a.id=d.ejercicio_id)
 
where substring(r.cuenta,1,1) = '4' and substring(r.cuenta,3,2) != '00' and (substring(r.cuenta,6,2) = '00' or substring(r.cuenta,6,2) ='') and a.id=d.ejercicio_id 
order by r.cuenta)"); 
      
        //$pdfdpp10 = PDF::loadView('ejecucione.pdfdpp10', ['ejecuciones'=>$ejecucionesdpp10]);
        //return $pdfdpp10->stream(); 

        $pdfdpp10 = PDF::loadView('ejecucione.pdfdpp10', ['ejecuciones'=>$ejecucionesdpp10], compact('fecini', 'fecfin'));
        
        return $pdfdpp10->setPaper('a4','landscape')->stream(); 

    }

    public function pdfdpp12(Request $fechas)
    {
        
         $fecini = $fechas->fecini;
        $fecfin = $fechas->fecfin;

        $ejecucionesdpp12 = DB::select("(select a.ejercicioejecucion, c.ncompromiso, c.status, c.beneficiario_id, sum(d.montocompromiso) as montocompromiso, c.created_at, t.nombre as tipocompromiso, b.nombre as beneficiario  
from compromisos as c 
LEFT join 
detallescompromisos as d on (d.compromiso_id=c.ncompromiso) 
LEFT JOIN
beneficiarios as b on (b.id = c.beneficiario_id) 
LEFT JOIN
tipodecompromisos as t on (t.id = c.tipocompromiso_id)
LEFT JOIN
unidadadministrativas as u ON (u.id = c.unidadadministrativa_id) 
left join 
ejercicios as a on (a.id=u.ejercicio_id)
where (date(d.`created_at`) BETWEEN '".$fecini."' AND '".$fecfin."') 
group by a.ejercicioejecucion, c.ncompromiso, c.status, c.beneficiario_id, c.created_at, t.nombre, b.nombre)"); 
              
        $pdfdpp12 = PDF::loadView('ejecucione.pdfdpp12', ['ejecuciones'=>$ejecucionesdpp12], compact('fecini', 'fecfin'));
        
        return $pdfdpp12->setPaper('a4','landscape')->stream(); 
    }


    public function showdpp06() 
    {
        
        return view('ejecucione.showdpp06')
            ->with('i', (request()->input('page', 1) - 1) );

    }

    public function showdpp09()
    {
        
        return view('ejecucione.showdpp09')
            ->with('i', (request()->input('page', 1) - 1) );

    }

    public function showdpp10()
    {
        
        return view('ejecucione.showdpp10')
            ->with('i', (request()->input('page', 1) - 1) );

    }

    public function showdpp12()
    {
        
        return view('ejecucione.showdpp12')
            ->with('i', (request()->input('page', 1) - 1) );

    }


  }
