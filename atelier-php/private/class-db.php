<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

require_once __DIR__ . '/class-mode.php';

function classStore(): PDO
{
    if (classMode() !== 'central') {
        throw new RuntimeException('Le suivi de classe doit être configuré sur le serveur central.');
    }

    $url = classPostgresUrl();
    $driver = $url === '' ? 'sqlite' : 'pgsql';
    if (!class_exists(PDO::class) || !in_array($driver, PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException("Active l’extension PHP pdo_$driver sur le serveur de classe.");
    }

    $path = $driver === 'sqlite' ? classDbPath() : '';
    $key = $driver . ':' . hash('sha256', $path . $url);
    static $activeKey = null;
    static $activeStore = null;
    if ($activeKey === $key) {
        return $activeStore;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if ($driver === 'pgsql') {
        $db = connectPostgres($url, $options);
        migratePostgres($db);
    } else {
        $previousMask = umask(0077);
        try {
            $db = new PDO('sqlite:' . $path, null, null, $options + [PDO::ATTR_TIMEOUT => 5]);
        } finally {
            umask($previousMask);
        }
        $db->exec('PRAGMA foreign_keys = ON');
        migrateSqlite($db);
    }

    $activeKey = $key;
    $activeStore = $db;
    return $db;
}

function connectPostgres(string $url, array $options): PDO
{
    $parts = parse_url($url);
    $scheme = $parts['scheme'] ?? '';
    $host = trim($parts['host'] ?? '', '[]');
    $database = rawurldecode(ltrim($parts['path'] ?? '', '/'));
    $port = $parts['port'] ?? 5432;
    $username = rawurldecode($parts['user'] ?? '');
    $password = rawurldecode($parts['pass'] ?? '');
    if (!in_array($scheme, ['postgres', 'postgresql'], true)
        || (!preg_match('/\A[a-z0-9._-]+\z/i', $host) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))
        || !preg_match('/\A[a-z0-9_.-]+\z/i', $database)
        || $port < 1 || $username === '' || str_contains($username . $password, "\0")) {
        throw new RuntimeException('DATABASE_URL doit contenir l’adresse de la base PostgreSQL.');
    }

    parse_str($parts['query'] ?? '', $parameters);
    $sslMode = $parameters['sslmode'] ?? 'require';
    if (!in_array($sslMode, ['require', 'verify-ca', 'verify-full'], true)) {
        throw new RuntimeException('Utilise une connexion TLS pour la base PostgreSQL.');
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=$sslMode;connect_timeout=5";
    try {
        return new PDO($dsn, $username, $password, $options);
    } catch (PDOException $error) {
        throw new RuntimeException('Impossible de se connecter à la base PostgreSQL. Vérifie DATABASE_URL.', 0, $error);
    }
}

function isPostgres(PDO $db): bool
{
    return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
}

function migrateSqlite(PDO $db): void
{
    $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
    if ($version > 1) {
        throw new RuntimeException('La base du suivi de classe a été créée par une version plus récente de l’atelier.');
    }
    if ($version === 0) {
        storeTransaction($db, static function () use ($db): void {
            createClassTables($db, 'INTEGER PRIMARY KEY', 'INTEGER');
            $db->exec('PRAGMA user_version = 1');
        });
    }
}

function migratePostgres(PDO $db): void
{
    $table = $db->query("SELECT to_regclass('atelier_class_schema')")->fetchColumn();
    if (!$table) {
        storeTransaction($db, static function () use ($db): void {
            // Serialize the initial schema creation across web processes and one-off commands.
            $db->query("SELECT pg_advisory_xact_lock(hashtext('atelier_php.class_schema'))")->closeCursor();
            $db->exec(<<<'SQL'
                CREATE TABLE IF NOT EXISTS atelier_class_schema (
                    version INTEGER PRIMARY KEY
                )
                SQL);
            if ($db->query('SELECT version FROM atelier_class_schema')->fetchColumn() !== false) {
                return;
            }

            createClassTables($db, 'BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY', 'BIGINT');
            $db->exec(<<<'SQL'
                CREATE UNIQUE INDEX IF NOT EXISTS accounts_single_admin ON accounts(role) WHERE role = 'admin';
                CREATE TABLE IF NOT EXISTS atelier_class_sessions (
                    id TEXT PRIMARY KEY,
                    payload TEXT NOT NULL,
                    expires_at BIGINT NOT NULL
                );
                CREATE INDEX IF NOT EXISTS atelier_class_sessions_expiry ON atelier_class_sessions(expires_at);
                INSERT INTO atelier_class_schema (version) VALUES (1);
                SQL);
        });
    }

    if ((int) $db->query('SELECT version FROM atelier_class_schema')->fetchColumn() !== 1) {
        throw new RuntimeException('La version de la base du suivi de classe est incompatible avec cet atelier.');
    }
}

function createClassTables(PDO $db, string $identity, string $integer): void
{
    $db->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS accounts (
            id $identity,
            username TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            role TEXT NOT NULL CHECK (role IN ('admin', 'student')),
            password_hash TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS student_tokens (
            token_hash TEXT PRIMARY KEY,
            user_id $integer NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
            expires_at $integer NOT NULL
        );
        CREATE INDEX IF NOT EXISTS student_tokens_user_id ON student_tokens(user_id);
        CREATE TABLE IF NOT EXISTS progress (
            user_id $integer NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
            exercise_id TEXT NOT NULL,
            passed INTEGER,
            total INTEGER,
            success INTEGER NOT NULL CHECK (success IN (0, 1)),
            attempts INTEGER NOT NULL,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (user_id, exercise_id)
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            bucket TEXT NOT NULL,
            period INTEGER NOT NULL,
            attempts INTEGER NOT NULL,
            PRIMARY KEY (bucket, period)
        );
        SQL);
}

function ensureLessonTable(PDO $db): void
{
    $postgres = isPostgres($db);
    $lookup = $postgres
        ? "SELECT to_regclass('lesson_completions')"
        : "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'lesson_completions'";
    if ($db->query($lookup)->fetchColumn()) {
        return;
    }

    // Keep this additive table independent of the original class schema version.
    storeTransaction($db, static function () use ($db, $postgres): void {
        if ($postgres) {
            $db->query("SELECT pg_advisory_xact_lock(hashtext('atelier_php.lesson_completions'))")->closeCursor();
        }
        $integer = $postgres ? 'BIGINT' : 'INTEGER';
        $db->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS lesson_completions (
                user_id $integer NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
                chapter_id TEXT NOT NULL,
                PRIMARY KEY (user_id, chapter_id)
            );
            SQL);
    });
}

function storeTransaction(PDO $db, callable $work): mixed
{
    $db->exec(isPostgres($db) ? 'BEGIN' : 'BEGIN IMMEDIATE');
    try {
        $result = $work();
        $db->exec('COMMIT');
        return $result;
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}
