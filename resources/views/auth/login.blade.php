@extends('layouts.acceso')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h1>Inicia sesión</h1>
    <p class="panel__intro">Entra para administrar tus eventos, invitados y regalos.</p>

    @if ($errors->any())
        <div class="aviso aviso--error" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (session('status'))
        <div class="aviso aviso--ok" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-ocupado="Iniciando sesión…">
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

        <div class="campo">
            <div class="campo__fila">
                <label class="campo__etiqueta" for="password">Contraseña</label>
                {{-- Solo se ofrece si el correo de recuperación sale de verdad --}}
                @if (Route::has('password.request') && config('mail.default') !== 'log')
                    <a class="enlace" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                @endif
            </div>
            <div class="campo__control">
                <input id="password" type="password" name="password"
                    class="campo__entrada campo__entrada--con-boton @error('password') is-invalid @enderror"
                    required autocomplete="current-password">
                <button type="button" class="ver" data-ver="password" aria-pressed="false" aria-controls="password">Mostrar</button>
            </div>
        </div>

        <label class="recordar" for="remember_me">
            <input type="checkbox" name="remember" id="remember_me">
            Mantener la sesión iniciada
        </label>

        <button type="submit" class="boton">Iniciar sesión</button>
    </form>

    <p class="panel__nota">¿Recibiste una invitación? Ábrela desde el enlace que te llegó por WhatsApp; no necesitas cuenta.</p>

    @if (Route::has('register'))
        <p class="panel__nota">¿No tienes cuenta? <a class="enlace" href="{{ route('register') }}">Regístrate</a></p>
    @endif
@endsection
