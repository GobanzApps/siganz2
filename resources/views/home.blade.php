@extends('adminlte::page', ['iFrameEnabled' => true])


@section('title', 'Escritorio')

@section('content_header')
    <h1>Dashboard</h1>
@stop

@section('content')
<br>
    <p>
        HERMANO  ESTAN SERIAN LAS ETIQUETAS DONDE SE COLOCARA EL CONTENIDO
        PAR TODAS LAS PAGINAS DEL CAUSADO
    </p>
    
@stop

 @section('css')
    
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" integrity="sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm" crossorigin="anonymous"/>
    <link rel="stylesheet" href="{{ asset('css/submit.css') }}">
        
    @stop
    
    @section('js')
    <script src="{{ asset('js/submit.js') }}"></script>
    
    
    @stop

@section('js')
    <script> console.log('Hi!'); </script>
@stop
