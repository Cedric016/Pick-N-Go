# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Cedric016 |
| ETU 1 (numéro étudiant du membre 1) | 4208 |
| Membre 2 (nom, prénom) | HFLandry |
| ETU 2 (numéro étudiant du membre 2) | 4209 |
| Contexte choisi (gargote, papeterie, autre) | Application vente de pack de produit |
| Nom du projet | PICK N GO |
| Adresse du dépôt Git | https://github.com/Cedric016/Pick-N-Go.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-09 |
| 2 | Environnement installé | Terminé | 2026-12-09 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-09 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-14 |
| 5 | Modèle de données et base SQLite | Terminé | 2026-12-09 |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-09 |
| 7 | Authentification et rôles | Terminé | 2026-12-09 |
| 8 | Maquettes et retours visuels | Terminé | 2026-12-14 |
| 9 | Jalon de fin de séance | Terminé | 2026-12-09 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** d'après l'historique Git, création du dépôt par le membre 1 (Cedric016), squelette de l'application et `.gitignore` par le membre 2 (HFLandry).

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.1.25, XAMPP ; le PHP 8.5.5 initialement prévu est bloqué sur ce poste par Device Guard)
- [x] Composer installé (version : 2.9.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** PHP 8.5.5 bloqué par Device Guard sur un poste : utilisation du PHP de XAMPP (8.1.25). Ce PHP ne lit pas toujours son `php.ini` : le fichier est indiqué avec l'option `-c`. La procédure est dans le `README`, section 2.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. Le navigateur demande une adresse, par exemple `GET /customers/1` ; le serveur lance `public/index.php`, qui charge la configuration et `app/Routes.php`.
2. Flight compare l'adresse aux routes et appelle la méthode prévue, ici `CustomerController::show("1")`, qui vérifie les droits puis demande le client au modèle (requête SQL).
3. Le contrôleur donne les données à une vue, qui produit le HTML renvoyé au navigateur ; si rien ne correspond, la réponse est une page 404.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire, se connecter | Oui | Oui (déconnexion) | Oui (déconnexion) | Oui (déconnexion) |
| Voir le catalogue produits | Non (connexion demandée) | Oui | Oui | Oui |
| Voir et saisir les clients (liste, détail, création, modification) | Non | Oui | Oui | Oui |
| Supprimer un client (logique) | Non | Non | Oui | Oui |
| Créer et modifier un produit | Non | Non | Oui | Oui |
| Créer et modifier une commande | Non | Oui | Oui | Oui |
| Annuler une commande | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |
| Suppression définitive | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Fonctionnalités : authentification, autorisation, navigation, liste, détail, formulaire, suppression, tableau de bord, profil, retour utilisateur | Voir `docs/note-de-recherche.md`, partie 1 | Citée sous chaque réponse (OWASP, SQLite, MDN, PHP, Flight, NN/g) |
| Design : utilisateur, menu, charte, mise en forme, couleur, composants, états, prototype | Voir `docs/note-de-recherche.md`, partie 2 | Citée sous chaque réponse (W3C, NN/g, Carbon) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités : users, customers, categories, products, orders, order_lines (détail dans `database/modele-donnees.md`). Suppression logique (`deleted_at`) sur customers, categories et products ; les commandes passent au statut `cancelled`. Suppressions protégées par des clés étrangères : catégorie, produit et client liés à des données bloquent la suppression (RESTRICT) ; supprimer une commande supprime ses lignes (CASCADE). Langue des statuts : réglée au niveau 2 (anglais en base, libellés français à l'écran). Point à valider : type `REAL` pour les prix.

**Difficultés rencontrées :** les statuts de commande étaient d'abord en français dans le schéma alors que le suivi du niveau 2 les demande en anglais ; corrigé, avec `scripts/migrate-order-status.php` pour les bases existantes.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-09 | les deux |
| Pagination | [x] | 2026-12-09 | les deux |
| Détail | [x] | 2026-12-09 | les deux |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-09 | les deux |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-09 | les deux |
| Modification | [x] | 2026-12-09 | les deux |
| Suppression avec confirmation | [x] | 2026-12-09 | les deux |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le CRUD utilise un contrôleur pour gérer les requêtes HTTP, un modèle pour isoler les accès PDO/SQLite et des vues PHP distinctes. Les données sont échappées dans les vues, les formulaires vérifient un jeton CSRF et les champs sont validés côté serveur avant toute écriture. Les identifiants invalides ou inexistants affichent une page 404. La suppression est logique (`deleted_at`) afin de préserver l’historique et les données liées.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-09 | les deux |
| Connexion avec mot de passe haché | [x] | 2026-12-09 |  les deux|
| Déconnexion | [x] | 2026-12-09 | les deux |
| Protection des pages selon le rôle | [x] | 2026-12-09 | les deux |
| Contrôle des droits sur chaque route | [x] | 2026-12-09 | les deux |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Suite de 52 vérifications HTTP sur le serveur local, avec un compte par rôle. Résultat : tous réussis. Un visiteur est renvoyé vers la connexion sur toutes les pages clients, avec un refus sur les actions (création, suppression). Un utilisateur reçoit une 403 pour la suppression, même en changeant l'identifiant dans l'adresse (`/customers/1/delete`). Un changement de rôle ou la désactivation d'un compte en base s'applique dès la requête suivante. Les jetons CSRF invalides sont refusés. Les mots de passe sont hachés (bcrypt) et n'apparaissent jamais dans les pages.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt (`docs/maquettes/`, réalisés après le développement)
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action (bouton « Envoi en cours… », puis message)

**Décisions de design prises (couleurs, polices, composants) :** vert sombre `#16352b` et accent orange `#ff5a1f` sur fond papier ; Bricolage Grotesque pour les titres, Instrument Sans pour le texte ; trois niveaux de boutons, un style de champ et un style de tableau. Détail dans `docs/charte.md`.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/Cedric016/Pick-N-Go/commit/1052fb55971dfbd0afb8e4208050e0c399754351** (fin de la séance du 09/12 ; les compléments du 14/12 sont postérieurs)

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/26 | 6h | Dépôt, squelette Flight, base SQLite, gestion des clients, authentification et rôles, messages et état vide | Maquettes, note de recherche | PHP 8.5.5 bloqué par Device Guard (contourné avec XAMPP) |
| 14/12/26 | … | Note de recherche, charte et maquettes ajoutées dans `docs/` (avec l'aide de Claude) | Relecture par les deux membres | Aucun |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | D'après les commits : création du dépôt, gestion des clients, affichage des retours et de l'état vide |
| Membre 2 | D'après les commits : squelette de l'application, schéma et données, authentification et rôles |

---

## Bilan du binôme

**Points réussis :** gestion des clients complète, droits vérifiés sur le serveur pour chaque rôle (52 vérifications réussies), base recréée par un seul script.

**Difficultés principales du projet :** installation de PHP sur un poste protégé ; maquettes et note de recherche faites après le code.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
