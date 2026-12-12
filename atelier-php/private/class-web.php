<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use RuntimeException;

require_once __DIR__ . '/class-store.php';

function webStudentSession(): ?array
{
    startClassSession(true);
    $session = $_SESSION['browserStudent'] ?? null;
    if ($session === null) {
        return null;
    }

    if (!validStudentToken(classStore(), $session['token'])) {
        unset($_SESSION['browserStudent'], $_SESSION['atelierCsrf']);
        return null;
    }

    return $session;
}

function webStudentLogin(string $username, string $password): bool
{
    startClassSession(true);
    $db = classStore();
    $session = loginStudent($db, $username, $password);
    if ($session === null) {
        return false;
    }
    if (!session_regenerate_id(true)) {
        logoutStudent($db, $session['token']);
        throw new RuntimeException('Impossible d’ouvrir la session élève.');
    }

    $_SESSION['browserStudent'] = $session;
    unset($_SESSION['atelierCsrf']);
    return true;
}

function webStudentLogout(): void
{
    startClassSession(true);
    $token = $_SESSION['browserStudent']['token'] ?? null;
    unset($_SESSION['browserStudent'], $_SESSION['atelierCsrf']);
    session_regenerate_id(true);
    session_write_close();
    if ($token !== null) {
        logoutStudent(classStore(), $token);
    }
}
