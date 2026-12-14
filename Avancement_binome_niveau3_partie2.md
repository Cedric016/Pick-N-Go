# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Cedric016 |
| ETU 1 (numéro étudiant du membre 1) | 4208 |
| Membre 2 (nom, prénom) | HFLandry |
| ETU 2 (numéro étudiant du membre 2) | 4209 |
| Contexte choisi (gargote, papeterie, autre) | autre : e-commerce généraliste (vente de packs de produits) |
| Nom du projet | PICK-N-GO |
| Adresse du dépôt Git | https://github.com/Cedric016/Pick-N-Go |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis (rejoués dans Chrome le 2026-12-14)

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun point bloquant. Corrigé avant de continuer : l'erreur 500 à la réutilisation de l'e-mail d'un client supprimé ou du nom d'un produit supprimé. Un produit supprimé logiquement n'était plus accessible : réglé par la corbeille (étape 1).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-14 |
| 2 | Alertes du tableau de bord | Terminé | 2026-12-14 |
| 3 | Préférences de l'utilisateur | Terminé | 2026-12-14 |
| 4 | Gestion de la perte de connexion | Terminé | 2026-12-14 |
| 5 | Contrôle qualité final | En cours (relecture par le binôme) | … |
| 6 | Jalon final du niveau 3 et démonstration | En cours (commit final et répétition par le binôme) | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-14 | … |
| Restauration d'un élément | [x] | 2026-12-14 | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-14 | … |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-14 | … |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-14 | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

- **Client :** restaurer un client ne modifie pas ses commandes. Elles n'ont jamais été supprimées : elles restent visibles et comptées dans le tableau de bord pendant que le client est dans la corbeille. Il n'y a donc rien à restaurer avec lui, et chaque commande garde son statut.
- **Produit :** les lignes de commande gardent le produit et le prix copié. Restaurer le produit le remet seulement dans le catalogue, avec son prix et son stock.
- **Produit dont la catégorie est supprimée :** restauration refusée avec un message, car le catalogue masque les produits d'une catégorie supprimée et l'élément resterait invisible.
- **Suppression définitive :** refusée si l'élément est lié à une commande (contrôle dans le contrôleur, puis clé étrangère `ON DELETE RESTRICT`), pour conserver l'historique des ventes.

Accès : le gestionnaire et l'administrateur consultent la corbeille (`/corbeille`) et restaurent, car ce sont eux qui peuvent supprimer. Seul l'administrateur supprime définitivement, après une page de confirmation.

**Tests réalisés (2026-12-14, Chrome piloté par script, base neuve) :** 33 contrôles réussis : accès par rôle (403 pour l'utilisateur, purge en 403 pour le gestionnaire), jeton CSRF faux, filtre, recherche, pagination, restauration d'un client et d'un produit, commandes inchangées, seconde restauration sans effet, purge refusée pour un client ayant des commandes, purge confirmée, entrées du journal, affichage à 375 px.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Proposition, à valider par le binôme : non. La corbeille sert à rattraper une erreur, et un vidage automatique effacerait des données sans que personne ne l'ait décidé. Le volume est faible et les éléments liés à des commandes doivent de toute façon être conservés. Limite de ce choix : les coordonnées d'un client supprimé restent en base tant que l'administrateur ne les efface pas. Si l'application servait réellement, il faudrait fixer une durée de conservation pour ces données personnelles.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-14 | 4209 |
| Alerte de commandes en retard | [x] | 2026-12-14 | 4209 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-14 | 4209 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-14 | 4209 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-14 | 4209 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe, la même pour tous les produits. Un produit est en stock bas si son stock est strictement inférieur à 10 (`Product::LOW_STOCK_THRESHOLD`), rupture comprise. Les produits supprimés ou d'une catégorie supprimée sont exclus, comme dans le catalogue. Choix à valider par le binôme.
- Critère d'une commande en retard : commande validée depuis plus de 3 jours (72 heures, `Order::LATE_AFTER_DAYS`) et pas encore livrée. Le délai part de la date de validation lue dans l'historique des statuts, pas de la date de création. Pour une commande sans historique, la dernière modification, puis la date de création, sont utilisées. Choix à valider par le binôme.
- Liens : `/products?stock=bas` et `/orders?late=1`. L'alerte et la liste utilisent la même condition SQL, donc le nombre affiché est celui de la liste.
- Limite connue : valider une commande ne diminue pas le stock. L'alerte dépend du stock saisi dans la fiche produit.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM products p
INNER JOIN categories c ON c.id = p.category_id
WHERE p.deleted_at IS NULL
  AND c.deleted_at IS NULL
  AND p.stock_quantity < 10 -- Product::LOW_STOCK_THRESHOLD
```

**Requête SQL de l'alerte de commandes en retard :**

```sql
SELECT COUNT(*)
FROM orders o
WHERE o.status = 'validated'
  AND COALESCE(
        (SELECT MAX(h.created_at)
         FROM order_status_history h
         WHERE h.order_id = o.id AND h.new_status = 'validated'),
        o.updated_at,
        o.created_at
      ) < datetime('now', '-3 days') -- Order::LATE_AFTER_DAYS
```

**Tests réalisés (2026-12-14, script PHP et requêtes HTTP, base neuve) :** stock de 10 sans alerte, rupture comptée, produit ou catégorie supprimés exclus ; commande validée depuis 71 heures sans alerte, depuis 73 heures en alerte ; commande ancienne validée hier sans alerte ; livrées, annulées et brouillons exclus ; même nombre dans l'alerte et dans la liste ; tableau de bord en 403 pour l'utilisateur, qui ne voit que ses propres commandes avec le filtre. Affichage contrôlé sur captures à 1200 px et 500 px.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-14 | 4209 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-14 | 4209 |
| Activation et désactivation des notifications | [x] | 2026-12-14 | 4209 |
| Préférences enregistrées côté serveur | [x] | 2026-12-14 | 4209 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-14 | 4209 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier de langue, `app/Lang/en.php` : un tableau PHP « texte français => texte anglais ». Le français écrit dans les vues sert de clé, avec la fonction `te('Enregistrer')`.

- Les vues restent lisibles et le français n'est pas écrit deux fois.
- Si une traduction manque, le texte français s'affiche au lieu d'une erreur ou d'un code.
- Les textes ne changent pas pendant l'utilisation : un fichier versionné dans Git suffit, sans table en base.
- Inconvénient : modifier un texte français dans une vue oblige à modifier aussi sa clé dans `en.php`.

**Règles retenues (à valider par le binôme) :**

- **Table `user_preferences` :** une ligne par compte (`user_id` est la clé primaire), avec `language` (`fr` ou `en`) et `notifications_enabled` (0 ou 1). Un compte sans ligne a les valeurs par défaut : français et notifications actives. La ligne disparaît avec le compte (`ON DELETE CASCADE`).
- **Enregistrement :** formulaire « Préférences » de la page `/profile`. La préférence est lue en base à chaque requête et n'est pas gardée dans un cookie, donc elle suit le compte d'un navigateur à l'autre.
- **Notifications :** un e-mail (simulé, dans `storage/mails/`) est envoyé quand le statut d'une commande change, dans la langue du destinataire. Il est destiné au compte qui a créé la commande et au compte lié au client, mais pas à la personne qui fait le changement. Les e-mails de sécurité (mot de passe, vérification d'adresse) sont toujours envoyés.
- **Visiteur non connecté :** l'interface est en français, car la préférence appartient à un compte.

**Non traduit en anglais :** les pages de connexion et d'inscription, les pages de l'administrateur (journal et rôles), les messages d'erreur détaillés des champs, quelques messages rares et les données saisies (noms et descriptions des produits, catégories).

**Tests réalisés (2026-12-14, script HTTP sur une copie du projet) :** 19 contrôles réussis : textes français identiques à la version précédente sur 30 pages, pages en anglais, jeton CSRF faux et langue inconnue refusés, anglais retrouvé après déconnexion puis connexion dans une seconde session sans cookie commun, autre compte resté en français, notification reçue, coupée ou non envoyée selon la préférence, e-mail de sécurité toujours envoyé. Migration d'une base existante et création d'une base neuve vérifiées.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-14 | 4209 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-14 | 4209 |
| Bouton pour réessayer | [x] | 2026-12-14 | 4209 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-14 | 4209 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-14 | 4209 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test du 2026-12-14 dans Chrome piloté par script, sur une copie du projet : 27 contrôles réussis.

1. **Réseau coupé** (mode hors ligne des outils de Chrome) : le message et le bouton « Réessayer » s'affichent, la saisie reste dans le formulaire et rien n'est créé. Après le retour du réseau, « Réessayer » crée un seul client.
2. **Réponse perdue** (le serveur enregistre, mais la réponse est bloquée avant d'arriver au navigateur) : pour un client, un produit et une commande, le nouvel essai retrouve l'élément déjà créé. Le nombre de lignes en base n'augmente que de 1.
3. **Autres cas :** une erreur 500 garde la saisie, une modification peut être renvoyée, et deux vraies commandes identiques restent possibles.

Pour refaire le test à la main : ouvrir `/customers/create`, remplir le formulaire, appuyer sur F12, onglet « Réseau », choisir « Hors connexion », envoyer, puis remettre « Aucune limitation » et cliquer sur « Réessayer ».

**Fonctionnement retenu :** `app.js` envoie les formulaires avec `fetch`. En cas d'échec, ou sans réponse après 15 secondes, la page n'est pas quittée. Le message en ligne ou hors ligne vient des événements `online` et `offline` du navigateur ; il informe seulement et ne bloque pas l'envoi. Rien n'est renvoyé automatiquement : c'est l'utilisateur qui décide. Limites : la saisie est perdue si la page est fermée malgré l'avertissement, et les liens ouverts hors ligne affichent la page d'erreur du navigateur.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

1. Si la connexion coupe après l'enregistrement mais avant la réponse, l'utilisateur croit que l'envoi a échoué et recommence : le serveur reçoit deux fois la même demande.
2. Chaque formulaire de création contient donc un identifiant unique (`form_token`), enregistré dans la table `form_submissions` dans la même transaction que l'élément créé.
3. Au nouvel essai, le serveur reconnaît l'identifiant et renvoie vers l'élément existant au lieu d'en créer un second.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Réalisé par :** 4209, le 2026-12-14. La relecture des parcours reste à faire par les deux membres.

**Contrôles effectués et résultats :**

- **Secrets :** recherche dans tous les fichiers et tout l'historique Git (mots de passe, clés, jetons, fichiers `.env`, base SQLite, e-mails simulés) : rien trouvé. Les e-mails sont simulés, donc le projet n'a aucun identifiant de messagerie.
- **Droits :** les 50 routes sont testées avec un visiteur, un utilisateur, un gestionnaire et un administrateur. Une route ajoutée sans être déclarée dans le test le fait échouer. Aucun envoi avec un faux jeton CSRF ne modifie la base.
- **Base :** `init-db.php` lancé sur un dossier vide, puis relancé, sans erreur ; intégrité et clés étrangères vérifiées.
- **Tests automatisés :** `composer test`, 79 contrôles réussis sur une installation neuve, avec une base temporaire. Deux failles ajoutées exprès (droit retiré, jeton CSRF ignoré) ont bien été détectées.
- **Affichage :** 18 pages mesurées dans Chrome à 375 px et 1280 px, aucune ne déborde en largeur. Cela ne remplace pas la relecture par le binôme.
- **Corrigé pendant ce contrôle :** cookie de session rendu illisible par JavaScript (`HttpOnly`) et limité au site (`SameSite=Lax`) ; champs « Produit » et « Quantité » du formulaire de commande reliés à leur libellé.

**Faiblesses connues du projet, expliquées honnêtement :**

1. **Données des clients trop ouvertes :** toute personne qui s'inscrit peut consulter la liste des clients avec leurs coordonnées, et les modifier une fois son adresse vérifiée. Acceptable pour un exercice, pas pour une vraie boutique : il faudrait réserver ces pages au gestionnaire.
2. **Stock non mis à jour :** valider une commande ne diminue pas le stock, et l'application accepte une quantité supérieure au stock. L'alerte de stock bas dépend de la saisie manuelle.
3. **Connexion sans limite d'essais :** les échecs sont écrits dans le journal, mais le compte n'est pas bloqué.
4. **Sessions :** changer de mot de passe ne déconnecte pas les autres navigateurs.
5. **Compte et client non reliés :** aucun écran ne relie un compte à une fiche client. Un simple utilisateur ne peut donc pas passer commande sans modification directe en base.
6. **Listes longues :** les produits et les commandes ne sont pas paginés.
7. **E-mails simulés :** ils sont écrits dans un dossier, aucun envoi réel n'a été testé.
8. **Traduction partielle** en anglais, et heures affichées en UTC.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour (base recréée de zéro sans erreur)
- [x] Note de recherche complète, sources incluses (`docs/note-de-recherche.md`, à relire par le binôme)

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Résultat :** scénario joué en entier le 2026-12-14 dans Chrome piloté par script, sur une base neuve : 31 contrôles réussis. Les tests automatisés passent aussi (`composer test`, 79 sur 79). Le binôme doit encore le refaire à la main avant la présentation.

**Déroulé conseillé pour la présentation :**

1. Préparer un compte administrateur (`php scripts/create-admin.php`) et ouvrir le dossier `storage/mails/` : les liens reçus par e-mail s'y trouvent.
2. Inscrire un compte, ouvrir son lien de vérification, se déconnecter, puis passer par « Mot de passe oublié ? ».
3. En administrateur, donner à ce compte le rôle gestionnaire dans « Rôles », puis se reconnecter avec lui.
4. Ouvrir une commande en brouillon, la valider, puis la livrer : l'historique s'affiche sur la fiche.
5. Supprimer « Pack stylos », le retrouver dans « Corbeille », le restaurer.
6. Dans « Tableau de bord », suivre l'alerte de stock bas (3 produits avec les données de départ).
7. Dans « Mon profil », passer en anglais, se déconnecter, se reconnecter, puis revenir au français.
8. Remplir un nouveau client, couper le réseau (F12, « Réseau », « Hors connexion »), envoyer, rétablir le réseau, cliquer sur « Réessayer ».
9. Finir en administrateur par le « Journal », qui montre les actions sensibles précédentes. Les changements de statut n'y sont pas : ils sont dans l'historique de la commande.

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude | Ajouter la corbeille : liste, restauration, suppression définitive, journal | 33 contrôles dans Chrome sur une base neuve, puis nouveau passage des 42 contrôles précédents | L'ancien écran « clients supprimés » est remplacé par la corbeille. Règles et droits à valider par le binôme |
| 2 | Claude | Ajouter les alertes de stock bas et de commandes en retard, avec icône, texte et lien vers la liste filtrée | Tests des seuils, des exclusions et des droits sur une base neuve, captures d'écran | Seuil de 10 et délai de 3 jours proposés par l'IA, à valider par le binôme |
| 3 | Claude | Ajouter les préférences : langue français ou anglais, notifications, enregistrement en base | 19 contrôles par script, dont la comparaison des textes français avant et après sur 30 pages | Traductions anglaises et règle d'envoi des notifications proposées par l'IA, à relire par le binôme |
| 4 | Claude | Gérer la perte de connexion : message, saisie conservée, nouvel essai sans doublon | 27 contrôles dans Chrome, réseau coupé et réponse perdue | Premier message de doublon complété : il invite à vérifier le contenu si la saisie a changé entre les deux essais |
| 5 | Claude | Contrôle qualité : secrets, droits, base neuve, tests automatisés | 79 tests sur une installation neuve, et deux failles ajoutées exprès pour vérifier qu'ils les détectent | Test de l'e-mail corrigé : il lisait un seul message alors que deux personnes sont prévenues |
| 6 | Claude | Jouer la démonstration du niveau 3 et compléter ce suivi | 31 contrôles dans Chrome sur une base neuve, puis `composer test` | Droits attendus du catalogue mis à jour dans les tests, car il est maintenant public |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA a rendu le catalogue visible sans connexion et annoncé que tout fonctionnait, sans lancer les tests automatisés du projet. Deux tests échouaient pourtant : ils attendaient encore qu'un visiteur soit renvoyé vers la connexion sur `/products` et `/products/{id}`. Repéré en lançant `composer test` avant la démonstration. Le code était correct, mais les droits attendus dans `tests/run.php` ont dû être mis à jour. Leçon : relancer tous les tests après chaque modification, même petite.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-14 | … | Étape 1 : corbeille et restauration | Étapes 2 à 6 ; validation des règles de l'étape 1 par le binôme | … |
| 2026-12-14 | … | Étape 2 : alertes du tableau de bord | Étapes 3 à 6 ; validation du seuil et du délai par le binôme | … |
| 2026-12-14 | … | Étape 3 : préférences de l'utilisateur | Étapes 4 à 6 ; relecture des traductions par le binôme | … |
| 2026-12-14 | … | Étape 4 : gestion de la perte de connexion | Étapes 5 et 6 | … |
| 2026-12-14 | … | Étape 5 : contrôle qualité (secrets, droits, base, tests automatisés) | Relecture par le binôme sur téléphone et ordinateur ; étape 6 | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | Étape 2 : alertes du tableau de bord ; étape 3 : préférences de l'utilisateur ; étape 4 : gestion de la perte de connexion ; étape 5 : contrôle qualité et tests automatisés |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
