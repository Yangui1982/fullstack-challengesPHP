<?php

declare(strict_types=1);

$documentation = 'https://www.php.net/manual/fr/';

return [
    'title' => 'Bases de la programmation',
    'sourceDir' => 'PHP/01-Programming-basics',
    'exercises' => [
        'fonctions' => [
            'title' => 'Découverte des fonctions',
            'summary' => 'Manipuler des chaînes, des nombres et des tableaux.',
            'skills' => ['Fonctions natives', 'Tableaux', 'Documentation'],
            'description' => 'Explore les fonctions natives de PHP, puis complète huit fonctions en t’appuyant sur la documentation et sur tes essais.',
            'directory' => '01-Experiment-fonctions',
            'files' => ['fonctions.php', 'essais.php'],
            'testCount' => 19,
            'missions' => [
                [
                    'title' => 'Observer les fonctions natives',
                    'text' => 'Lance php essais.php dans le terminal. Change ensuite les valeurs dans essais.php et compare les sorties de var_dump().',
                    'items' => [
                        'Observe les types renvoyés par get_debug_type() et les modifications réalisées par strtoupper() et strtolower().',
                        'Examine ce que devient le tableau après shuffle().',
                    ],
                ],
                [
                    'title' => 'Compléter fonctions.php',
                    'text' => 'Conserve les noms, paramètres et types de retour des huit fonctions. Cherche les fonctions et opérateurs PHP adaptés.',
                    'items' => [
                        'get_rid_of_surrounding_whitespaces() enlève les espaces au début et à la fin de la chaîne.',
                        'belongs_to() vérifie si une chaîne contient un mot en respectant la casse.',
                        'replace() remplace toutes les occurrences recherchées.',
                        'exactly_divide() calcule un quotient décimal avec un diviseur non nul.',
                        'divisible_by_two() indique si un entier est pair.',
                        'random_subset() tire le nombre demandé de valeurs distinctes. Un tirage de taille zéro renvoie [].',
                        'randomize() renvoie les valeurs du tableau dans un ordre aléatoire.',
                        'ascending_order() renvoie les valeurs du tableau dans l’ordre croissant.',
                        'Préserve le tableau d’origine pour le tirage, le mélange et le tri. Le tirage s’effectue parmi des valeurs distinctes, et sa taille est comprise entre zéro et la taille du tableau.',
                    ],
                ],
                [
                    'title' => 'Vérifier et rendre ton travail',
                    'text' => 'Lance php tests.php après chaque modification. Ton objectif est de réussir les 19 tests.',
                    'items' => [
                        'Exporte fonctions.php dans ton fork personnel pour le rendu Git. Fais un commit après les chaînes, un après les calculs et un après les tableaux, puis transmets l’URL de ton fork.',
                    ],
                ],
            ],
            'examples' => [
                ['input' => 'exactly_divide(13, 4)', 'output' => '3.25'],
                ['input' => 'replace("casanova", "a", "o")', 'output' => '"cosonovo"'],
                ['input' => 'ascending_order([7, 3, 1])', 'output' => '[1, 3, 7]'],
            ],
            'resources' => [
                ['label' => 'Fonctions sur les chaînes', 'url' => $documentation . 'ref.strings.php'],
                ['label' => 'Fonctions sur les tableaux', 'url' => $documentation . 'ref.array.php'],
                ['label' => 'Opérateurs arithmétiques', 'url' => $documentation . 'language.operators.arithmetic.php'],
            ],
            'demo' => ['file' => 'essais.php', 'label' => 'Lancer les essais'],
        ],
        'age-en-jours' => [
            'title' => 'Âge en jours',
            'summary' => 'Calculer le nombre de jours depuis une date de naissance.',
            'skills' => ['Dates', 'Paramètres', 'Saisie'],
            'description' => 'Écris un calcul d’âge en jours, puis appelle ta fonction depuis un programme qui lit trois lignes au terminal.',
            'directory' => '02-Age-en-jours',
            'files' => ['lib/age_in_days.php', 'lib/interface.php'],
            'testCount' => 8,
            'missions' => [
                [
                    'title' => 'Calculer le nombre de jours écoulés',
                    'text' => 'Dans lib/age_in_days.php, complète age_in_days(int $day, int $month, int $year): int. Garde sa signature et remplace la valeur provisoire par ton calcul.',
                    'items' => [
                        'Compte les jours réels du calendrier, y compris les années bissextiles. Les dates testées sont valides et ne sont pas dans le futur.',
                        'Explore DateTimeImmutable et diff() dans la documentation.',
                    ],
                ],
                [
                    'title' => 'Relier le calcul à la saisie',
                    'text' => 'Dans lib/interface.php, remplace la valeur provisoire de $calculated_age par un appel à age_in_days(). Vérifie l’ordre des arguments.',
                    'items' => [
                        'Observe le rôle de require_once, de __DIR__ et de la conversion de chaque saisie en entier.',
                        'Teste ton interface avec une année, un mois et un jour, sur trois lignes dans cet ordre.',
                        'En bonus, crée une fonction ask_integer(string $question): int pour éviter de répéter la lecture.',
                    ],
                ],
                [
                    'title' => 'Vérifier la fonction',
                    'text' => 'Lance php tests.php pour vérifier les 8 cas. Lance aussi php lib/interface.php pour vérifier la saisie et l’affichage.',
                    'items' => [],
                ],
            ],
            'examples' => [
                ['input' => 'Naissance aujourd’hui', 'output' => '0 jour'],
                ['input' => 'Naissance hier', 'output' => '1 jour'],
                ['input' => 'Naissance il y a une semaine', 'output' => '7 jours'],
            ],
            'resources' => [
                ['label' => 'DateTimeImmutable', 'url' => $documentation . 'class.datetimeimmutable.php'],
                ['label' => 'Calculer la différence entre deux dates', 'url' => $documentation . 'datetime.diff.php'],
                ['label' => 'DateInterval', 'url' => $documentation . 'class.dateinterval.php'],
            ],
            'demo' => [
                'file' => 'lib/interface.php',
                'interactive' => true,
                'label' => 'Essayer le programme',
                'input' => "2006\n11\n6\n",
                'fields' => [
                    ['label' => 'Année de naissance', 'value' => '2006'],
                    ['label' => 'Mois de naissance', 'value' => '11'],
                    ['label' => 'Jour de naissance', 'value' => '6'],
                ],
            ],
        ],
        'nom' => [
            'title' => 'Quel est ton nom ?',
            'summary' => 'Assembler un nom complet et saluer la personne.',
            'skills' => ['Variables', 'Interpolation', 'Saisie'],
            'description' => 'Demande un prénom, un deuxième prénom et un nom. Assemble ces trois valeurs grâce à l’interpolation, puis affiche une salutation.',
            'directory' => '03-Quel-est-ton-nom',
            'files' => ['lib/compute_name.php', 'lib/interface.php'],
            'testCount' => 10,
            'missions' => [
                [
                    'title' => 'Assembler le nom complet',
                    'text' => 'Dans lib/compute_name.php, complète compute_name(string $first_name, string $middle_name, string $last_name): string.',
                    'items' => [
                        'Insère les trois variables séparées par des espaces dans une chaîne à guillemets doubles.',
                        'Conserve les accents et les espaces internes aux valeurs. Les trois valeurs vides donnent deux espaces.',
                    ],
                ],
                [
                    'title' => 'Poser les questions dans le terminal',
                    'text' => 'Dans lib/interface.php, demande les trois éléments du nom. Lis chaque réponse avec fgets(STDIN), puis retire les espaces aux extrémités et le retour à la ligne avec trim().',
                    'items' => [
                        'Appelle compute_name() avec les trois arguments dans l’ordre de saisie.',
                        'Affiche Hello, suivi d’un espace, du nom complet et d’un point d’exclamation.',
                        'En bonus, affiche le nombre de caractères du nom complet et cherche comment gérer les caractères accentués avec mb_strlen().',
                    ],
                ],
                [
                    'title' => 'Vérifier le calcul et la salutation',
                    'text' => 'Lance php tests.php pour vérifier la fonction et l’interface. Essaie aussi ton programme avec ton propre nom.',
                    'items' => [],
                ],
            ],
            'examples' => [
                ['input' => 'compute_name("Jean", "Michel", "Saurin")', 'output' => '"Jean Michel Saurin"'],
                ['input' => "Jean\nMichel\nSaurin", 'output' => 'Hello, Jean Michel Saurin!'],
            ],
            'resources' => [
                ['label' => 'Chaînes de caractères', 'url' => $documentation . 'language.types.string.php'],
                ['label' => 'Saisir une ligne avec fgets()', 'url' => $documentation . 'function.fgets.php'],
                ['label' => 'Retirer les espaces avec trim()', 'url' => $documentation . 'function.trim.php'],
            ],
            'demo' => [
                'file' => 'lib/interface.php',
                'interactive' => true,
                'label' => 'Essayer le programme',
                'input' => "Jean\nMichel\nSaurin\n",
                'fields' => [
                    ['label' => 'Prénom', 'value' => 'Jean'],
                    ['label' => 'Deuxième prénom', 'value' => 'Michel'],
                    ['label' => 'Nom de famille', 'value' => 'Saurin'],
                ],
            ],
        ],
        'coaching' => [
            'title' => 'Coaching stupide',
            'summary' => 'Faire répondre un coach qui a toujours le dernier mot.',
            'skills' => ['Conditions', 'Boucles', 'Chaînes'],
            'description' => 'Programme un coach qui réagit aux affirmations et aux questions. Fais durer la conversation jusqu’à la phrase de sortie.',
            'directory' => '04-Coaching-stupide',
            'files' => ['lib/coach_answer.php', 'lib/interface.php'],
            'testCount' => 11,
            'missions' => [
                [
                    'title' => 'Choisir la réponse du coach',
                    'text' => 'Dans lib/coach_answer.php, complète coach_answer() en renvoyant exactement les réponses anglaises des exemples.',
                    'items' => [
                        'Traite d’abord la phrase I am going to work right now! en renvoyant une chaîne vide.',
                        'Une question se termine par ?. Les autres messages, en dehors de la phrase de sortie, sont des affirmations.',
                    ],
                ],
                [
                    'title' => 'Reconnaître les messages criés',
                    'text' => 'Complète coach_answer_enhanced() en réutilisant les règles du coach de base.',
                    'items' => [
                        'Quand toutes les lettres sont en majuscules, ajoute « I can feel your motivation! » et une espace avant la réponse.',
                        'Les deux variantes de la phrase de sortie doivent toujours produire une chaîne vide.',
                    ],
                ],
                [
                    'title' => 'Programmer la conversation',
                    'text' => 'Dans lib/interface.php, répète la saisie et l’affichage de la réponse dans une boucle.',
                    'items' => [
                        'Arrête-toi si fgets(STDIN) renvoie false ou si la personne saisit exactement l’une des deux variantes de la phrase de sortie.',
                        'Les 11 tests vérifient les fonctions de réponse. Essaie aussi php lib/interface.php avec plusieurs messages, un par ligne.',
                    ],
                ],
            ],
            'examples' => [
                ['input' => 'I love pizza!', 'output' => "I don't care, get dressed and go to work!"],
                ['input' => 'Can I eat some pizza?', 'output' => 'Silly question, get dressed and go to work!'],
                ['input' => 'CAN I EAT SOME PIZZA?', 'output' => 'I can feel your motivation! Silly question, get dressed and go to work!'],
                ['input' => 'I am going to work right now!', 'output' => '""'],
                ['input' => 'I AM GOING TO WORK RIGHT NOW!', 'output' => '""'],
            ],
            'resources' => [
                ['label' => 'Structures de contrôle', 'url' => $documentation . 'language.control-structures.php'],
                ['label' => 'Chercher la fin d’une chaîne', 'url' => $documentation . 'function.str-ends-with.php'],
                ['label' => 'Convertir en majuscules', 'url' => $documentation . 'function.strtoupper.php'],
            ],
            'demo' => [
                'file' => 'lib/interface.php',
                'interactive' => true,
                'label' => 'Essayer la conversation',
                'input' => "I love pizza!\nCan I eat some pizza?\nCAN I EAT SOME PIZZA?\nI AM GOING TO WORK RIGHT NOW!\n",
                'fields' => [],
            ],
        ],
    ],
];
