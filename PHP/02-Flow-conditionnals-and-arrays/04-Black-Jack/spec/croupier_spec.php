<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/croupier.php';

$tests = [
    ['state_of_the_game() retourne une chaîne',
        fn() => is_string(state_of_the_game(6, 17))],
    ['Le message contient les deux scores',
        function () {
            $message = state_of_the_game(11, 20);
            return preg_match('/score is:? 11\b/i', $message) === 1
                && preg_match("/bank('s)?( score)? is:? 20\b/i", $message) === 1;
        }],
    ['end_game_message() retourne une chaîne',
        fn() => is_string(end_game_message(2, 16))],
    ['22 contre 16 : défaite',
        fn() => preg_match('/\b(?:lose|lost)\b/i', end_game_message(22, 16)) === 1],
    ['21 contre 16 : Black Jack',
        fn() => preg_match('/black[ -]?jack/i', end_game_message(21, 16)) === 1],
    ['18 contre 18 : égalité',
        fn() => preg_match('/\bpush\b/i', end_game_message(18, 18)) === 1],
    ['20 contre 18 : victoire',
        fn() => preg_match('/\b(?:win|won)\b/i', end_game_message(20, 18)) === 1],
    ['17 contre 20 : défaite',
        fn() => preg_match('/\b(?:lose|lost)\b/i', end_game_message(17, 20)) === 1],
    ['21 contre 21 : Black Jack prioritaire',
        fn() => preg_match('/black[ -]?jack/i', end_game_message(21, 21)) === 1],
];

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/test_runner.php';
    exit(runBlackJackTests($tests));
}

return $tests;
