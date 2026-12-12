<?php

declare(strict_types=1);

use AtelierPhp\Classroom\ClassServiceException;
use AtelierPhp\Classroom\LoginThrottled;
use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classCsrf;
use function AtelierPhp\Classroom\classCsrfValid;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\Classroom\classUrl;
use function AtelierPhp\Classroom\clientIdentity;
use function AtelierPhp\Classroom\clientLogin;
use function AtelierPhp\Classroom\clientLogout;
use function AtelierPhp\Classroom\webStudentLogin;
use function AtelierPhp\Classroom\webStudentLogout;
use function AtelierPhp\Classroom\webStudentSession;
use function AtelierPhp\localOrigin;

require_once __DIR__ . '/private/class-client.php';
require_once __DIR__ . '/private/runner-lib.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Content-Type: text/html; charset=UTF-8');

try {
    $mode = classMode();
    $browserRuntime = classOnline();
} catch (RuntimeException $error) {
    http_response_code(503);
    exit(loginEscape($error->getMessage()));
}

if (!$browserRuntime && $mode !== 'client') {
    http_response_code(404);
    exit('Espace élève indisponible.');
}

if ($browserRuntime && !centralTransportAllowed()) {
    http_response_code(403);
    exit('Ouvre l’atelier en HTTPS.');
}
if (!$browserRuntime && localOrigin() === null) {
    http_response_code(403);
    exit('Ouvre l’atelier sur ton poste avec localhost ou 127.0.0.1.');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Méthode non autorisée.');
}

try {
    if ($browserRuntime) {
        require_once __DIR__ . '/private/class-web.php';
        $identity = webStudentSession()['user'] ?? null;
    } else {
        classUrl();
        $identity = clientIdentity();
    }
} catch (RuntimeException $error) {
    http_response_code(503);
    if (!$browserRuntime) {
        exit(loginEscape($error->getMessage()));
    }
    error_log($error->getMessage());
    exit('La connexion est momentanément indisponible.');
}
$error = '';
$notice = '';
$username = '';

if ($method === 'POST') {
    if (!classCsrfValid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Le formulaire a expiré. Tu peux réessayer.';
    } elseif (($_POST['action'] ?? null) === 'logout') {
        $expiryConfirmed = true;
        try {
            if ($browserRuntime) {
                webStudentLogout();
            } else {
                clientLogout();
            }
        } catch (ClassServiceException $exception) {
            $expiryConfirmed = $exception->getCode() === 401;
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $expiryConfirmed = false;
        }
        header('Location: connexion.php?sortie=' . ($expiryConfirmed ? 'ok' : 'locale'), true, 303);
        exit;
    } elseif (($_POST['action'] ?? null) === 'login' && $identity === null) {
        $submittedUsername = $_POST['username'] ?? null;
        $password = $_POST['password'] ?? null;
        $username = is_string($submittedUsername) ? trim($submittedUsername) : '';
        if ($username === '' || strlen($username) > 80 || str_contains($username, "\0")
            || !is_string($password) || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            http_response_code(400);
            $error = 'Vérifie ton identifiant et ton mot de passe.';
        } else {
            try {
                if ($browserRuntime) {
                    if (!webStudentLogin($username, $password)) {
                        throw new ClassServiceException('Identifiant ou mot de passe incorrect.', 401);
                    }
                } else {
                    clientLogin($username, $password);
                }
                header('Location: atelier.php', true, 303);
                exit;
            } catch (ClassServiceException $exception) {
                $error = $exception->getMessage();
            } catch (LoginThrottled $exception) {
                http_response_code(429);
                header('Retry-After: ' . $exception->retryAfter);
                $error = $exception->getMessage();
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                http_response_code(503);
                $error = 'La connexion est momentanément indisponible.';
            }
        }
    } else {
        http_response_code(400);
        $error = 'Demande de connexion invalide.';
    }
} else {
    if ($identity !== null) {
        header('Location: atelier.php', true, 302);
        exit;
    }
    $notice = match (true) {
        ($_GET['sortie'] ?? null) === 'ok' => 'Tu es déconnecté.',
        ($_GET['sortie'] ?? null) === 'locale' => 'Tu es déconnecté de ce poste. Le serveur de classe n’a pas confirmé la fermeture.',
        ($_GET['session'] ?? null) === 'expiree' => 'Ta session a expiré. Connecte-toi à nouveau.',
        ($_GET['inscription'] ?? null) === 'ok' => 'Ton compte a été créé. Tu peux te connecter.',
        default => '',
    };
}

function loginEscape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Connexion élève · Atelier PHP</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <link rel="stylesheet" href="assets/connexion.css">
</head>
<body>
    <main class="student-login">
        <a href="index.php" class="brand brand-link" aria-label="Accueil de l’atelier PHP">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </a>
        <h1>Connexion élève</h1>
        <?php if ($error !== ''): ?>
            <p class="login-message login-error" role="alert"><?= loginEscape($error) ?></p>
        <?php elseif ($notice !== ''): ?>
            <p class="login-message" role="status"><?= loginEscape($notice) ?></p>
        <?php endif; ?>
        <?php if ($identity === null): ?>
            <p class="login-intro"><?= $browserRuntime ? 'Utilise ton identifiant et ton mot de passe pour retrouver tes exercices.' : 'Utilise l’identifiant et le mot de passe remis par ton enseignant.' ?></p>
            <form method="post" class="login-form">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf" value="<?= loginEscape(classCsrf()) ?>">
                <label for="username">Identifiant</label>
                <input id="username" name="username" value="<?= loginEscape($username) ?>" maxlength="80"
                    autocomplete="username" autocapitalize="off" spellcheck="false" required>
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required>
                <button class="button button-primary" type="submit">Se connecter</button>
            </form>
        <?php else: ?>
            <a href="atelier.php">Retour à l’atelier</a>
        <?php endif; ?>
        <?php if ($browserRuntime): ?>
            <p><a href="inscription.php">Créer un compte élève</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
