<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

$attendu = '1984 GEORGE ORWELL';
$diagnostic = '';

try {
    require_once __DIR__ . '/../lib/bugged_concatenate.php';

    $resultat = build_1984_title();
    $reussi = $resultat === $attendu;
    if (!$reussi) {
        $diagnostic = 'Attendu : ' . var_export($attendu, true) . PHP_EOL
            . 'Obtenu  : ' . var_export($resultat, true) . PHP_EOL;
    }
} catch (Throwable $erreur) {
    // Utilise la représentation native de l'erreur avec sa trace complète.
    $reussi = false;
    $diagnostic = $erreur . PHP_EOL;
}

echo ($reussi ? '[OK]' : '[ECHEC]') . ' build_1984_title()' . PHP_EOL;
echo $diagnostic;
echo 'Résultat : ' . (int) $reussi . '/1 test réussi.' . PHP_EOL;
exit($reussi ? 0 : 1);
