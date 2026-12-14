<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/simple_looping.php';

$tests = [
    ['sum_with_for', 1, 100, 5050],
    ['sum_with_for', 101, 100, -1],
    ['sum_with_while', 1, 100, 5050],
    ['sum_with_while', 7, 42, 882],
    ['sum_with_while', 101, 100, -1],
];

$reussis = 0;

foreach ($tests as [$fonction, $min, $max, $attendu]) {
    $appel = "$fonction($min, $max)";

    try {
        $resultat = $fonction($min, $max);

        if ($resultat === $attendu) {
            echo "[OK] $appel" . PHP_EOL;
            $reussis++;
        } else {
            echo "[ECHEC] $appel : attendu "
                . var_export($attendu, true) . ", obtenu "
                . var_export($resultat, true) . PHP_EOL;
        }
    } catch (Throwable $erreur) {
        echo "[ECHEC] $appel : "
            . $erreur->getMessage() . PHP_EOL;
    }
}

$total = count($tests);
echo PHP_EOL . "Résultat : $reussis/$total tests réussis." . PHP_EOL;
exit($reussis === $total ? 0 : 1);
