<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/horse_racing.php';

$tests = [
    [
        'Le tableau original est modifié',
        function (): bool {
            $horse_race = [
                "Abricot du Laudot",
                "Black Caviar",
                "Brigadier Gerard",
                "Coup de Folie",
            ];

            $copy = $horse_race;
            horse_racing_format($horse_race);

            return $horse_race !== $copy;
        },
    ],
    [
        'Le format et l’ordre des chevaux sont corrects',
        function (): bool {
            $horse_race = [
                "Abricot du Laudot",
                "Black Caviar",
                "Coup de Folie",
                "Brigadier Gerard",
            ];

            horse_racing_format($horse_race);

            return $horse_race === [
                "4-Brigadier Gerard!",
                "3-Coup de Folie!",
                "2-Black Caviar!",
                "1-Abricot du Laudot!",
            ];
        },
    ],
    [
        'Un tableau vide reste vide',
        function (): bool {
            $horse_race = [];
            horse_racing_format($horse_race);
            return $horse_race === [];
        },
    ],
    [
        'Un seul cheval est correctement formaté',
        function (): bool {
            $horse_race = ["Black Caviar"];
            horse_racing_format($horse_race);
            return $horse_race === ["1-Black Caviar!"];
        },
    ],
];

$reussis = 0;

foreach ($tests as [$description, $test]) {
    $niveau = ob_get_level();
    ob_start();

    try {
        $ok = $test();
        $affichage = ob_get_clean();

        if ($ok && $affichage === '') {
            echo "[OK] $description" . PHP_EOL;
            $reussis++;
        } else {
            echo "[ECHEC] $description" . PHP_EOL;
            if ($affichage !== '') {
                echo "  La fonction ne doit rien afficher." . PHP_EOL;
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
echo PHP_EOL . "Résultat : $reussis/$total tests réussis." . PHP_EOL;
exit($reussis === $total ? 0 : 1);
