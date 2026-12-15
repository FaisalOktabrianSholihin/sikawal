<?php

/*
|--------------------------------------------------------------------------
| UI Kit: nama aplikasi, warna brand, menu sidebar, dan teks panel login
|--------------------------------------------------------------------------
*/

return [
    'name'    => 'SIKAWAL',
    'tagline' => 'Sistem Kontrol Wilayah',
    'version' => 'v1.0',
    'icon'    => 'map-pin-check',
    'font'    => 'Plus Jakarta Sans',
    'accent'  => 'brand',            // pasangan gradient tombol/avatar (nama warna Tailwind)

    // Berkas logo di folder public/
    'logo' => [
        'penuh' => 'images/logo-sikawal.png',  // simbol + tulisan
        'mark'  => 'images/logo-mark.png',     // simbol dengan lingkaran
        'pin'   => 'images/logo-pin.png',      // pin saja, untuk ukuran kecil
    ],

    // Diambil dari logo: hijau tua (800), hijau (500). Hijau muda ada di 'lime'.
    'brand' => [
        50 => '#f1f9ef', 100 => '#dff1da', 200 => '#bfe3b7', 300 => '#92ce87', 400 => '#62b557',
        500 => '#3a9f36', 600 => '#27802a', 700 => '#1f6728', 800 => '#185726', 900 => '#12431e', 950 => '#0a2c13',
    ],
    'lime' => '#80b441',

    'user' => [
        'role' => 'peran_label',
        'sub'  => 'regu',
        'sub_default' => '',
    ],

    // 'can' dicocokkan dengan daftar izin per peran di config/sikawal.php
    'menu' => [
        ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => ['dashboard'], 'can' => 'pantau'],

        ['type' => 'label', 'label' => 'Pengawasan', 'can' => 'pantau'],
        ['label' => 'Log Patroli', 'icon' => 'footprints', 'route' => 'patroli.index', 'active' => ['patroli.*'], 'can' => 'pantau'],
        ['label' => 'Temuan', 'icon' => 'siren', 'route' => 'temuan.index', 'active' => ['temuan.*'], 'can' => 'temuan'],
        ['label' => 'Laporan', 'icon' => 'file-chart-column', 'route' => 'laporan.index', 'active' => ['laporan.*'], 'can' => 'laporan'],

        ['type' => 'label', 'label' => 'Master data', 'can' => 'master'],
        ['label' => 'Titik Patroli & QR', 'icon' => 'qr-code', 'route' => 'titik.index', 'active' => ['titik.*'], 'can' => 'master'],
        ['label' => 'Pengguna', 'icon' => 'users', 'route' => 'pengguna.index', 'active' => ['pengguna.*'], 'can' => 'master'],
        ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'pengaturan.index', 'active' => ['pengaturan.*'], 'can' => 'master'],
    ],

    // Panel kanan halaman login
    'hero' => [
        'title' => 'Setiap titik dicek,<br>setiap shift tercatat.',
        'text'  => 'Satpam memindai QR di lokasi, Danru memantau saat itu juga, dan laporan bulanan siap untuk audit.',
        'chips' => [
            ['icon' => 'shield-check', 'label' => 'Pos Gerbang Utama', 'pos' => 'right:-74px;top:44px'],
            ['icon' => 'warehouse', 'label' => 'Gudang Bahan Baku', 'pos' => 'left:-150px;top:84px'],
            ['icon' => 'droplets', 'label' => 'Area IPAL', 'pos' => 'right:-50px;bottom:72px'],
            ['icon' => 'zap', 'label' => 'Ruang Panel Listrik', 'pos' => 'left:-70px;bottom:26px'],
        ],
    ],
];
