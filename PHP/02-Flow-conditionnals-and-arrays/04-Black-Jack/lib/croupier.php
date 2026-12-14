<?php

declare(strict_types=1);

require_once __DIR__ . '/black_jack.php';

function state_of_the_game(int $player_score, int $bank_score): string
{
    // TODO : retourner un message contenant les deux scores.
    // Ne pas afficher le message ici.
}

function end_game_message(int $player_score, int $bank_score): string
{
    // TODO : retourner un message de victoire, de défaite ou d'égalité.
    // Respecter les règles et l'ordre des conditions du README.
}
