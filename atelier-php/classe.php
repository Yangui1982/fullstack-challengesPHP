<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

require_once __DIR__ . '/private/class-mode.php';
require_once __DIR__ . '/private/class-store.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

function dashboardText(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dashboardPost(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function dashboardRedirect(): void
{
    $chapter = $_GET['chapitre'] ?? null;
    $query = is_string($chapter) && $chapter !== '' ? '?chapitre=' . rawurlencode($chapter) : '';
    header('Location: classe.php' . $query, true, 303);
    exit;
}

function dashboardFail(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $message;
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    dashboardFail(405, 'Méthode non autorisée.');
}

try {
    if (classMode() !== 'central') {
        dashboardFail(404, 'Le tableau de suivi est disponible sur le serveur de classe.');
    }

    if (!centralTransportAllowed()) {
        dashboardFail(403, 'Ouvrez le tableau de suivi en HTTPS.');
    }

    startClassSession();
    $db = classStore();
    $adminId = $_SESSION['atelierAdminId'] ?? null;
    $admin = is_int($adminId) ? getUser($db, $adminId) : null;
    if (($admin['role'] ?? null) !== 'admin') {
        unset($_SESSION['atelierAdminId']);
        $admin = null;
    }
} catch (Throwable $error) {
    error_log('Atelier PHP · Classe : ' . $error->getMessage());
    dashboardFail(503, 'Le suivi de classe est indisponible. Vérifiez la configuration du serveur.');
}

$action = dashboardPost('action');
$errorMessage = '';
$issued = null;

if ($method === 'POST') {
    try {
        if (!classCsrfValid(dashboardPost('csrf'))) {
            http_response_code(403);
            $errorMessage = 'Ce formulaire a expiré. Réessayez.';
        } elseif ($action === 'login' && $admin === null) {
            $user = authenticate($db, dashboardPost('username'), dashboardPost('password'), 'admin');
            if ($user === null) {
                http_response_code(401);
                $errorMessage = 'Identifiant ou mot de passe incorrect.';
            } else {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Impossible de renouveler la session enseignant.');
                }
                $_SESSION = ['atelierAdminId' => (int) $user['id']];
                dashboardRedirect();
            }
        } elseif ($admin === null) {
            http_response_code(403);
            $errorMessage = 'Connectez-vous avec un compte enseignant.';
        } elseif ($action === 'logout') {
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Impossible de fermer la session enseignant.');
            }
            $_SESSION = [];
            header('Location: index.php', true, 303);
            exit;
        } elseif (in_array($action, ['create', 'reset'], true)) {
            // After a successful action, reloading the response must never regenerate a password.
            $nonce = $_SESSION['atelierAdminAccountAction'] ?? '';
            if ($nonce === '' || !hash_equals($nonce, dashboardPost('account_action'))) {
                http_response_code(409);
                $errorMessage = 'Ce formulaire a déjà été utilisé. Réessayez depuis le tableau de suivi.';
            } else {
                if ($action === 'create') {
                    $issued = createStudent($db, dashboardPost('username'), dashboardPost('name'));
                } else {
                    $studentId = filter_var(dashboardPost('student_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $student = $studentId === false ? null : getUser($db, $studentId);
                    if (($student['role'] ?? null) !== 'student') {
                        throw new InvalidArgumentException('Compte élève introuvable.');
                    }

                    $issued = ['user' => $student, 'password' => resetStudentPassword($db, $studentId)];
                }

                unset($_SESSION['atelierAdminAccountAction']);
            }
        } else {
            http_response_code(400);
            $errorMessage = 'Action inconnue.';
        }
    } catch (LoginThrottled $error) {
        header('Retry-After: ' . $error->retryAfter);
        http_response_code(429);
        $errorMessage = 'Trop de tentatives de connexion. Réessayez dans quelques minutes.';
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $errorMessage = $error->getMessage();
    } catch (Throwable $error) {
        error_log('Atelier PHP · Compte : ' . $error->getMessage());
        http_response_code(503);
        $errorMessage = 'Cette action est momentanément indisponible.';
    }
}

$csrf = classCsrf();
$chapter = '';
$chapters = [];
$students = [];
$results = [];
$visibleExercises = [];
$validated = 0;
$dashboardUnavailable = false;
$displayTimezone = new DateTimeZone('Europe/Paris');

if ($admin !== null) {
    $accountAction = $_SESSION['atelierAdminAccountAction'] ??= bin2hex(random_bytes(24));

    try {
        $catalogue = require __DIR__ . '/curriculum.php';
        foreach ($catalogue as $id => $exercise) {
            $group = $exercise['chapter'];
            $chapters[$group['id']]['title'] = $group['title'];
            $chapters[$group['id']]['exercises'][$id] = $exercise['title'];
        }

        $requestedChapter = $_GET['chapitre'] ?? null;
        $chapter = is_string($requestedChapter) && isset($chapters[$requestedChapter])
            ? $requestedChapter
            : (string) array_key_first($chapters);
        $visibleExercises = $chapters[$chapter]['exercises'];
        $students = listStudents($db);
        $results = listProgress($db);
        foreach ($students as $student) {
            foreach ($visibleExercises as $exerciseId => $title) {
                if ($results[$student['id']][$exerciseId]['success'] ?? false) {
                    $validated++;
                }
            }
        }
    } catch (Throwable $error) {
        error_log('Atelier PHP · Suivi : ' . $error->getMessage());
        http_response_code(503);
        $dashboardUnavailable = true;
    }
}

session_write_close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= $admin === null ? 'Connexion enseignant' : 'Suivi de la classe' ?> · Atelier PHP</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <link rel="stylesheet" href="assets/classe.css">
</head>
<body>
    <header class="topbar">
        <a href="index.php" class="brand brand-link" aria-label="Accueil de l’atelier PHP">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </a>
        <div class="course-path"><span>BTS SIO</span><span class="path-divider" aria-hidden="true">/</span>Espace enseignant</div>
        <?php if ($admin !== null): ?>
            <div class="top-actions class-top-actions">
                <span class="class-admin-name"><?= dashboardText($admin['name']) ?></span>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= dashboardText($csrf) ?>">
                    <button class="button button-quiet" name="action" value="logout">Se déconnecter</button>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($admin === null): ?>
        <main class="class-login">
            <section class="class-card class-login-card" aria-labelledby="login-heading">
                <h1 id="login-heading">Connexion enseignant</h1>
                <p class="class-description">Accédez au suivi des exercices et à la gestion des comptes élèves.</p>
                <?php if ($errorMessage !== ''): ?>
                    <p class="class-message class-message-error" role="alert"><?= dashboardText($errorMessage) ?></p>
                <?php endif; ?>
                <form class="class-form" method="post">
                    <input type="hidden" name="csrf" value="<?= dashboardText($csrf) ?>">
                    <label class="class-field">
                        <span>Identifiant</span>
                        <input name="username" type="text" autocomplete="username" autocapitalize="off" spellcheck="false" maxlength="64" required
                            value="<?= dashboardText($action === 'login' ? dashboardPost('username') : '') ?>">
                    </label>
                    <label class="class-field">
                        <span>Mot de passe</span>
                        <input name="password" type="password" autocomplete="current-password" maxlength="72" required>
                    </label>
                    <button class="button button-primary" name="action" value="login">Se connecter</button>
                </form>
            </section>
        </main>
    <?php else: ?>
        <main class="class-dashboard">
            <div class="class-heading">
                <div>
                    <h1>Suivi de la classe</h1>
                    <p class="class-description">Derniers résultats des tests transmis par les postes élèves.</p>
                </div>
                <?php if (!$dashboardUnavailable): ?>
                    <a class="button button-quiet class-refresh" href="?chapitre=<?= rawurlencode($chapter) ?>">Actualiser</a>
                <?php endif; ?>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <p class="class-message class-message-error" role="alert"><?= dashboardText($errorMessage) ?></p>
            <?php endif; ?>

            <?php if ($issued !== null): ?>
                <section class="class-message class-credentials" aria-labelledby="credentials-heading">
                    <h2 id="credentials-heading"><?= $action === 'create' ? 'Compte créé' : 'Mot de passe renouvelé' ?></h2>
                    <p>Copiez ces informations pour les transmettre à <?= dashboardText($issued['user']['name']) ?>. Le mot de passe est affiché une seule fois.</p>
                    <dl>
                        <div>
                            <dt>Identifiant</dt>
                            <dd><code><?= dashboardText($issued['user']['username']) ?></code></dd>
                        </div>
                        <div>
                            <dt>Mot de passe</dt>
                            <dd><code><?= dashboardText($issued['password']) ?></code></dd>
                        </div>
                    </dl>
                    <a href="?chapitre=<?= rawurlencode($chapter) ?>">Masquer les identifiants</a>
                </section>
            <?php endif; ?>

            <section class="class-card class-accounts" aria-labelledby="account-heading">
                <h2 id="account-heading">Créer un compte élève</h2>
                <form class="class-form class-account-form" method="post">
                    <input type="hidden" name="csrf" value="<?= dashboardText($csrf) ?>">
                    <input type="hidden" name="account_action" value="<?= dashboardText($accountAction) ?>">
                    <label class="class-field">
                        <span>Prénom et nom</span>
                        <input type="text" name="name" autocomplete="off" maxlength="80" required
                            value="<?= dashboardText($action === 'create' && $issued === null ? dashboardPost('name') : '') ?>">
                    </label>
                    <label class="class-field">
                        <span>Identifiant</span>
                        <input type="text" name="username" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="64" required
                            value="<?= dashboardText($action === 'create' && $issued === null ? dashboardPost('username') : '') ?>">
                    </label>
                    <button class="button button-primary" name="action" value="create">Créer le compte</button>
                </form>
            </section>

            <section class="class-card class-monitor" aria-labelledby="monitor-heading">
                <div class="class-monitor-heading">
                    <div>
                        <h2 id="monitor-heading">Avancement des élèves</h2>
                <?php if (!$dashboardUnavailable && $students !== []): ?>
                            <p class="class-description">
                                <?= count($students) ?> élève<?= count($students) > 1 ? 's' : '' ?>
                                · <?= $validated ?> / <?= count($students) * count($visibleExercises) ?> exercices réussis
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php if (count($chapters) > 1): ?>
                        <form class="class-chapter-form" method="get">
                            <label class="class-field">
                                <span>Chapitre</span>
                                <select name="chapitre">
                                    <?php foreach ($chapters as $id => $group): ?>
                                        <option value="<?= dashboardText($id) ?>" <?= (string) $id === $chapter ? 'selected' : '' ?>>
                                            <?= dashboardText($group['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button class="button button-quiet">Afficher</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($dashboardUnavailable): ?>
                    <p class="class-empty" role="alert">Impossible de charger l’avancement. Rechargez la page dans quelques instants.</p>
                <?php elseif ($students === []): ?>
                    <p class="class-empty">Créez un compte élève pour commencer le suivi.</p>
                <?php else: ?>
                    <div class="class-table-scroll" role="region" aria-label="Résultats de <?= dashboardText($chapters[$chapter]['title']) ?>" tabindex="0">
                        <table class="class-table">
                            <thead>
                                <tr>
                                    <th scope="col">Élève</th>
                                    <?php foreach ($visibleExercises as $title): ?>
                                        <th scope="col"><?= dashboardText($title) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <th scope="row">
                                            <strong><?= dashboardText($student['name']) ?></strong>
                                            <code class="class-student-id"><?= dashboardText($student['username']) ?></code>
                                            <details class="class-student-actions">
                                                <summary>Modifier l’accès</summary>
                                                <form method="post">
                                                    <input type="hidden" name="csrf" value="<?= dashboardText($csrf) ?>">
                                                    <input type="hidden" name="account_action" value="<?= dashboardText($accountAction) ?>">
                                                    <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                                                    <p>Cette action ferme ses sessions en cours.</p>
                                                    <button class="button button-quiet" name="action" value="reset">Réinitialiser le mot de passe</button>
                                                </form>
                                            </details>
                                        </th>
                                        <?php foreach ($visibleExercises as $exerciseId => $title): ?>
                                            <?php $result = $results[$student['id']][$exerciseId] ?? null; ?>
                                            <td>
                                                <?php if ($result === null): ?>
                                                    <span class="class-status">À commencer</span>
                                                <?php else: ?>
                                                    <span class="class-status <?= $result['success'] ? 'class-status-success' : 'class-status-progress' ?>">
                                                        <?= $result['success'] ? 'Réussi' : 'En cours' ?>
                                                    </span>
                                                    <?php if ($result['passed'] !== null && $result['total'] !== null): ?>
                                                        <span class="class-test-score"><?= (int) $result['passed'] ?>/<?= (int) $result['total'] ?> tests</span>
                                                    <?php endif; ?>
                                                    <?php $attempt = (new DateTimeImmutable($result['updatedAt']))->setTimezone($displayTimezone); ?>
                                                    <time class="class-attempt" title="Heure de Paris" datetime="<?= dashboardText($attempt->format(DATE_ATOM)) ?>">
                                                        <?= dashboardText($attempt->format('d/m/Y · H:i')) ?>
                                                    </time>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    <?php endif; ?>
</body>
</html>
