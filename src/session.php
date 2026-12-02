<?php
/** Manajemen sesi & proteksi halaman (pengganti NextAuth + middleware). */

declare(strict_types=1);

namespace App;

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Pada beberapa instalasi XAMPP, C:\\xampp\\tmp tidak dapat ditulis oleh PHP.
        // Gunakan folder runtime aplikasi sebagai fallback agar session API tetap konsisten.
        $savePath = trim((string)ini_get('session.save_path'));
        $savePathParts = array_values(array_filter(array_map('trim', explode(';', $savePath))));
        $currentPath = $savePathParts ? (string)end($savePathParts) : '';
        $usable = $currentPath !== '' && is_dir($currentPath) && is_writable($currentPath);
        if (!$usable) {
            $fallback = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.runtime' . DIRECTORY_SEPARATOR . 'sessions';
            if (!is_dir($fallback)) @mkdir($fallback, 0700, true);
            if (is_dir($fallback) && is_writable($fallback)) {
                @chmod($fallback, 0700);
                session_save_path($fallback);
            }
        }

        ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'secure' => APP_ENV === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/** Token CSRF acak yang terikat pada sesi login. */
function csrfToken(): string
{
    startSession();
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token']) || strlen($_SESSION['_csrf_token']) < 32) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/** Tolak request perubahan state yang tidak membawa token dari sesi yang sama. */
function requireCsrfToken(): void
{
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) return;
    $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? post('_csrf', ''));
    $expected = csrfToken();
    if ($provided !== '' && hash_equals($expected, $provided)) return;
    if (str_starts_with((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) jsonError('Permintaan ditolak: token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 403);
    http_response_code(403);
    exit('Permintaan ditolak: token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
}

function loginAttemptKey(string $username): string
{
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    return hash('sha256', $ip . "\0" . strtolower(trim($username)));
}

function loginAttemptsLimited(string $username): bool
{
    $st = pdo()->prepare('SELECT COUNT(*) FROM login_attempts WHERE keyHash=? AND attemptedAt >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $st->execute([loginAttemptKey($username)]);
    return (int)$st->fetchColumn() >= 10;
}

function recordFailedLogin(string $username): void
{
    $pdo = pdo();
    $pdo->prepare('INSERT INTO login_attempts (keyHash,attemptedAt) VALUES (?,NOW())')->execute([loginAttemptKey($username)]);
    if (random_int(1, 100) === 1) $pdo->exec('DELETE FROM login_attempts WHERE attemptedAt < DATE_SUB(NOW(), INTERVAL 2 DAY)');
}

function clearFailedLogins(string $username): void
{
    $st = pdo()->prepare('DELETE FROM login_attempts WHERE keyHash=?');
    $st->execute([loginAttemptKey($username)]);
}

/** Data user yang sedang login, atau null. */
function currentUser(): ?array
{
    startSession();
    $u = $_SESSION['user'] ?? null;
    if (!is_array($u) || empty($u['id'])) return null;
    return $u;
}

/** Login: simpan user ke sesi (regenerasi id mencegah fixation). */
function loginUser(array $user): void
{
    startSession();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int)$user['id'],
        'username'   => (string)$user['username'],
        'name'       => (string)($user['nama'] ?? $user['username']),
        'role'       => (string)$user['role'],
        'employeeId' => isset($user['employeeId']) && $user['employeeId'] !== null ? (int)$user['employeeId'] : null,
        'pimpinanId' => isset($user['pimpinanId']) && $user['pimpinanId'] !== null ? (int)$user['pimpinanId'] : null,
    ];
}

/** Logout: kosongkan sesi. */
function logoutUser(): void
{
    startSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Apakah user login adalah Sekretaris (PIMPINAN dengan jabatan Sekretaris). */
function adalahSekretaris(array $user): bool
{
    if (($user['role'] ?? '') !== 'PIMPINAN' || empty($user['pimpinanId'])) return false;
    static $cache = [];
    $pid = (int)$user['pimpinanId'];
    if (!array_key_exists($pid, $cache)) {
        try {
            $st = pdo()->prepare('SELECT jabatan FROM pimpinan WHERE id=?');
            $st->execute([$pid]);
            $jab = strtolower(trim((string)($st->fetchColumn() ?: '')));
            $cache[$pid] = str_contains($jab, 'sekretaris');
        } catch (\Throwable) {
            $cache[$pid] = false;
        }
    }
    return $cache[$pid];
}

/**
 * Apakah user boleh memakai alur pegawai (ajukan/riwayat/jatah/kalender/profil + API-nya).
 * PEGAWAI/PEJABAT boleh; Sekretaris juga boleh (sambil tetap menjadi pimpinan).
 */
function bolehAlurPegawai(array $user): bool
{
    if (in_array($user['role'] ?? '', ['PEGAWAI', 'PEJABAT'], true)) return true;
    return adalahSekretaris($user);
}

/**
 * Wajib login. Belum login -> /login.php?callbackUrl=...
 * $role: 'ADMIN' | 'PEGAWAI' | 'PIMPINAN' | 'PEJABAT' | null (bebas).
 * Role salah -> dilempar ke dashboard yang benar.
 */
function requireLogin(?string $role = null): array
{
    $user = currentUser();
    if (!$user) {
        $cb = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login.php?callbackUrl=' . urlencode($cb));
    }
    if ($role && !in_array($user['role'], ['ADMIN','PEGAWAI','PIMPINAN','PEJABAT'])) {
        redirect(dashboardUrl($user));
    }
    // PEJABAT memakai alur dan halaman pegawai, tetapi tetap role database yang terpisah.
    // Sekretaris (PIMPINAN) juga boleh memakai alur pegawai untuk mengajukan cuti.
    if (($user['role'] ?? '') === 'ADMIN') return $user;
    if ($role === 'PEGAWAI' && bolehAlurPegawai($user)) return $user;
    if ($role && $user['role'] !== $role) {
        redirect(dashboardUrl($user));
    }
    return $user;
}

/** Untuk API: 401 bila belum login. */
function requireApiUser(): array
{
    $user = currentUser();
    if (!$user) jsonError('Tidak terautentikasi. Silakan login.', 401);
    requireCsrfToken();
    return $user;
}

/** Untuk API: 403 bila bukan admin. */
function requireApiAdmin(array $user): void
{
    if ($user['role'] !== 'ADMIN') jsonError('Akses ditolak. Hanya admin.', 403);
}

/** URL dashboard sesuai role. */
function dashboardUrl(array $user): string
{
    if (($user['role'] ?? '') === 'ADMIN') return '/admin/';
    if (($user['role'] ?? '') === 'PIMPINAN') return '/pimpinan/';
    if (($user['role'] ?? '') === 'PEJABAT') return '/pegawai/';
    return '/pegawai/';
}
