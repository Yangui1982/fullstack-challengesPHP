<?php

declare(strict_types=1);

$manual = 'https://www.php.net/manual/fr/';

return [
    'title' => 'PHP — Contrôler le flux d’exécution',
    'source' => 'PHP — Contrôler le flux d’exécution',
    'slides' => [
        [
            'title' => 'PHP — Contrôler le flux d’exécution',
            'lead' => 'Conditions, boucles et tableaux',
            'points' => [
                'Choisir le bloc d’instructions à exécuter selon une condition.',
                'Répéter un traitement avec une boucle.',
                'Stocker plusieurs valeurs dans un tableau et les parcourir.',
            ],
        ],
        [
            'title' => 'Suivre l’ordre des instructions',
            'lead' => 'PHP exécute les instructions de haut en bas. Ici, le programme crée une liste, en fait une copie, trie la copie puis l’affiche.',
            'points' => [
                '`sort()` réordonne le tableau qui lui est passé. `$beatles` garde son ordre de départ.',
                '`implode()` réunit les éléments du tableau. `PHP_EOL` les sépare par le saut de ligne du système.',
            ],
            'code' => <<<'PHP'
                $john = 'John Lennon';
                $paul = 'Paul McCartney';
                $george = 'George Harrison';
                $ringo = 'Ringo Starr';

                $beatles = [$john, $paul, $george, $ringo];
                $sorted_beatles = $beatles;
                sort($sorted_beatles);

                echo implode(PHP_EOL, $sorted_beatles);
                PHP,
            'output' => "George Harrison\nJohn Lennon\nPaul McCartney\nRingo Starr",
        ],
        [
            'title' => 'Essayer les exemples dans le terminal',
            'lead' => 'Clique sur « Essayer dans l’atelier » sous un exemple PHP. Tu peux modifier son code dans `cours.php` et observer le résultat dans le terminal intégré.',
            'points' => [
                'Clique sur « Exécuter » ou tape la commande ci-dessous pour lancer le code affiché dans l’éditeur.',
                '`fgets(STDIN)` lit une ligne saisie au clavier. `trim()` enlève les espaces et le saut de ligne aux extrémités de la réponse.',
                'Quand un exemple demande une valeur, saisis-la dans le terminal puis appuie sur Entrée. Si l’entrée se ferme, `fgets()` renvoie `false`.',
            ],
            'codeLabel' => 'Terminal',
            'runnable' => false,
            'code' => 'php cours.php',
        ],
        [
            'title' => 'Exécuter un bloc avec if',
            'lead' => 'PHP évalue la condition entre parenthèses. Quand elle est vraie, il exécute les instructions entre accolades et reprend la lecture après le bloc.',
            'points' => [
                'Dans une condition, `false`, `null`, `0`, `0.0`, `\'\'`, `\'0\'` et `[]` sont interprétés comme faux.',
                'L’opérateur `!` inverse le résultat logique. `if (!$condition)` entre dans le bloc lorsque la condition est fausse.',
            ],
            'code' => <<<'PHP'
                $condition = false;

                if ($condition) {
                    echo 'La condition est vraie.' . PHP_EOL;
                }

                if (!$condition) {
                    echo 'La condition est fausse.' . PHP_EOL;
                }
                PHP,
            'output' => 'La condition est fausse.',
        ],
        [
            'title' => 'Peut-on voter ?',
            'lead' => 'Écris un programme qui lit un âge. Dans cet exemple, seul le critère d’âge est pris en compte.',
            'points' => [
                '`(int)` convertit la saisie en entier.',
                '`>=` inclut la valeur du seuil. Essaie les âges 17, 18 et 20.',
            ],
            'code' => <<<'PHP'
                echo 'Quel âge as-tu ?' . PHP_EOL;
                $saisie = fgets(STDIN);
                if ($saisie === false) {
                    return;
                }
                $age = (int) trim($saisie);

                if ($age >= 18) {
                    echo 'Tu peux voter !' . PHP_EOL;
                }
                PHP,
            'questions' => [
                ['prompt' => 'Quelle réponse le programme affiche-t-il pour 17 ans ?', 'answer' => 'Aucune réponse après la question. La condition `$age >= 18` est fausse et le programme se termine.'],
            ],
        ],
        [
            'title' => 'Prévoir deux branches avec else',
            'lead' => 'Le bloc `if` traite le cas où la condition est vraie. Le bloc `else` traite le cas où elle est fausse.',
            'code' => <<<'PHP'
                echo 'Quel âge as-tu ?' . PHP_EOL;
                $saisie = fgets(STDIN);
                if ($saisie === false) {
                    return;
                }
                $age = (int) trim($saisie);

                if ($age >= 18) {
                    echo 'Tu peux voter !' . PHP_EOL;
                } else {
                    echo 'Tu es trop jeune pour voter.' . PHP_EOL;
                }
                PHP,
            'questions' => [
                ['prompt' => 'Quelle branche s’exécute pour 18 ans ?', 'answer' => 'Le bloc `if`, car `18 >= 18` vaut `true`.'],
            ],
        ],
        [
            'title' => 'Choisir une valeur avec le ternaire',
            'lead' => 'L’opérateur `?:` choisit une valeur parmi deux. La première suit `?` et s’applique si la condition est vraie. La seconde suit `:` et s’applique si elle est fausse.',
            'codeLabel' => 'Syntaxe PHP',
            'runnable' => false,
            'code' => <<<'PHP'
                $resultat = $condition ? $valeurSiVrai : $valeurSiFaux;
                PHP,
        ],
        [
            'title' => 'Pile ou face',
            'lead' => 'Lis le choix du joueur, tire un résultat au hasard et compare les deux valeurs.',
            'points' => [
                '`array_rand()` renvoie une clé choisie au hasard. Les crochets donnent accès à la valeur associée à cette clé.',
                '`===` compare le type et la valeur. `==` peut convertir le type des valeurs avant de les comparer.',
            ],
            'code' => <<<'PHP'
                echo 'Pile ou face ?' . PHP_EOL;
                $saisie = fgets(STDIN);
                if ($saisie === false) {
                    return;
                }
                $choix = trim($saisie);
                $pieces = ['pile', 'face'];
                $piece = $pieces[array_rand($pieces)];
                $resultat = ($choix === $piece) ? 'Gagné' : 'Perdu';

                echo "$resultat, c’était $piece !" . PHP_EOL;
                PHP,
        ],
        [
            'title' => 'Matin, après-midi ou soirée ?',
            'lead' => 'Dans une suite `if` / `elseif` / `else`, PHP évalue les conditions dans l’ordre et exécute le premier bloc vrai. Le bloc `else` s’applique si toutes les conditions sont fausses.',
            'points' => [
                '`date(\'G\')` donne l’heure de 0 à 23 dans le fuseau horaire de PHP. Convertis-la en entier pour la comparer aux seuils.',
                'Pour reproduire le résultat, remplace temporairement `(int) date(\'G\')` par `21`.',
            ],
            'code' => <<<'PHP'
                $heure = (int) date('G');

                if ($heure < 12) {
                    echo 'Bonjour !';
                } elseif ($heure > 12) {
                    echo 'Bon après-midi !';
                } elseif ($heure >= 20) {
                    echo 'Bonne soirée !';
                } else {
                    echo 'Bon appétit !';
                }
                PHP,
            'questions' => [
                ['prompt' => 'Quel message s’affiche à 21 h ?', 'answer' => '« Bon après-midi ! », car `21 > 12` est la première condition vraie. La condition `$heure >= 20` reste hors d’atteinte.'],
            ],
        ],
        [
            'title' => 'Placer les conditions dans le bon ordre',
            'lead' => 'Commence par le seuil le plus haut. Une fois la soirée traitée, le test `$heure >= 13` correspond aux heures de 13 à 19.',
            'code' => <<<'PHP'
                $heure = (int) date('G');

                if ($heure >= 20) {
                    echo 'Bonne soirée !';
                } elseif ($heure >= 13) {
                    echo 'Bon après-midi !';
                } elseif ($heure === 12) {
                    echo 'Bon appétit !';
                } else {
                    echo 'Bonjour !';
                }
                PHP,
            'questions' => [
                ['prompt' => 'Quelles heures tester pour vérifier chaque limite ?', 'answer' => 'Essaie `11`, `12`, `13`, `19` et `20`. Compare le message affiché avant et après chaque changement de branche.'],
            ],
        ],
        [
            'title' => 'Choisir une action avec switch',
            'lead' => '`switch` compare la valeur à chaque `case`. Le bloc `default` s’applique lorsque la valeur saisie ne correspond à aucun cas.',
            'points' => [
                '`break` termine le `switch` à la fin de chaque action.',
                'Essaie les commandes `lire`, `ecrire` et `quitter`, puis une commande inconnue.',
            ],
            'code' => <<<'PHP'
                echo 'Quelle action ?' . PHP_EOL;
                $saisie = fgets(STDIN);
                if ($saisie === false) {
                    return;
                }
                $action = trim($saisie);

                switch ($action) {
                    case 'lire':
                        echo 'Mode LECTURE' . PHP_EOL;
                        break;
                    case 'ecrire':
                        echo 'Mode ÉCRITURE' . PHP_EOL;
                        break;
                    case 'quitter':
                        echo 'Au revoir !' . PHP_EOL;
                        break;
                    default:
                        echo 'Action inconnue' . PHP_EOL;
                }
                PHP,
        ],
        [
            'title' => 'Écrire une condition courte',
            'lead' => 'L’opérateur `%` donne le reste de la division entière. Un nombre est pair quand le reste de sa division par deux vaut `0`.',
            'points' => [
                'PHP accepte une instruction seule après `if`. Garde les accolades pour repérer les limites du bloc et ajouter des instructions sans ambiguïté.',
            ],
            'code' => <<<'PHP'
                echo 'Quel nombre veux-tu tester ?' . PHP_EOL;
                $saisie = fgets(STDIN);
                if ($saisie === false) {
                    return;
                }
                $nombre = (int) trim($saisie);

                // Forme courte équivalente.
                // if ($nombre % 2 === 0) echo "$nombre est pair !";

                if ($nombre % 2 === 0) {
                    echo "$nombre est pair !";
                }
                PHP,
            'questions' => [
                ['prompt' => 'Que vaut `7 % 2` ?', 'answer' => '`1`. Le test compare `1` à `0` et vaut `false`.'],
            ],
        ],
        [
            'title' => 'Combiner des conditions avec ET',
            'lead' => 'L’opérateur `&&` donne `true` quand toutes les conditions sont vraies.',
            'table' => [
                'headers' => ['Expression', 'Résultat'],
                'rows' => [
                    ['`true && true`', '`true`'],
                    ['`false && false`', '`false`'],
                    ['`true && false`', '`false`'],
                    ['`false && true`', '`false`'],
                    ['`true && false && true`', '?'],
                ],
            ],
        ],
        [
            'title' => 'Combiner des conditions avec OU',
            'lead' => 'L’opérateur `||` donne `true` dès qu’une condition est vraie.',
            'table' => [
                'headers' => ['Expression', 'Résultat'],
                'rows' => [
                    ['`true || true`', '`true`'],
                    ['`false || false`', '`false`'],
                    ['`true || false`', '`true`'],
                    ['`false || true`', '`true`'],
                    ['`true || false || true`', '?'],
                ],
            ],
        ],
        [
            'title' => 'Horaires d’ouverture',
            'lead' => 'Le magasin ouvre de 9 h à midi, puis de 14 h à 18 h. Les parenthèses rendent chaque créneau explicite. Le magasin est ouvert quand l’heure appartient à l’un des deux créneaux.',
            'code' => <<<'PHP'
                $heure = (int) date('G');

                if (($heure >= 9 && $heure < 12)
                    || ($heure >= 14 && $heure < 18)) {
                    echo 'Le magasin est ouvert !' . PHP_EOL;
                } else {
                    echo 'Le magasin est fermé.' . PHP_EOL;
                }
                PHP,
            'questions' => [
                ['prompt' => 'Que valent `true && false && true` et `true || false || true` ?', 'answer' => 'La première expression vaut `false` à cause de la condition fausse. La seconde vaut `true` parce qu’au moins une condition est vraie.'],
                ['prompt' => 'Le magasin est-il ouvert à 12 h ou à 14 h ?', 'answer' => 'À 12 h, il est fermé, car `$heure < 12` est faux. À 14 h, les deux conditions du deuxième créneau sont vraies.'],
            ],
        ],
        [
            'title' => 'Répéter tant qu’une condition est vraie',
            'lead' => 'Une boucle `while` vérifie la condition avant chaque tour. Si elle est fausse dès le départ, le corps de la boucle s’exécute zéro fois.',
            'points' => [
                '`while (!$condition)` se lit « répéter jusqu’à ce que la condition devienne vraie ». Cette forme exprime l’idée d’une boucle `until`.',
            ],
            'codeLabel' => 'Syntaxe PHP',
            'runnable' => false,
            'code' => <<<'PHP'
                while ($condition) {
                    // Exécuter un traitement et mettre à jour la condition.
                }
                PHP,
        ],
        [
            'title' => 'Le juste prix avec while',
            'lead' => 'Le programme tire un prix de 1 à 5 euros, bornes comprises. La boucle demande un nombre à chaque tour jusqu’à ce que le joueur trouve le prix.',
            'points' => [
                '`!==` vaut `true` quand le type ou la valeur diffère. `$choix` commence à `null` pour déclencher la première demande.',
                'Lorsque `fgets()` renvoie `false`, l’entrée est terminée. `return` arrête alors ce script.',
            ],
            'code' => <<<'PHP'
                $prixATrouver = random_int(1, 5);
                $choix = null;

                while ($choix !== $prixATrouver) {
                    echo 'Quel prix (entre 1 et 5 euros) ?' . PHP_EOL;
                    $saisie = fgets(STDIN);
                    if ($saisie === false) {
                        return;
                    }
                    $choix = (int) trim($saisie);
                }

                echo "Bravo ! Le prix était de $prixATrouver euros." . PHP_EOL;
                PHP,
        ],
        [
            'title' => 'Le juste prix avec do/while',
            'lead' => 'La boucle `do/while` vérifie sa condition après chaque tour. La saisie a donc lieu au moins une fois et fournit la valeur de `$choix` avant le premier test.',
            'code' => <<<'PHP'
                $prixATrouver = random_int(1, 5);

                do {
                    echo 'Quel prix (entre 1 et 5 euros) ?' . PHP_EOL;
                    $saisie = fgets(STDIN);
                    if ($saisie === false) {
                        return;
                    }
                    $choix = (int) trim($saisie);
                } while ($choix !== $prixATrouver);

                echo "Bravo ! Le prix était de $prixATrouver euros." . PHP_EOL;
                PHP,
            'questions' => [
                ['prompt' => 'Quand choisir `do/while` ?', 'answer' => 'Quand le premier tour doit toujours avoir lieu, par exemple pour demander une première valeur avant de la vérifier.'],
            ],
        ],
        [
            'title' => 'Compter les tours avec for',
            'lead' => 'Une boucle `for` regroupe l’initialisation, la condition et la mise à jour du compteur dans ses parenthèses.',
            'points' => [
                '`$num = 1` s’exécute une fois au départ. `$num <= 3` est testé avant chaque tour.',
                '`$num++` augmente le compteur de un après chaque tour.',
            ],
            'code' => <<<'PHP'
                for ($num = 1; $num <= 3; $num++) {
                    echo $num . PHP_EOL;
                }
                PHP,
            'output' => "1\n2\n3",
        ],
        [
            'title' => 'Créer un tableau et lire ses valeurs',
            'lead' => 'Un tableau associe des valeurs à des clés entières ou textuelles. Dans une liste créée sans préciser les clés, les indices commencent à zéro.',
            'table' => [
                'headers' => ['Indice', '`0`', '`1`', '`2`'],
                'rows' => [['Valeur', '`John`', '`Ringo`', '`Seb`']],
            ],
            'code' => <<<'PHP'
                $tableauVide = [];
                $beatles = ['John', 'Ringo', 'Seb'];

                echo $beatles[0] . PHP_EOL;
                echo $beatles[2] . PHP_EOL;
                PHP,
            'output' => "John\nSeb",
        ],
        [
            'title' => 'Prévoir une valeur de remplacement',
            'lead' => 'Un accès direct à une clé absente déclenche un avertissement. L’opérateur `??` fournit une valeur de remplacement lorsque la clé est absente ou que sa valeur est `null`.',
            'code' => <<<'PHP'
                $beatles = ['John', 'Ringo', 'Seb'];

                var_dump($beatles[8] ?? null);
                PHP,
            'output' => 'NULL',
        ],
        [
            'title' => 'Modifier, ajouter et compter les valeurs',
            'lead' => 'Précise un indice pour remplacer une valeur. Laisse les crochets vides pour ajouter une valeur en fin de liste.',
            'points' => [
                '`array_push($beatles, \'Paul\')` ajoute aussi `Paul` en fin de liste. Utilise cette instruction à la place de `$beatles[] = \'Paul\'` pour l’essayer.',
                '`print_r()` montre les clés et les valeurs. `count()` compte les éléments et `sizeof()` est un alias de `count()`.',
            ],
            'code' => <<<'PHP'
                $beatles = ['John', 'Ringo', 'Seb'];
                $beatles[2] = 'George';
                $beatles[] = 'Paul';

                print_r($beatles);
                echo count([1, 2, 3]) . PHP_EOL;
                PHP,
            'output' => "Array\n(\n    [0] => John\n    [1] => Ringo\n    [2] => George\n    [3] => Paul\n)\n3",
        ],
        [
            'title' => 'Supprimer une valeur par son indice',
            'lead' => '`unset()` retire l’entrée à l’indice indiqué. Les autres entrées gardent leurs clés. `array_values()` construit une liste d’indices consécutifs à partir de zéro.',
            'code' => <<<'PHP'
                $beatles = ['John', 'Ringo', 'George', 'Paul'];
                unset($beatles[2]);

                // Paul a encore l’indice 3.
                $beatles = array_values($beatles);
                print_r($beatles);
                PHP,
            'output' => "Array\n(\n    [0] => John\n    [1] => Ringo\n    [2] => Paul\n)",
        ],
        [
            'title' => 'Retrouver une valeur avant de la supprimer',
            'lead' => '`array_search()` renvoie la clé de la première occurrence. Le troisième argument `true` demande une comparaison stricte, sur le type et la valeur.',
            'points' => [
                'Le test `$indice !== false` distingue une recherche sans résultat de la clé `0`, qui désigne une entrée valide.',
                'Après la suppression, `array_values()` réindexe la liste.',
            ],
            'code' => <<<'PHP'
                $beatles = ['John', 'Ringo', 'George', 'Paul'];
                $indice = array_search('John', $beatles, true);

                if ($indice !== false) {
                    unset($beatles[$indice]);
                    $beatles = array_values($beatles);
                }

                print_r($beatles);
                PHP,
            'output' => "Array\n(\n    [0] => Ringo\n    [1] => George\n    [2] => Paul\n)",
        ],
        [
            'title' => 'Parcourir un tableau avec foreach',
            'lead' => '`foreach` exécute un bloc une fois par élément. Utilise une seule variable pour lire la valeur ou `clé => valeur` pour lire aussi la clé.',
            'code' => <<<'PHP'
                $beatles = ['John', 'Ringo', 'George', 'Paul'];

                foreach ($beatles as $beatle) {
                    echo "$beatle fait partie des Beatles." . PHP_EOL;
                }

                foreach ($beatles as $indice => $beatle) {
                    echo "$indice : $beatle" . PHP_EOL;
                }
                PHP,
            'questions' => [
                ['prompt' => 'Quelle est la première ligne de la seconde boucle ?', 'answer' => '`0 : John`, car la clé du premier élément vaut `0`.'],
            ],
        ],
        [
            'title' => 'Pour aller plus loin',
            'links' => [
                'Structures de contrôle PHP' => $manual . 'language.control-structures.php',
                'Fonctions PHP sur les tableaux' => $manual . 'ref.array.php',
            ],
        ],
    ],
];
