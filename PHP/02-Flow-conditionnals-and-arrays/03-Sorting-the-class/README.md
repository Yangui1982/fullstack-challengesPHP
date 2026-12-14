# Exercice 03 — Sorting the class

## Contexte et objectifs

Le tableau (array) est une structure de données fondamentale en PHP. Il permet de stocker plusieurs valeurs dans une même variable. Un tableau PHP peut être indexé numériquement ou utiliser des clés associatives. Dans cet exercice, on travaille avec des tableaux indexés : le premier élément possède l'indice 0.

Tu vas apprendre à créer un tableau, à ajouter et récupérer des éléments, puis à trier des données. Le tri est une opération courante en développement.

Pour découvrir les fonctions disponibles, consulte la [documentation des tableaux en PHP](https://www.php.net/manual/fr/language.types.array.php) et la [documentation des fonctions de tri](https://www.php.net/manual/fr/array.sorting.php).

## Spécifications

### Étape 1 — Fonction class_sort

Complète la fonction `class_sort()` dans le fichier `lib/class_sort.php`.

- Elle prend en paramètre un tableau de noms d'étudiants (chaînes de caractères).
- Elle retourne un nouveau tableau indexé contenant les noms triés par ordre alphabétique, sans tenir compte de la casse (majuscules et minuscules).
- Elle conserve l'orthographe et la casse d'origine des noms.
- Le tableau d'origine ne doit pas être modifié.
- Un tableau vide doit retourner un tableau vide.
- Utilise `return` pour renvoyer le tableau, sans l'afficher dans cette fonction.

Les exemples utilisent des lettres ASCII. Le tri linguistique propre aux caractères accentués n'est pas évalué dans cet exercice.

Exemples :

```php
class_sort(["bob", "Felix", "Cedric"]);
// ["bob", "Cedric", "Felix"]

class_sort([]);
// []

class_sort(["Alex", "Claire", "Toni"]);
// ["Alex", "Claire", "Toni"]
```

Concentre-toi d'abord sur cette fonction. Tu peux consulter les différentes fonctions de tri proposées par PHP.

Lance les tests dans le terminal de l’atelier ou depuis le dossier de l’exercice.

```bash
php tests.php
```

Les six premières vérifications portent sur `class_sort()`. En ligne de commande PHP, `php spec/class_sort_spec.php` permet de les lancer seules.

### Étape 2 — Programme interactif

Complète le fichier `lib/interface.php` pour créer un programme utilisable depuis le terminal.

1. Demande à l'utilisateur le nom d'un premier étudiant.
2. Demande les autres noms un par un et stocke-les dans un tableau.
3. Termine la saisie lorsque l'utilisateur appuie sur Entrée sans écrire de nom (ou lorsque l'entrée standard est fermée).
4. Appelle la fonction `class_sort()` pour obtenir la liste triée.
5. Affiche le nombre d'étudiants et les noms triés, en anglais comme dans l'exemple ci-dessous.

Respecte le format d’affichage de la liste.

- les noms sont séparés par des virgules suivies d’un espace.
- les deux derniers noms sont séparés par ` and `, sans virgule avant `and`.
- s’il n’y a qu’un étudiant, affiche son nom seul et utilise `1 student`.
- s’il y a deux étudiants, utilise uniquement ` and ` entre leurs noms.
- si aucun nom n'est saisi, affiche `0 students` sans liste ni séparateur.

Démarre le programme dans le terminal de l’atelier ou depuis le dossier de l’exercice.

```bash
php lib/interface.php
```

Exemple d'exécution :

```text
Type a student name: felix
Type another student name or press enter to finish: Cedric
Type another student name or press enter to finish: bob
Type another student name or press enter to finish:
Congratulations! Your class has 3 students: bob, Cedric and felix
```

#### Indices

- Quel type de variable utiliser pour stocker tous les noms ?
- Pour afficher les messages, utilise `echo`. Pour lire une ligne depuis le terminal, utilise `fgets(STDIN)` et `trim()` pour retirer les espaces et les retours à la ligne.
- Comment savoir que l'utilisateur a terminé la saisie ?
- Quand faut-il appeler la fonction `class_sort()` ?
- Quelles fonctions permettent de compter les éléments d'un tableau, de retirer le dernier et de joindre les autres avec un séparateur ?

#### Tests de l'interface

Relance `php tests.php` pour exécuter les 16 vérifications du tri et de l’interface. Pour ne vérifier que l’interface en ligne de commande PHP, utilise `php spec/interface_spec.php`. Les tests lancent le programme avec des saisies simulées et vérifient le nombre d’étudiants, le format de la liste et la fin de la saisie. En PHP CLI, ils utilisent la fonction native `proc_open()`.

Complète les deux fichiers du dossier `lib`. Les tests sont dans `tests.php` et dans le dossier `spec/`. Des échecs sont attendus tant que le tri et la saisie restent à compléter.

## Points clés à retenir

À l'issue de cet exercice, tu dois savoir :

- créer un tableau ;
- ajouter un nouvel élément ;
- accéder à un élément avec son indice ;
- modifier un élément ;
- supprimer un élément à un indice donné ;
- trier un tableau sans modifier les données originales ;
- compter les éléments et produire une chaîne de caractères à partir d'un tableau ;
- récupérer une saisie utilisateur et gérer une boucle interactive.
