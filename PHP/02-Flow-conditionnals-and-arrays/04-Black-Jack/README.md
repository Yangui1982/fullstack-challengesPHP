# Exercice 04 — Black Jack

## Contexte et objectifs

Cet exercice permet de réutiliser plusieurs concepts fondamentaux de PHP :

- Lire des données saisies par un utilisateur et afficher un résultat.
- Déclarer des variables et des fonctions.
- Contrôler le flux d'exécution avec des conditions et des boucles.
- Manipuler des chaînes de caractères et des tableaux.
- Générer des nombres aléatoires.

## Règles du jeu

Nous allons programmer une version simplifiée du Black Jack, uniquement à des fins pédagogiques, sans aucune mise ni argent réel.

- Le joueur commence sans carte, avec un score de 0.
- Le croupier (la banque) reçoit au début de la partie un score aléatoire compris entre 16 et 21 inclus. Ce score ne change pas.
- À chaque tour, le joueur peut tirer une carte dont la valeur aléatoire est comprise entre 1 et 11 inclus. La valeur de cette carte est ajoutée au score du joueur.
- Le joueur peut tirer une nouvelle carte ou conserver son score et arrêter de jouer.
- La partie s'arrête automatiquement si le joueur atteint ou dépasse 21, ou s'il décide de ne plus tirer de carte.

Les cinq résultats possibles doivent être évalués dans cet ordre :

| Condition | Résultat |
| --- | --- |
| Score du joueur supérieur à 21 | Lose |
| Score du joueur égal à 21 | Black Jack |
| Score du joueur supérieur au score du croupier | Win |
| Score du joueur inférieur au score du croupier | Lose |
| Scores égaux | Push |

Dans ces règles simplifiées, un score de 21 du joueur est un Black Jack, même si le croupier a également 21.

## Spécifications

Depuis la racine de l’exercice, lance `php tests.php` dans le terminal de l’atelier ou sur ton poste. Cette commande regroupe les 13 tests des fonctions des étapes 1 et 2.

### Étape 1 — lib/black_jack.php

Complète les fonctions suivantes :

- `pick_bank_score()` : retourne un entier aléatoire compris entre 16 et 21 inclus.
- `pick_player_card()` : retourne un entier aléatoire compris entre 1 et 11 inclus.

Indice : consulte la documentation de la fonction PHP `random_int()`.

Sur ton poste, tu peux aussi lancer uniquement les tests des tirages.

```bash
php spec/black_jack_spec.php
```

### Étape 2 — lib/croupier.php

Complète les fonctions suivantes :

- `state_of_the_game(int $player_score, int $bank_score)` : retourne une chaîne de la forme `Your score is 6, bank is 17` pour des scores de 6 et 17.
- `end_game_message(int $player_score, int $bank_score)` : retourne une chaîne annonçant le résultat de la partie.

Messages suggérés :

| Situation | Exemple de message en anglais |
| --- | --- |
| Score supérieur à 21 | Bust! You lose. |
| Score égal à 21 | Black Jack! You win. |
| Score supérieur à celui du croupier, sans dépasser 21 | You beat the bank! You win. |
| Score inférieur à celui du croupier | The bank wins. You lose. |
| Égalité en dessous de 21 | Push. You get your money back. |

Pour que les tests reconnaissent tes messages, utilise `lose` ou `lost` pour une défaite, `Black Jack` pour un score de 21, `win` ou `won` pour une victoire contre le croupier et `push` pour une égalité. Le dernier exemple reprend une formule traditionnelle du jeu sans mise réelle.

Attention : ces fonctions doivent **retourner** leurs résultats avec `return`, et non les afficher avec `echo`.

Sur ton poste, tu peux aussi lancer uniquement les tests des messages du croupier.

```bash
php spec/croupier_spec.php
```

### Étape 3 — lib/interface.php

Complète le programme principal :

1. Initialise le score du joueur à 0.
2. Tire une seule fois le score du croupier.
3. Demande à l'utilisateur s'il veut une nouvelle carte.
4. Si l'utilisateur répond `y` ou `yes`, tire une carte, ajoute sa valeur au score et affiche l'état du jeu.
5. Répète l'opération avec une boucle `while`, jusqu'à ce que le joueur atteigne ou dépasse 21, refuse une nouvelle carte ou ferme l'entrée standard.
6. Affiche le message de fin de partie en appelant `end_game_message()`.

Pour jouer depuis le terminal :

```bash
php lib/interface.php
```

Exemple d'exécution (les scores sont aléatoires) :

```text
Card? "y" or "yes" to get a new card > yes
Your score is 6, bank is 17

Card? "y" or "yes" to get a new card > yes
Your score is 16, bank is 17

Card? "y" or "yes" to get a new card > yes
Your score is 19, bank is 17

Card? "y" or "yes" to get a new card > no
You beat the bank! You win.
```

Les 13 tests vérifient les fonctions de tirage et les messages du croupier. Essaie aussi l’interface dans le terminal. Joue une partie, arrête-la avec `no` et vérifie le message final. Utilise aussi `Ctrl+D` pour vérifier que la fermeture de l’entrée met fin à la partie.

## Enseignements clés

- Quelles sont les différentes façons de créer des boucles en PHP ?
- Quelles sont les différentes structures de condition disponibles ?
- Pourquoi l'ordre des conditions de fin de partie est-il important ?
- Qu'est-ce que l'interpolation de chaînes de caractères ?
- Quelle est la différence entre `return` et `echo` ?

## Suggestions et ressources complémentaires

- [La fonction random_int()](https://www.php.net/manual/fr/function.random-int.php)
- [La boucle while](https://www.php.net/manual/fr/control-structures.while.php)
- [Les chaînes de caractères](https://www.php.net/manual/fr/language.types.string.php)
- Pour lire une saisie au clavier, pense à `fgets(STDIN)` et `trim()`. Tu peux utiliser `strtolower()` pour accepter aussi les réponses en majuscules.
- Une boucle doit toujours posséder une condition d'arrêt.

Les tests ne nécessitent aucune bibliothèque externe. Complète uniquement les trois fichiers du dossier `lib/`. Au départ, les 13 tests échouent puisque les fonctions sont à compléter.
