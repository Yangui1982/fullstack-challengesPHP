<?php

declare(strict_types=1);

use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\localOrigin;

if (isset($_GET['consignes'])) {
    require __DIR__ . '/atelier.php';
    return;
}

require_once __DIR__ . '/private/class-mode.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

$message = null;
$mode = null;
$online = false;

try {
    $mode = classMode();
    $online = classOnline();
    if ($mode === 'central' && !centralTransportAllowed()) {
        http_response_code(403);
        $message = 'Ouvre le site en HTTPS pour accéder aux comptes de la classe.';
    } elseif ($mode === 'client' && localOrigin() === null) {
        http_response_code(403);
        $message = 'Ouvre l’atelier depuis ton poste avec localhost ou 127.0.0.1.';
    }
} catch (RuntimeException $error) {
    http_response_code(503);
    $message = $error->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="description" content="Atelier de programmation PHP et JavaScript pour le BTS SIO.">
    <title>Accueil · Atelier PHP</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <link rel="stylesheet" href="assets/accueil.css">
</head>
<body class="home-page">
    <header class="topbar home-topbar">
        <div class="brand">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </div>
        <span class="home-course">BTS SIO</span>
    </header>

    <main class="home-main" aria-labelledby="home-title">
        <div class="home-intro">
            <h1 id="home-title">Atelier de programmation</h1>
            <p>Les exercices de PHP et JavaScript, l’éditeur de code et le terminal sont réunis dans ton navigateur.</p>
        </div>

        <?php if ($message !== null): ?>
            <p class="home-message" role="alert"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="home-access">
                <?php if ($online || $mode === 'client'): ?>
                    <section class="home-card home-card-student" aria-labelledby="student-access">
                        <div class="home-card-icon home-icon-code" aria-hidden="true">{ }</div>
                        <h2 id="student-access">Élève</h2>
                        <p>Ouvre tes exercices, teste ton code et retrouve ta progression.</p>
                        <div class="home-actions">
                            <a class="button button-primary" href="connexion.php">Connexion élève</a>
                            <?php if ($online): ?>
                                <a class="button button-quiet" href="inscription.php">Créer un compte</a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($mode === 'central'): ?>
                    <section class="home-card" aria-labelledby="teacher-access">
                        <div class="home-card-icon home-icon-progress" aria-hidden="true"><span></span><span></span><span></span></div>
                        <h2 id="teacher-access">Enseignant</h2>
                        <p>Consulte l’avancement des élèves et les résultats des exercices.</p>
                        <div class="home-actions">
                            <a class="button button-quiet" href="classe.php">Connexion enseignant</a>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($mode === 'standalone'): ?>
                    <section class="home-card home-card-student" aria-labelledby="local-access">
                        <div class="home-card-icon home-icon-code" aria-hidden="true">{ }</div>
                        <h2 id="local-access">Atelier local</h2>
                        <p>Ouvre les exercices sur ce poste. Les comptes et le suivi de classe sont disponibles en mode en ligne.</p>
                        <div class="home-actions">
                            <a class="button button-primary" href="atelier.php">Ouvrir l’atelier local</a>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
