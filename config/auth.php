<?php

use App\Models\Mahasiswa;
use App\Models\Petugas;
use App\Models\User;

return [
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'mahasiswa'),
    ],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        // 10.080 menit = 7 hari.
        'mahasiswa' => ['driver' => 'session', 'provider' => 'mahasiswa', 'remember' => 10080],
        'petugas' => ['driver' => 'session', 'provider' => 'petugas'],
        'super_admin' => [
            'driver' => 'session',
            'provider' => 'super_admins',
            'remember' => 10080,
        ],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => env('AUTH_MODEL', User::class)],
        'mahasiswa' => ['driver' => 'eloquent', 'model' => Mahasiswa::class],
        'petugas' => ['driver' => 'eloquent', 'model' => Petugas::class],
        'super_admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\SuperAdmin::class,
        ],
    ],

    'passwords' => [
        'mahasiswa' => ['provider' => 'mahasiswa', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
        'petugas' => ['provider' => 'petugas', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
        'users' => ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
