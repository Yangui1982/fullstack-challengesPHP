# Exercice 05 — Debug Gym

## Contexte et objectifs

Il n'y a qu'une chose essentielle à retenir de cet exercice : **LIS L'ERREUR !**

En PHP, lorsque le programme rencontre une erreur, le message du terminal donne généralement des indications utiles :

- le type d'erreur rencontrée ;
- le fichier concerné et le numéro de ligne ;
- une description du problème ;
- la trace d'exécution (stack trace), qui indique la succession des appels de fonctions.

L'objectif est d'apprendre à localiser une erreur, à en comprendre la cause et à corriger le code.

## Spécifications

Le fichier `lib/bugged_concatenate.php` contient volontairement des erreurs. Il contient deux fonctions :

- `bugged_concatenate()` doit recevoir un tableau, concaténer ses éléments dans l'ordre et retourner la chaîne obtenue en majuscules ;
- `build_1984_title()` doit utiliser la première fonction pour retourner exactement la chaîne `1984 GEORGE ORWELL`.

Lance le test dans le terminal de l’atelier ou depuis le dossier de l’exercice.

```bash
php tests.php
```

Dans un terminal PHP sur ton poste, tu peux aussi exécuter directement `php spec/bugged_concatenate_spec.php`.

Lis le type de l’erreur, son message et sa trace dans le terminal. Repère la ligne concernée, puis corrige `lib/bugged_concatenate.php`.

Relance le test après chaque correction. Une première erreur peut en masquer une autre.

Concentre tes corrections sur `lib/bugged_concatenate.php`. La concaténation doit fonctionner aussi avec d’autres tableaux.

L’exercice est terminé lorsque le test affiche le résultat suivant.

```text
[OK] build_1984_title()
Résultat : 1/1 test réussi.
```

Aucune bibliothèque externe n'est nécessaire. L'exercice est prévu pour PHP 8 (CLI).

## Points clés à retenir

- Lire et comprendre un message d'erreur PHP.
- Repérer l'origine d'une erreur dans la trace d'exécution.
- Vérifier les types des arguments transmis aux fonctions.
- Corriger une erreur à la fois, puis relancer le programme.
