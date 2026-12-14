<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/vote.php';

$tests = [
    [18, true],
    [20, true],
    [17, false],
];

$reussis = 0;

foreach ($tests as [$age, $attendu]) {
    try {
        $resultat = allowed_to_vote($age);

        if ($resultat === $attendu) {
            echo "[OK] allowed_to_vote($age)" . PHP_EOL;
            $reussis++;
        } else {
            echo "[ECHEC] allowed_to_vote($age) : attendu "
                . var_export($attendu, true) . ", obtenu "
                . var_export($resultat, true) . PHP_EOL;
        }
    } catch (Throwable $erreur) {
        echo "[ECHEC] allowed_to_vote($age) : "
            . $erreur->getMessage() . PHP_EOL;
    }
}

$total = count($tests);
echo PHP_EOL . "Résultat : $reussis/$total tests réussis." . PHP_EOL;
exit($reussis === $total ? 0 : 1);
