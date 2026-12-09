<?php
/**
 * Data Aplikasi Portal Jaringan PLN
 * Khusus aplikasi jaringan: Monitoring Jaringan dan SIMANTAP
 */

$json_file = __DIR__ . '/apps.json';

// 2 web jaringan utama: Monitoring Jaringan & SIMANTAP
$default_apps = [
    [
        'id'          => 'monitoring',
        'title'       => 'Monitoring Jaringan',
        'badge'       => '',
        'badge_color' => '',
        'url'         => 'monitoring.php',
        'target'      => '_self',
        'category'    => 'jaringan',
        'desc'        => 'Sistem Monitoring Gangguan Jaringan & Visualisasi Data Rekap',
        'image'       => 'assets/images/apps/monitoring.svg',
        'pinned'      => false
    ],
    [
        'id'          => 'simantap',
        'title'       => 'SIMANTAP',
        'badge'       => '',
        'badge_color' => '',
        'url'         => 'https://jaringanponorogo.com/simantap/login.php',
        'target'      => '_blank',
        'category'    => 'jaringan',
        'desc'        => 'Manajemen Data Tenaga Kerja & Personil Mitra/Outsourcing UP3 dan Unit Layanan',
        'image'       => 'assets/images/apps/simantap.svg',
        'pinned'      => false
    ],
    [
        'id'          => 'sigap',
        'title'       => 'SIGAP',
        'badge'       => '',
        'badge_color' => '',
        'url'         => 'https://jaringanponorogo.com/sigap/inspeksi/index.php',
        'target'      => '_blank',
        'category'    => 'jaringan',
        'desc'        => 'Sistem Informasi Gelar Alat & Perlengkapan (Form Gelar Alat & Inspeksi)',
        'image'       => 'assets/images/apps/sigap.svg',
        'pinned'      => false
    ]
];

// Simpan ke apps.json
file_put_contents($json_file, json_encode($default_apps, JSON_PRETTY_PRINT));
$apps = $default_apps;
