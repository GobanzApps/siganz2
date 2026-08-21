@extends('adminlte::page')

@section('title', 'Ejecución')

@section('content_header')
    <h1>Ejecución</h1>
@stop

@section('content')
<br>
    <section class="content container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="float-left">
                            <span class="card-title">Indique Período a Reportar Ejecución Presupuestaria y Financiera a Nivel de Partida Presupuestaria (DPP10)</span>
                        </div>
                    </div>
                    
                    <form method="POST" action="{{ route('ejecuciones.pdfdpp10') }}">
                        
                        @csrf

                        <div class="card-body"> 
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <strong>Fecha de Inicio:</strong>
                                        <input type="date" name="fecini" id="" step="1" min="" max="{{ date('Y') }}-12-31" value="{{ date('Y') }}-01-01">
                                    </div> 
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <strong>Fecha de Cierre:</strong>
                                        <input type="date" name="fecfin" id="" step="1" min="2023-01-01" max="{{ date('Y') }}-12-31" value="<?php echo date("Y-m-d");?>">
                                    </div>
                                </div>
                                <div class="float-right">                                    
                                    <input class="btn btn-outline-primary" type="submit" value="Generar Reporte" data-toggle="modal" data-target="#myModaldpp10">
                                </div>
                                <div class="float-right">
                                    <a class="btn btn-outline-danger" href="{{ route('ejecuciones.index') }}"> Regresar</a>
                                </div>                            
                            </div>
                        </div>                        
                    </form>                  
                </div>
            </div>
        </div>
        <div class="modal" id="myModaldpp10" data-backdrop="static">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" style="text-align: center;">
                            <span class="glyphicon glyphicon-time">Generando Reporte DPP10 <br> Por favor espere...</span>
                        </h4>
                    </div>
                    <div class="modal-body">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-info active" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@stop

<!--
@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop
-->

@section('css')
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" integrity="sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm" crossorigin="anonymous"/>
    <link rel="stylesheet" href="{{ asset('css/submit.css') }}">
        
@stop
    
@section('js')
    <script src="{{ asset('js/submit.js') }}"></script>
@stop

