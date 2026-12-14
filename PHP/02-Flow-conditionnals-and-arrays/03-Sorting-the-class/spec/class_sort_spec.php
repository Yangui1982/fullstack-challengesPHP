<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/class_sort.php';

$tests = [
    ['Tableau vide', [], []],
    ['Noms en majuscules', ['BOB', 'ALICE', 'CHARLIE'], ['ALICE', 'BOB', 'CHARLIE']],
    ['Tri insensible à la casse', ['BOB', 'alice', 'CHARLIE'], ['alice', 'BOB', 'CHARLIE']],
    ['Respect de la casse originale', ['bob', 'Felix', 'Cedric'], ['bob', 'Cedric', 'Felix']],
    ['Tableau déjà trié', ['Alex', 'Claire', 'Toni'], ['Alex', 'Claire', 'Toni']],
    ['Un seul étudiant', ['Alice'], ['Alice']],
];

$reussis = 0;

foreach ($tests as [$description, $students, $attendu]) {
    $original = $students;
    $niveau = ob_get_level();
    ob_start();

    try {
        $resultat = class_sort($students);
        $affichage = ob_get_clean();

        if ($resultat === $attendu && $students === $original && $affichage === '') {
            echo "[OK] $description" . PHP_EOL;
            $reussis++;
        } else {
            echo "[ECHEC] $description" . PHP_EOL;
            if ($resultat !== $attendu) {
                echo "  Attendu : " . var_export($attendu, true) . PHP_EOL;
                echo "  Obtenu  : " . var_export($resultat, true) . PHP_EOL;
            }
            if ($students !== $original) {
                echo "  Le tableau original a été modifié." . PHP_EOL;
            }
            if ($affichage !== '') {
                echo "  La fonction ne doit pas afficher de résultat." . PHP_EOL;
            }
        }
    } catch (Throwable $erreur) {
        while (ob_get_level() > $niveau) {
            ob_end_clean();
        }
        echo "[ECHEC] $description : " . $erreur->getMessage() . PHP_EOL;
    }
}

$total = count($tests);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo PHP_EOL . "Résultat : $reussis/$total tests réussis." . PHP_EOL;
    exit($reussis === $total ? 0 : 1);
}

return [$reussis, $total];
