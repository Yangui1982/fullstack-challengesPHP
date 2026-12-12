<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use JsonException;
use RuntimeException;

require_once __DIR__ . '/class-mode.php';

final class ClassServiceException extends RuntimeException
{
}

function classRequest(string $action, array $data = [], ?string $token = null): array
{
    if (!function_exists('curl_init')) {
        throw new ClassServiceException('Active l’extension PHP cURL sur ton serveur local.');
    }

    try {
        $body = json_encode(['action' => $action] + $data, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new ClassServiceException('La demande contient du texte illisible.', 400, $error);
    }
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $connection = curl_init(classUrl() . '/class-api.php');
    if ($connection === false) {
        throw new ClassServiceException('Impossible de joindre le serveur de classe.');
    }

    $response = '';
    $options = [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$response): int {
            $length = strlen($chunk);
            if (strlen($response) + $length > 16384) {
                return 0;
            }
            $response .= $chunk;
            return $length;
        },
    ];
    if (defined('CURLOPT_PROTOCOLS_STR')) {
        $options[CURLOPT_PROTOCOLS_STR] = 'HTTP,HTTPS';
    } else {
        $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
    }

    if (!curl_setopt_array($connection, $options) || curl_exec($connection) !== true) {
        throw new ClassServiceException('Impossible de joindre le serveur de classe. Vérifie ta connexion.');
    }

    $status = (int) curl_getinfo($connection, CURLINFO_RESPONSE_CODE);
    if ($status !== 200) {
        $message = match ($status) {
            400 => 'La classe a refusé la demande.',
            401 => $action === 'login'
                ? 'Identifiant ou mot de passe incorrect.'
                : 'Ta session de classe a expiré. Connecte-toi à nouveau.',
            403 => 'L’accès au serveur de classe a été refusé.',
            404 => 'Le service de classe est introuvable.',
            429 => 'Trop de tentatives. Réessaie dans quelques minutes.',
            default => 'Le serveur de classe est indisponible.',
        };
        throw new ClassServiceException($message, $status);
    }

    $result = json_decode($response, true, 16);
    if (!is_array($result)) {
        throw new ClassServiceException('Le serveur de classe a renvoyé une réponse illisible.');
    }

    return $result;
}

function clientLogin(string $username, string $password): void
{
    $result = classRequest('login', ['username' => $username, 'password' => $password]);
    $user = $result['user'] ?? null;
    $token = $result['token'] ?? null;

    if (!is_array($user) || !is_int($user['id'] ?? null) || $user['id'] < 1
        || !is_string($user['username'] ?? null) || !is_string($user['name'] ?? null)
        || ($user['role'] ?? null) !== 'student'
        || !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        throw new ClassServiceException('Le serveur de classe a renvoyé une session invalide.');
    }

    startClassSession();
    if (!session_regenerate_id(true)) {
        throw new ClassServiceException('Impossible de démarrer la session élève sur ce poste.');
    }
    unset($_SESSION['atelierCsrf']);

    $_SESSION['classroomStudent'] = [
        'classUrl' => classUrl(),
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'name' => $user['name'],
            'role' => $user['role'],
        ],
        'token' => $token,
    ];
}

function clientSession(): ?array
{
    startClassSession();
    $session = $_SESSION['classroomStudent'] ?? null;
    if ($session === null) {
        return null;
    }
    if (($session['classUrl'] ?? null) !== classUrl()) {
        unset($_SESSION['classroomStudent']);
        return null;
    }

    return $session;
}

function clientIdentity(): ?array
{
    return clientSession()['user'] ?? null;
}

function clientForgetSession(?string $token = null): void
{
    $session = clientSession();
    if ($session !== null && ($token === null || hash_equals($session['token'], $token))) {
        unset($_SESSION['classroomStudent'], $_SESSION['atelierCsrf']);
        session_regenerate_id(true);
    }
}

function clientLogout(): void
{
    $session = clientSession();
    if ($session === null) {
        return;
    }

    $token = $session['token'];
    clientForgetSession($token);
    session_write_close();
    classRequest('logout', token: $token);
}

function clientReportProgress(array $session, string $exercise, ?int $passed, ?int $total, bool $success): void
{
    $result = classRequest('progress', [
        'exercise' => $exercise,
        'passed' => $passed,
        'total' => $total,
        'success' => $success,
    ], $session['token']);
    if (($result['ok'] ?? null) !== true) {
        throw new ClassServiceException('Le serveur de classe n’a pas confirmé le résultat.');
    }
}
