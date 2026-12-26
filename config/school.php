<?php

// Nilai awal. Tabel `settings` menimpa nilai ini, lihat App\Services\SchoolSettings.
return [
    'school' => [
        'name' => env('SCHOOL_NAME'),
        'npsn' => env('SCHOOL_NPSN'),
        'address' => env('SCHOOL_ADDRESS'),
        'phone' => env('SCHOOL_PHONE'),
    ],
    'modules' => [
        'attendance' => env('MODULE_ATTENDANCE', true),
        'billing' => env('MODULE_BILLING', true),
    ],
];
