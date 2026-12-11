<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bidang Penempatan Default & Daftar Resmi
    |--------------------------------------------------------------------------
    */

    'default_bidang' => 'Bidang Aplikasi Informatika',

    'bidangs' => [
        'Bidang Aplikasi Informatika',
        'Bidang Informasi dan Komunikasi Publik',
        'Bidang Statistik, Persandian, dan Infrastruktur Teknologi Informasi dan Komunikasi',
        'Sekretariat',
    ],

    'instansi' => 'Dinas Komunikasi dan Informatika Kabupaten Banyumas',

    /*
    |--------------------------------------------------------------------------
    | Periode Masa PKL (Desember 2026 - April 2027)
    |--------------------------------------------------------------------------
    */

    'periode' => [
        '2026-12' => 'Desember 2026',
        '2027-01' => 'Januari 2027',
        '2027-02' => 'Februari 2027',
        '2027-03' => 'Maret 2027',
        '2027-04' => 'April 2027',
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Awal Akun Seeder
    |--------------------------------------------------------------------------
    */

    'seed_password' => env('PKL_SEED_PASSWORD', 'diskominfo123'),

];
