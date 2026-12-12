<?php

declare(strict_types=1);

$isRelativePath = static function ($path): bool {
    if (!is_string($path) || $path === '') {
        return false;
    }

    foreach (explode('/', $path) as $segment) {
        if ($segment === ''
            || strpbrk($segment, '\\<>:"|?*') !== false
            || preg_match('/[\x00-\x1f]|[. ]\z/', $segment)) {
            return false;
        }
    }

    return true;
};

$readSource = static function (string $relativePath): string {
    $path = dirname(__DIR__) . '/' . $relativePath;
    $source = is_file($path) ? @file_get_contents($path) : false;
    if ($source === false) {
        throw new RuntimeException("Fichier d’exercice introuvable ou illisible ($relativePath).");
    }

    return $source;
};

$validatePaths = static function (array $paths, string $testsFile, string $context) use ($isRelativePath): void {
    $targets = [$testsFile => true];
    foreach ($paths as $path) {
        if (!$isRelativePath($path)) {
            throw new RuntimeException("Chemin de fichier invalide ($context). Utilise des chemins relatifs avec /.");
        }

        $target = strtolower($path);
        if (isset($targets[$target])) {
            throw new RuntimeException("Fichier réservé ou déclaré plusieurs fois ($context, $path).");
        }

        $targets[$target] = true;
    }

    foreach (array_keys($targets) as $target) {
        for ($parent = dirname((string) $target); $parent !== '.'; $parent = dirname($parent)) {
            if (isset($targets[$parent])) {
                throw new RuntimeException("Conflit entre un dossier et un fichier ($context, $target).");
            }
        }
    }
};

$readFiles = static function (array $paths, string $sourceDir) use ($readSource): array {
    $files = [];
    foreach ($paths as $path) {
        $files[$path] = $readSource($sourceDir . '/' . $path);
    }

    return $files;
};

$readChapter = static fn (string $file) => require $file;

$textList = static function ($items, string $field, string $context): array {
    if (!is_array($items) || array_filter($items, static fn ($item) => !is_string($item))) {
        throw new RuntimeException("Le champ $field doit être une liste de textes ($context).");
    }

    return array_values($items);
};

$exerciseDefaults = [
    'summary' => '',
    'description' => '',
    'skills' => [],
    'missions' => [],
    'examples' => [],
    'resources' => [],
    'testCount' => null,
    'demo' => null,
];

$exercises = [];
$chapterFiles = glob(__DIR__ . '/chapitres/*.php') ?: [];

foreach ($chapterFiles as $chapterFile) {
    $chapterId = basename($chapterFile, '.php');
    try {
        $chapter = $readChapter($chapterFile);
    } catch (ParseError $error) {
        throw new RuntimeException("Erreur dans le chapitre $chapterId à la ligne " . $error->getLine() . '.', 0, $error);
    }

    if (!is_array($chapter) || !is_string($chapter['title'] ?? null)
        || !$isRelativePath($chapter['sourceDir'] ?? null) || !is_array($chapter['exercises'] ?? null)) {
        throw new RuntimeException("Chapitre invalide ($chapterId). Renseigne title, sourceDir et exercises.");
    }

    $chapterLanguage = $chapter['language'] ?? 'php';
    if (!in_array($chapterLanguage, ['php', 'javascript'], true)) {
        throw new RuntimeException("Langage de chapitre inconnu ($chapterId). Utilise php ou javascript.");
    }

    $chapterInfo = [
        'id' => $chapterId,
        'title' => $chapter['title'],
        'exerciseCount' => count($chapter['exercises']),
    ];
    $position = 0;

    foreach ($chapter['exercises'] as $id => $exercise) {
        $id = (string) $id;
        $context = "$chapterId, $id";
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $id) || isset($exercises[$id])) {
            throw new RuntimeException("Identifiant invalide ou déjà utilisé ($context).");
        }

        if (!is_array($exercise) || !is_string($exercise['title'] ?? null)
            || !$isRelativePath($exercise['directory'] ?? null)
            || !is_array($exercise['files'] ?? null) || $exercise['files'] === []) {
            throw new RuntimeException("Exercice incomplet ($context). Renseigne title, directory et files.");
        }

        $exercise += $exerciseDefaults;
        $language = $exercise['language'] ?? $chapterLanguage;
        if (!in_array($language, ['php', 'javascript'], true)) {
            throw new RuntimeException("Langage d’exercice inconnu ($context). Utilise php ou javascript.");
        }
        $extension = $language === 'javascript' ? 'js' : 'php';
        $testsFile = 'tests.' . $extension;

        foreach (['summary', 'description'] as $field) {
            if (!is_string($exercise[$field])) {
                throw new RuntimeException("Le champ $field doit être un texte ($context).");
            }
        }
        $exercise['skills'] = $textList($exercise['skills'], 'skills', $context);

        $sectionFields = [
            'missions' => ['title', 'text'],
            'examples' => ['input', 'output'],
            'resources' => ['label', 'url'],
        ];
        foreach ($sectionFields as $section => $fields) {
            if (!is_array($exercise[$section])) {
                throw new RuntimeException("Le champ $section doit être une liste ($context).");
            }
            $entries = [];
            foreach ($exercise[$section] as $entry) {
                foreach ($fields as $field) {
                    if (!is_array($entry) || !is_string($entry[$field] ?? null)) {
                        throw new RuntimeException("Le champ $section doit contenir $field sous forme de texte ($context).");
                    }
                }
                if ($section === 'missions') {
                    $entry['items'] = $textList($entry['items'] ?? [], 'missions.items', $context);
                }
                $entries[] = $entry;
            }
            $exercise[$section] = $entries;
        }

        $sourceDir = $chapter['sourceDir'] . '/' . $exercise['directory'];
        $filePaths = $exercise['files'];
        $supportPaths = $exercise['support'] ?? [];
        if (!is_array($supportPaths)) {
            throw new RuntimeException("La liste support doit être un tableau de chemins ($context).");
        }
        $validatePaths([...array_values($filePaths), ...array_values($supportPaths)], $testsFile, $context);

        if ($exercise['testCount'] !== null && (!is_int($exercise['testCount']) || $exercise['testCount'] < 1)) {
            throw new RuntimeException("Le nombre de tests doit être un entier positif ($context).");
        }

        if ($exercise['demo'] !== null) {
            $demo = $exercise['demo'];
            if (!is_array($demo) || !is_string($demo['file'] ?? null)
                || !in_array($demo['file'], $filePaths, true) || !str_ends_with(strtolower($demo['file']), '.' . $extension)) {
                throw new RuntimeException("La démo doit désigner un fichier .$extension de la liste files ($context).");
            }

            $demo += [
                'label' => 'Lancer le programme',
                'interactive' => false,
                'input' => '',
                'fields' => [],
            ];
            if (!is_string($demo['label']) || !is_bool($demo['interactive']) || !is_string($demo['input'])
                || !is_array($demo['fields'])) {
                throw new RuntimeException("Options de démonstration invalides ($context).");
            }
            foreach ($demo['fields'] as $field) {
                if (!is_array($field) || !is_string($field['label'] ?? null)) {
                    throw new RuntimeException("Chaque indication de saisie de la démo doit contenir un label ($context).");
                }
            }
            $demo['fields'] = array_values($demo['fields']);
            $exercise['demo'] = $demo;
        }

        $exercise['id'] = $id;
        $exercise['chapter'] = $chapterInfo;
        $exercise['number'] = str_pad((string) ++$position, 2, '0', STR_PAD_LEFT);
        $exercise['sourceDir'] = $sourceDir;
        $exercise['language'] = $language;
        $exercise['files'] = $readFiles($filePaths, $sourceDir);
        $exercise['support'] = $readFiles($supportPaths, $sourceDir);
        $exercise['testsFile'] = $testsFile;
        $exercise['tests'] = $readSource($sourceDir . '/' . $testsFile);
        $exercise['originalReadme'] = $readSource($sourceDir . '/README.md');
        unset($exercise['directory']);
        $exercises[$id] = $exercise;
    }
}

if ($exercises === []) {
    throw new RuntimeException('Aucun exercice déclaré dans atelier-php/chapitres.');
}

return $exercises;
