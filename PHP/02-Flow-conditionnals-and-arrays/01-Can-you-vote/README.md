# Exercice 01 — Peux-tu voter ?

## Contexte et objectifs

En PHP, les instructions `if / else` permettent d'exécuter un bloc de code différent selon qu'une condition est vraie (`true`) ou fausse (`false`).

L'objectif de cet exercice est de t'entraîner à modifier le flux d'exécution de ton programme à l'aide d'une condition.

Indice :

```php
if ($condition) {
    // Instructions exécutées si la condition est vraie
} else {
    // Instructions exécutées si la condition est fausse
}
```

## Spécifications

Complète la fonction `allowed_to_vote()` dans le fichier `lib/vote.php`.

- Elle reçoit en paramètre un âge entier.
- Elle retourne `true` si la personne a 18 ans ou plus.
- Elle retourne `false` si la personne a moins de 18 ans.
- Utilise une structure `if / else`.
- Retourne un booléen avec `return` : n'utilise pas `echo` pour afficher le résultat.

On suppose que l'âge fourni est valide. La fonction ne vérifie que le critère d'âge.

Exemples attendus :

| Appel | Valeur retournée |
| --- | --- |
| `allowed_to_vote(18)` | `true` |
| `allowed_to_vote(20)` | `true` |
| `allowed_to_vote(17)` | `false` |

## Vérifier ton code

Ouvre le terminal de l’atelier ou place-toi à la racine du dossier de l’exercice dans ton terminal local. Lance la suite de tests avec cette commande.

```bash
php tests.php
```

Les trois tests vérifient les âges de 17, 18 et 20 ans. Relance-les après avoir complété la fonction. Le résultat attendu est `3/3 tests réussis`.

## Enseignements clés

- Quelle est la syntaxe d'une condition `if / else` en PHP ?
- Quelle est la différence entre `return` et `echo` ?

## Optionnel

Sais-tu refactoriser le corps de ta fonction en une seule instruction ?
