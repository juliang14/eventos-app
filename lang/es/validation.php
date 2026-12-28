<?php

// Mensajes de validación en español para los formularios de la aplicación.
// :attribute se reemplaza por el nombre del campo (ver "attributes" al final).
return [
    'required' => 'Falta :attribute.',
    'string' => ':Attribute debe ser texto.',
    'integer' => ':Attribute debe ser un número entero.',
    'numeric' => ':Attribute debe ser un número.',
    'boolean' => ':Attribute debe ser sí o no.',
    'date' => ':Attribute no es una fecha válida.',
    'date_format' => ':Attribute no es una fecha válida.',
    'email' => ':Attribute no es un correo válido.',
    'lowercase' => ':Attribute debe ir en minúsculas.',
    'exists' => 'Elige :attribute de la lista.',
    'in' => ':Attribute no es una opción válida.',
    'unique' => ':Attribute ya está registrado.',
    'confirmed' => ':Attribute no coincide con su confirmación.',
    'current_password' => 'La contraseña no es correcta.',
    'array' => ':Attribute no tiene un formato válido.',
    'regex' => ':Attribute no tiene un formato válido.',
    'not_regex' => ':Attribute no tiene un formato válido.',
    'file' => ':Attribute debe ser un archivo.',
    'image' => ':Attribute debe ser una imagen.',
    'mimes' => ':Attribute debe ser un archivo de tipo :values.',
    'uploaded' => 'No se pudo subir :attribute.',
    'max' => [
        'string' => ':Attribute no puede tener más de :max caracteres.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'file' => ':Attribute no puede pesar más de :max KB.',
        'array' => ':Attribute no puede tener más de :max elementos.',
    ],
    'min' => [
        'string' => ':Attribute debe tener al menos :min caracteres.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'file' => ':Attribute debe pesar al menos :min KB.',
        'array' => ':Attribute debe tener al menos :min elementos.',
    ],

    // Mensajes propios de los formularios de acceso (correo y contraseña)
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

    // Cómo se nombra cada campo dentro de los mensajes
    'attributes' => [
        'title' => 'el nombre del evento',
        'event_date' => 'la fecha y hora',
        'location' => 'el lugar',
        'event_day' => 'la fecha',
        'moments' => 'el programa',
        'moments.*.name' => 'el nombre del momento',
        'moments.*.time' => 'la hora',
        'moments.*.date' => 'el día del momento',
        'moments.*.place' => 'el lugar',
        'moments.*.address' => 'la dirección',
        'description' => 'el mensaje de la invitación',
        'name' => 'el nombre',
        'phone' => 'el celular',
        'email' => 'el correo',
        'password' => 'la contraseña',
        'event_id' => 'el evento',
        'quantity' => 'la cantidad',
        'image' => 'la imagen',
        'file' => 'el archivo',
        'gift_mode' => 'la opción de regalos',
        'hosts' => 'los anfitriones',
        'hosts.*.name' => 'el nombre del anfitrión',
        'host_id' => 'el anfitrión',
        'media' => 'el adjunto',
        'channel' => 'el canal de envío',
    ],
];
