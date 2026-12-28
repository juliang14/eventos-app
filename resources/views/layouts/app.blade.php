<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#17264D">

    <title>@yield('titulo', 'Panel') | EventosApp</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23CE4F74'/%3E%3Cpath d='M32 47C32 47 17 37.5 17 27.5C17 22.3 21 18.5 25.6 18.5C28.3 18.5 30.7 19.9 32 22C33.3 19.9 35.7 18.5 38.4 18.5C43 18.5 47 22.3 47 27.5C47 37.5 32 47 32 47Z' fill='%23FBE3EA'/%3E%3C/svg%3E">

    {{-- Fuentes de la identidad: Figtree (interfaz) y Lora (títulos) --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|lora:400i,500i&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

    {{-- Estilos del panel (van después de Bootstrap para ajustarlo) --}}
    <link href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}" rel="stylesheet">

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- Vite --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>
<body>

    {{-- Barra superior --}}
    <nav class="barra navbar navbar-expand-lg">
        <div class="container-fluid px-3 px-lg-4">

            {{-- Marca --}}
            <a class="marca" href="{{ route('dashboard') }}">
                <svg viewBox="0 0 64 64" aria-hidden="true">
                    <circle cx="32" cy="32" r="30" fill="#CE4F74"/>
                    <path d="M32 47C32 47 17 37.5 17 27.5C17 22.3 21 18.5 25.6 18.5C28.3 18.5 30.7 19.9 32 22C33.3 19.9 35.7 18.5 38.4 18.5C43 18.5 47 22.3 47 27.5C47 37.5 32 47 32 47Z" fill="#FBE3EA"/>
                </svg>
                EventosApp
            </a>

            {{-- WhatsApp y usuario: siempre a la vista, también en celular --}}
            <div class="barra__derecha">
                {{-- Conexión de WhatsApp: se ve y se maneja desde cualquier pantalla --}}
                <button type="button" class="wa" id="waEstado" data-estado="consultando" aria-live="polite">
                    <span class="wa__punto" aria-hidden="true"></span>
                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                    <span class="wa__texto" id="waTexto">WhatsApp</span>
                </button>

                {{-- Usuario --}}
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle usuario" href="#" id="userMenu" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="usuario__inicial" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="usuario__nombre">{{ Auth::user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                        <li>
                            <span class="dropdown-item-text">
                                <span class="d-block fw-semibold">{{ Auth::user()->name }}</span>
                                <span class="small text-muted">{{ Auth::user()->email }}</span>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item">
                                    <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Botón del menú en celular --}}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar" aria-expanded="false" aria-label="Abrir el menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            {{-- Secciones --}}
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-house-door"></i>Inicio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('events.*') ? 'active' : '' }}" href="{{ route('events.index') }}">
                            <i class="bi bi-calendar-event"></i>Eventos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('guests.*') ? 'active' : '' }}" href="{{ route('guests.index') }}">
                            <i class="bi bi-people"></i>Invitados
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('gifts.*') ? 'active' : '' }}" href="{{ route('gifts.index') }}">
                            <i class="bi bi-gift"></i>Regalos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('sendInvitations.*') ? 'active' : '' }}" href="{{ route('sendInvitations.index') }}">
                            <i class="bi bi-send"></i>Enviar invitaciones
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </nav>

    {{-- Contenido de cada pantalla --}}
    <main>
        @yield('content')
    </main>

    {{-- jQuery --}}
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    {{-- DataTables --}}
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    {{-- Responsive --}}
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

    {{-- Conexión de WhatsApp (ventana del QR y estado de la barra) --}}
    @include('layouts.whatsapp')

    {{-- Confirmación común: <form data-confirmar="Título" data-detalle="Texto"> --}}
    <script>
        // Delegado en el documento: también cubre filas que las tablas agregan después
        document.addEventListener('submit', (evento) => {
            const formulario = evento.target.closest('form[data-confirmar]');
            if (!formulario) return;

            evento.preventDefault();
            Swal.fire({
                title: formulario.dataset.confirmar,
                text: formulario.dataset.detalle || '',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
            }).then((respuesta) => {
                if (respuesta.isConfirmed) formulario.submit();
            });
        });
    </script>

    {{-- Scripts específicos de cada vista --}}
    @stack('scripts')
</body>
</html>
