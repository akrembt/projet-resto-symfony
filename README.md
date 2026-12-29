<<<<<<< HEAD
# Jasmin & Braise

Application Symfony 7.4 pour un restaurant : les clients commandent en ligne ou réservent une table, les administrateurs gèrent le tout depuis un tableau de bord.

## Installer

Il faut PHP 8.2 ou plus récent et [Composer](https://getcomposer.org). Dans `php.ini`, les extensions `intl`, `fileinfo` et `pdo_sqlite` (ou `pdo_mysql`) doivent être activées. Avec XAMPP, retirez le `;` devant `extension=intl`.

```bash
composer install
composer demo                          # crée la base et charge les données fictives
php -S 127.0.0.1:8000 -t public
```

Ouvrez ensuite http://127.0.0.1:8000. `composer demo` efface les données existantes : ne le lancez pas sur une vraie base.

| Compte | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@resto.test | Admin2026resto |
| Client | client@resto.test | Client2026resto |

### Utiliser MySQL

Créez un fichier `.env.local` avec la ligne `DATABASE_URL="mysql://..."` donnée en exemple dans `.env`, puis :

```bash
php bin/console doctrine:database:create
composer demo
```

## Réponse au cahier des charges

| Demande | Où la voir |
|---|---|
| Gérer les produits, avec upload | `/admin/plats`, `ImagePlat` |
| Gérer commandes et réservations | `/admin/commandes`, `/admin/reservations` |
| Gérer les clients | `/admin/clients` |
| Statistiques | `/admin`, `Statistiques` |
| Inscription, connexion, compte | `/inscription`, `/connexion`, `/compte` |
| Liste de ses commandes et réservations | `/compte/commandes`, `/compte/reservations` |
| Recherche selon des critères | `/carte` : texte, catégorie, prix, végétarien, sans piment, tri |
| Panier | `/panier`, `Panier` |
| 4 entités avec CRUD (binôme), sans compter User | Categorie, Plat, TableResto, Reservation |

L'interface d'administration est faite à la main, sans bundle.

## Modèle de données

```mermaid
classDiagram
    User "1" --> "*" Commande : passe
    User "1" --> "*" Reservation : fait
    TableResto "1" --> "*" Reservation : accueille
    Categorie "1" --> "*" Plat : regroupe
    Commande "1" *-- "*" LigneCommande : contient
    Plat "0..1" <-- "*" LigneCommande : concerne
    class User { email; roles; password; prenom; nom; telephone; adresse; actif }
    class Categorie { nom; description; position }
    class Plat { nom; description; prix; image; vegetarien; epice; disponible; misEnAvant }
    class TableResto { numero; places; emplacement; enService }
    class Reservation { debut; personnes; statut; note }
    class Commande { reference; mode; statut; adresseLivraison; fraisLivraison; total }
    class LigneCommande { nomPlat; prixUnitaire; quantite }
```

Les prix sont des entiers en millimes (12500 = 12,500 DT) pour éviter les erreurs d'arrondi. `LigneCommande` recopie le nom et le prix du plat : une ancienne commande ne change pas si la carte change.

## Sécurité

| Menace | Protection | À montrer pendant la démo |
|---|---|---|
| XSS | Twig échappe tout ce qui est affiché. L'en-tête CSP (`EntetesSecurite`) bloque les scripts étrangers au site. | Ajouter un plat nommé `<script>alert(1)</script>` : le texte s'affiche, rien ne s'exécute. |
| Injection SQL | Doctrine avec `setParameter()` partout (`PlatRepository`) | Chercher `' OR '1'='1` sur la carte : aucun résultat. |
| CSRF | Jeton dans chaque formulaire et bouton (`VerifieCsrf`). Les suppressions sont en POST. | Modifier `_token` avec les outils du navigateur, puis supprimer un plat : erreur 403 en production. |
| Accès interdit | `access_control`, rôles, et `ProprietaireVoter` pour les commandes et réservations | Ouvrir `/admin` avec le compte client. |
| Force brute | 5 essais par quart d'heure | Se tromper 5 fois de mot de passe. |
| Upload dangereux | Type vérifié sur le contenu, nom aléatoire, exécution interdite dans `public/uploads` | Renommer un fichier `.php` en `.jpg` et l'envoyer. |

Les mots de passe sont hachés. La validation existe dans le navigateur et, surtout, sur le serveur.

## Tests

```bash
composer test
```

34 tests couvrent les parcours client, les CRUD et les attaques ci-dessus. Ils utilisent leur propre base SQLite.

## Mode production

Créez `.env.local` :

```dotenv
APP_ENV=prod
APP_SECRET=mettez-ici-une-longue-valeur-aleatoire
DATABASE_URL="..."
```

Pour obtenir une valeur : `php -r "echo bin2hex(random_bytes(16));"`. Puis :

```bash
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:creer-admin
```

Pour une démo en production avec les données fictives, lancez d'abord `composer demo`, puis créez `.env.local` et exécutez `php bin/console cache:clear`.

Sur un hébergeur, la racine du site doit être le dossier `public`, le serveur doit pouvoir écrire dans `var` et `public/uploads/plats`, et le site doit être en HTTPS. Avec Apache, `public/.htaccess` est déjà prêt. Ne publiez pas les comptes de démonstration.

## Travailler avec git

Chaque membre du groupe doit faire ses propres commits.

```bash
git init
git config user.name "Votre nom"
git config user.email "votre@email"
```

Une répartition possible à deux : le site client (`src/Controller`, `templates/carte`, `compte`, `reservation`, `securite`) et l'administration (`src/Controller/Admin`, `templates/admin`, `Statistiques`).

## Avant de rendre

Remplacez l'adresse, le téléphone et l'e-mail fictifs dans `config/services.yaml`.

Bibliothèques incluses dans `public` : Bootstrap et Bootstrap Icons (MIT), Chart.js (MIT), polices Bricolage Grotesque et Figtree (OFL).
=======
# projet-resto-symfony
Application web de gestion de restaurant développée avec Symfony 7.4 : gestion des plats, commandes, réservations et tableau de bord administrateur.
>>>>>>> 6aaf5036f28b05d42e3e1e96e1db35ea5bd0a800
