@extends('layouts.acceso')

@section('titulo', 'Crear contraseña nueva')

@section('contenido')
    <h1>Crea una contraseña nueva</h1>
    <p class="panel__intro">Confirma tu correo y elige la contraseña con la que vas a entrar desde ahora.</p>

    @if ($errors->any())
        <div class="aviso aviso--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" data-ocupado="Guardando contraseña…">
        @csrf

        {{-- Código del enlace que llegó por correo --}}
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="campo">
            <div class="campo__fila">
                <label class="campo__etiqueta" for="email">Correo electrónico</label>
            </div>
            <div class="campo__control">
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                    class="campo__entrada @error('email') is-invalid @enderror"
                    required autocomplete="username" inputmode="email">
            </div>
        </div>

        <div class="campo">
            <div class="campo__fila">
                <label class="campo__etiqueta" for="password">Contraseña nueva</label>
            </div>
            <div class="campo__control">
                <input id="password" type="password" name="password"
                    class="campo__entrada campo__entrada--con-boton @error('password') is-invalid @enderror"
                    required autofocus autocomplete="new-password" minlength="8" aria-describedby="ayuda-clave">
                <button type="button" class="ver" data-ver="password" aria-pressed="false" aria-controls="password">Mostrar</button>
            </div>
            <p class="campo__ayuda" id="ayuda-clave">Mínimo 8 caracteres.</p>
        </div>

        <div class="campo">
            <div class="campo__fila">
                <label class="campo__etiqueta" for="password_confirmation">Repite la contraseña</label>
            </div>
            <div class="campo__control">
                <input id="password_confirmation" type="password" name="password_confirmation"
                    class="campo__entrada campo__entrada--con-boton @error('password') is-invalid @enderror"
                    required autocomplete="new-password" minlength="8">
                <button type="button" class="ver" data-ver="password_confirmation" aria-pressed="false" aria-controls="password_confirmation">Mostrar</button>
            </div>
        </div>

        <button type="submit" class="boton">Guardar contraseña</button>
    </form>

    <p class="panel__volver"><a class="enlace" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection
