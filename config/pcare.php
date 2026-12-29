<?php

return [
    'timeout' => (int) env('PCARE_TIMEOUT', 20),

    'endpoints' => [
        'dev' => env('PCARE_DEV_URL', 'https://apijkn-dev.bpjs-kesehatan.go.id/pcare-rest-dev'),
        'production' => env('PCARE_PRODUCTION_URL', 'https://apijkn.bpjs-kesehatan.go.id/pcare-rest'),
    ],

    'default_app_code' => '095',
    'default_poli_code' => '001',
    'default_poli_name' => 'POLI UMUM',
];
