<?php
// Daftar menu sidebar untuk setiap role.
// Satu sumber kebenaran: setiap halaman cukup memanggil menuForRole()
// lalu memakai hasilnya untuk menggambar menu (lihat includes/sidebar.php).

function menuForRole(string $role): array {
    $menus = [
        'admin' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',       'icon' => '&#x25A0;', 'url' => '/ppdb-smk/admin/dashboard.php'],
            ['key' => 'siswa',      'label' => 'Data Siswa',      'icon' => '&#x1F465;', 'url' => '/ppdb-smk/admin/siswa.php'],
            ['key' => 'jurusan',    'label' => 'Jurusan',        'icon' => '&#x1F4DA;', 'url' => '/ppdb-smk/admin/jurusan.php'],
            ['key' => 'verifikasi', 'label' => 'Verifikasi',     'icon' => '&#x2713;',  'url' => '/ppdb-smk/admin/verifikasi.php'],
            ['key' => 'pengguna',   'label' => 'Manajemen Pengguna', 'icon' => '&#x1F464;', 'url' => '/ppdb-smk/admin/users/index.php'],
        ],
        'panitia' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',         'icon' => '&#x25A0;', 'url' => '/ppdb-smk/panitia/dashboard.php'],
            ['key' => 'pendaftaran', 'label' => 'Data Pendaftaran', 'icon' => '&#x1F465;', 'url' => '/ppdb-smk/panitia/pendaftaran.php'],
        ],
        'verifikator' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',   'icon' => '&#x25A0;', 'url' => '/ppdb-smk/verifikator/dashboard.php'],
            ['key' => 'verifikasi', 'label' => 'Verifikasi', 'icon' => '&#x2713;',  'url' => '/ppdb-smk/admin/verifikasi.php'],
        ],
        'siswa' => [
            ['key' => 'dashboard',   'label' => 'Dashboard',    'icon' => '&#x25A0;', 'url' => '/ppdb-smk/siswa/dashboard.php'],
            ['key' => 'biodata',     'label' => 'Biodata',      'icon' => '&#x270D;', 'url' => '/ppdb-smk/siswa/biodata.php'],
            ['key' => 'pendaftaran', 'label' => 'Pendaftaran', 'icon' => '&#x270E;', 'url' => '/ppdb-smk/siswa/pendaftaran.php'],
            ['key' => 'status',      'label' => 'Status',      'icon' => '&#x25CE;', 'url' => '/ppdb-smk/siswa/status.php'],
            ['key' => 'foto',        'label' => 'Upload Foto', 'icon' => '&#x1F4F7;', 'url' => '/ppdb-smk/siswa/upload-foto.php'],
        ],
    ];

    return $menus[$role] ?? [];
}
