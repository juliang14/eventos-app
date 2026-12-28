@extends('layouts.acceso')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <h1>Recupera tu contraseña</h1>
    <p class="panel__intro">Escribe el correo de tu cuenta y te enviamos un enlace para crear una contraseña nueva.</p>

    {{-- Mientras el servidor no tenga un correo configurado, el enlace no sale --}}
    @if (config('mail.default') === 'log')
        <div class="aviso aviso--nota">El envío de correos todavía no está configurado en este sitio, así que el enlace no llegará.</div>
    @endif

    @if ($errors->any())
        <div class="aviso aviso--error" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (session('status'))
        <div class="aviso aviso--ok" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-ocupado="Enviando enlace…">
        @csrf

        <div class="campo">
            <div class="campo__fila">
                <label class="campo__etiqueta" for="email">Correo electrónico</label>
            </div>
            <div class="campo__control">
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                    class="campo__entrada @error('email') is-invalid @enderror"
                    required autofocus autocomplete="username" inputmode="email">
            </div>
        </div>

        <button type="submit" class="boton">Enviar enlace</button>
    </form>

    <p class="panel__volver"><a class="enlace" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection
