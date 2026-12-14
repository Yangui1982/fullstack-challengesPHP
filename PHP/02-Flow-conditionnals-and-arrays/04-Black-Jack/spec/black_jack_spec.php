<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/black_jack.php';

// Vérifie 100 tirages, ainsi que l'absence de valeur constante.
function tirages_valides(callable $tirage, int $min, int $max): bool
{
    $valeurs = [];

    for ($i = 0; $i < 100; $i++) {
        $valeur = $tirage();
        if (!is_int($valeur) || $valeur < $min || $valeur > $max) {
            return false;
        }
        $valeurs[] = $valeur;
    }

    return count(array_unique($valeurs)) > 1;
}

$tests = [
    ['pick_bank_score() retourne un entier', fn() => is_int(pick_bank_score())],
    ['100 tirages du croupier entre 16 et 21, non constants',
        fn() => tirages_valides('pick_bank_score', 16, 21)],
    ['pick_player_card() retourne un entier', fn() => is_int(pick_player_card())],
    ['100 tirages du joueur entre 1 et 11, non constants',
        fn() => tirages_valides('pick_player_card', 1, 11)],
];

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/test_runner.php';
    exit(runBlackJackTests($tests));
}

return $tests;
