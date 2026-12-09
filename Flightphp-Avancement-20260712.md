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
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | Terminé | … |
| 3 | Premier « Hello » avec Flight | Terminé | … |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | Terminé | … |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-09 |
| 7 | Authentification et rôles | Terminé | 2026-12-09 |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.1.25, XAMPP ; le PHP 8.5.5 initialement prévu est bloqué sur ce poste par Device Guard)
- [x] Composer installé (version : 2.9.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire, se connecter | Oui | Oui (déconnexion) | Oui (déconnexion) | Oui (déconnexion) |
| Voir le catalogue produits | À décider | Oui | Oui | Oui |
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
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités : users, customers, categories, products, orders, order_lines (détail dans `database/modele-donnees.md`). Suppression logique (`deleted_at`) sur customers, categories et products ; les commandes passent au statut `annulee`. Suppressions protégées par des clés étrangères : catégorie, produit et client liés à des données bloquent la suppression (RESTRICT) ; supprimer une commande supprime ses lignes (CASCADE). Points à valider : langue des statuts de commande (schéma en français, suivi niveau 2 en anglais) et type `REAL` pour les prix.

**Difficultés rencontrées :** …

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

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/26 | 6h | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
