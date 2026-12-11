<?php

require_once __DIR__ . '/../config/app.php';
// Daftar menu sidebar untuk setiap role.
// Satu sumber kebenaran: setiap halaman cukup memanggil menuForRole()
// lalu memakai hasilnya untuk menggambar menu (lihat includes/sidebar.php).

function menuForRole(string $role): array {
    $menus = [
        'admin' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',       'icon' => '&#x25A0;', 'url' => url('admin/dashboard.php')],
            ['key' => 'siswa',      'label' => 'Data Siswa',      'icon' => '&#x1F465;', 'url' => url('admin/siswa.php')],
            ['key' => 'jurusan',    'label' => 'Jurusan',        'icon' => '&#x1F4DA;', 'url' => url('admin/jurusan.php')],
            ['key' => 'verifikasi', 'label' => 'Verifikasi',     'icon' => '&#x2713;',  'url' => url('admin/verifikasi.php')],
            ['key' => 'laporan',    'label' => 'Laporan',        'icon' => '&#x1F4C8;', 'url' => url('admin/laporan.php')],
            ['key' => 'pengguna',   'label' => 'Manajemen Pengguna', 'icon' => '&#x1F464;', 'url' => url('admin/users/index.php')],
        ],
        'panitia' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',         'icon' => '&#x25A0;', 'url' => url('panitia/dashboard.php')],
            ['key' => 'pendaftaran', 'label' => 'Data Pendaftaran', 'icon' => '&#x1F465;', 'url' => url('panitia/pendaftaran.php')],
            ['key' => 'laporan',     'label' => 'Laporan',           'icon' => '&#x1F4C8;', 'url' => url('admin/laporan.php')],
        ],
        'verifikator' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',   'icon' => '&#x25A0;', 'url' => url('verifikator/dashboard.php')],
            ['key' => 'verifikasi', 'label' => 'Verifikasi', 'icon' => '&#x2713;',  'url' => url('admin/verifikasi.php')],
            ['key' => 'laporan',    'label' => 'Laporan',    'icon' => '&#x1F4C8;', 'url' => url('admin/laporan.php')],
        ],
        'siswa' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',    'icon' => '&#x25A0;', 'url' => url('siswa/dashboard.php')],
            ['key' => 'biodata',     'label' => 'Biodata',      'icon' => '&#x270D;', 'url' => url('siswa/biodata.php')],
            ['key' => 'pendaftaran', 'label' => 'Pendaftaran', 'icon' => '&#x270E;', 'url' => url('siswa/pendaftaran.php')],
            ['key' => 'status',      'label' => 'Status',      'icon' => '&#x25CE;', 'url' => url('siswa/status.php')],
            ['key' => 'foto',        'label' => 'Upload Foto', 'icon' => '&#x1F4F7;', 'url' => url('siswa/upload-foto.php')],
        ],
    ];

    return $menus[$role] ?? [];
}
