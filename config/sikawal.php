<?php

return [
    /*
    | Daftar izin (permission) per kelompok. Yang dicentang di menu Role & Permission disimpan
    | di tabel roles. Menambah izin baru: tulis di sini, lalu pakai middleware 'izin:kunci' di rute.
    */
    'izin' => [
        'Pemantauan' => [
            'dashboard.lihat' => ['Melihat dashboard', 'Progres shift berjalan dan ringkasan bulan ini'],
            'log.lihat' => ['Melihat log patroli', 'Semua scan, lengkap dengan lokasi dan foto'],
        ],
        'Temuan' => [
            'temuan.lihat' => ['Melihat temuan', 'Daftar temuan dan lonceng notifikasi'],
            'temuan.tindak' => ['Mencatat tindak lanjut', 'Mengubah status temuan sampai selesai'],
        ],
        'Laporan' => [
            'laporan.lihat' => ['Melihat laporan', 'Rekap per titik dan per petugas'],
            'laporan.ekspor' => ['Mengunduh PDF dan Excel', 'Termasuk lampiran log tiap scan'],
        ],
        'Master data' => [
            'titik.lihat' => ['Melihat titik dan mencetak QR', 'Siapa pun yang punya izin ini bisa melihat isi QR'],
            'titik.kelola' => ['Mengelola titik patroli', 'Menambah, mengubah, menonaktifkan, dan mengganti QR'],
            'pengguna.lihat' => ['Melihat pengguna', 'Daftar akun tanpa bisa mengubahnya'],
            'pengguna.kelola' => ['Mengelola pengguna', 'Menambah akun, mengganti password, menonaktifkan'],
            'role.kelola' => ['Mengelola role dan permission', 'Menentukan akses setiap role'],
            'pengaturan.kelola' => ['Mengubah pengaturan', 'Jam shift, aturan scan, dan identitas laporan'],
        ],
        'Lapangan' => [
            'patroli.scan' => ['Melakukan patroli', 'Memilih shift, memindai QR, dan melaporkan kondisi lewat HP'],
        ],
    ],

    // Izin di kiri otomatis menyertakan izin di kanan
    'izin_butuh' => [
        'temuan.tindak' => 'temuan.lihat', 'laporan.ekspor' => 'laporan.lihat',
        'titik.kelola' => 'titik.lihat', 'pengguna.kelola' => 'pengguna.lihat',
    ],

    // Role super punya semua izin kecuali ini, supaya admin tidak tercatat sebagai petugas patroli
    'izin_bukan_super' => ['patroli.scan'],

    // Halaman pertama setelah login: izin pertama yang dimiliki
    'beranda' => [
        'dashboard.lihat' => 'dashboard', 'patroli.scan' => 'petugas.beranda', 'log.lihat' => 'patroli.index', 'temuan.lihat' => 'temuan.index',
        'laporan.lihat' => 'laporan.index', 'titik.lihat' => 'titik.index', 'pengguna.lihat' => 'pengguna.index', 'role.kelola' => 'role.index', 'pengaturan.kelola' => 'pengaturan.index',
    ],

    // Shift boleh dimulai sekian menit sebelum jamnya, dan boleh diselesaikan sekian menit setelahnya
    'toleransi_menit' => 30,

    // Setelah QR terbaca, formulir harus dikirim dalam sekian menit
    'batas_formulir_menit' => 15,

    // Tombol "simulasi scan" untuk uji coba tanpa stiker QR. JANGAN dinyalakan saat sudah dipakai sungguhan.
    'simulasi' => (bool) env('SIKAWAL_SIMULASI', false),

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
