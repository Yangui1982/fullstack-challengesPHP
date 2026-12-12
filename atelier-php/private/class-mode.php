<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use RuntimeException;

require_once __DIR__ . '/runner-lib.php';

function classMode(): string
{
    $sqlite = trim((string) getenv('ATELIER_CLASS_DB')) !== '';
    $postgres = classPostgresUrl() !== '';
    $central = $sqlite || $postgres;
    $client = trim((string) getenv('ATELIER_CLASS_URL')) !== '';
    if ($sqlite && $postgres) {
        throw new RuntimeException('Configure une seule base de classe avec ATELIER_CLASS_DB ou DATABASE_URL.');
    }
    if ($central && $client) {
        throw new RuntimeException('Configure cette installation comme serveur de classe ou comme poste élève.');
    }
    if (classOnline() && !$central) {
        throw new RuntimeException('ATELIER_ONLINE=1 nécessite une base de classe configurée avec ATELIER_CLASS_DB ou DATABASE_URL.');
    }

    return $central ? 'central' : ($client ? 'client' : 'standalone');
}

function classPostgresUrl(): string
{
    return trim((string) getenv('DATABASE_URL'));
}

function classOnline(): bool
{
    return trim((string) getenv('ATELIER_ONLINE')) === '1';
}

function classHttps(): bool
{
    if (in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['1', 'on'], true)) {
        return true;
    }

    return getenv('ATELIER_TRUST_PROXY') === '1'
        && strtolower(trim($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function centralTransportAllowed(): bool
{
    return classHttps() || \AtelierPhp\localOrigin() !== null;
}

function classRequestOrigin(): ?string
{
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/\A(?:[a-z0-9][a-z0-9.-]*|\[[0-9a-f:.]+\])(?::[0-9]{1,5})?\z/', $host)) {
        return null;
    }

    $secure = classHttps();
    $host = preg_replace($secure ? '/:443\z/' : '/:80\z/', '', $host);
    return ($secure ? 'https://' : 'http://') . $host;
}

function classUrl(): string
{
    $url = trim((string) getenv('ATELIER_CLASS_URL'));
    $parts = parse_url($url);
    if ($parts === false || !isset($parts['scheme'], $parts['host'])
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        || filter_var($url, FILTER_VALIDATE_URL) === false) {
        throw new RuntimeException('ATELIER_CLASS_URL doit contenir l’adresse de l’atelier du serveur de classe.');
    }

    $scheme = strtolower($parts['scheme']);
    $host = strtolower($parts['host']);
    if ($scheme !== 'https'
        && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true))) {
        throw new RuntimeException('Utilise une adresse HTTPS pour joindre le serveur de classe.');
    }

    return rtrim($url, '/');
}

function classDbPath(): string
{
    $path = trim((string) getenv('ATELIER_CLASS_DB'));
    if (!preg_match('~\A(?:/|[A-Za-z]:[/\\\\])~', $path)) {
        throw new RuntimeException('ATELIER_CLASS_DB doit contenir le chemin absolu de la base de classe.');
    }

    $directory = realpath(dirname($path));
    if ($directory === false || !is_dir($directory)) {
        throw new RuntimeException('Crée d’abord le dossier destiné à la base de classe.');
    }

    $candidate = $directory . DIRECTORY_SEPARATOR . basename($path);
    $existing = realpath($candidate);
    if (is_link($candidate) || ($existing !== false && !is_file($existing))) {
        throw new RuntimeException('Choisis un fichier ordinaire pour la base de classe.');
    }

    $publicRoots = [dirname(__DIR__, 2), $_SERVER['DOCUMENT_ROOT'] ?? ''];
    foreach ($publicRoots as $root) {
        $public = $root === '' ? false : realpath($root);
        if ($public === false) {
            continue;
        }

        $prefix = rtrim($public, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $underPublicRoot = PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($candidate, $prefix, strlen($prefix)) === 0
            : str_starts_with($candidate, $prefix);
        if ($underPublicRoot) {
            throw new RuntimeException('Place la base de classe hors du dépôt et du dossier servi par Apache ou PHP.');
        }
    }

    return $candidate;
}

function startClassSession(bool $browserStudent = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $directory = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/'));
    $path = '/' . trim($directory, '/');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    $mode = classMode();
    $cookieName = $browserStudent ? 'atelier_eleve_web' : ($mode === 'central' ? 'atelier_prof' : 'atelier_eleve');
    if ($mode === 'central' && classPostgresUrl() !== '') {
        require_once __DIR__ . '/class-sessions.php';
        ini_set('session.gc_maxlifetime', (string) STUDENT_TOKEN_LIFETIME);
        session_set_save_handler(new ClassSessions(classStore()), true);
    }
    session_name($cookieName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $path === '/' ? '/' : $path . '/',
        'secure' => classHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Impossible d’ouvrir la session de l’atelier.');
    }
}

function classCsrf(): string
{
    startClassSession();
    return $_SESSION['atelierCsrf'] ??= bin2hex(random_bytes(32));
}

function classCsrfValid($token): bool
{
    return is_string($token) && hash_equals(classCsrf(), $token);
}
