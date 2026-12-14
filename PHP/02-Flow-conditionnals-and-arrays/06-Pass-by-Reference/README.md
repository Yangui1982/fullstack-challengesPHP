# Exercice 06 — Fonctions modifiantes et passage par référence

## Contexte et objectifs

Une fonction peut retourner un résultat, mais elle peut aussi modifier directement les données qui lui sont transmises.

En PHP, les tableaux sont normalement transmis par valeur : modifier le paramètre d'une fonction ne modifie pas le tableau de l'appelant.

Pour permettre à une fonction de modifier la variable d'origine, on peut passer son argument **par référence**. On ajoute le symbole `&` devant le nom du paramètre dans la déclaration de la fonction.

Exemple :

```php
function add_item(array &$items): void
{
    $items[] = "nouveau";
}

$items = ["premier"];
add_item($items);

// $items contient maintenant ["premier", "nouveau"].
```

Le type de retour `void` indique que la fonction ne doit pas retourner de valeur.

## Spécifications

Complète la fonction `horse_racing_format()` dans le fichier `lib/horse_racing.php`.

Elle doit modifier directement le tableau de noms de chevaux fourni en argument pour le rendre accessible au présentateur de la course.

Contraintes :

- Le tableau transmis est une liste indexée à partir de 0.
- Chaque cheval doit conserver sa position d'origine, numérotée à partir de 1.
- Ajoute cette position suivie d'un tiret avant le nom du cheval, et un point d'exclamation après son nom.
- Inverse ensuite l'ordre des éléments dans le tableau pour présenter les chevaux du dernier au premier.
- Le tableau d'origine doit être modifié, sans avoir à récupérer une valeur de retour.
- La fonction ne doit rien afficher et ne doit pas retourner de valeur.

Exemple :

```php
$race_array = ["Abricot du Laudot", "Black Caviar", "Brigadier Gerard"];

horse_racing_format($race_array);

// $race_array contient désormais :
// ["3-Brigadier Gerard!", "2-Black Caviar!", "1-Abricot du Laudot!"]
```

C'est le seul format que le présentateur comprendra !

## Vérifier ton code

Ouvre le terminal de l’atelier ou place-toi à la racine du dossier de l’exercice dans ton terminal local. Lance la suite de tests avec cette commande.

```bash
php tests.php
```

Les tests vérifient que le tableau d'origine est effectivement modifié et que le format correspond exactement au résultat demandé. Ils vérifient aussi les cas d'un tableau vide et d'un seul cheval.

N'hésite pas à ouvrir le fichier du dossier `spec` et à lire le code des tests pour comprendre les vérifications effectuées. Ne modifie pas ce fichier.

## Suggestions et ressources complémentaires

- [Le passage d'arguments par référence](https://www.php.net/manual/fr/functions.arguments.php#functions.arguments.by-reference)
- [La fonction array_reverse()](https://www.php.net/manual/fr/function.array-reverse.php)
- [La boucle foreach](https://www.php.net/manual/fr/control-structures.foreach.php)

Attention : toutes les fonctions PHP n'ont pas le même comportement. Par exemple, `sort()` modifie le tableau qui lui est transmis, tandis que `array_reverse()` retourne un nouveau tableau et ne modifie pas l'original à elle seule.

## Enseignements clés

- Quelle est la différence entre le passage par valeur et le passage par référence ?
- Comment une fonction déclarée avec un paramètre précédé de `&` peut-elle modifier une variable de l'appelant ?
- Quelle est la différence entre les opérateurs de comparaison `==` et `===` ? Pour des tableaux, `==` vérifie l'égalité des paires clé/valeur ; `===` exige aussi le même ordre et les mêmes types.
- Quelle différence existe-t-il entre un tableau et un objet en PHP ? Les tableaux n'ont pas d'identifiant d'objet. Pour un objet, il est possible d'obtenir un identifiant avec `spl_object_id()` ; la comparaison stricte `===` entre deux objets vérifie si les deux variables désignent la même instance.

Les tests ne nécessitent aucune bibliothèque externe (PHP 8 CLI).
