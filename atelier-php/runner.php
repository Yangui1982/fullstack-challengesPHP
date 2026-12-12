<?php

declare(strict_types=1);

use const AtelierPhp\MAX_INPUT_BYTES;
use const AtelierPhp\MAX_SOURCE_BYTES;
use AtelierPhp\Classroom\ClassServiceException;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\clientForgetSession;
use function AtelierPhp\Classroom\clientReportProgress;
use function AtelierPhp\Classroom\clientSession;
use function AtelierPhp\cliBinary;
use function AtelierPhp\exerciseHasDirectory;
use function AtelierPhp\localOrigin;
use function AtelierPhp\runExercise;
use function AtelierPhp\runnerUnavailableReason;

require_once __DIR__ . '/private/class-mode.php';

function respond(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    $mode = classMode();
} catch (RuntimeException $error) {
    respond(['error' => $error->getMessage()], 503);
}
if ($mode === 'central') {
    respond(['error' => 'Le serveur de classe reçoit les résultats des tests exécutés sur les postes élèves.'], 403);
}

$origin = localOrigin();
if ($origin === null || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
    respond(['error' => 'Exécution réservée à l’atelier ouvert sur cette machine.'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(['error' => 'Cette commande doit être envoyée avec POST.'], 405);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/json') {
    respond(['error' => 'Format de requête invalide.'], 415);
}

$unavailable = runnerUnavailableReason();
if ($unavailable !== null) {
    respond(['error' => $unavailable], 503);
}

$maxBodyBytes = 1024 * 1024;
$body = file_get_contents('php://input', false, null, 0, $maxBodyBytes + 1);
if ($body === false || strlen($body) > $maxBodyBytes) {
    respond(['error' => 'La requête est trop volumineuse.'], 413);
}

$request = json_decode($body, false, 16);
if (!is_object($request) || !is_string($request->exercise ?? null) || !is_string($request->command ?? null)) {
    respond(['error' => 'La requête doit indiquer un exercice et une commande.'], 400);
}

try {
    $studentSession = null;
    if ($mode === 'client') {
        require_once __DIR__ . '/private/class-client.php';
        $studentSession = clientSession();
        session_write_close();
        if ($studentSession === null) {
            respond(['error' => 'Reconnecte-toi pour exécuter ton code.', 'signInRequired' => true], 401);
        }
    }

    $curriculum = require __DIR__ . '/curriculum.php';
    $exercise = $curriculum[$request->exercise] ?? null;
    if ($exercise === null) {
        respond(['error' => 'Exercice inconnu.'], 404);
    }
    if ($exercise['language'] !== 'php') {
        respond(['error' => 'Cet exercice JavaScript se lance dans le navigateur.'], 400);
    }

    $cwd = property_exists($request, 'cwd') ? $request->cwd : '';
    if (!is_string($cwd) || !exerciseHasDirectory($exercise, $cwd)) {
        respond(['error' => 'Ce dossier ne fait pas partie de l’exercice.'], 400);
    }

    $command = $request->command;
    $demo = $exercise['demo'];
    $isDemo = $demo !== null && $command === 'php ' . $demo['file'];
    if (!$isDemo && !in_array($command, ['php --version', 'php tests.php'], true)) {
        respond(['error' => 'Commande indisponible pour cet exercice.'], 400);
    }

    $input = $request->input ?? '';
    if (!is_string($input) || strlen($input) > MAX_INPUT_BYTES) {
        respond(['error' => 'La saisie du programme doit être un texte de 8 Kio maximum.'], 400);
    }
    $input = $isDemo && $demo['interactive'] ? $input : '';

    $files = [];
    if ($command !== 'php --version') {
        $submitted = $request->files ?? null;
        if (!is_object($submitted) || count(get_object_vars($submitted)) !== count($exercise['files'])) {
            respond(['error' => 'Envoie les fichiers modifiables de l’exercice.'], 400);
        }

        foreach ($exercise['files'] as $file => $starterCode) {
            $source = $submitted->{$file} ?? null;
            if (!is_string($source) || strlen($source) > MAX_SOURCE_BYTES) {
                respond(['error' => 'Fichier manquant ou trop volumineux : ' . $file], 400);
            }
            $files[$file] = $source;
        }
    }

    ignore_user_abort(true);
    $result = runExercise(cliBinary(), $exercise, $command, $files, $input, $cwd);
    if ($studentSession !== null && $command === 'php tests.php') {
        try {
            clientReportProgress(
                $studentSession,
                $exercise['id'],
                $result['summary']['passed'] ?? null,
                $result['summary']['total'] ?? null,
                $result['exitCode'] === 0
            );
        } catch (ClassServiceException $error) {
            if ($error->getCode() === 401) {
                clientForgetSession($studentSession['token']);
                $result['signInRequired'] = true;
                $result['syncWarning'] = 'Résultat calculé. Reconnecte-toi puis relance les tests pour l’envoyer.';
            } else {
                $result['syncWarning'] = 'Résultat calculé. Le suivi de classe est indisponible. Relance les tests pour réessayer.';
            }
        }
    }
    respond($result);
} catch (RuntimeException $error) {
    respond(['error' => $error->getMessage()], 500);
} catch (Throwable $error) {
    error_log((string) $error);
    respond(['error' => 'Une erreur empêche l’exécution du programme.'], 500);
}
