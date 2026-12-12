<?php

declare(strict_types=1);

use AtelierPhp\Classroom\LoginThrottled;
use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classCsrf;
use function AtelierPhp\Classroom\classCsrfValid;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\Classroom\classStore;
use function AtelierPhp\Classroom\registerStudent;
use function AtelierPhp\Classroom\webStudentLogin;
use function AtelierPhp\Classroom\webStudentSession;

require_once __DIR__ . '/private/class-web.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Content-Type: text/html; charset=UTF-8');

try {
    classMode();
    if (!classOnline()) {
        http_response_code(404);
        exit('L’inscription est disponible en mode classe en ligne.');
    }
    if (!centralTransportAllowed()) {
        http_response_code(403);
        exit('Ouvre la page d’inscription en HTTPS.');
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        exit('Méthode non autorisée.');
    }
    if (webStudentSession() !== null) {
        header('Location: atelier.php', true, 303);
        exit;
    }
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('L’inscription est momentanément indisponible.');
}

$name = '';
$username = '';
$error = '';
if ($method === 'POST') {
    if (!classCsrfValid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Le formulaire a expiré. Tu peux réessayer.';
    } else {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;

        if (!is_string($password) || !is_string($confirmation) || $password !== $confirmation) {
            http_response_code(422);
            $error = 'Les deux mots de passe doivent être identiques.';
        } else {
            try {
                registerStudent(classStore(), $username, $name, $password);

                $destination = 'connexion.php?inscription=ok';
                try {
                    if (webStudentLogin($username, $password)) {
                        $destination = 'atelier.php';
                    }
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                }
                header('Location: ' . $destination, true, 303);
                exit;
            } catch (LoginThrottled $exception) {
                http_response_code(429);
                header('Retry-After: ' . $exception->retryAfter);
                $error = 'Trop de tentatives d’inscription. Réessaie dans quelques minutes.';
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                $error = $exception->getMessage();
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                http_response_code(503);
                $error = 'L’inscription est momentanément indisponible.';
            }
        }
    }
}

function registrationEscape(string $text): string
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
    <title>Créer un compte élève · Atelier PHP</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <link rel="stylesheet" href="assets/connexion.css">
</head>
<body>
    <main class="student-login">
        <a href="index.php" class="brand brand-link" aria-label="Accueil de l’atelier PHP">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </a>
        <h1>Créer un compte élève</h1>
        <p class="login-intro">Ton compte permet à ton enseignant de suivre les résultats de tes exercices.</p>
        <?php if ($error !== ''): ?>
            <p class="login-message login-error" role="alert"><?= registrationEscape($error) ?></p>
        <?php endif; ?>
        <form method="post" class="login-form">
            <input type="hidden" name="csrf" value="<?= registrationEscape(classCsrf()) ?>">
            <label for="name">Prénom et nom</label>
            <input id="name" name="name" value="<?= registrationEscape(strlen($name) <= 320 ? $name : '') ?>"
                maxlength="80" autocomplete="name" required>
            <label for="username">Identifiant</label>
            <input id="username" name="username" value="<?= registrationEscape(strlen($username) <= 64 ? $username : '') ?>"
                minlength="3" maxlength="64" autocomplete="username" autocapitalize="off" spellcheck="false" required>
            <label for="password">Mot de passe (15 caractères minimum)</label>
            <input id="password" name="password" type="password" minlength="15" maxlength="72"
                autocomplete="new-password" required>
            <label for="password-confirmation">Confirme le mot de passe</label>
            <input id="password-confirmation" name="password_confirmation" type="password" minlength="15" maxlength="72"
                autocomplete="new-password" required>
            <button class="button button-primary" type="submit">Créer mon compte</button>
        </form>
        <p>Déjà inscrit ? <a href="connexion.php">Connecte-toi</a>.</p>
        <p><a href="index.php">Retour à l’accueil</a></p>
    </main>
</body>
</html>
