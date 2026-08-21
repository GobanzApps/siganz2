<div class="box box-info padding-1">
    <div class="box-body">

        <div class="form-group">
            {{ Form::label('Nombre') }}
            {{ Form::text('name', $user->name, [
                'class' => 'form-control' . ($errors->has('name') ? ' is-invalid' : ''),
                'placeholder' => 'Name'
            ]) }}
            {!! $errors->first('name', '<div class="invalid-feedback">:message</div>') !!}
        </div>

        @foreach ($roles as $rol)
        <div class="form-group">
            {{ Form::checkbox(
                'roles[]',
                $rol->id,
                $user->roles->contains('id', $rol->id),
                ['class' => 'mr-1']
            ) }}
            {{ $rol->name }}
        </div>
        @endforeach

        {!! $errors->first('roles', '<div class="invalid-feedback">:message</div>') !!}

        <div class="form-group">
            <label>
                <input type="checkbox" id="changePasswordToggle">
                Cambiar contraseña
            </label>
        </div>

        <div class="form-group" id="passwordField" style="display: none;">
            {{ Form::label('Nueva contraseña') }}
            {{ Form::password('password', [
                'class' => 'form-control' . ($errors->has('password') ? ' is-invalid' : ''),
                'placeholder' => 'Nueva contraseña',
                'id' => 'passwordInput',
                'disabled' => true
            ]) }}
            {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
        </div>
    </div>

    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary submit-prevent-button">Enviar</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('changePasswordToggle');
    const passwordField = document.getElementById('passwordField');
    const passwordInput = document.getElementById('passwordInput');

    toggle.addEventListener('change', function () {
        if (this.checked) {
            passwordField.style.display = 'block';
            passwordInput.disabled = false;
        } else {
            passwordField.style.display = 'none';
            passwordInput.disabled = true;
            passwordInput.value = '';
        }
    });
});
</script>