<?php

declare(strict_types=1);

return [
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Administrador'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@control-tareas.local'),
        'password' => env('SEED_ADMIN_PASSWORD', 'Admin12345!'),
    ],

    'traffic_light' => [
        'green_min_percent' => 50,
        'orange_min_percent' => 20,
    ],
];
