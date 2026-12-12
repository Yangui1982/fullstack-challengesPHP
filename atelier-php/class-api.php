<?php

declare(strict_types=1);

use AtelierPhp\Classroom\LoginThrottled;
use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classStore;
use function AtelierPhp\Classroom\loginStudent;
use function AtelierPhp\Classroom\logoutStudent;
use function AtelierPhp\Classroom\saveProgress;
use function AtelierPhp\Classroom\validStudentToken;

require_once __DIR__ . '/private/class-store.php';

function classResponse(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (classMode() !== 'central') {
        classResponse(['error' => 'Le suivi de classe est disponible sur le serveur central.'], 404);
    }

    if (!centralTransportAllowed()) {
        classResponse(['error' => 'La connexion au serveur de classe nécessite HTTPS.'], 403);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        classResponse(['error' => 'Cette opération doit être envoyée avec POST.'], 405);
    }

    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($contentType !== 'application/json') {
        classResponse(['error' => 'Format de requête invalide.'], 415);
    }

    $maxBodyBytes = 8192;
    $body = file_get_contents('php://input', false, null, 0, $maxBodyBytes + 1);
    if ($body === false || strlen($body) > $maxBodyBytes) {
        classResponse(['error' => 'La requête est trop volumineuse.'], 413);
    }

    $request = json_decode($body, false, 8);
    $action = $request->action ?? null;
    if (!in_array($action, ['login', 'progress', 'logout'], true)) {
        classResponse(['error' => 'Opération inconnue.'], 400);
    }

    if ($action === 'login') {
        if (!is_string($request->username ?? null) || !is_string($request->password ?? null)) {
            classResponse(['error' => 'Renseigne ton identifiant et ton mot de passe.'], 400);
        }

        $session = loginStudent(classStore(), $request->username, $request->password);
        if ($session === null) {
            classResponse(['error' => 'Identifiant ou mot de passe incorrect.'], 401);
        }
        classResponse($session);
    }

    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/\A(?i:Bearer) ([a-f0-9]{64})\z/', $authorization, $matches)) {
        classResponse(['error' => 'Connecte-toi à ton compte élève.'], 401);
    }
    $token = $matches[1];
    $db = classStore();

    if ($action === 'logout') {
        logoutStudent($db, $token);
        classResponse(['ok' => true]);
    }

    if (!validStudentToken($db, $token)) {
        classResponse(['error' => 'Ta session élève a expiré. Reconnecte-toi.'], 401);
    }

    $exerciseId = $request->exercise ?? null;
    $passed = $request->passed ?? null;
    $total = $request->total ?? null;
    $success = $request->success ?? null;
    if (!is_string($exerciseId) || !is_bool($success)
        || ($passed !== null && (!is_int($passed) || $passed < 0))
        || ($total !== null && (!is_int($total) || $total < 1))
        || ($passed !== null && ($total === null || $passed > $total))) {
        classResponse(['error' => 'Résultat de test invalide.'], 400);
    }

    $catalogue = require __DIR__ . '/curriculum.php';
    $exercise = $catalogue[$exerciseId] ?? null;
    if ($exercise === null) {
        classResponse(['error' => 'Exercice inconnu sur le serveur de classe.'], 404);
    }
    if ($total !== null && $total !== $exercise['testCount']) {
        classResponse(['error' => 'Le nombre de tests ne correspond pas à l’exercice du serveur de classe.'], 400);
    }

    if (!saveProgress($db, $token, $exerciseId, $passed, $total, $success)) {
        classResponse(['error' => 'Ta session élève a expiré. Reconnecte-toi.'], 401);
    }
    classResponse(['ok' => true]);
} catch (LoginThrottled $error) {
    header('Retry-After: ' . $error->retryAfter);
    classResponse(['error' => $error->getMessage()], 429);
} catch (Throwable $error) {
    error_log($error->getMessage());
    classResponse(['error' => 'Le serveur de classe est momentanément indisponible.'], 500);
}
