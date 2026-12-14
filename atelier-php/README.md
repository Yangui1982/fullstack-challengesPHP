# Atelier PHP · BTS SIO

L’atelier organise les exercices du dépôt par chapitre et prend en charge PHP et JavaScript. En mode en ligne, les élèves créent leur compte ou se connectent depuis l’accueil, puis ouvrent l’atelier pour coder et lancer les tests. L’enseignant se connecte depuis le même accueil pour consulter le tableau de bord réservé à son compte administrateur. Le serveur PHP conserve les comptes et les résultats dans SQLite en local ou PostgreSQL sur Heroku. Le navigateur exécute les programmes et garde les brouillons.

## Essayer la version en ligne sur un poste

Depuis la racine du dépôt, prépare le moteur PHP WebAssembly. Cette étape utilise Node.js 24.18 ou plus récent et npm 11.16 ou plus récent.

```bash
npm ci --prefix atelier-php/browser
npm run build --prefix atelier-php/browser
```

Le dossier généré `atelier-php/assets/runtime/` contient les fichiers à servir aux navigateurs. Pour lancer la version en ligne en local, utilise PHP 8 avec `pdo_sqlite`.

```bash
mkdir -p "$HOME/.local/share/atelier-php"
export ATELIER_CLASS_DB="$HOME/.local/share/atelier-php/classe.sqlite"
export ATELIER_ONLINE=1
```

La première fois, crée le compte administrateur dans cette base avec la commande suivante. Si le compte existe déjà, passe directement au démarrage du serveur.

```bash
php atelier-php/creer-admin.php professeur "Enseignant BTS SIO"
```

Conserve le mot de passe généré par la commande, puis démarre le serveur dans le même terminal.

```bash
php -S 127.0.0.1:8000 -t atelier-php
```

Ouvre [la page d’accueil](http://127.0.0.1:8000/). Les élèves utilisent **Créer un compte** ou **Connexion élève**. Avec le compte `professeur`, choisis **Connexion enseignant** pour consulter les résultats, créer un compte élève ou réinitialiser son mot de passe.

## Déployer sur Heroku

Utilise **Heroku Postgres** pour conserver les comptes et le suivi. Heroku remplace périodiquement les dynos et efface les fichiers qu’ils ont écrits, y compris les bases SQLite. L’atelier récupère la connexion PostgreSQL dans `DATABASE_URL`. [SQLite sur Heroku](https://devcenter.heroku.com/articles/sqlite3)

Les étapes suivantes utilisent une application Heroku **Cedar** dédiée à l’atelier. Connecte le CLI avec `heroku login`, puis saisis son nom et configure les buildpacks. Node.js compile les fichiers WebAssembly avant que le buildpack PHP prépare le serveur. [Ordre des buildpacks](https://devcenter.heroku.com/articles/managing-buildpacks#add-multiple-buildpacks)

```bash
atelier_app=nom-de-ton-application
heroku buildpacks:set heroku/php --app "$atelier_app"
heroku buildpacks:add --index 1 heroku/nodejs --app "$atelier_app"
heroku config:set ATELIER_ONLINE=1 ATELIER_TRUST_PROXY=1 --app "$atelier_app"
heroku addons --app "$atelier_app"
```

Le routeur HTTPS d’Heroku transmet le protocole à PHP. `ATELIER_TRUST_PROXY=1` est à réserver à Heroku ou à un proxy de confiance qui contrôle cet en-tête. [HTTPS sur Heroku](https://help.heroku.com/J2R1S4T8/can-heroku-force-an-application-to-use-ssl-tls)

Si l’application ne dispose pas encore de Heroku Postgres, vérifie le tarif du forfait avant de créer l’extension payante. Heroku fournit la variable `DATABASE_URL` après création. Utilise `ATELIER_CLASS_DB` pour une installation SQLite distincte. [Provisionner Heroku Postgres](https://devcenter.heroku.com/articles/provisioning-heroku-postgres)

```bash
heroku addons:create heroku-postgresql:essential-0 --app "$atelier_app"
heroku pg:wait --app "$atelier_app"
```

Après avoir commité les fichiers du projet, envoie ton commit à Heroku et crée le compte enseignant depuis le terminal. Le build compile le moteur du navigateur à partir des dépendances verrouillées. Le `Procfile` configure `atelier-php/` comme racine du site.

```bash
git push "https://git.heroku.com/${atelier_app}.git" HEAD:main
heroku run --app "$atelier_app" -- php atelier-php/creer-admin.php professeur "Enseignant BTS SIO"
heroku open --app "$atelier_app"
```

Depuis l’accueil HTTPS, choisis **Connexion enseignant** et saisis le mot de passe généré sur Heroku. Les élèves utilisent **Créer un compte** ou **Connexion élève** sur cette même page. La base PostgreSQL de l’application Heroku possède ses propres comptes.

## Mettre la version en ligne sur un autre hébergement

1. Prépare le dossier `assets/runtime/` avec la commande de compilation ci-dessus. Déploie `atelier-php/` avec ces fichiers, ainsi que les dossiers d’exercices comme `PHP/`, à côté de lui. Choisis `atelier-php/` comme racine web du site HTTPS.
2. Configure les variables PHP `ATELIER_ONLINE=1` et `ATELIER_CLASS_DB` sur un hébergement avec disque persistant. Donne à `ATELIER_CLASS_DB` un chemin absolu hors de la racine web et du dépôt. Le compte système qui exécute PHP doit avoir accès en lecture et en écriture au fichier et à son dossier.
3. Crée le premier compte enseignant avec `php atelier-php/creer-admin.php professeur "Enseignant BTS SIO"` en utilisant cette même base. Communique l’adresse d’accueil aux élèves pour qu’ils créent leur compte. Depuis l’accueil, choisis **Connexion enseignant** pour consulter le tableau de bord. Node.js sert à compiler les fichiers du navigateur et peut être utilisé sur le poste qui prépare le déploiement.

Sur Apache, par exemple, définis les variables dans la configuration du site.

```apache
SetEnv ATELIER_ONLINE 1
SetEnv ATELIER_CLASS_DB "/chemin/prive/classe.sqlite"
AddType application/wasm .wasm
```

Le tableau de bord affiche les résultats transmis par les navigateurs. Utilise-les pour suivre les tentatives et la progression. Pour les exercices PHP, le moteur WebAssembly fournit les fichiers du TP et les lignes saisies au terminal. Les futurs tests qui dépendent d’un processus système ou d’un service externe demandent une vérification de compatibilité. [Documentation PHP.wasm](https://developer.wordpress.org/playground/developers/architecture/php-wasm-packages/)

## Utiliser le mode local sans compte

En mode local, chaque élève lance l’atelier sur son poste pour exécuter son propre code PHP.

Les programmes PHP interactifs utilisent le moteur WebAssembly du navigateur. Compile-le sur le poste qui sert l’atelier avec les commandes de démarrage de la version en ligne. Les tests PHP locaux s’exécutent avec le PHP installé sur ce poste. [Commandes de compilation](#essayer-la-version-en-ligne-sur-un-poste)

### Lancer l’atelier avec XAMPP sous Windows

1. Place une copie du dépôt dans `C:\xampp\htdocs\fullstack-challengesPHP`. Si XAMPP a été installé ailleurs, utilise son dossier `htdocs`. Le dossier `atelier-php` doit être à côté de `PHP`, qui contient les exercices et leurs tests.
2. Ouvre le panneau de contrôle XAMPP et démarre **Apache**.
3. Ouvre [l’accueil sur localhost](http://localhost/fullstack-challengesPHP/atelier-php/) et clique sur **Ouvrir l’atelier local**. Si Apache écoute sur un autre port, ajoute-le à l’adresse. Pour le port 8080, utilise [cette adresse](http://localhost:8080/fullstack-challengesPHP/atelier-php/).
4. Dans le terminal de l’atelier, saisis `php --version` pour vérifier que PHP en ligne de commande est accessible.

### Lancer l’atelier avec Ubuntu sous WSL2

Depuis la racine du dépôt, lance la commande suivante et laisse le terminal ouvert.

```bash
php -S 127.0.0.1:8000
```

Ouvre [la page d’accueil](http://127.0.0.1:8000/) et clique sur **Ouvrir l’atelier local**. L’adresse directe des exercices est [http://127.0.0.1:8000/atelier-php/atelier.php](http://127.0.0.1:8000/atelier-php/atelier.php). Si ce port est occupé, remplace-le dans la commande et dans l’adresse. Pour arrêter le serveur, utilise **Ctrl+C** dans le terminal qui l’exécute.

## Coder et tester

Dans un cours, **Essayer dans l’atelier** ouvre l’éditeur et le terminal avec le code de l’exemple. Clique sur **Exécuter** ou saisis la commande PHP affichée dans le terminal. Tu peux modifier le code, le relancer et rétablir l’exemple avec **Réinitialiser**.

1. Choisis un exercice dans **Parcours** et lis les **Consignes**.
2. Ouvre un fichier dans l’explorateur et complète le code dans l’éditeur.
3. Depuis la racine de l’exercice, tape `php tests.php` pour un exercice PHP ou `js tests.js` pour un exercice JavaScript, puis appuie sur **Entrée**. Au départ, certains tests échouent puisque les fonctions sont à compléter.

Utilise les touches **↑** et **↓** à l’invite pour retrouver tes commandes précédentes.

### Se déplacer et lancer un programme

Dans un exercice qui contient `lib/interface.php`, tape les deux commandes suivantes dans le terminal, en validant chacune avec **Entrée**.

```text
cd lib
php interface.php
```

Depuis la racine de l’exercice, `php lib/interface.php` lance le même programme. Pour repasser les tests depuis `lib`, tape `php ../tests.php` ou reviens à la racine avec `cd ..`.

### Saisir les réponses au programme

Le programme PHP se lance dès la commande. Le terminal affiche chaque message écrit par le programme, puis attend une ligne quand celui-ci appelle `fgets(STDIN)`. Tape ta réponse et valide-la avec **Entrée**.

Pour le coach, valide chaque message avec **Entrée** et attends sa réponse avant de continuer. Utilise la phrase de sortie prévue par ton code pour terminer la conversation. **Ctrl+D** envoie la fin de l’entrée et **Ctrl+C** interrompt le programme.

Dans les exercices **Quel est ton nom ?** et **Coaching stupide**, `lib/interface.php` contient des instructions à compléter. Les onze tests du coach portent sur les fonctions de `lib/coach_answer.php`. Même avec **11/11**, complète aussi `lib/interface.php` pour afficher les invites, lire les messages et afficher les réponses.

| Commande | Utilisation |
| --- | --- |
| `php tests.php` | Lancer les tests de l’exercice PHP ouvert |
| `js tests.js` | Lancer les tests de l’exercice JavaScript ouvert |
| `php essais.php` | Exécuter le fichier d’essais de l’exercice 01 |
| `php lib/interface.php` | Essayer le programme des exercices 02 à 04 depuis la racine |
| `php --version` ou `php -v` | Afficher la version de PHP utilisée |
| `cd lib` | Se déplacer dans le dossier `lib` |
| `cd ..` ou `cd` | Remonter d’un dossier ou revenir à la racine |
| `pwd` | Afficher le dossier courant de l’exercice |
| `ls` | Lister les fichiers et sous-dossiers |
| `help` | Afficher les commandes disponibles |
| `clear` | Effacer la sortie du terminal |

### Conserver et rendre son travail

Les brouillons sont enregistrés dans le navigateur, pour l’adresse utilisée. Garde la même adresse et le même profil de navigateur pour les retrouver. Par exemple, `localhost` et `127.0.0.1` ont des sauvegardes distinctes. Effacer les données du site supprime les brouillons.

Pour rendre ton travail, clique sur **Télécharger** dans l’éditeur pour chaque fichier modifié. Replace-le à l’emplacement indiqué par l’atelier dans le dossier correspondant de ton fork. Si tu as travaillé sur plusieurs `lib/interface.php`, télécharge puis range chaque fichier séparément pour conserver le bon nom. Termine par les commits et le `git push` prévus dans les consignes du TP.

## Relier des installations XAMPP à un serveur de classe

Le **serveur de classe** conserve les comptes et les derniers résultats des tests. Chaque élève ouvre son atelier local sous XAMPP, se connecte avec son compte et exécute ses tests sur son poste. L’atelier local envoie à la classe l’identifiant de l’exercice et son résultat. Les brouillons sont conservés dans le navigateur, pour chaque compte. Le tableau de bord sert au suivi pédagogique des essais effectués sur les postes élèves.

### Préparer le serveur de classe

Utilise une installation PHP 8 avec `pdo_sqlite` sur un serveur HTTPS accessible par les postes élèves. Déploie le même dépôt et le même catalogue de chapitres que sur leurs postes. Configure `ATELIER_CLASS_DB` pour les requêtes PHP avec un chemin absolu vers un fichier SQLite dans un dossier accessible en écriture par PHP, hors du dossier servi par le serveur web. Chaque installation utilise une seule configuration, `ATELIER_CLASS_DB` sur le serveur de classe ou `ATELIER_CLASS_URL` sur le poste élève.

Sur le serveur, depuis la racine du dépôt, initialise le compte administrateur avec la même valeur de `ATELIER_CLASS_DB`. Exemple sous Ubuntu.

```bash
mkdir -p "$HOME/.local/share/atelier-php"
export ATELIER_CLASS_DB="$HOME/.local/share/atelier-php/classe.sqlite"
php atelier-php/creer-admin.php professeur "Enseignant BTS SIO"
```

Le terminal affiche le mot de passe généré. Vérifie que le compte système qui exécute PHP peut lire et écrire le fichier SQLite créé. Connecte-toi ensuite sur `/atelier-php/classe.php`. Depuis le tableau de bord, crée un compte par élève et communique à chacun ses identifiants individuellement. Tu peux y réinitialiser un mot de passe et consulter la progression par chapitre.

Si l’hébergement utilise Apache et PHP-FPM, vérifie que PHP reçoit l’en-tête `Authorization` sur la route `class-api.php`. Apache peut le transmettre avec la directive `CGIPassAuth On`. [Documentation Apache](https://httpd.apache.org/docs/2.4/fr/mod/core.html#cgipassauth)

### Relier les postes élèves sous XAMPP

Sur chaque poste, ajoute ce bloc dans la configuration Apache, en adaptant le chemin du dépôt et l’adresse HTTPS réelle du serveur de classe. PHP doit disposer de l’extension `curl`.

```apache
<Directory "C:/xampp/htdocs/fullstack-challengesPHP/atelier-php">
    SetEnv ATELIER_CLASS_URL "https://classe.exemple.fr/fullstack-challengesPHP/atelier-php/"
</Directory>
```

Redémarre Apache et ouvre l’atelier avec son adresse locale habituelle. Le formulaire de connexion utilise le compte distribué par l’enseignant. Le premier lancement de `php tests.php` ajoute un résultat au tableau de bord. [Directive SetEnv d’Apache](https://httpd.apache.org/docs/2.4/fr/mod/mod_env.html#setenv)

### Essayer les deux modes sur un même poste

Pour une démonstration avec des comptes fictifs, lance le serveur de classe sur le port 8001 dans le terminal où `ATELIER_CLASS_DB` est défini.

```bash
php -S 127.0.0.1:8001
```

Dans un autre terminal, démarre le poste élève depuis la racine du même dépôt.

```bash
env -u ATELIER_CLASS_DB ATELIER_CLASS_URL=http://127.0.0.1:8001/atelier-php/ php -S 127.0.0.1:8000
```

Ouvre [le tableau de bord enseignant](http://127.0.0.1:8001/atelier-php/classe.php) pour créer un compte élève, puis [l’atelier élève](http://127.0.0.1:8000/atelier-php/) pour te connecter avec ce compte. Lance les tests et actualise le tableau de bord pour y voir le résultat.

## Ajouter un chapitre avec ses exercices et ses tests

### 1. Créer le dossier du nouvel exercice

Voici un exemple pour un chapitre **Conditions** et un premier exercice **Vérifier la majorité**.

```text
PHP/02-Conditions/01-Majorite/
├── README.md
├── lib/
│   └── majorite.php
└── tests.php
```

Dans le `README.md`, écris l’énoncé et les résultats attendus.

```markdown
# Vérifier la majorité

Complète la fonction `est_majeur(int $age): bool` dans `lib/majorite.php`.
Elle renvoie vrai à partir de 18 ans.
```

Le fichier `lib/majorite.php` contient le code de départ.

```php
<?php

declare(strict_types=1);

function est_majeur(int $age): bool
{
    // TODO : comparer l’âge à l’âge de la majorité.
    return false;
}
```

Le fichier `tests.php` charge le code avec `__DIR__`. Il quitte avec le code `0` si tous les tests réussissent et avec un code différent de `0` en cas d’échec.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/lib/majorite.php';

$cas = [17 => false, 18 => true];
$reussis = 0;

foreach ($cas as $age => $attendu) {
    if (est_majeur($age) === $attendu) {
        $reussis++;
        echo "[OK] Âge $age\n";
    } else {
        echo "[ECHEC] Âge $age\n";
    }
}

$total = count($cas);
echo "Résultat : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
```

### 2. Déclarer le chapitre dans l’atelier

Crée `atelier-php/chapitres/02-conditions.php` avec ce contenu.

```php
<?php

declare(strict_types=1);

return [
    'title' => 'Conditions',
    'sourceDir' => 'PHP/02-Conditions',
    'exercises' => [
        'conditions-01-majorite' => [
            'title' => 'Vérifier la majorité',
            'directory' => '01-Majorite',
            'files' => ['lib/majorite.php'],
            'summary' => 'Écrire une fonction qui utilise une condition.',
            'testCount' => 2,
        ],
    ],
];
```

Les fichiers de configuration sont chargés dans l’ordre de leur nom. Pour ajouter un exercice au même chapitre, ajoute une entrée dans `exercises`. Donne à chaque exercice un identifiant unique dans l’atelier, en lettres minuscules, chiffres et tirets. Garde cet identifiant pour retrouver les brouillons déjà enregistrés.

L’atelier ouvre les fichiers de `files` dans l’éditeur, propose un lien vers l’énoncé et affiche `tests.php` en lecture seule. La commande `php tests.php` exécute ce dernier fichier avec le code saisi par l’élève.

- Pour afficher un score chiffré, indique `testCount` et fais terminer la sortie des tests par une ligne comme `Résultat : 1/2 tests réussis.`. Sans `testCount`, l’atelier indique la réussite ou l’échec d’après le code de sortie.
- Si tes tests utilisent des fichiers annexes, déclare leurs chemins dans `support`, par exemple `'support' => ['fixtures/cas.json']`. L’atelier les affiche en lecture seule et les rend disponibles pendant l’exécution.
- Pour proposer un programme d’essai PHP, ajoute `demo` avec un `file` déjà déclaré dans `files`. Utilise `'interactive' => true` si le programme lit `STDIN`. Le terminal affiche les invites écrites par le programme. Des exemples de programmes d’essai figurent dans [01-bases.php](chapitres/01-bases.php).

### 3. Vérifier l’ajout

Depuis le dossier de l’exercice, lance `php tests.php`. Avec le code de départ de cet exemple, le résultat attendu est **1 test réussi sur 2**. Recharge ensuite l’atelier, ouvre le chapitre **Conditions**, puis lance les tests depuis le navigateur.

### Déclarer un exercice JavaScript

Dans la configuration d’un chapitre, ajoute `'language' => 'javascript'` au chapitre ou à un exercice. Déclare dans `files` les fichiers `.js` que l’élève peut modifier. Place un `README.md` et un `tests.js` à la racine de l’exercice. La commande du terminal est `js tests.js`.

Par exemple, dans `lib/calcul.js`, fournis la fonction à compléter.

```javascript
function addition(a, b) {
    // Compléter ce calcul.
    return 0;
}

module.exports = { addition };
```

Dans `tests.js`, charge les fonctions à tester avec `require()` et déclare la vérification avec `test()` et `assert()`.

```javascript
const { addition } = require('./lib/calcul');

test('Addition de deux nombres', () => {
    assert(addition(2, 3) === 5);
});
```

Le terminal affiche le résultat à chaque lancement. Indique `'testCount' => 1` dans cet exemple pour afficher le score dans le tableau de bord. Pour recevoir une saisie dans un programme JavaScript, déclare un fichier dans `demo` avec `'interactive' => true` et utilise `readLine()`. Le terminal demande les réponses avant le lancement. Déclare leurs intitulés dans `fields` pour un nombre fixe de réponses. Pour une saisie libre, termine avec `:fin` ou **Ctrl+D**.

## Dépannage

- **Page introuvable sous XAMPP**. Vérifie que le panneau de contrôle affiche Apache comme démarré, que le port correspond à l’adresse et que le fichier `index.php` se trouve bien dans `htdocs\fullstack-challengesPHP\atelier-php`.
- **Exécution indisponible**. Ouvre l’atelier via `localhost` ou `127.0.0.1` sur la machine qui le sert. Sous Windows, vérifie l’exécutable de XAMPP depuis PowerShell avec `& 'C:\xampp\php\php.exe' --version`, en adaptant son chemin si nécessaire. Sous WSL2, teste `php --version`. Le PHP du serveur doit pouvoir lancer un processus avec `proc_open` et `proc_terminate`. Sous XAMPP, vérifie le paramètre `disable_functions` dans le `php.ini` ouvert via le bouton **Config** d’Apache, puis redémarre Apache si tu modifies sa configuration.
- **Un programme s’arrête après quelques secondes**. Le terminal limite la durée d’exécution. Pour les programmes interactifs, fournis les réponses attendues et traite la fin de l’entrée lorsque `fgets(STDIN)` renvoie `false`.
