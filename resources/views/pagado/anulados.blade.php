@extends('adminlte::page')


@section('title', 'Pagado')

@section('content_header')
    <h1>Pagado</h1>
@stop

@section('content')
<br>
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">

                            <span id="card_title">
                                {{ __('Pagado Anuladas') }}
                            </span>

                             <div class="float-right">

                             <a href="{{ route('pagados.agregar'), $bandera=0 }}" class="btn btn-primary btn-sm float-right"  data-placement="left">
                                    {{ __('Crear Nuevo Pagado') }}
                                </a>

                                <a href="{{ route('pagados.index', $bandera=1) }}" class="btn btn-primary btn-sm float-right"  data-placement="left">
                                    {{ __('En proceso') }}
                                </a>

                                <a href="{{ route('pagados.procesados', $bandera=2) }}" class="btn btn-primary btn-sm float-right"  data-placement="left">
                                    {{ __('Procesadas') }}
                                </a>

                                <a href="{{ route('pagados.anulados', $bandera=3) }}" class="btn btn-primary btn-sm float-right"  data-placement="left">
                                    {{ __('Anuladas') }}
                                </a>

                                <a href="{{ route('pagados.aprobadas', $bandera=4) }}" class="btn btn-primary btn-sm float-right"  data-placement="left">
                                    {{ __('Aprobadas') }}
                                </a>

                              </div>
                        </div>
                    </div>
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="card-body">
                    <form method="GET">
<div class="input-group mb-3">
  <input type="text" name="search" class="form-control" placeholder="Buscar">
  <button class="btn btn-outline-primary" type="submit" id="button-addon2">Buscar</button>
</div>
</form>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="thead">
                                    <tr>
                                        <th>No Pagado</th>
                                        
										<th>No Orden de pago</th>
										<th>Beneficiario</th>{{--                                       
										<th>Monto pagado</th>
                                        <th>Correlativo</th>
										<th>Fechaanulacion</th> --}}									
										<th>Tipo de orden</th>  
                                        <th>Tipo de Pago</th>                                      
                                        <th>Estado</th>
                                        <th>Usuario</th>



                                        <th>Opciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pagados as $pagado)
                                        <tr>
                                            <td>{{ $pagado->correlativo }}</td>
                                            
											<td>{{ $pagado->ordenpago->nordenpago }}</td>
											<td>{{ $pagado->beneficiario->nombre }}</td>{{--                                            
											<td>{{ $pagado->montopagado }}</td>
                                            <td>{{ $pagado->correlativo }}</td>
											<td>{{ $pagado->fechaanulacion }}</td> --}}											
											<td>{{ $pagado->tipoordenpago }}</td>  
                                            <td>{{ $pagado->tipomovimiento->descripcion }}</td>                                         
                                            <td>
                                                @if ($pagado->status == 'EP')
                                                    EP
                                                @elseif ($pagado->status == 'PR')
                                                    PR
                                                @elseif ($pagado->status == 'AP')
                                                    AP
                                                @elseif ($pagado->status == 'AN')
                                                    AN
                                                @endif
                                            </td>
                                            
                                            <td>{{ $pagado->usuario->name }}</td>

                                            <td>
                                               <a class="btn btn-sm btn-block btn-primary " href="{{ route('pagados.pdf',$pagado->id) }}" data-toggle="tooltip" data-placement="top" title="Imprimir"><i class="fas fa-print"></i> Imprimir</a>  
                                            </td>
                                            
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {!! $pagados->links() !!}
            </div>
        </div>
    </div>
    @stop

 @section('css')
    
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" integrity="sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm" crossorigin="anonymous"/>
    <link rel="stylesheet" href="{{ asset('css/submit.css') }}">
        
    @stop
    
    @section('js')
    <script src="{{ asset('js/submit.js') }}"></script>
        
    @stop