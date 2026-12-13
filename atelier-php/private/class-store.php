<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use InvalidArgumentException;
use PDO;
use RuntimeException;

require_once __DIR__ . '/class-db.php';

const STUDENT_TOKEN_LIFETIME = 12 * 60 * 60;
const LOGIN_WINDOW_SECONDS = 15 * 60;
const DUMMY_BCRYPT_HASH = '$2y$12$S3yYCpcQXMSfLVpInL4GoeSd/XoLtbyFRvI9Gr8IK.04liSS1npiG';
const DUMMY_ARGON_HASH = '$argon2id$v=19$m=19456,t=2,p=1$ehnHA/LkXUxYpsqFoeJHBQ$gXmjyj626l8Wne7SiPss9EBUaTDtpV1X64P20w1fBuc';

final class LoginThrottled extends RuntimeException
{
    public function __construct(public int $retryAfter)
    {
        parent::__construct('Trop de tentatives de connexion. Réessaie dans quelques minutes.');
    }
}

function normalizeUsername(string $username): string
{
    return strtolower(trim($username));
}

function validUsername(string $username): bool
{
    return preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/', $username) === 1;
}

function accountDetails(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'username' => $row['username'],
        'name' => $row['name'],
        'role' => $row['role'],
    ];
}

function getUser(PDO $db, int $id): ?array
{
    $query = $db->prepare('SELECT id, username, name, role FROM accounts WHERE id = ?');
    $query->execute([$id]);
    $row = $query->fetch();
    return $row === false ? null : accountDetails($row);
}

function listStudents(PDO $db): array
{
    return array_map(
        'AtelierPhp\Classroom\accountDetails',
        $db->query("SELECT id, username, name, role FROM accounts WHERE role = 'student' ORDER BY LOWER(name), username")
            ->fetchAll()
    );
}

function listProgress(PDO $db): array
{
    $progress = [];
    foreach ($db->query('SELECT user_id, exercise_id, passed, total, success, attempts, updated_at FROM progress') as $row) {
        $progress[(int) $row['user_id']][$row['exercise_id']] = [
            'passed' => $row['passed'] === null ? null : (int) $row['passed'],
            'total' => $row['total'] === null ? null : (int) $row['total'],
            'success' => (bool) $row['success'],
            'attempts' => (int) $row['attempts'],
            'updatedAt' => $row['updated_at'],
        ];
    }
    return $progress;
}

function lessonCompleted(PDO $db, int $userId, string $chapterId): bool
{
    ensureLessonTable($db);
    $query = $db->prepare('SELECT 1 FROM lesson_completions WHERE user_id = ? AND chapter_id = ?');
    $query->execute([$userId, $chapterId]);
    return $query->fetchColumn() !== false;
}

function completeLesson(PDO $db, int $userId, string $chapterId): void
{
    ensureLessonTable($db);
    $query = $db->prepare(<<<'SQL'
        INSERT INTO lesson_completions (user_id, chapter_id) VALUES (?, ?)
        ON CONFLICT(user_id, chapter_id) DO NOTHING
        SQL);
    $query->execute([$userId, $chapterId]);
}

function generatedPassword(): string
{
    return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
}

function hashPassword(string $password): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 19 * 1024, 'time_cost' => 2]);
    }

    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function storeAccount(PDO $db, string $username, string $name, string $role, string $password): array
{
    $username = normalizeUsername($username);
    $name = trim($name);
    if (!validUsername($username)) {
        throw new InvalidArgumentException('L’identifiant doit comporter de 3 à 64 caractères. Utilise des lettres sans accent, des chiffres, des points, des tirets ou des tirets bas et commence par une lettre ou un chiffre.');
    }
    if (preg_match('/\A[^\p{C}]{1,80}\z/u', $name) !== 1) {
        throw new InvalidArgumentException('Renseigne un nom de 1 à 80 caractères.');
    }

    $insert = <<<'SQL'
        INSERT INTO accounts (username, name, role, password_hash) VALUES (?, ?, ?, ?)
        ON CONFLICT(username) DO NOTHING
        SQL;
    $postgres = isPostgres($db);
    $query = $db->prepare($postgres ? $insert . ' RETURNING id' : $insert);
    $query->execute([$username, $name, $role, hashPassword($password)]);
    if ($query->rowCount() === 0) {
        throw new InvalidArgumentException('Cet identifiant est déjà utilisé.');
    }
    $id = $postgres ? $query->fetchColumn() : $db->lastInsertId();
    return ['id' => (int) $id, 'username' => $username, 'name' => $name, 'role' => $role];
}

function createAccount(PDO $db, string $username, string $name, string $role): array
{
    $password = generatedPassword();
    return ['user' => storeAccount($db, $username, $name, $role, $password), 'password' => $password];
}

function bootstrapAdmin(PDO $db, string $username, string $name): array
{
    return storeTransaction($db, static function () use ($db, $username, $name): array {
        if (isPostgres($db)) {
            $db->query("SELECT pg_advisory_xact_lock(hashtext('atelier_php.bootstrap_admin'))")->closeCursor();
        }
        if ($db->query("SELECT 1 FROM accounts WHERE role = 'admin' LIMIT 1")->fetchColumn() !== false) {
            throw new InvalidArgumentException('La classe possède déjà un compte administrateur.');
        }
        return createAccount($db, $username, $name, 'admin');
    });
}

function createStudent(PDO $db, string $username, string $name): array
{
    return createAccount($db, $username, $name, 'student');
}

function registerStudent(PDO $db, string $username, string $name, string $password): array
{
    $peer = $_SERVER['REMOTE_ADDR'] ?? 'local';
    consumeAttemptBuckets($db, ['signup:' . hash('sha256', $peer) => 100]);

    if (strlen($password) > 72 || preg_match('/\A[^\x00\r\n]{15,}\z/u', $password) !== 1) {
        throw new InvalidArgumentException('Choisis un mot de passe de 15 caractères minimum et de 72 octets maximum.');
    }

    return storeAccount($db, $username, $name, 'student', $password);
}

function accountLoginBucket(string $role, string $username): string
{
    return 'account:' . hash('sha256', $role . '/' . $username);
}

function resetStudentPassword(PDO $db, int $id): string
{
    $password = generatedPassword();
    $passwordHash = hashPassword($password);
    storeTransaction($db, static function () use ($db, $id, $passwordHash): void {
        $account = getUser($db, $id);
        if (($account['role'] ?? null) !== 'student') {
            throw new InvalidArgumentException('Compte élève introuvable.');
        }
        $passwordUpdate = $db->prepare('UPDATE accounts SET password_hash = ? WHERE id = ?');
        $passwordUpdate->execute([$passwordHash, $id]);
        $tokens = $db->prepare('DELETE FROM student_tokens WHERE user_id = ?');
        $tokens->execute([$id]);
        $attempts = $db->prepare('DELETE FROM login_attempts WHERE bucket = ?');
        $attempts->execute([accountLoginBucket('student', $account['username'])]);
    });
    return $password;
}

function consumeAttemptBuckets(PDO $db, array $buckets): int
{
    $now = time();
    $period = intdiv($now, LOGIN_WINDOW_SECONDS);
    storeTransaction($db, static function () use ($db, $now, $period, $buckets): void {
        $cleanup = $db->prepare('DELETE FROM login_attempts WHERE period < ?');
        $cleanup->execute([$period]);
        $increment = $db->prepare(<<<'SQL'
            INSERT INTO login_attempts (bucket, period, attempts) VALUES (?, ?, 1)
            ON CONFLICT(bucket, period) DO UPDATE SET attempts = login_attempts.attempts + 1
            WHERE login_attempts.attempts < ?
            SQL);
        foreach ($buckets as $bucket => $maxAttempts) {
            $increment->execute([$bucket, $period, $maxAttempts]);
            if ($increment->rowCount() === 0) {
                throw new LoginThrottled(($period + 1) * LOGIN_WINDOW_SECONDS - $now);
            }
        }
    });
    return $period;
}

function verifyCredentials(PDO $db, string $username, string $password, string $role): ?array
{
    $username = normalizeUsername($username);
    $peer = $_SERVER['REMOTE_ADDR'] ?? 'local';
    $buckets = [
        accountLoginBucket($role, validUsername($username) ? $username : '?') => 8,
        'peer:' . hash('sha256', $role . '/' . $peer) => 100,
    ];
    $period = consumeAttemptBuckets($db, $buckets);

    $query = $db->prepare('SELECT id, username, name, role, password_hash FROM accounts WHERE username = ? AND role = ?');
    $query->execute([$username, $role]);
    $row = $query->fetch();
    $query->closeCursor();
    $validPassword = strlen($password) <= 72 && !str_contains($password, "\0");
    $dummyHash = defined('PASSWORD_ARGON2ID') ? DUMMY_ARGON_HASH : DUMMY_BCRYPT_HASH;
    $matched = password_verify($validPassword ? $password : '', $row['password_hash'] ?? $dummyHash);
    if (!$validPassword || !$matched || $row === false) {
        return null;
    }

    $decrement = $db->prepare('UPDATE login_attempts SET attempts = attempts - 1 WHERE bucket = ? AND period = ? AND attempts > 0');
    foreach (array_keys($buckets) as $bucket) {
        $decrement->execute([$bucket, $period]);
    }
    return $row;
}

function authenticate(PDO $db, string $username, string $password, string $role): ?array
{
    $account = verifyCredentials($db, $username, $password, $role);
    return $account === null ? null : accountDetails($account);
}

function loginStudent(PDO $db, string $username, string $password): ?array
{
    $account = verifyCredentials($db, $username, $password, 'student');
    if ($account === null) {
        return null;
    }

    $token = bin2hex(random_bytes(32));
    $now = time();
    $cleanup = $db->prepare('DELETE FROM student_tokens WHERE expires_at <= ?');
    $cleanup->execute([$now]);
    $insert = <<<'SQL'
        INSERT INTO student_tokens (token_hash, user_id, expires_at)
        SELECT ?, id, ? FROM accounts WHERE id = ? AND password_hash = ? AND role = 'student'
        SQL;
    $query = $db->prepare(isPostgres($db) ? $insert . ' FOR UPDATE' : $insert);
    $query->execute([hash('sha256', $token), $now + STUDENT_TOKEN_LIFETIME, $account['id'], $account['password_hash']]);
    return $query->rowCount() === 1 ? ['user' => accountDetails($account), 'token' => $token] : null;
}

function logoutStudent(PDO $db, string $token): void
{
    $query = $db->prepare('DELETE FROM student_tokens WHERE token_hash = ?');
    $query->execute([hash('sha256', $token)]);
}

function validStudentToken(PDO $db, string $token): bool
{
    $query = $db->prepare('SELECT 1 FROM student_tokens WHERE token_hash = ? AND expires_at > ?');
    $query->execute([hash('sha256', $token), time()]);
    return $query->fetchColumn() !== false;
}

function saveProgress(PDO $db, string $token, string $exercise, ?int $passed, ?int $total, bool $success): bool
{
    $select = <<<'SQL'
        INSERT INTO progress (user_id, exercise_id, passed, total, success, attempts, updated_at)
        SELECT accounts.id, ?, ?, ?, ?, 1, ?
        FROM student_tokens JOIN accounts ON accounts.id = student_tokens.user_id
        WHERE token_hash = ? AND expires_at > ? AND accounts.role = 'student'
        SQL;
    $update = <<<'SQL'
        ON CONFLICT(user_id, exercise_id) DO UPDATE SET
            passed = excluded.passed,
            total = excluded.total,
            success = excluded.success,
            attempts = progress.attempts + 1,
            updated_at = excluded.updated_at
        SQL;
    $lock = isPostgres($db) ? ' FOR KEY SHARE OF student_tokens' : '';
    $query = $db->prepare($select . $lock . "\n" . $update);
    $query->execute([$exercise, $passed, $total, (int) $success, gmdate('Y-m-d\TH:i:s\Z'), hash('sha256', $token), time()]);
    return $query->rowCount() === 1;
}
