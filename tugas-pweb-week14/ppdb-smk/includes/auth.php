<?php
// Guard: semua halaman yang butuh session memanggil file ini di baris pertama.

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// Role dan hak akses (RBAC).

// Daftar role yang diizinkan pada aplikasi ini.
function allRoles(): array {
    return ['admin', 'panitia', 'verifikator', 'siswa'];
}

// Label role untuk ditampilkan di antarmuka.
function roleLabel(string $role): string {
    $labels = [
        'admin'       => 'Administrator',
        'panitia'     => 'Panitia',
        'verifikator' => 'Verifikator',
        'siswa'       => 'Siswa',
    ];
    return $labels[$role] ?? 'Tidak Diketahui';
}

// Halaman dashboard untuk setiap role.
function dashboardUrlFor(string $role): string {
    $map = [
        'admin'       => url('admin/dashboard.php'),
        'panitia'     => url('panitia/dashboard.php'),
        'verifikator' => url('verifikator/dashboard.php'),
        'siswa'       => url('siswa/dashboard.php'),
    ];
    return $map[$role] ?? url('');
}

function isLoggedIn(): bool {
    return isset($_SESSION['id_user']);
}

function requireLogin(?string $redirect = null): void {
    if (!isLoggedIn()) {
        header('Location: ' . ($redirect ?? url('auth/login.php')));
        exit;
    }
}

// Menolak akses: kirim HTTP 403 dan tampilkan halaman penjelasan.
function denyAccess(): void {
    http_response_code(403);
    require __DIR__ . '/403.php';
    exit;
}

// True bila pengguna yang login punya salah satu dari role yang diizinkan.
function hasRole(string ...$roles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    return in_array($_SESSION['role'] ?? '', $roles, true);
}

// Guard generik: dipakai di setiap halaman yang dilindungi.
function requireRole(string ...$roles): void {
    requireLogin();
    if (!hasRole(...$roles)) {
        denyAccess();
    }
}

// Wrapper tipis untuk menjaga kompatibilitas dengan halaman lama.
function requireAdmin(): void {
    requireRole('admin');
}

function requireSiswa(): void {
    requireRole('siswa');
}

function currentUser(): array {
    return [
        'id_user' => $_SESSION['id_user'] ?? null,
        'nama'    => $_SESSION['nama']    ?? '',
        'email'   => $_SESSION['email']   ?? '',
        'role'    => $_SESSION['role']    ?? '',
    ];
}

// Token CSRF: dibuat sekali per session, dirotasi setelah validasi.
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token        = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    // Token pada session wajib ada. Tanpa pemeriksaan ini, session yang
    // belum pernah menampilkan form akan menerima POST tanpa token.
    if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
    // Rotasi token setelah sukses.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flashSet(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}

function flashGet(string $key): string {
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}

