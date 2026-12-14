<?php

declare(strict_types=1);

$manual = 'https://www.php.net/manual/fr/';

return [
    'title' => 'Initiation à PHP',
    'slides' => [
        [
            'title' => 'Initiation à PHP',
            'lead' => 'Écris quelques lignes de PHP, exécute-les et observe leur résultat. Tu reprendras cette démarche dans les quatre exercices du chapitre.',
            'points' => [
                'Reconnaître les types de valeurs et manipuler du texte, des nombres et des tableaux.',
                'Écrire une fonction, l’appeler avec des arguments et exploiter sa valeur de retour.',
                'Chercher une fonction dans la documentation PHP et vérifier son comportement dans le terminal.',
            ],
        ],
        [
            'title' => 'Exécuter un fichier PHP',
            'lead' => 'Clique sur « Essayer dans l’atelier » pour ouvrir `test.php` dans l’éditeur du cours. Le terminal intégré affiche ce que le programme écrit avec `echo`.',
            'points' => [
                'Clique sur « Exécuter » ou tape `php test.php` dans le terminal. Modifie ensuite le message dans l’éditeur et relance le programme.',
                'Dans le premier exercice de l’atelier, tape `php essais.php` pour exécuter le fichier fourni.',
                'Sur un poste avec XAMPP, le PHP en ligne de commande est fourni avec l’installation. Il peut exécuter un script sans démarrer Apache.',
            ],
            'codeLabel' => 'test.php',
            'exampleFile' => 'test.php',
            'code' => <<<'PHP'
                <?php
                echo "Bonjour le BTS SIO !\n";
                PHP,
            'output' => 'Bonjour le BTS SIO !',
        ],
        [
            'title' => 'Inspecter une valeur et son type',
            'lead' => 'PHP distingue le texte (`string`), les entiers (`int`), les décimaux (`float`), les booléens (`bool`), les tableaux (`array`), les objets (`object`) et `null`.',
            'points' => [
                '`echo` et `print` affichent du texte. `var_dump()` affiche la valeur avec son type.',
                '`print_r()` donne une lecture pratique d’un tableau. `get_debug_type()` renvoie le nom du type.',
            ],
            'code' => <<<'PHP'
                var_dump('42');                // string(2) "42"
                var_dump(42);                  // int(42)
                var_dump(3.14);                // float(3.14)
                echo get_debug_type([1, 2]);    // array
                PHP,
            'questions' => [
                ['prompt' => 'Quel est le type de `"42"` ?', 'answer' => 'C’est une chaîne (`string`). Les guillemets délimitent du texte.'],
            ],
        ],
        [
            'title' => 'Mémoriser une valeur dans une variable',
            'lead' => 'Une variable donne un nom à une valeur. En PHP, ce nom commence par `$` et le signe `=` affecte la valeur.',
            'points' => [
                'Dans `$places = $places + 1`, PHP calcule d’abord la nouvelle valeur, puis la range dans `$places`.',
                '`$places += 1` et `$places++` permettent aussi d’augmenter cette valeur de un.',
            ],
            'code' => <<<'PHP'
                $places = 12;
                echo $places, "\n";
                $places = $places + 1;
                echo $places;
                PHP,
            'output' => "12\n13",
        ],
        [
            'title' => 'Manipuler et comparer du texte',
            'lead' => 'Une chaîne est une suite de caractères entre guillemets. PHP fournit des fonctions natives pour la manipuler.',
            'points' => [
                '`strtoupper()` et `strtolower()` changent la casse. `ucfirst()` met la première lettre ASCII en majuscule.',
                '`strlen()` compte les octets. Pour compter les caractères accentués en UTF-8, consulte `mb_strlen()` et l’extension `mbstring`.',
                '`===` compare le type et la valeur. La comparaison de chaînes distingue les majuscules des minuscules.',
            ],
            'code' => <<<'PHP'
                echo strtoupper('bonjour'), "\n"; // BONJOUR
                echo strlen('Salut'), "\n";        // 5
                var_dump('Salut' === "Salut");    // bool(true)
                var_dump('Salut' === 'salut');    // bool(false)
                PHP,
        ],
        [
            'title' => 'Composer du texte et convertir une valeur',
            'lead' => 'Tu peux assembler une chaîne et une variable avec l’opérateur `.` ou insérer la variable dans une chaîne entre guillemets doubles.',
            'points' => [
                'Entre apostrophes, `$places` reste le texte littéral `$places`.',
                'Une saisie peut fournir un nombre sous forme de texte. `(int)` convertit une chaîne numérique en entier et `(string)` convertit un entier en texte.',
            ],
            'code' => <<<'PHP'
                $places = 3;
                echo "Il reste $places places.\n";
                echo 'Il reste ' . $places . " places.\n";
                var_dump((int) '17');     // int(17)
                var_dump((string) 17);    // string(2) "17"
                PHP,
        ],
        [
            'title' => 'Calculer avec des entiers',
            'lead' => 'Les opérateurs `+`, `-`, `*`, `/` et `**` permettent d’additionner, de soustraire, de multiplier, de diviser et de calculer une puissance.',
            'points' => [
                'La division avec `/` peut produire un nombre décimal.',
                '`%` donne le reste de la division entière. Un reste nul indique que la division tombe juste.',
            ],
            'code' => <<<'PHP'
                echo 9 + 3, "\n";              // 12
                echo 10 / 4, "\n";             // 2.5
                echo 10 % 4, "\n";             // 2
                echo 2 ** 4, "\n";             // 16
                var_dump(15 % 5 === 0);       // bool(true)
                PHP,
            'questions' => [
                ['prompt' => 'Quel est le reste de `17 % 5` ?', 'answer' => '`2`, car `17 = 3 × 5 + 2`.'],
            ],
        ],
        [
            'title' => 'Arrondir un nombre décimal',
            'lead' => 'Choisis l’opération selon le résultat recherché, surtout quand tu manipules des nombres négatifs.',
            'points' => [
                '`round()` arrondit à l’entier le plus proche dans cet exemple.',
                '`floor()` arrondit vers moins l’infini et `ceil()` vers plus l’infini.',
                '`(int)` enlève la partie décimale en se rapprochant de zéro.',
            ],
            'code' => <<<'PHP'
                echo round(7.6), "\n";    // 8
                echo floor(-3.9), "\n";   // -4
                echo ceil(-3.9), "\n";    // -3
                echo (int) -3.9;          // -3
                PHP,
        ],
        [
            'title' => 'Regrouper des valeurs dans un tableau',
            'lead' => 'Un tableau peut contenir plusieurs valeurs. Dans une liste écrite avec `[...]`, le premier indice est `0`.',
            'points' => [
                '`count()` compte les éléments. `range(1, 4)` crée la liste des entiers de 1 à 4 inclus.',
                '`sort()` trie le tableau directement et renvoie un booléen de réussite. `shuffle()` mélange aussi le tableau fourni.',
            ],
            'code' => <<<'PHP'
                $notes = [14, 8, 11];
                echo $notes[0], "\n";      // 14
                echo count($notes), "\n";  // 3
                sort($notes);
                echo $notes[0];            // 8
                PHP,
            'questions' => [
                ['prompt' => 'Après le tri, où se trouve la liste triée ?', 'answer' => 'Dans `$notes`. L’appel à `sort($notes)` a modifié ce tableau.'],
            ],
        ],
        [
            'title' => 'Nommer les entrées d’un tableau',
            'lead' => 'Un tableau associatif regroupe des valeurs sous des clés explicites. Le symbole `=>` associe une clé à sa valeur.',
            'points' => [
                'Utilise la clé entre crochets pour lire la valeur correspondante.',
                'Un même tableau peut regrouper du texte et des nombres.',
            ],
            'code' => <<<'PHP'
                $livre = [
                    'titre' => 'Le Tour du monde en 80 jours',
                    'annee' => 1872,
                ];
                echo $livre['titre'];
                PHP,
            'output' => 'Le Tour du monde en 80 jours',
        ],
        [
            'title' => 'Distinguer booléens et absence de valeur',
            'lead' => 'Un booléen exprime une réponse vraie ou fausse. `null` représente l’absence d’une valeur.',
            'points' => [
                'Une comparaison produit un booléen. Une condition peut alors choisir la suite des instructions.',
                'Teste explicitement une absence de valeur avec `=== null`.',
            ],
            'code' => <<<'PHP'
                $disponible = true;
                $date_de_retour = null;
                var_dump($disponible);                // bool(true)
                var_dump($date_de_retour === null);   // bool(true)
                var_dump($date_de_retour === false);  // bool(false)
                PHP,
        ],
        [
            'title' => 'Chercher dans la documentation PHP',
            'lead' => 'Commence par le type de valeur et l’opération souhaitée. Par exemple, pour modifier un texte, ouvre la liste des fonctions de chaînes.',
            'points' => [
                'Dans la signature, repère les paramètres, leurs types et le type de la valeur renvoyée.',
                'Lis la rubrique « Valeurs de retour » et vérifie si la fonction modifie un argument. Un `&` devant le paramètre signale un passage par référence.',
                'Essaie la fonction avec une valeur simple, prédis le résultat, puis vérifie-le avec `var_dump()`.',
            ],
            'links' => [
                'Manuel PHP' => $manual,
                'Fonctions sur les chaînes' => $manual . 'ref.strings.php',
                'Fonctions sur les tableaux' => $manual . 'ref.array.php',
            ],
        ],
        [
            'title' => 'Créer et appeler une fonction',
            'lead' => 'Une fonction rassemble des instructions sous un nom. Écris-la une fois, puis appelle-la avec les valeurs dont tu as besoin.',
            'points' => [
                'Les paramètres sont les variables déclarées entre parenthèses. Les arguments sont les valeurs fournies lors de l’appel.',
                'Ici, chaque paramètre attend un `int` et `: int` indique le type de la valeur renvoyée.',
            ],
            'code' => <<<'PHP'
                function total_minutes(int $heures, int $minutes): int
                {
                    return $heures * 60 + $minutes;
                }

                echo total_minutes(2, 15);   // 135
                PHP,
            'questions' => [
                ['prompt' => 'Dans cet appel, quels sont les arguments ?', 'answer' => '`2` et `15`. Les paramètres sont `$heures` et `$minutes`.'],
            ],
        ],
        [
            'title' => 'Choisir une branche avec une condition',
            'lead' => 'Le bloc `if` s’exécute quand la condition est vraie. Le bloc `else` s’exécute quand elle est fausse.',
            'points' => [
                'Teste une valeur sous le seuil, une valeur au-dessus et la valeur exacte du seuil.',
                'Dans cette fonction, le seuil fait partie de la première branche grâce à `>=`.',
            ],
            'code' => <<<'PHP'
                function categorie(int $places): string
                {
                    if ($places >= 10) {
                        return 'Grand groupe';
                    } else {
                        return 'Petit groupe';
                    }
                }

                echo categorie(8) . PHP_EOL;
                echo categorie(12) . PHP_EOL;
                PHP,
            'output' => "Petit groupe\nGrand groupe",
            'questions' => [
                ['prompt' => 'Que renvoie `categorie(10)` ?', 'answer' => '`Grand groupe`, car `10 >= 10` vaut `true`.'],
            ],
        ],
        [
            'title' => 'Utiliser un objet dans une fonction',
            'lead' => 'Une fonction peut avoir des parenthèses vides si elle n’a besoin d’aucun paramètre.',
            'points' => [
                '`new DateTimeImmutable(...)` crée un objet représentant une date.',
                '`format()` est une méthode de cet objet. L’opérateur `->` sert à l’appeler sur la date créée.',
            ],
            'code' => <<<'PHP'
                function date_de_rentree(): string
                {
                    $rentree = new DateTimeImmutable('2026-09-01');
                    return $rentree->format('d/m/Y');
                }

                echo date_de_rentree();
                PHP,
            'output' => '01/09/2026',
        ],
        [
            'title' => 'Afficher, renvoyer et nommer',
            'lead' => '`echo` écrit du texte à l’écran. `return` transmet une valeur à l’endroit où la fonction a été appelée.',
            'points' => [
                'Une fonction sans valeur renvoyée retourne `null`. Les tests peuvent comparer la valeur renvoyée à la valeur attendue.',
                'Choisis des noms explicites. Ce cours utilise `snake_case` et des préfixes `is_`, `has_` ou `can_` pour les fonctions booléennes.',
            ],
            'code' => <<<'PHP'
                function prix_du_lot(int $prix, int $quantite): int
                {
                    return $prix * $quantite;
                }

                $total = prix_du_lot(4, 3);
                echo $total;
                PHP,
            'output' => '12',
        ],
        [
            'title' => 'Passer aux exercices',
            'lead' => 'Commence par la découverte des fonctions. Lis l’énoncé, cherche les fonctions utiles dans le manuel PHP et prédis le résultat d’un exemple simple.',
            'points' => [
                'Dans l’éditeur, complète une fonction en conservant la signature demandée.',
                'Dans le terminal de l’atelier, lance la commande ci-dessous depuis la racine de l’exercice.',
                'Lis le résultat des tests, corrige une chose à la fois, puis relance-les.',
            ],
            'codeLabel' => 'Terminal',
            'runnable' => false,
            'code' => 'php tests.php',
            'questions' => [
                ['prompt' => 'Quel outil utiliser pour connaître le type et la valeur d’un résultat ?', 'answer' => '`var_dump()` affiche les deux dans le terminal.'],
                ['prompt' => 'Que faire avant d’écrire toi-même du code pour une opération courante ?', 'answer' => 'Vérifie si une fonction PHP existe, lis sa signature et teste-la avec un exemple.'],
            ],
        ],
    ],
];
