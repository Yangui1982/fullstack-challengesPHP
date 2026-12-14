<?php

declare(strict_types=1);

use function AtelierPhp\Classroom\classCsrf;
use function AtelierPhp\Classroom\classHttps;
use function AtelierPhp\Classroom\classMode;
use function AtelierPhp\Classroom\classOnline;
use function AtelierPhp\Classroom\classStore;
use function AtelierPhp\Classroom\classUrl;
use function AtelierPhp\Classroom\centralTransportAllowed;
use function AtelierPhp\Classroom\clientIdentity;
use function AtelierPhp\Classroom\completeLesson;
use function AtelierPhp\Classroom\lessonCompleted;
use function AtelierPhp\Classroom\webStudentSession;
use function AtelierPhp\localOrigin;

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/private/class-mode.php';

$student = null;
$logoutCsrf = '';
$storageKey = 'atelier-php.v1';
$lessons = [
    '01-bases' => ['title' => 'Bases de la programmation', 'cookie' => 'atelier_cours_bases'],
    '02-flux' => ['title' => 'Conditions, boucles et tableaux', 'cookie' => 'atelier_cours_flux'],
];
$requestedLesson = $_GET['cours'] ?? null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $mode = classMode();
    $browserRuntime = classOnline();
    $phpInteractiveAvailable = ($browserRuntime || ($mode !== 'central' && localOrigin() !== null))
        && is_file(__DIR__ . '/assets/runtime/php-worker.js');
    $scriptPolicy = $phpInteractiveAvailable ? "'self' 'wasm-unsafe-eval'" : "'self'";
    header("Content-Security-Policy: default-src 'self'; script-src $scriptPolicy; worker-src 'self'; frame-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

    if ($browserRuntime) {
        if (!centralTransportAllowed()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Ouvre l’atelier en HTTPS.');
        }

        require_once __DIR__ . '/private/class-web.php';
        $student = webStudentSession()['user'] ?? null;
        if ($student === null) {
            header('Location: connexion.php', true, 302);
            exit;
        }

        $logoutCsrf = classCsrf();
        $studentScope = dirname($_SERVER['SCRIPT_NAME'] ?? '/') . '|' . $student['id'] . '|' . $student['username'];
        $storageKey .= '.web.' . hash('sha256', $studentScope);
        session_write_close();
    } elseif ($mode === 'central') {
        header('Location: classe.php', true, 302);
        exit;
    } elseif ($mode === 'client') {
        if (localOrigin() === null) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Ouvre l’atelier sur ton poste avec localhost ou 127.0.0.1.';
            exit;
        }

        require_once __DIR__ . '/private/class-client.php';
        $student = clientIdentity();
        if ($student === null) {
            header('Location: connexion.php', true, 302);
            exit;
        }
        $logoutCsrf = classCsrf();
        $storageKey .= '.' . hash('sha256', classUrl() . '|' . $student['id']);
        session_write_close();
    }
    if ($requestedLesson !== null && (!is_string($requestedLesson) || !isset($lessons[$requestedLesson]))) {
        http_response_code(404);
        exit('Cours introuvable.');
    }
    if ($method === 'POST' && ($requestedLesson === null || ($_POST['action'] ?? null) !== 'complete-lesson')) {
        http_response_code(400);
        exit('Action inconnue.');
    }

    $exercises = require __DIR__ . '/curriculum.php';
    $exerciseChapters = array_column(array_column($exercises, 'chapter'), 'id');
    $localCompletion = hash('sha256', $storageKey);
    $isLessonCompleted = static fn (string $chapter): bool => $browserRuntime
        ? lessonCompleted(classStore(), $student['id'], $chapter)
        : ($_COOKIE[$lessons[$chapter]['cookie']] ?? null) === $localCompletion;

    if ($requestedLesson !== null) {
        $lessonChapter = $requestedLesson;
        $lessonUrl = 'atelier.php?cours=' . $lessonChapter;
        $lessonHasExercises = in_array($lessonChapter, $exerciseChapters, true);
        $lessonCsrf = $student === null ? classCsrf() : $logoutCsrf;
        if ($student === null) {
            session_write_close();
        }

        if ($method === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($lessonCsrf, $token)) {
                http_response_code(403);
                exit('Le formulaire a expiré. Rouvre le cours pour continuer.');
            }

            if ($browserRuntime) {
                completeLesson(classStore(), $student['id'], $lessonChapter);
            } else {
                $directory = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/'));
                setcookie($lessons[$lessonChapter]['cookie'], $localCompletion, [
                    'expires' => time() + 365 * 86400,
                    'path' => rtrim($directory, '/') . '/',
                    'secure' => classHttps(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            header('Location: atelier.php', true, 303);
            exit;
        }

        $lessonCompleted = $isLessonCompleted($lessonChapter);
        $lesson = require __DIR__ . '/private/lesson-' . $lessonChapter . '.php';
        require __DIR__ . '/private/lesson-view.php';
        exit;
    }

    $lockedChapters = [];
    foreach (array_keys($lessons) as $chapter) {
        if (in_array($chapter, $exerciseChapters, true) && !$isLessonCompleted($chapter)) {
            $lockedChapters[$chapter] = true;
        }
    }
    $brief = $_GET['consignes'] ?? null;
    $briefChapter = is_string($brief) ? ($exercises[$brief]['chapter']['id'] ?? null) : null;
    if ($briefChapter !== null && isset($lockedChapters[$briefChapter])) {
        header('Location: atelier.php?cours=' . $briefChapter, true, 302);
        exit;
    }
    $exercises = array_filter($exercises, static fn (array $exercise): bool => !isset($lockedChapters[$exercise['chapter']['id']]));
    if ($brief === null && $exercises === []) {
        header('Location: atelier.php?cours=' . array_key_first($lockedChapters), true, 302);
        exit;
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Le suivi de classe est momentanément indisponible.');
} catch (RuntimeException $error) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $error->getMessage();
    exit;
}

if (isset($_GET['consignes'])) {
    $id = $_GET['consignes'];
    header('Content-Type: text/plain; charset=UTF-8');
    if (!is_string($id) || !isset($exercises[$id])) {
        http_response_code(404);
        echo 'Exercice introuvable.';
        exit;
    }

    echo $exercises[$id]['originalReadme'];
    exit;
}

$workspace = [
    'exercises' => array_values(array_map(static function (array $exercise): array {
        unset($exercise['sourceDir'], $exercise['originalReadme']);
        return $exercise;
    }, $exercises)),
    'runnerUnavailable' => $browserRuntime
        ? ($phpInteractiveAvailable ? null : 'L’exécution de PHP est indisponible. Le serveur doit installer le moteur du navigateur.')
        : \AtelierPhp\runnerUnavailableReason(),
    'browserRuntime' => $browserRuntime,
    'phpInteractiveAvailable' => $phpInteractiveAvailable,
    'progressCsrf' => $browserRuntime ? $logoutCsrf : null,
    'storageKey' => $storageKey,
];

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Atelier PHP · BTS SIO</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <script src="assets/editor.js" defer></script>
    <script src="assets/browser-runner.js" defer></script>
    <script src="assets/terminal-paths.js" defer></script>
    <script src="assets/workspace.js" defer></script>
</head>
<body>
    <header class="topbar">
        <a href="index.php" class="brand brand-link" aria-label="Accueil de l’atelier PHP">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </a>
        <div class="course-path"><span>BTS SIO</span><span class="path-divider" aria-hidden="true">/</span><span id="chapter-name"></span></div>
        <div class="top-actions">
            <span class="save-status" id="save-status" role="status"><span class="status-dot" aria-hidden="true"></span><span id="save-label">Brouillons locaux</span></span>
            <?php if ($student !== null): ?>
                <form method="post" action="connexion.php" class="student-account">
                    <span class="student-name"><?= htmlspecialchars($student['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($logoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button-quiet" type="submit">Déconnexion</button>
                </form>
            <?php endif; ?>
            <button type="button" class="button button-quiet" id="help-button"><span class="help-icon" aria-hidden="true">?</span> Aide</button>
        </div>
    </header>

    <div class="layout">
        <aside class="sidebar" aria-label="Explorateur de l’atelier">
            <section aria-labelledby="course-heading">
                <div class="sidebar-heading">
                    <h2 id="course-heading">Parcours</h2>
                    <span id="progress-count" class="secondary-text"></span>
                </div>
                <div class="course-progress" id="course-progress" role="img"></div>
                <nav class="course-links" aria-label="Cours des chapitres">
                    <?php foreach ($lessons as $chapter => $course): ?>
                        <a class="button button-quiet course-link" href="atelier.php?cours=<?= htmlspecialchars($chapter, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </nav>
                <nav aria-label="Chapitres et exercices" id="exercises"></nav>
            </section>

            <section class="file-section" aria-labelledby="files-heading">
                <div class="sidebar-heading">
                    <h2 id="files-heading">Fichiers</h2>
                </div>
                <div id="file-tree" class="file-tree"></div>
            </section>

            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span id="execution-environment"><?= $browserRuntime ? 'Exécution dans le navigateur' : 'Environnement local' ?></span>
            </div>
        </aside>

        <main class="workspace" id="workspace">
            <div class="workspace-heading">
                <p class="eyebrow" id="exercise-number"></p>
                <h1 id="exercise-title"></h1>
                <p class="exercise-summary" id="exercise-summary"></p>
            </div>

            <div class="work-area">
                <div class="coding-area">
                    <section class="editor-panel" aria-label="Éditeur de code">
                        <div class="file-tabs" id="file-tabs" aria-label="Fichiers ouverts"></div>
                        <div class="editor-toolbar">
                            <span class="file-path" id="file-path"></span>
                            <div class="toolbar-actions">
                                <button class="button button-quiet" type="button" id="reset-file" title="Rétablir le contenu de départ">Réinitialiser</button>
                                <button class="button button-quiet" type="button" id="download-file"><span class="download-icon" aria-hidden="true"></span>Télécharger</button>
                            </div>
                        </div>
                        <div class="editor-body">
                            <div class="editor-gutter" aria-hidden="true"><div id="line-numbers" class="editor-line-numbers"></div></div>
                            <div class="editor-surface">
                                <pre id="code-highlight" class="editor-highlight" aria-hidden="true"></pre>
                                <textarea id="code-input" class="editor-input" aria-label="Code PHP" wrap="off" spellcheck="false" autocapitalize="off" autocomplete="off"></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="terminal-panel" aria-labelledby="terminal-heading">
                        <div class="terminal-toolbar">
                            <h2 id="terminal-heading"><span class="terminal-icon" aria-hidden="true">&gt;_</span> Terminal</h2>
                            <div class="toolbar-actions">
                                <button type="button" class="button button-quiet terminal-demo" id="demo-button" hidden></button>
                                <button type="button" class="button button-quiet" id="clear-terminal">Effacer</button>
                            </div>
                        </div>
                        <p class="runner-message" id="runner-message" hidden></p>
                        <div id="terminal-screen" class="terminal-screen" role="group" aria-label="Console" tabindex="0">
                            <div id="terminal-log" role="log" aria-label="Sortie du terminal"></div>
                            <form class="terminal-command" id="command-form">
                                <span class="terminal-prompt" id="terminal-prompt" aria-hidden="true">$</span>
                                <input type="text" id="command-input" aria-label="Commande du terminal" spellcheck="false" autocapitalize="off" autocomplete="off" enterkeyhint="enter">
                            </form>
                        </div>
                    </section>
                </div>

                <aside class="brief" aria-labelledby="brief-heading">
                    <div class="brief-bar"><span class="document-icon" aria-hidden="true"></span><h2 id="brief-heading">Consignes</h2></div>
                    <div id="brief-content" class="brief-content"></div>
                </aside>
            </div>
        </main>
    </div>

    <footer class="statusbar">
        <span id="status-exercise"></span>
        <div class="statusbar-right">
            <span id="status-test" aria-live="polite"></span>
            <span id="status-position">Ln 1, Col 1</span>
            <span>UTF-8</span>
            <span id="status-language">PHP</span>
        </div>
    </footer>

    <dialog id="help-dialog" aria-labelledby="help-heading">
        <form method="dialog" class="help-content">
            <h2 id="help-heading">Prendre en main l’atelier</h2>
            <ol>
                <li>Choisis un exercice dans le parcours et lis les consignes. Ouvre les fichiers à compléter dans l’explorateur.</li>
                <li>Après l’invite <code>$</code>, tape <code>php tests.php</code> pour PHP ou <code>js tests.js</code> pour JavaScript, puis appuie sur <kbd>Entrée</kbd>.</li>
                <li>Pour essayer un programme PHP dans <code>lib</code>, tape <code>cd lib</code> puis <code>php interface.php</code>. À chaque question du programme, saisis ta réponse et appuie sur <kbd>Entrée</kbd>. <kbd>Ctrl</kbd>+<kbd>D</kbd> indique la fin de la saisie et <kbd>Ctrl</kbd>+<kbd>C</kbd> interrompt le programme.</li>
                <li>Pour conserver ou rendre ton travail, télécharge tes fichiers et replace-les dans le dossier correspondant de ton fork.</li>
            </ol>
            <p><code>ls</code> affiche les fichiers, <code>pwd</code> le dossier actuel, et <code>cd ..</code> remonte d’un dossier. Tape <code>help</code> pour voir les commandes.</p>
            <p>Les brouillons sont gardés par ce navigateur pour cette adresse.</p>
            <p>Dans l’éditeur, <kbd>Tab</kbd> indente le code. Utilise <kbd>Échap</kbd> puis <kbd>Tab</kbd> pour déplacer le focus hors de l’éditeur.</p>
            <button class="button button-primary">Fermer</button>
        </form>
    </dialog>

    <noscript><p class="runner-message">Active JavaScript pour ouvrir les exercices et l’éditeur.</p></noscript>
    <script id="workspace-data" type="application/json"><?= json_encode($workspace, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
