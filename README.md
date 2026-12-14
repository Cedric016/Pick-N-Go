# PICK-N-GO

Application web de gestion pour une vente de packs de produits (clients, produits, commandes), réalisée avec PHP, FlightPHP et SQLite.

> Niveaux 1 et 2 et partie 1 du niveau 3 en place. Partie 2 du niveau 3 en place aussi : corbeille, alertes du tableau de bord, préférences et gestion de la perte de connexion. Les limites connues sont listées en section 10.

## 1. Prérequis

- PHP 8.1 ou supérieur
- Composer
- Extensions PHP `pdo_sqlite` et `sqlite3`

Vérifier les extensions :

```powershell
php -m
```

Les extensions `pdo_sqlite` et `sqlite3` doivent apparaître dans la liste. Si elles n'apparaissent pas, activez-les dans le fichier `php.ini` de votre PHP (retirer le `;` devant `extension=pdo_sqlite` et `extension=sqlite3`), puis relancez `php -m`.

## 2. Installation sous Windows / PowerShell

Ouvrir PowerShell dans le dossier du projet :

```powershell
composer install
php scripts/init-db.php
```

Démarrer le serveur :

```powershell
composer start
```

Ouvrir ensuite : http://localhost:8000

Si la commande `composer start` ne fonctionne pas :

```powershell
php -S localhost:8000 -t public public/index.php
```

### PHP installé avec XAMPP (exemple sur ce poste)

Le PHP de XAMPP ne lit pas toujours son `php.ini` automatiquement. Dans ce cas, indiquez le fichier explicitement :

```powershell
$php = "C:\xampp\php\windowsXamppPhp\php.exe"
$ini = "C:\xampp\php\php.ini"
& $php -c $ini -m                          # vérifier pdo_sqlite et sqlite3
& $php -c $ini scripts/init-db.php         # créer la base
& $php -c $ini -S localhost:8000 -t public public/index.php
```

Vérifier aussi que `curl` et `openssl` sont chargés si Composer échoue au téléchargement.

## 3. Structure

```text
PICK-N-GO/
├── app/
│   ├── Config/          # Configuration de l'application
│   ├── Controllers/     # Contrôleurs HTTP
│   ├── Core/            # Classes techniques (PDO, vues)
│   ├── Lang/            # Traductions (en.php)
│   ├── Models/          # Accès aux données
│   └── Views/           # Pages PHP
├── database/
│   ├── schema.sql       # Structure de la base
│   └── seed.sql         # Données de démonstration
├── docs/
│   ├── note-de-recherche.md  # Réponses aux pistes du cahier des charges
│   ├── charte.md        # Charte graphique et index des maquettes
│   ├── maquettes/       # Schémas des écrans (SVG)
│   └── captures/        # Captures de l'application
├── public/
│   ├── assets/css/      # Feuilles de style
│   ├── assets/js/       # JavaScript
│   ├── .htaccess
│   └── index.php        # Point d'entrée web
├── scripts/
│   ├── init-db.php      # Création et initialisation SQLite
│   ├── create-admin.php # Premier compte administrateur
│   └── migrate-*.php    # Mises à jour d'une base existante
├── tests/
│   └── run.php          # Tests automatisés
├── storage/             # Fichier SQLite local (non versionné)
├── .gitignore
└── composer.json
```

## 4. Routes disponibles

- `/` : accueil
- `/products` : catalogue des produits actifs avec leur catégorie (public, sans connexion)
- `/products?stock=bas` : produits en stock bas (stock inférieur à 10 ; filtre ignoré pour un visiteur)
- `/products/create` : création d'un produit (gestionnaire ou administrateur)
- `/products/{id}` : détail d'un produit (public, sans connexion)
- `/products/{id}/edit` : modification d'un produit (gestionnaire ou administrateur)
- `/products/{id}/delete` : confirmation puis suppression logique d'un produit (gestionnaire ou administrateur) ; suppression définitive réservée à l'administrateur, bloquée si le produit figure dans une commande
- `/orders` : liste des commandes (utilisateur connecté ; ses propres commandes pour un utilisateur)
- `/orders/create` : création d'une commande avec plusieurs lignes
- `/orders/{id}` : détail d'une commande et de ses lignes
- `/orders/{id}/edit` : modification d'une commande `draft`
- `/orders/{id}/status` : changement de statut (gestionnaire ou administrateur)
- `/orders?q=...&status=...&from=...&to=...&category_id=...&sort=...&direction=...` : recherche, filtres et tri côté serveur
- `/orders?late=1` : commandes en retard (validées depuis plus de 3 jours, pas encore livrées)
- `/dashboard` : alertes, chiffres et graphique des ventes (gestionnaire ou administrateur)
- `/profile` : profil du compte connecté (nom, prénom, e-mail) ; le rôle n'est jamais modifiable ici
- `/profile/preferences` : enregistrement de la langue (français ou anglais) et des notifications (formulaire POST de la page profil)
- `/profile/password` : changement de mot de passe (ancien mot de passe obligatoire)
- `/register` : inscription (compte `utilisateur`)
- `/login` : connexion ; `/logout` : déconnexion (formulaire POST)
- `/customers` : liste, recherche et pagination des clients (connexion requise)
- `/customers/create` : formulaire de création d'un client (connexion requise)
- `/customers/{id}` : détail d'un client (connexion requise)
- `/customers/{id}/edit` : modification d'un client (connexion requise)
- `/customers/{id}/delete` : confirmation puis suppression logique d'un client (gestionnaire ou administrateur) ; suppression définitive réservée à l'administrateur, bloquée si le client a des commandes
- `/corbeille` : clients et produits supprimés, avec filtre par type et recherche ; restauration (gestionnaire ou administrateur) et suppression définitive après confirmation (administrateur), bloquée si l'élément est lié à des commandes
- `/password/forgot` : demande de réinitialisation du mot de passe (message identique que le compte existe ou non)
- `/password/reset/{jeton}` : nouveau mot de passe, avec un lien valable 30 minutes et à usage unique
- `/verify/{jeton}` : confirmation d'une adresse e-mail (première vérification ou nouvelle adresse)
- `/verify/resend` : renvoi du lien de vérification (connexion requise)
- `/admin/journal` : journal des actions sensibles, avec filtres par action, utilisateur et date (administrateur)
- `/admin/utilisateurs` : gestion des rôles (administrateur ; on ne modifie pas son propre rôle)
- `/health` : vérification simple de l'application

## 5. Base de données

La base est créée dans `storage/pickngo.sqlite`.

Pour la recréer :

```powershell
php scripts/init-db.php
```

Attention : le script initialise la base en exécutant le schéma et les données de démonstration. Il ne supprime pas la base existante.

Si une base créée avant l'étape 2 contient les anciens statuts français, migrez-la sans supprimer les données :

```powershell
php scripts/migrate-order-status.php
```

Pour une base créée avant l'étape 7 (profil), ajoutez les colonnes `first_name` et `last_name` à `users` :

```powershell
php scripts/migrate-user-profile.php
```

Pour une base créée avant l'ajout des photos produits, ajoutez la colonne `image` à `products` :

```powershell
php scripts/migrate-product-image.php
```

Pour une base qui doit passer au catalogue « une image par produit » (renommage de la catégorie « Maison » en « Pack cuisine », produits de départ et images), lancez :

```powershell
php scripts/migrate-product-catalog.php
```

Ce script ne modifie ni les prix ni les stocks déjà saisis, ne supprime aucune donnée et peut être relancé sans effet supplémentaire.

Pour une base créée avant la partie 1 du niveau 3 (mot de passe oublié, vérification d'e-mail, journal, historique des statuts), lancez :

```powershell
php scripts/migrate-security-part1.php
```

Les comptes existants sont considérés comme vérifiés : la règle ne les bloque pas. Les tables sont créées sans supprimer de données.

Pour une base créée avant l'étape 3 de la partie 2 (préférences), créez la table `user_preferences`. Sans elle, les pages d'un utilisateur connecté renvoient une erreur :

```powershell
php scripts/migrate-user-preferences.php
```

Pour une base créée avant l'étape 4 de la partie 2 (perte de connexion), créez la table `form_submissions`. Sans elle, la création d'un client, d'un produit ou d'une commande échoue :

```powershell
php scripts/migrate-form-submissions.php
```

## 5 bis. Premier compte administrateur

Les comptes s'inscrivent sur `/register` et reçoivent le rôle `utilisateur`. Le premier administrateur se crée en ligne de commande :

```powershell
php scripts/create-admin.php
```

Le script demande l'e-mail puis le mot de passe (8 à 72 caractères). Attention : le mot de passe s'affiche pendant la saisie. Ne pas le taper devant un tiers.

**Comptes de démonstration :** aucun compte n'est fourni, pour ne pas publier de mot de passe dans le dépôt. Pour une démonstration, créez l'administrateur avec ce script, inscrivez deux comptes sur `/register`, vérifiez leur adresse avec les liens de `storage/mails/`, puis donnez à l'un le rôle `gestionnaire` dans `/admin/utilisateurs`.

## 5 ter. E-mails simulés, vérification et journal

Aucun e-mail n'est réellement envoyé. Chaque message est écrit dans `storage/mails/` (un fichier par message) : ouvrez-le pour récupérer le lien. Ce dossier contient des liens valables et n'est jamais versionné.

Règles en vigueur :

- **Mot de passe oublié :** le lien est valable 30 minutes et ne sert qu'une fois. Une nouvelle demande invalide les liens précédents. Trois demandes maximum par adresse sur 15 minutes ; au-delà, rien n'est envoyé. La réponse est identique dans tous les cas.
- **Vérification d'e-mail :** un compte créé par inscription doit confirmer son adresse (lien valable 24 heures). Tant que ce n'est pas fait, la consultation et la gestion du profil restent possibles, mais la création et la modification de clients, produits et commandes sont refusées. Trois renvois maximum par 15 minutes.
- **Changement d'adresse :** le lien est envoyé à la nouvelle adresse. L'ancienne reste active jusqu'à la confirmation.
- **Journal :** les connexions échouées, les créations de compte, les suppressions (logiques et définitives), les restaurations, les changements de mot de passe et de rôle sont enregistrés. Aucun mot de passe ni jeton n'est écrit dans le journal.
- **Notifications de commande :** quand le statut d'une commande change, le compte qui l'a créée et le compte lié au client reçoivent un e-mail simulé, sauf s'ils ont désactivé les notifications dans leur profil ou s'ils ont fait le changement eux-mêmes.
- **Perte de connexion :** si un envoi échoue, la saisie reste sur la page avec un bouton « Réessayer ». Un nouvel essai ne crée pas de doublon (identifiant unique par formulaire de création).
- **Historique des statuts :** chaque changement de statut d'une commande est enregistré avec son auteur et affiché dans le détail de la commande.
## 6. Entités prévues

- `users` : comptes et rôles
- `customers` : clients
- `categories` : catégories de produits
- `products` : catalogue et stock
- `orders` : commandes
- `order_lines` : lignes de commande
- `user_preferences` : langue et notifications de chaque compte
- `form_submissions` : formulaires de création déjà enregistrés (protection contre les doublons)

Les clés étrangères sont activées dans PDO. Authentification (inscription, connexion, déconnexion), droits par rôle, gestion des produits avec leurs catégories, commandes avec lignes, tableau de bord, profil et journal sont en place. Limite connue : les listes des produits et des commandes ne sont pas paginées.

## 7. Travail en binôme avec Git

Avant de commencer une séance :

```powershell
git pull
```

Après une tâche terminée :

```powershell
git add .
git commit -m "Initialise le squelette PICK-N-GO"
git push
```

Ne versionnez pas `vendor/` ni le fichier SQLite local. Le schéma et les données de démonstration (`database/*.sql`) doivent être versionnés.

## 8. Dépannage

- **Page sans style (CSS non chargé) :** le serveur doit être lancé avec `public/index.php` comme routeur (commande ci-dessus). Les fichiers de `public/assets/` sont alors servis directement.
- **Page inexistante :** `/inexistante` doit renvoyer une page 404 avec le code HTTP 404.
- **`php` bloqué par Windows (« stratégie de contrôle d'application ») :** utiliser un autre PHP (par exemple celui de XAMPP, section 2) ou demander à l'administrateur d'autoriser l'exécutable.
- **Base à recréer proprement :** relancer `scripts/init-db.php` ne supprime rien. Ne supprimez `storage/pickngo.sqlite` qu'après une sauvegarde, car il peut contenir des données saisies.

## 9. Tests automatisés

```powershell
composer test
```

Les tests recréent une base dans un dossier temporaire et lancent leur propre serveur (port 8799) : `storage/` n'est pas modifié. Ils vérifient les droits de chaque rôle sur toutes les routes et les parcours critiques (inscription, mot de passe oublié, commande, corbeille, préférences, journal). Une nouvelle route doit être ajoutée au tableau `$expected` de `tests/run.php`.

## 10. Fonctions non terminées et limites

| Fonction | État |
|---|---|
| Mise à jour du stock à la validation d'une commande | Non faite : le stock se modifie dans la fiche produit |
| Contrôle de la quantité commandée par rapport au stock | Non fait |
| Écran pour relier un compte à une fiche client | Non fait : sans ce lien, un utilisateur ne peut pas passer commande |
| Accès aux coordonnées des clients | À restreindre : tout compte connecté peut les consulter |
| Blocage après plusieurs échecs de connexion | Non fait : les échecs sont seulement journalisés |
| Déconnexion des autres navigateurs après un changement de mot de passe | Non faite |
| Pagination des produits et des commandes | Non faite (clients, corbeille et journal sont paginés) |
| Envoi réel des e-mails | Simulé dans `storage/mails/` |
| Traduction anglaise | Partielle : connexion, inscription, journal, rôles et erreurs des champs restent en français |
| Consultation hors ligne | Non faite : seule la saisie d'un formulaire est protégée |

## 11. Démonstration

Le déroulé de la démonstration du niveau 3 est dans `Avancement_binome_niveau3_partie2.md`, étape 6.
