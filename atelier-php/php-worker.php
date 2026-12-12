<?php

declare(strict_types=1);

use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\Classroom\classRequestOrigin;
use function AtelierPhp\localOrigin;

require_once __DIR__ . '/private/class-mode.php';

try {
    $mode = classMode();
    $online = classOnline();
    if (($mode === 'central' && !$online) || !is_file(__DIR__ . '/assets/runtime/php-worker.js')) {
        http_response_code(404);
        exit;
    }
} catch (RuntimeException) {
    http_response_code(503);
    exit;
}

$origin = classRequestOrigin();
$allowed = $online ? centralTransportAllowed() : localOrigin() !== null;
if ($origin === null || !$allowed) {
    http_response_code(403);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$directory = trim(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$segments = $directory === '' ? [] : explode('/', $directory);
$segments = array_map(static fn (string $segment): string => rawurlencode(rawurldecode($segment)), $segments);
$assetPath = $origin . '/' . implode('/', [...$segments, 'assets', 'runtime']) . '/';

header('Content-Type: text/javascript; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; script-src $assetPath 'wasm-unsafe-eval'; connect-src $assetPath; worker-src 'none'; base-uri 'none'");
if ($method === 'GET') {
    echo 'import "./assets/runtime/php-worker.js";';
}
