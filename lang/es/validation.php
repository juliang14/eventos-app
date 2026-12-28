<?php

// Solo los mensajes de los formularios de acceso (correo y contraseña).
// Las demás reglas siguen saliendo del idioma de respaldo (inglés).
return [
    'custom' => [
        'email' => [
            'required' => 'Escribe tu correo.',
            'email' => 'Escribe un correo válido.',
        ],
        'password' => [
            'required' => 'Escribe una contraseña.',
            'confirmed' => 'Las dos contraseñas no coinciden.',
            'min' => 'La contraseña debe tener al menos :min caracteres.',
        ],
    ],
];
