<?php

declare(strict_types=1);

if (!isset($lessons, $lesson, $lessonChapter, $lessonUrl, $lessonCsrf, $lessonCompleted, $lessonHasExercises, $logoutCsrf)) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$inlineCode = static function (string $text) use ($escape): string {
    $escaped = $escape($text);
    return preg_replace('/`([^`\r\n]+)`/', '<code>$1</code>', $escaped) ?? $escaped;
};
$slideCount = count($lesson['slides']);
$chapterNumber = explode('-', $lessonChapter, 2)[0];
$chapterTitle = $lessons[$lessonChapter]['title'];
$otherLessons = array_diff_key($lessons, [$lessonChapter => true]);
$canTryExamples = $phpInteractiveAvailable ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= $escape($lesson['title']) ?> · Atelier PHP</title>
    <link rel="stylesheet" href="assets/workspace.css">
    <link rel="stylesheet" href="assets/cours.css">
    <?php if ($canTryExamples): ?>
        <script src="assets/editor.js" defer></script>
        <script src="assets/browser-runner.js" defer></script>
    <?php endif; ?>
    <script src="assets/cours.js" defer></script>
    <?php if ($canTryExamples): ?>
        <script src="assets/lesson-playground.js" defer></script>
    <?php endif; ?>
</head>
<body class="lesson-page">
    <header class="topbar lesson-topbar">
        <a href="index.php" class="brand brand-link" aria-label="Accueil de l’atelier PHP">
            <span class="brand-symbol" aria-hidden="true">&gt;_</span>
            <span>Atelier <strong>PHP</strong></span>
        </a>
        <div class="course-path">
            <span>BTS SIO</span>
            <span class="path-divider" aria-hidden="true">/</span>
            <span>Chapitre <?= $escape($chapterNumber) ?> · <?= $escape($chapterTitle) ?></span>
        </div>
        <?php if ($student !== null): ?>
            <form method="post" action="connexion.php" class="top-actions student-account">
                <span class="student-name"><?= $escape($student['name']) ?></span>
                <input type="hidden" name="action" value="logout">
                <input type="hidden" name="csrf" value="<?= $escape($logoutCsrf) ?>">
                <button class="button button-quiet" type="submit">Déconnexion</button>
            </form>
        <?php endif; ?>
    </header>

    <main class="lesson-deck" id="lesson-deck" aria-labelledby="lesson-title">
        <h1 class="lesson-screen-reader" id="lesson-title"><?= $escape($lesson['title']) ?></h1>

        <div class="lesson-slides">
            <?php foreach ($lesson['slides'] as $index => $slide): ?>
                <?php $lastSlide = $index === $slideCount - 1; ?>
                <section class="lesson-slide<?= $index === 0 ? ' lesson-cover' : '' ?>" aria-labelledby="lesson-slide-<?= $index + 1 ?>">
                    <h2 tabindex="-1" id="lesson-slide-<?= $index + 1 ?>"><?= $inlineCode($slide['title']) ?></h2>

                    <div class="lesson-slide-body<?= isset($slide['code']) ? ' lesson-slide-with-code' : '' ?>">
                        <div class="lesson-explanation">
                            <?php if (isset($slide['lead'])): ?>
                                <p><?= $inlineCode($slide['lead']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($slide['points'])): ?>
                                <ul class="lesson-points">
                                    <?php foreach ($slide['points'] as $point): ?>
                                        <li><?= $inlineCode($point) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php if (!empty($slide['links'])): ?>
                                <ul class="lesson-links">
                                    <?php foreach ($slide['links'] as $label => $url): ?>
                                        <li><a href="<?= $escape($url) ?>" target="_blank" rel="noopener noreferrer"><?= $escape($label) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($slide['code'])): ?>
                            <?php $tryExample = $canTryExamples && ($slide['runnable'] ?? true); ?>
                            <figure class="lesson-example"<?php if ($tryExample): ?> data-lesson-file="<?= $escape($slide['exampleFile'] ?? 'cours.php') ?>"<?php endif; ?>>
                                <figcaption>
                                    <span><?= $escape($slide['codeLabel'] ?? 'Exemple PHP') ?></span>
                                    <?php if ($tryExample): ?>
                                        <button class="button button-quiet" type="button" data-lesson-try aria-expanded="false" aria-controls="lesson-playground" hidden>Essayer dans l’atelier</button>
                                    <?php endif; ?>
                                </figcaption>
                                <pre><code<?= $tryExample ? ' data-lesson-source' : '' ?>><?= $escape($slide['code']) ?></code></pre>
                                <?php if (isset($slide['output'])): ?>
                                    <div class="lesson-example-output">
                                        <span>Résultat</span>
                                        <pre><samp><?= $escape($slide['output']) ?></samp></pre>
                                    </div>
                                <?php endif; ?>
                            </figure>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($slide['table'])): ?>
                        <table class="lesson-table" aria-labelledby="lesson-slide-<?= $index + 1 ?>">
                            <thead>
                                <tr>
                                    <?php foreach ($slide['table']['headers'] as $header): ?>
                                        <th scope="col"><?= $inlineCode($header) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($slide['table']['rows'] as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $cell): ?>
                                            <td><?= $inlineCode($cell) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if (!empty($slide['questions'])): ?>
                        <div class="lesson-questions">
                            <?php foreach ($slide['questions'] as $question): ?>
                                <details>
                                    <summary><?= $inlineCode($question['prompt']) ?></summary>
                                    <p><?= $inlineCode($question['answer']) ?></p>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($lastSlide): ?>
                        <div class="lesson-finish">
                            <?php if ($lessonCompleted): ?>
                                <a class="button button-primary" href="atelier.php"><?= $lessonHasExercises ? 'Accéder aux exercices' : 'Retour à l’atelier' ?> <span aria-hidden="true">→</span></a>
                            <?php else: ?>
                                <form action="<?= $escape($lessonUrl) ?>" method="post">
                                    <input type="hidden" name="action" value="complete-lesson">
                                    <input type="hidden" name="csrf" value="<?= $escape($lessonCsrf) ?>">
                                    <button class="button button-primary" type="submit"><?= $lessonHasExercises ? 'Terminer le cours et ouvrir les exercices' : 'Terminer le cours' ?> <span aria-hidden="true">→</span></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <?php if ($canTryExamples): ?>
            <section id="lesson-playground" class="lesson-playground" aria-label="Essayer l’exemple PHP" hidden>
                <section class="editor-panel" aria-label="Éditeur PHP">
                    <div class="editor-toolbar">
                        <span id="lesson-playground-file" class="file-path"></span>
                        <div class="toolbar-actions">
                            <button id="lesson-reset" class="button button-quiet" type="button">Réinitialiser</button>
                            <button id="lesson-run" class="button button-primary" type="button">Exécuter</button>
                        </div>
                    </div>
                    <div class="editor-body">
                        <div class="editor-gutter" aria-hidden="true"><div id="lesson-line-numbers" class="editor-line-numbers"></div></div>
                        <div class="editor-surface">
                            <pre id="lesson-code-highlight" class="editor-highlight" aria-hidden="true"></pre>
                            <textarea id="lesson-code-input" class="editor-input" aria-label="Code PHP" aria-describedby="lesson-editor-hint" wrap="off" spellcheck="false" autocapitalize="off" autocomplete="off"></textarea>
                        </div>
                    </div>
                    <p id="lesson-editor-hint" class="lesson-editor-hint"><kbd>Échap</kbd> puis <kbd>Tab</kbd> pour quitter l’éditeur au clavier.</p>
                </section>

                <section class="terminal-panel" aria-labelledby="lesson-terminal-heading">
                    <div class="terminal-toolbar">
                        <h3 id="lesson-terminal-heading"><span class="terminal-icon" aria-hidden="true">&gt;_</span> Terminal</h3>
                        <div class="toolbar-actions">
                            <button id="lesson-eof" class="button button-quiet" type="button" disabled>Fin de saisie</button>
                            <button id="lesson-stop" class="button button-quiet" type="button" disabled>Interrompre</button>
                            <button id="lesson-clear-terminal" class="button button-quiet" type="button">Effacer</button>
                        </div>
                    </div>
                    <div id="lesson-terminal-screen" class="terminal-screen" role="group" aria-label="Console de l’exemple" tabindex="0">
                        <div id="lesson-terminal-log" role="log" aria-label="Sortie du terminal"></div>
                        <div id="lesson-terminal-status" class="lesson-screen-reader" role="status"></div>
                        <form id="lesson-command-form" class="terminal-command">
                            <span id="lesson-terminal-prompt" class="terminal-prompt" aria-hidden="true">$</span>
                            <input id="lesson-command-input" type="text" aria-label="Commande ou saisie du programme" aria-keyshortcuts="Control+C Control+D" spellcheck="false" autocapitalize="off" autocomplete="off" enterkeyhint="enter">
                        </form>
                    </div>
                </section>
            </section>
        <?php else: ?>
            <p class="lesson-source">Le moteur PHP WebAssembly est nécessaire pour tester les exemples dans le cours.</p>
        <?php endif; ?>

        <nav class="lesson-navigation" id="lesson-navigation" aria-label="Navigation du diaporama" hidden>
            <div class="lesson-nav-buttons">
                <button type="button" class="button button-quiet" id="lesson-previous" aria-keyshortcuts="ArrowLeft">
                    <span aria-hidden="true">←</span> Précédente
                </button>
                <button type="button" class="button button-primary" id="lesson-next" aria-keyshortcuts="ArrowRight">
                    Suivante <span aria-hidden="true">→</span>
                </button>
            </div>
            <div class="lesson-slide-position">
                <progress id="lesson-progress" value="1" max="<?= $slideCount ?>" aria-hidden="true"></progress>
                <p id="lesson-counter" role="status">Diapositive 1 / <?= $slideCount ?></p>
            </div>
            <button type="button" class="button button-quiet" id="lesson-fullscreen" hidden>Plein écran</button>
        </nav>

        <footer class="lesson-footer">
            <p class="lesson-source">D’après <cite><?= $escape($lesson['source'] ?? 'Initiation à PHP') ?></cite>, BTS SIO 1<sup>re</sup> année.</p>
            <?php if ($otherLessons !== []): ?>
                <nav class="lesson-other-courses" aria-label="Autres cours">
                    <?php foreach ($otherLessons as $id => $otherLesson): ?>
                        <a href="atelier.php?cours=<?= rawurlencode($id) ?>">Cours <?= $escape(explode('-', $id, 2)[0]) ?> · <?= $escape($otherLesson['title']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </footer>
    </main>
</body>
</html>
