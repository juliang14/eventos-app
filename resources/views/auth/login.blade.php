<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#17264D">

    <title>Iniciar sesión | EventosApp</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23CE4F74'/%3E%3Cpath d='M32 47C32 47 17 37.5 17 27.5C17 22.3 21 18.5 25.6 18.5C28.3 18.5 30.7 19.9 32 22C33.3 19.9 35.7 18.5 38.4 18.5C43 18.5 47 22.3 47 27.5C47 37.5 32 47 32 47Z' fill='%23FBE3EA'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|lora:400i,500i&display=swap" rel="stylesheet">

    <style>
        :root {
            --tinta: #17264D;
            --tinta-clara: #223764;
            --cielo: #CFE4F8;
            --cielo-claro: #EEF5FC;
            --rosa: #CE4F74;
            --rosa-texto: #A32F52;
            --oro: #C8A45A;
            --texto: #1A2440;
            --texto-suave: #55657F;
            --linea: #C7D4E5;
            --fuente-ui: 'Figtree', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --fuente-titulo: 'Lora', 'Crimson Text', Georgia, 'Times New Roman', serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { height: 100%; }

        body {
            margin: 0;
            min-height: 100%;
            font-family: var(--fuente-ui);
            font-size: 16px;
            line-height: 1.5;
            color: var(--texto);
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        /* ---------- Estructura: escena a la izquierda, formulario a la derecha ---------- */

        .acceso {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        }

        /* ---------- Escena: el sobre con la invitación ---------- */

        .escena {
            display: flex;
            flex-direction: column;
            padding: clamp(28px, 3.4vw, 48px);
            background: var(--tinta);
            color: #fff;
            overflow: hidden;
        }

        .marca {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            align-self: flex-start;
            font-size: 17px;
            font-weight: 600;
            letter-spacing: .01em;
        }

        .marca svg { width: 28px; height: 28px; flex: none; }

        .escena__sobre {
            flex: 1;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px 0 16px;
        }

        .escena__sobre svg {
            display: block;
            width: min(100%, 540px);
            height: auto;
            max-height: 56vh;
        }

        .sobre__tarjeta {
            transform-box: fill-box;
            transform-origin: 50% 50%;
            transform: rotate(-3deg);
            animation: sale-la-tarjeta .9s cubic-bezier(.2, .7, .2, 1) .2s both;
        }

        @keyframes sale-la-tarjeta {
            from { transform: translateY(54px) rotate(-3deg); }
            to   { transform: translateY(0) rotate(-3deg); }
        }

        .escena__titulo {
            margin: 0 0 14px;
            font-family: var(--fuente-titulo);
            font-style: italic;
            font-weight: 500;
            font-size: clamp(30px, 3.3vw, 46px);
            line-height: 1.12;
        }

        .escena__texto {
            margin: 0;
            max-width: 46ch;
            color: #B8C7E4;
        }

        /* ---------- Formulario ---------- */

        .panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: clamp(28px, 4vw, 64px);
        }

        .panel__caja {
            width: 100%;
            max-width: 380px;
            margin: 0 auto;
        }

        .panel h1 {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: -.01em;
        }

        .panel__intro {
            margin: 0 0 28px;
            color: var(--texto-suave);
        }

        .aviso {
            margin: 0 0 20px;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 15px;
            line-height: 1.45;
        }

        .aviso--error {
            background: #FBEAEF;
            border: 1px solid #F1C4D1;
            color: var(--rosa-texto);
        }

        .aviso--ok {
            background: var(--cielo-claro);
            border: 1px solid var(--cielo);
            color: var(--tinta);
        }

        .campo { margin-bottom: 18px; }

        .campo__fila {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 6px;
        }

        .campo__etiqueta {
            font-size: 14px;
            font-weight: 500;
        }

        .campo__control { position: relative; }

        .campo__entrada {
            display: block;
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid var(--linea);
            border-radius: 10px;
            background: #fff;
            color: var(--texto);
            font: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .campo__entrada--con-boton { padding-right: 92px; }

        .campo__entrada:hover { border-color: #9FB3CF; }

        .campo__entrada:focus {
            outline: none;
            border-color: var(--tinta);
            box-shadow: 0 0 0 3px rgba(111, 160, 220, .38);
        }

        .campo__entrada.is-invalid { border-color: var(--rosa); }

        .ver {
            position: absolute;
            top: 6px;
            right: 6px;
            height: 36px;
            padding: 0 10px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--tinta);
            font: inherit;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }

        .ver:hover { background: var(--cielo-claro); }

        .recordar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 2px 0 24px;
            font-size: 15px;
            cursor: pointer;
        }

        .recordar input {
            width: 18px;
            height: 18px;
            margin: 0;
            accent-color: var(--tinta);
        }

        .boton {
            display: block;
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 10px;
            background: var(--tinta);
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s ease;
        }

        .boton:hover { background: var(--tinta-clara); }

        .boton[aria-busy="true"] { opacity: .75; cursor: progress; }

        .enlace {
            color: var(--tinta);
            font-size: 14px;
            font-weight: 500;
            text-underline-offset: 3px;
        }

        .ver:focus-visible,
        .boton:focus-visible,
        .enlace:focus-visible,
        .recordar input:focus-visible {
            outline: 2px solid var(--rosa);
            outline-offset: 2px;
        }

        .panel__nota {
            margin: 28px 0 0;
            padding-top: 20px;
            border-top: 1px solid #E3EAF3;
            color: var(--texto-suave);
            font-size: 14px;
        }

        .panel__nota + .panel__nota {
            margin-top: 10px;
            padding-top: 0;
            border-top: 0;
        }

        /* ---------- Tableta y celular: la escena pasa arriba ---------- */

        @media (max-width: 900px) {
            .acceso {
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: auto 1fr;
            }

            .escena { padding: 20px 22px 24px; }

            .escena__sobre { padding: 4px 0 10px; }

            .escena__sobre svg {
                width: 100%;
                max-height: min(190px, 25vh);
            }

            .escena__titulo {
                margin: 0;
                font-size: 24px;
            }

            .escena__texto { display: none; }

            .panel {
                justify-content: flex-start;
                padding: 28px 22px 36px;
            }

            .panel h1 { font-size: 24px; }

            .panel__intro { margin-bottom: 22px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sobre__tarjeta { animation: none; }
            .campo__entrada, .boton { transition: none; }
        }
    </style>
</head>
<body>
    <div class="acceso">

        {{-- Escena: una invitación con nombre propio saliendo de su sobre --}}
        <section class="escena">
            <div class="marca">
                <svg viewBox="0 0 64 64" aria-hidden="true">
                    <circle cx="32" cy="32" r="30" fill="#CE4F74"/>
                    <path d="M32 47C32 47 17 37.5 17 27.5C17 22.3 21 18.5 25.6 18.5C28.3 18.5 30.7 19.9 32 22C33.3 19.9 35.7 18.5 38.4 18.5C43 18.5 47 22.3 47 27.5C47 37.5 32 47 32 47Z" fill="#FBE3EA"/>
                </svg>
                EventosApp
            </div>

            <div class="escena__sobre" aria-hidden="true">
                <svg viewBox="0 0 520 430" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="forro" width="14" height="14" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                            <rect width="14" height="14" fill="#E9A7BB"/>
                            <circle cx="7" cy="7" r="1.5" fill="#FBE9EE"/>
                        </pattern>
                        <filter id="sombra-suelo" x="-20%" y="-200%" width="140%" height="500%">
                            <feGaussianBlur stdDeviation="9"/>
                        </filter>
                        <filter id="sombra-tarjeta" x="-10%" y="-10%" width="120%" height="125%">
                            <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#0B1430" flood-opacity=".28"/>
                        </filter>
                    </defs>

                    {{-- Confeti de papel --}}
                    <rect x="88" y="96" width="11" height="11" rx="2" fill="#C8A45A" transform="rotate(22 93 101)"/>
                    <circle cx="434" cy="88" r="5.5" fill="#CFE4F8"/>
                    <rect x="458" y="140" width="14" height="6" rx="2" fill="#CE4F74" transform="rotate(-28 465 143)"/>
                    <circle cx="52" cy="176" r="4" fill="#E9A7BB"/>
                    <rect x="484" y="236" width="9" height="9" rx="2" fill="#CFE4F8" transform="rotate(14 488 240)"/>
                    <rect x="22" y="262" width="13" height="5" rx="2" fill="#C8A45A" transform="rotate(38 28 264)"/>
                    <circle cx="494" cy="318" r="3.5" fill="#C8A45A"/>
                    <circle cx="150" cy="44" r="3" fill="#FFFFFF" opacity=".7"/>
                    <rect x="372" y="34" width="9" height="9" rx="2" fill="#E9A7BB" transform="rotate(30 376 38)"/>

                    {{-- Sombra en el piso --}}
                    <ellipse cx="260" cy="399" rx="184" ry="11" fill="#060C1F" opacity=".34" filter="url(#sombra-suelo)"/>

                    {{-- Interior del sobre y solapa abierta, con forro --}}
                    <rect x="60" y="170" width="400" height="220" rx="6" fill="#B4CFEC"/>
                    <path d="M60 172 L249 68 Q260 62 271 68 L460 172 Z" fill="url(#forro)"/>

                    {{-- Tarjeta de invitación --}}
                    <g class="sobre__tarjeta" filter="url(#sombra-tarjeta)">
                        <rect x="96" y="86" width="328" height="236" rx="5" fill="#FFFFFF"/>
                        <rect x="106" y="96" width="308" height="216" rx="2" fill="none" stroke="#C8A45A" stroke-width=".9"/>
                        <text x="260" y="134" text-anchor="middle" font-family="Figtree, Inter, system-ui, sans-serif" font-size="13.5" fill="#55657F">Para Ana y Luis</text>
                        <text x="260" y="176" text-anchor="middle" font-family="Lora, 'Crimson Text', Georgia, serif" font-style="italic" font-weight="500" font-size="36" fill="#17264D">Están invitados</text>
                        <line x1="214" y1="195" x2="248" y2="195" stroke="#C8A45A" stroke-width="1"/>
                        <line x1="272" y1="195" x2="306" y2="195" stroke="#C8A45A" stroke-width="1"/>
                        <path d="M260 200C260 200 254.5 196.5 254.5 192.9C254.5 191 256 189.6 257.7 189.6C258.7 189.6 259.5 190.1 260 190.9C260.5 190.1 261.3 189.6 262.3 189.6C264 189.6 265.5 191 265.5 192.9C265.5 196.5 260 200 260 200Z" fill="#CE4F74"/>
                        <text x="260" y="222" text-anchor="middle" font-family="Figtree, Inter, system-ui, sans-serif" font-size="13.5" fill="#55657F">Sábado 14 de marzo, 3:00 p. m.</text>
                    </g>

                    {{-- Frente del sobre --}}
                    <path d="M60 170 L260 294 L460 170 L460 384 Q460 390 454 390 L66 390 Q60 390 60 384 Z" fill="#CFE4F8"/>
                    <path d="M63 388 L260 256 L457 388 Z" fill="#DDECFB"/>
                    <path d="M63 388 L260 256 L457 388" fill="none" stroke="#B4CFEC" stroke-width="1.4" stroke-linejoin="round"/>

                    {{-- Sello de lacre --}}
                    <path d="M260 243C268 242 277 245 283 251C289 257 291 266 290 274C289 283 283 291 275 295C267 299 257 300 249 297C241 294 234 287 231 279C228 270 229 261 234 254C240 247 250 244 260 243Z" fill="#CE4F74"/>
                    <circle cx="260" cy="271" r="19" fill="none" stroke="#B23A5F" stroke-width="1.6"/>
                    <path d="M260 281C260 281 250.5 275 250.5 268.7C250.5 265.4 253 263 255.9 263C257.6 263 259.2 263.9 260 265.2C260.8 263.9 262.4 263 264.1 263C267 263 269.5 265.4 269.5 268.7C269.5 275 260 281 260 281Z" fill="#FBE3EA"/>
                </svg>
            </div>

            <p class="escena__titulo">Cada invitación,<br>con nombre propio.</p>
            <p class="escena__texto">Envía invitaciones personales por WhatsApp, recibe las confirmaciones y organiza la lista de regalos.</p>
        </section>

        {{-- Formulario --}}
        <main class="panel">
            <div class="panel__caja">
                <h1>Inicia sesión</h1>
                <p class="panel__intro">Entra para administrar tus eventos, invitados y regalos.</p>

                @if ($errors->any())
                    <div class="aviso aviso--error" role="alert">{{ $errors->first() }}</div>
                @endif

                @if (session('status'))
                    <div class="aviso aviso--ok" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="formulario-acceso">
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
                            <button type="button" class="ver" id="ver-clave" aria-pressed="false" aria-controls="password">Mostrar</button>
                        </div>
                    </div>

                    <label class="recordar" for="remember_me">
                        <input type="checkbox" name="remember" id="remember_me">
                        Mantener la sesión iniciada
                    </label>

                    <button type="submit" class="boton" id="boton-acceso">Iniciar sesión</button>
                </form>

                <p class="panel__nota">¿Recibiste una invitación? Ábrela desde el enlace que te llegó por WhatsApp; no necesitas cuenta.</p>

                @if (Route::has('register'))
                    <p class="panel__nota">¿No tienes cuenta? <a class="enlace" href="{{ route('register') }}">Regístrate</a></p>
                @endif
            </div>
        </main>
    </div>

    <script>
        (function () {
            var clave = document.getElementById('password');
            var ver = document.getElementById('ver-clave');
            var formulario = document.getElementById('formulario-acceso');
            var boton = document.getElementById('boton-acceso');

            // Mostrar u ocultar la contraseña
            ver.addEventListener('click', function () {
                var mostrar = clave.type === 'password';
                clave.type = mostrar ? 'text' : 'password';
                ver.textContent = mostrar ? 'Ocultar' : 'Mostrar';
                ver.setAttribute('aria-pressed', String(mostrar));
                clave.focus();
            });

            // Evita el doble envío mientras responde el servidor
            formulario.addEventListener('submit', function () {
                boton.setAttribute('aria-busy', 'true');
                boton.textContent = 'Iniciando sesión…';
            });
        })();
    </script>
</body>
</html>
