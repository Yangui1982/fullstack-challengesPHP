<?php

declare(strict_types=1);

return [
    'title' => 'Conditions, boucles et tableaux',
    'sourceDir' => 'PHP/02-Flow-conditionnals-and-arrays',
    'exercises' => [
        'vote' => [
            'title' => 'Peux-tu voter ?',
            'summary' => 'Décider selon un seuil avec if et else.',
            'description' => 'Complète allowed_to_vote() dans lib/vote.php. La fonction renvoie true à partir de 18 ans et false en dessous. Elle vérifie uniquement le critère d’âge.',
            'skills' => ['Conditions', 'Booléens'],
            'directory' => '01-Can-you-vote',
            'files' => ['lib/vote.php'],
            'support' => ['spec/tests.php'],
            'testCount' => 3,
            'examples' => [
                ['input' => 'allowed_to_vote(17)', 'output' => 'false'],
                ['input' => 'allowed_to_vote(18)', 'output' => 'true'],
            ],
        ],
        'boucles' => [
            'title' => 'Les boucles simples',
            'summary' => 'Additionner les entiers d’un intervalle avec for puis while.',
            'description' => 'Complète sum_with_for() et sum_with_while() dans lib/simple_looping.php. Inclus les deux bornes dans la somme et renvoie −1 quand la borne minimale dépasse la maximale.',
            'skills' => ['Boucles', 'Compteurs'],
            'directory' => '02-Simple-looping-PHP',
            'files' => ['lib/simple_looping.php'],
            'support' => ['spec/simple_looping_spec.php'],
            'testCount' => 5,
            'examples' => [
                ['input' => 'sum_with_for(2, 5)', 'output' => '14'],
                ['input' => 'sum_with_while(5, 2)', 'output' => '-1'],
            ],
        ],
        'tri-classe' => [
            'title' => 'Sorting the class',
            'summary' => 'Trier un tableau de noms, puis afficher la liste dans le terminal.',
            'description' => 'Complète class_sort() pour trier les noms sans tenir compte de la casse et en conservant leur graphie. Dans lib/interface.php, lis un nom par ligne jusqu’à une ligne vide ou la fin de la saisie, puis affiche le nombre d’élèves et les noms triés.',
            'skills' => ['Tableaux', 'Tri', 'Saisie'],
            'directory' => '03-Sorting-the-class',
            'files' => ['lib/class_sort.php', 'lib/interface.php'],
            'support' => ['spec/class_sort_spec.php', 'spec/interface_spec.php'],
            'testCount' => 16,
            'examples' => [
                ['input' => 'class_sort(["felix", "Cedric", "bob"])', 'output' => '["bob", "Cedric", "felix"]'],
            ],
            'demo' => ['file' => 'lib/interface.php', 'interactive' => true, 'label' => 'Essayer le tri'],
        ],
        'black-jack' => [
            'title' => 'Black Jack',
            'summary' => 'Combiner tirages au hasard, conditions et boucle de jeu.',
            'description' => 'Complète les fonctions de tirage et les messages du croupier. Dans lib/interface.php, propose de tirer une carte avec y ou yes, puis annonce le résultat de la partie. Utilise la démonstration pour vérifier la boucle de jeu.',
            'skills' => ['Aléatoire', 'Conditions', 'Boucles', 'Saisie'],
            'directory' => '04-Black-Jack',
            'files' => ['lib/black_jack.php', 'lib/croupier.php', 'lib/interface.php'],
            'support' => ['spec/black_jack_spec.php', 'spec/croupier_spec.php', 'spec/test_runner.php'],
            'testCount' => 13,
            'examples' => [
                ['input' => 'state_of_the_game(6, 17)', 'output' => 'Your score is 6, bank is 17'],
            ],
            'demo' => ['file' => 'lib/interface.php', 'interactive' => true, 'label' => 'Jouer au Black Jack'],
        ],
        'debug-gym' => [
            'title' => 'Debug Gym',
            'summary' => 'Remonter à la cause d’une erreur à partir du terminal.',
            'description' => 'Lance php tests.php, puis lis le message d’erreur et sa trace. Corrige lib/bugged_concatenate.php une erreur à la fois pour concaténer les éléments d’un tableau, les mettre en majuscules et obtenir le titre attendu.',
            'skills' => ['Débogage', 'Types', 'Chaînes'],
            'directory' => '05-Debug-Gym',
            'files' => ['lib/bugged_concatenate.php'],
            'support' => ['spec/bugged_concatenate_spec.php'],
            'testCount' => 1,
            'examples' => [
                ['input' => 'build_1984_title()', 'output' => '1984 GEORGE ORWELL'],
            ],
        ],
        'passage-reference' => [
            'title' => 'Fonctions modifiantes et passage par référence',
            'summary' => 'Modifier sur place une liste de chevaux.',
            'description' => 'Complète horse_racing_format() dans lib/horse_racing.php. Ajoute à chaque nom sa position d’origine numérotée à partir de 1 et un point d’exclamation, puis inverse la liste en modifiant le tableau passé par référence.',
            'skills' => ['Références', 'Tableaux', 'Boucles'],
            'directory' => '06-Pass-by-Reference',
            'files' => ['lib/horse_racing.php'],
            'support' => ['spec/horse_racing_spec.php'],
            'testCount' => 4,
            'examples' => [
                ['input' => '["Abricot du Laudot", "Black Caviar"]', 'output' => '["2-Black Caviar!", "1-Abricot du Laudot!"]'],
            ],
        ],
    ],
];
