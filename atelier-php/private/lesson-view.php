<?php

declare(strict_types=1);

if (!isset($lesson, $lessonCsrf, $lessonCompleted, $logoutCsrf)) {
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
    <script src="assets/cours.js" defer></script>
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
            <span>Chapitre 01 · Bases de la programmation</span>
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
                    <h2 tabindex="-1" id="lesson-slide-<?= $index + 1 ?>"><?= $escape($slide['title']) ?></h2>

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
                            <figure class="lesson-example">
                                <figcaption><?= $escape($slide['codeLabel'] ?? 'Exemple PHP') ?></figcaption>
                                <pre><code><?= $escape($slide['code']) ?></code></pre>
                                <?php if (isset($slide['output'])): ?>
                                    <div class="lesson-example-output">
                                        <span>Résultat</span>
                                        <pre><samp><?= $escape($slide['output']) ?></samp></pre>
                                    </div>
                                <?php endif; ?>
                            </figure>
                        <?php endif; ?>
                    </div>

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
                                <a class="button button-primary" href="atelier.php">Accéder aux exercices <span aria-hidden="true">→</span></a>
                            <?php else: ?>
                                <form action="atelier.php?cours=01-bases" method="post">
                                    <input type="hidden" name="action" value="complete-lesson">
                                    <input type="hidden" name="csrf" value="<?= $escape($lessonCsrf) ?>">
                                    <button class="button button-primary" type="submit">Accéder aux exercices <span aria-hidden="true">→</span></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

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

        <p class="lesson-source">D’après <cite>Initiation à PHP</cite>, BTS SIO 1<sup>re</sup> année.</p>
    </main>
</body>
</html>
