<?php

return [
    'timeout' => (int) env('SATUSEHAT_TIMEOUT', 20),

    'endpoints' => [
        'staging' => [
            'auth' => env('SATUSEHAT_STAGING_AUTH_URL', 'https://api-satusehat-stg.dto.kemkes.go.id/oauth2/v1'),
            'fhir' => env('SATUSEHAT_STAGING_FHIR_URL', 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1'),
        ],
        'production' => [
            'auth' => env('SATUSEHAT_PRODUCTION_AUTH_URL', 'https://api-satusehat.kemkes.go.id/oauth2/v1'),
            'fhir' => env('SATUSEHAT_PRODUCTION_FHIR_URL', 'https://api-satusehat.kemkes.go.id/fhir-r4/v1'),
        ],
    ],

    'loinc' => [
        'systolic' => ['code' => '8480-6', 'display' => 'Systolic blood pressure', 'unit' => 'mmHg', 'ucum' => 'mm[Hg]'],
        'diastolic' => ['code' => '8462-4', 'display' => 'Diastolic blood pressure', 'unit' => 'mmHg', 'ucum' => 'mm[Hg]'],
        'heart_rate' => ['code' => '8867-4', 'display' => 'Heart rate', 'unit' => 'beats/minute', 'ucum' => '/min'],
        'respiratory_rate' => ['code' => '9279-1', 'display' => 'Respiratory rate', 'unit' => 'breaths/minute', 'ucum' => '/min'],
        'temperature' => ['code' => '8310-5', 'display' => 'Body temperature', 'unit' => 'Cel', 'ucum' => 'Cel'],
        'oxygen_saturation' => ['code' => '2708-6', 'display' => 'Oxygen saturation in Arterial blood', 'unit' => '%', 'ucum' => '%'],
        'weight' => ['code' => '29463-7', 'display' => 'Body weight', 'unit' => 'kg', 'ucum' => 'kg'],
        'height' => ['code' => '8302-2', 'display' => 'Body height', 'unit' => 'cm', 'ucum' => 'cm'],
        'bmi' => ['code' => '39156-5', 'display' => 'Body mass index (BMI)', 'unit' => 'kg/m2', 'ucum' => 'kg/m2'],
    ],
];
