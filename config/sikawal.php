<?php

return [
    /*
    | Mode demo: semua halaman memakai data contoh dari App\Support\DemoData dan login
    | memakai akun contoh. Otomatis mati bila APP_ENV=production.
    */
    'demo' => (bool) env('SIKAWAL_DEMO', env('APP_ENV', 'production') !== 'production'),
    'demo_password' => 'password',
    'demo_file' => storage_path('app/private/sikawal-demo.json'),

    'peran' => [
        'admin'  => ['label' => 'Super Admin / IT', 'beranda' => 'dashboard', 'izin' => ['pantau', 'temuan', 'laporan', 'master']],
        'danru'  => ['label' => 'Danru / Bagian Umum', 'beranda' => 'dashboard', 'izin' => ['pantau', 'temuan', 'laporan']],
        'satpam' => ['label' => 'Anggota Satpam', 'beranda' => 'petugas.beranda', 'izin' => ['patroli']],
    ],

    // Shift boleh dimulai sekian menit sebelum jamnya
    'toleransi_menit' => 30,

    // Setelah QR terbaca, formulir harus dikirim dalam sekian menit
    'batas_formulir_menit' => 15,

    'kategori' => ['Keamanan', 'Kelistrikan', 'Kebakaran', 'Fasilitas', 'Lingkungan', 'Lainnya'],

    'tingkat' => [
        'rendah' => ['label' => 'Rendah', 'warna' => 'slate'],
        'sedang' => ['label' => 'Sedang', 'warna' => 'amber'],
        'tinggi' => ['label' => 'Tinggi', 'warna' => 'rose'],
    ],

    'status_temuan' => [
        'baru'     => ['label' => 'Baru', 'warna' => 'rose', 'icon' => 'siren'],
        'diproses' => ['label' => 'Diproses', 'warna' => 'amber', 'icon' => 'wrench'],
        'selesai'  => ['label' => 'Selesai', 'warna' => 'emerald', 'icon' => 'circle-check'],
    ],

    'gps' => [
        'valid'     => ['label' => 'Di lokasi', 'warna' => 'emerald'],
        'luar'      => ['label' => 'Luar radius', 'warna' => 'amber'],
        'tidak_ada' => ['label' => 'Tanpa GPS', 'warna' => 'slate'],
    ],
];
