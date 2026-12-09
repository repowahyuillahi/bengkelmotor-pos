<?php
// Router untuk server bawaan PHP:  php -S 127.0.0.1:8788 router.php
// - /api/* diteruskan ke app.php
// - file statis yang benar-benar ada dan berekstensi aman disajikan
// - / menuju index.html, /landing dan /landing.html menuju landing.html
//
// KEAMANAN: path dinormalkan lebih dulu (segmen "." dan ".." dilipat,
// %XX didekode) sebelum pemeriksaan apa pun. Tanpa normalisasi, alamat
// seperti /./data/a3motor.sqlite lolos dari cek awalan "/data/" dan
// server bawaan PHP menyajikan file database apa adanya (sudah pernah
// terbukti). Setelah normalisasi, folder data/ selalu tertolak, dan
// hanya ekstensi statis yang dikenal yang boleh disajikan.
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($rawPath) || $rawPath === '') $rawPath = '/';
$path = urldecode($rawPath);

// Lipat segmen "." dan ".." (tidak bisa naik melebihi root).
$segments = [];
foreach (explode('/', $path) as $seg) {
    if ($seg === '' || $seg === '.') continue;
    if ($seg === '..') { array_pop($segments); continue; }
    $segments[] = $seg;
}
$path = '/' . implode('/', $segments);

if (str_starts_with($path, '/api/')) {
    define('A3_ENTRY', true);
    require __DIR__ . '/app.php';
    return true;
}

// Folder data/ (berisi database SQLite) tidak boleh diakses lewat web.
if ($path === '/data' || str_starts_with($path, '/data/')) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

if ($path === '/landing' || $path === '/landing.html') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/landing.html');
    return true;
}

if ($path === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    return true;
}

// File yang benar-benar ada: hanya ekstensi statis yang dikenal yang
// boleh disajikan. File PHP internal ditangani index.php/api.php atau
// ditolak; ekstensi lain (sqlite, htaccess, conf, md, zip, dll) ditolak.
$file = __DIR__ . $path;
if (is_file($file)) {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === 'php') {
        if ($path === '/index.php' || $path === '/api.php') return false;
        http_response_code(403);
        echo 'Forbidden';
        return true;
    }
    $staticOk = ['html', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico'];
    if (in_array($ext, $staticOk, true)) return false;
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Sisanya (rute SPA yang tidak dikenal) -> index.html
header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/index.html');
return true;
