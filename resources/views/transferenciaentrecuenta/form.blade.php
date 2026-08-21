<div class="box box-info padding-1">
    <div class="box-body">

    <div class="row">
        
                <!-- Select Dinamicos -->
        
                <div class="col-md-3">
                <div class="form-group">
                    <label for="banco_id">Banco Origen</label>
                    <select name="bancoorigen_id" id="_bancosorigen" class="form-control">
                        <?php 
                            if ($bandera_transferenciaentrecuenta == 0) {
                                ?>
                                <option value="">Seleccione una opcion</option>
                                @foreach ($bancos as $item)
                                    <option value="{{$item->id}}">{{$item->denominacion}}</option>
                                @endforeach
                                <?php
                            } else {
                                ?> 
                                <option value="{{ $transferenciaentrecuenta->bancoorigen_id }}">{{ $transferenciaentrecuenta->banco->denominacion }}</option>
                                <?php 
                            }
                        ?>                        
                    </select>
                    {!! $errors->first('bancoorigen_id', '<div class="invalid-feedback">:message</div>') !!}
                </div>
                </div>       

                <div class="col-md-3">
                <div class="form-group">
                    <label for="requisicion_id">Cuentas Origen</label>
                    <select name="cuentaorigen_id" id="_cuentasorigen" class="form-control">
                        <?php 
                        if ($bandera_transferenciaentrecuenta == 1) {
                            ?>
                            <option value="{{ $transferenciaentrecuenta->cuentaorigen_id }}">{{ $transferenciaentrecuenta->cuentasbancaria->cuenta }}</option>
                            <?php
                        }
                        ?>
                    </select>                    
                    {!! $errors->first('cuentaorigen_id', '<div class="invalid-feedback">:message</div>') !!}
                </div>
                </div>       

                <div class="col-md-3">
                <div class="form-group">
                    <label for="banco_id">Banco Destino</label>
                    <select name="bancodestino_id" id="_bancosdestino" class="form-control">
                        <?php 
                            if ($bandera_transferenciaentrecuenta == 0) {
                                ?>
                                <option value="">Seleccione una opcion</option>
                                @foreach ($bancosdestino as $item)
                                    <option value="{{$item->id}}">{{$item->denominacion}}</option>
                                @endforeach
                                <?php
                            } else {
                                ?> 
                                <option value="{{ $transferenciaentrecuenta->bancodestino_id }}">{{ $transferenciaentrecuenta->bancodestino->denominacion }}</option>
                                <?php 
                            }
                        ?>                        
                    </select>
                    {!! $errors->first('bancodestino_id', '<div class="invalid-feedback">:message</div>') !!}
                </div>
                </div>       

                <div class="col-md-3">
                <div class="form-group">
                    <label for="requisicion_id">Cuentas Destino</label>
                    <select name="cuentadestino_id" id="_cuentasdestino" class="form-control">
                        <?php 
                        if ($bandera_transferenciaentrecuenta == 1) {
                            ?>
                            <option value="{{ $transferenciaentrecuenta->cuentadestino_id }}">{{ $transferenciaentrecuenta->cuentasbancariadestino->cuenta }}</option>
                            <?php
                        }
                        ?>
                    </select>                    
                    {!! $errors->first('cuentadestino_id', '<div class="invalid-feedback">:message</div>') !!}
                </div>
                </div>       

        <div class="col-sm-3">
        <div class="form-group">
            {{ Form::label('monto (Formato -> 0.00)') }}
            {{ Form::text('monto', $transferenciaentrecuenta->monto, ['class' => 'form-control', 'type' => 'number', 'maxlength' => '15', 'onkeypress' => 'return filterFloat(event,this)', 'onchange' => 'MASK(this,this.value,"##############0.00",1)' . ($errors->has('monto') ? ' is-invalid' : ''), 'placeholder' => 'Monto']) }}
            {!! $errors->first('monto', '<div class="invalid-feedback">:message</div>') !!}
        </div>
        </div>        

        <div class="col-md-3">
        <div class="form-group">
            {{ Form::label('referencia') }}
            {{ Form::text('referencia', $transferenciaentrecuenta->referencia, ['class' => 'form-control' . ($errors->has('referencia') ? ' is-invalid' : ''), 'placeholder' => 'Referencia']) }}
            {!! $errors->first('referencia', '<div class="invalid-feedback">:message</div>') !!}
        </div>
        </div>

        <div class="col-md-3">
        <div class="form-group">
            {{ Form::label('descripcion') }}
            {{ Form::text('descripcion', $transferenciaentrecuenta->descripcion, ['class' => 'form-control' . ($errors->has('descripcion') ? ' is-invalid' : ''), 'placeholder' => 'Descripcion']) }}
            {!! $errors->first('descripcion', '<div class="invalid-feedback">:message</div>') !!}
        </div>
        </div>        

        <div class="col-md-3">
        <div class="form-group">
            {{ Form::label('fecha') }}
            {{ Form::date('fecha', $transferenciaentrecuenta->fecha, ['class' => 'form-control' . ($errors->has('fecha') ? ' is-invalid' : ''), 'placeholder' => 'Fecha']) }}
            {!! $errors->first('fecha', '<div class="invalid-feedback">:message</div>') !!}
        </div>
        </div>

        </div>

    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary submit-prevent-button">Enviar</button>

        <button type="submit" class="btn btn-danger"><a href="{{ route('transferenciaentrecuentas.index') }}" autofocus >Regresar</a></button>
    </div>
</div>
