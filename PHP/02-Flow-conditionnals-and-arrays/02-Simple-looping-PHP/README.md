# Exercice 02 — Les boucles simples

## Contexte et objectifs

Une boucle permet d'exécuter un même bloc de code plusieurs fois. Elle est utile pour répéter un traitement un nombre déterminé de fois ou tant qu'une condition est vraie.

Dans cet exercice, tu vas utiliser deux types de boucles en PHP :

- la boucle `for` ;
- la boucle `while`.

## Spécifications

Complète les deux fonctions du fichier `lib/simple_looping.php`. Elles doivent effectuer le même calcul, mais avec des structures de boucle différentes.

Chaque fonction reçoit deux entiers : `$min` et `$max`.

- Calcule et retourne la somme de tous les entiers compris entre `$min` et `$max`, bornes incluses.
- Si `$min` est supérieur à `$max`, retourne `-1`.
- Utilise obligatoirement une boucle `for` dans `sum_with_for()`.
- Utilise obligatoirement une boucle `while` dans `sum_with_while()`.
- Retourne un entier avec `return` ; n'affiche pas le résultat avec `echo`.

Par exemple, la somme des entiers de 2 à 5 est égale à 2 + 3 + 4 + 5, soit 14.

| Appel | Résultat attendu |
| --- | ---: |
| `sum_with_for(1, 100)` | 5050 |
| `sum_with_for(101, 100)` | -1 |
| `sum_with_while(1, 100)` | 5050 |
| `sum_with_while(7, 42)` | 882 |
| `sum_with_while(101, 100)` | -1 |

## Vérifier ton code

Ouvre le terminal de l’atelier ou place-toi à la racine du dossier de l’exercice dans ton terminal local. Lance la suite de tests avec cette commande.

```bash
php tests.php
```

Les cinq tests vérifient les exemples du tableau. Relance-les après avoir complété les deux fonctions. Le résultat attendu est `5/5 tests réussis`.

## Suggestions et ressources complémentaires

- [La boucle for en PHP](https://www.php.net/manual/fr/control-structures.for.php)
- [La boucle while en PHP](https://www.php.net/manual/fr/control-structures.while.php)
- Pour parcourir une collection d'éléments (un tableau), PHP propose également la boucle `foreach`.
- Pense à utiliser une variable pour accumuler la somme et à faire évoluer le compteur à chaque itération.

## Enseignements clés

- Quelle est la différence entre les structures `for` et `while` ?
- Dans quelle partie de chaque boucle initialise-t-on et met-on à jour le compteur ?
- Pourquoi faut-il inclure la valeur maximale dans le calcul ?
