<?php

declare(strict_types=1);

use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classCsrfValid;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\Classroom\classRequestOrigin;
use function AtelierPhp\Classroom\classStore;
use function AtelierPhp\Classroom\saveProgress;
use function AtelierPhp\Classroom\webStudentSession;

require_once __DIR__ . '/private/class-web.php';

function progressResponse(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (classMode() !== 'central' || !classOnline()) {
        progressResponse(['error' => 'Le suivi en ligne est indisponible.'], 404);
    }
    if (!centralTransportAllowed()) {
        progressResponse(['error' => 'Le suivi en ligne nécessite HTTPS.'], 403);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        progressResponse(['error' => 'Cette opération doit être envoyée avec POST.'], 405);
    }

    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($contentType !== 'application/json') {
        progressResponse(['error' => 'Format de requête invalide.'], 415);
    }
    $origin = classRequestOrigin();
    if ($origin === null || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
        progressResponse(['error' => 'Envoie le résultat depuis l’atelier.'], 403);
    }

    $session = webStudentSession();
    if ($session === null) {
        progressResponse(['error' => 'Ta session élève a expiré.', 'signInRequired' => true], 401);
    }
    if (!classCsrfValid($_SERVER['HTTP_X_ATELIER_CSRF'] ?? null)) {
        progressResponse(['error' => 'Recharge l’atelier avant de relancer les tests.'], 403);
    }
    session_write_close();

    $maxBodyBytes = 2048;
    $body = file_get_contents('php://input', false, null, 0, $maxBodyBytes + 1);
    if ($body === false || strlen($body) > $maxBodyBytes) {
        progressResponse(['error' => 'La requête est trop volumineuse.'], 413);
    }

    $request = json_decode($body, true, 4);
    $allowedFields = ['exercise', 'passed', 'total', 'success'];
    if (!is_array($request) || array_diff(array_keys($request), $allowedFields)) {
        progressResponse(['error' => 'Format de résultat invalide.'], 400);
    }
    $exerciseId = $request['exercise'] ?? null;
    $passed = $request['passed'] ?? null;
    $total = $request['total'] ?? null;
    $success = $request['success'] ?? null;
    if (!is_string($exerciseId) || !is_bool($success)
        || (($passed !== null || $total !== null)
            && (!is_int($passed) || !is_int($total) || $total < 1 || $passed < 0 || $passed > $total))) {
        progressResponse(['error' => 'Résultat de test invalide.'], 400);
    }

    $catalogue = require __DIR__ . '/curriculum.php';
    $exercise = $catalogue[$exerciseId] ?? null;
    if ($exercise === null) {
        progressResponse(['error' => 'Exercice inconnu sur le site.'], 404);
    }
    if ($total !== null && $total !== $exercise['testCount']) {
        progressResponse(['error' => 'Le nombre de tests ne correspond pas à cet exercice.'], 400);
    }

    if (!saveProgress(classStore(), $session['token'], $exerciseId, $passed, $total, $success)) {
        progressResponse(['error' => 'Ta session élève a expiré.', 'signInRequired' => true], 401);
    }
    progressResponse(['ok' => true]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    progressResponse(['error' => 'Le suivi de classe est momentanément indisponible.'], 500);
}
