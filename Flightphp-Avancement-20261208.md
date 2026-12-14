# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---| 
| Membre 1 (user git) | Cedric016 |
| ETU 1 (numéro étudiant du membre 1) | 4208 |
| Membre 2 (user git) | HFLandry |
| ETU 2 (numéro étudiant du membre 2) | 4209 |
| Contexte choisi (gargote, papeterie, autre) | Application pack de produit |
| Nom du projet | PICK N GO |
| Adresse du dépôt Git | https://github.com/Cedric016/Pick-N-Go.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Aucun point bloquant relevé lors des vérifications locales. La recréation SQLite a été vérifiée sur une base vide, puis la base locale a été restaurée.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-11 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-11 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-11 |
| 4 | Formulaires complets | Terminé | 2026-12-11 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-11 |
| 6 | Tableau de bord | Terminé | 2026-12-11 |
| 7 | Profil et paramètres | Terminé | 2026-12-11 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-11 |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-11 | les deux |
| Liste des produits avec leur catégorie | [x] | 2026-12-11 | les deux |
| Détail d'un produit | [x] | 2026-12-11 | les deux |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-11 | les deux |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-11 | les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les tables `categories` et `products` utilisent une clé primaire auto-incrémentée. `products.category_id` est obligatoire et pointe vers `categories` avec `ON DELETE RESTRICT`, afin d'éviter une suppression de catégorie encore utilisée. Le prix est un `REAL` positif ou nul et le stock est un entier positif ou nul. L'unicité `(category_id, name)` évite deux produits portant le même nom dans une catégorie. Les produits supprimés restent masqués grâce à `deleted_at`.
---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-11 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-11 | les deux |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-11 | les deux |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-11 | les deux |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-11 | les deux |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-11 | les deux |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-11 | les deux |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-11 | les deux |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est recalculé à partir de `unit_price * quantity` pour chaque ligne, puis enregistré dans `orders.total_amount`. Le prix unitaire est copié au moment de la création ou de la modification afin de conserver le prix réellement facturé lorsque le catalogue change. Les statuts suivent `draft -> validated -> delivered`, avec `cancelled` possible depuis `draft` ou `validated`.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Une commande créée pour le client 1 a été ouverte avec un compte lié au client 2 : la réponse était une 403. Une commande `draft` a été modifiée puis validée par un gestionnaire ; la modification de cette commande validée a ensuite reçu une 403. L’annulation par le gestionnaire a produit le statut `cancelled`. Le total est passé de 182000 Ar à 114000 Ar après modification des lignes.
---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-11 | les deux |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-11 | les deux |
| Filtres (statut, date, catégorie) | [x] | 2026-12-11 | les deux |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-11 | les deux |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-11 | les deux |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Depuis la page, le formulaire envoie `q`, `status`, `from`, `to`, `category_id`, `sort` et `direction` dans l'adresse. Le contrôleur valide ces paramètres puis les transmet au modèle. Le modèle construit une requête SQL préparée, ajoute les filtres avec `WHERE`/`EXISTS`, puis applique un tri issu d'une liste blanche de colonnes. La recherche est déclenchée après 500 ms afin d'éviter une requête à chaque frappe.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 1002 commandes chargées pour le client 1 ; la requête de tri serveur a répondu en 3,47 ms sur la base locale.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion | E-mail et mot de passe obligatoires ; jeton de sécurité vérifié ; message générique (on ne révèle pas si l'e-mail existe) | Message en haut du formulaire |
| Inscription | E-mail valide, 180 caractères max, unique ; mot de passe de 8 à 72 octets ; confirmation identique ; rôle toujours « utilisateur » | Sous chaque champ concerné |
| Client | Prénom et nom de 2 à 80 caractères ; e-mail facultatif, valide, 180 caractères max, unique parmi les clients actifs ; téléphone 30 caractères max ; adresse 255 caractères max | Sous chaque champ + liste récapitulative |
| Produit | Catégorie existante ; nom de 2 à 120 caractères, unique dans la catégorie ; description 1000 caractères max ; prix ≥ 0 avec au plus 2 décimales ; stock entier ≥ 0 | Sous chaque champ + liste récapitulative |
| Commande | Client valide (gestionnaire) ; au moins une ligne ; chaque ligne a un produit existant et une quantité entière ≥ 1 ; modifiable uniquement en brouillon | Sous le champ client et sous la liste des lignes ; lignes saisies conservées |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (clients, produits ; catégories hors périmètre, voir ci-dessous)
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Suppression logique (clients et produits) : `deleted_at` est renseigné, la ligne reste en base, et les listes, recherches et fiches l'ignorent. Les commandes d'un client supprimé restent consultables, car l'historique doit être conservé ; les lignes de commande gardent le nom d'un produit supprimé. Suppression définitive (administrateur uniquement) : refusée si le client a au moins une commande ou si le produit figure dans une commande. Le contrôleur vérifie avant d'agir et affiche un message ; les clés étrangères `ON DELETE RESTRICT` de la base protègent aussi ces données. Les commandes ne sont jamais supprimées : elles passent au statut `cancelled`. Les catégories ont un champ `deleted_at` mais aucun écran de gestion : elles sont hors périmètre de cette étape.

**Tests réalisés (sur une copie de la base) :** suppression logique d'un client et d'un produit ; purge refusée pour un client et un produit ayant des commandes ; purge réussie pour un élément sans commande ; refus pour le gestionnaire et pour l'utilisateur ; refus sans jeton CSRF ; commandes d'un client supprimé toujours accessibles. Tous les contrôles passent.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-11 | les deux |
| Chiffre d'affaires | [x] | 2026-12-11 | les deux |
| Commandes en attente | [x] | 2026-12-11 | les deux |
| Choix de la période | [x] | 2026-12-11 | les deux |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-11 | les deux |
| Totaux identiques à ceux des listes | [x] | 2026-12-11 | les deux |

**Type de graphique choisi et justification :** Graphique en barres, une barre par jour. Le chiffre d'affaires est un total par jour, donc une valeur discrète : les barres montrent clairement un jour sans vente (barre vide), alors qu'une courbe suggérerait une évolution continue entre deux jours. Les valeurs sont aussi listées dans un tableau repliable sous le graphique.

**Définitions retenues :** chiffre d'affaires = commandes validées ou livrées (brouillons et annulées exclus) ; commandes en attente = commandes validées non encore livrées (état actuel, hors période) ; commandes du jour = toutes les commandes créées le jour même. Les requêtes suivent les mêmes règles que la liste des commandes : les commandes d'un client supprimé logiquement sont comptées, comme elles restent dans la liste (le chiffre d'affaires ne doit pas baisser parce qu'un client est supprimé). La date de création est comparée par jour. Accès réservé au gestionnaire et à l'administrateur.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(o.created_at) AS day, SUM(o.total_amount) AS amount
FROM orders o
WHERE o.status IN ('validated', 'delivered')
  AND date(o.created_at) BETWEEN date(:from) AND date(:to)
GROUP BY date(o.created_at)
ORDER BY day ASC;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Choix de conception :** le nom est stocké sur le compte (`users.first_name`, `users.last_name`, nullables) et non sur la fiche client, car un compte peut ne pas être lié à un client. Le contrôleur ne lit que le prénom, le nom et l'e-mail dans le formulaire. L'e-mail doit rester unique parmi les autres comptes. Le nouveau mot de passe suit les règles de l'inscription (8 à 72 octets), doit être confirmé et différer de l'ancien. Pour une base créée avant cette étape : `php scripts/migrate-user-profile.php`.

**Résultat du test :** un compte « utilisateur » envoie un profil contenant `role=administrateur` et `customer_id=1`. L'enregistrement est accepté, mais en base le rôle reste `utilisateur` et le client lié reste inchangé ; le compte n'obtient aucun droit d'administration (purge d'un produit refusée, 403). Tests réalisés sur une copie de la base migrée : 39 contrôles réussis (accès, modification du nom et de l'e-mail, e-mail déjà utilisé, erreurs de saisie avec valeurs conservées, jeton CSRF absent, ancien mot de passe faux ou vide, nouveau mot de passe trop court, confirmation différente, nouveau identique à l'ancien, changement valide suivi d'une connexion avec l'ancien mot de passe refusé et le nouveau accepté).

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Choix de conception :** après une erreur de saisie, le formulaire ne répond plus directement au POST : on redirige vers la page du formulaire (GET) avec la saisie et les erreurs gardées en session (`App\Core\FormState`, méthode Post/Redirect/Get). Un rafraîchissement ne propose donc jamais de renvoyer le formulaire. Les messages passent tous par un même partiel, avec le libellé « Succès : » ou « Erreur : ». Le fil d'Ariane est fourni par le layout à partir de la variable `$breadcrumbs` de chaque vue. Le bouton de soumission affiche « Envoi en cours… » et se réactive au retour depuis le cache du navigateur. En cas d'erreur serveur, la page affiche un message générique : le détail technique n'est écrit que dans le journal du serveur.

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** vérifié par requêtes HTTP sur une copie de la base : après une erreur de saisie sur client, produit, commande, profil et connexion, la redirection mène à la page du formulaire, qui affiche les erreurs et la saisie ; une seconde lecture n'affiche plus les erreurs. Une erreur serveur ne montre aucune trace (test avec une route temporaire). Le 2026-12-14, dans Chrome : rafraîchir après une erreur ou après la création d'un client ne renvoie pas le formulaire et ne crée pas de doublon ; le bouton « retour » laisse le formulaire client utilisable et conserve les filtres de la liste des commandes. L'écran produit n'a pas été testé avec le bouton « retour ».

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : voir ci-dessous)
- [x] Affichage correct sur téléphone (vérifié à 375 px dans Chrome ; à confirmer sur un vrai téléphone)
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Charte retenue :** logo texte « PICK-N-GO » (police Bricolage Grotesque, le « -N- » en orange). Couleur principale vert sombre `#16352b`, couleur d'accent orange `#ff5a1f`, fond papier `#eef0ea`, cartes `#fbfbf8`. Polices : Bricolage Grotesque (titres), Instrument Sans (texte). Messages précédés de « Succès : » ou « Erreur : », sans couleur seule. Valeurs définies dans `public/assets/css/style.css` (variables `:root`).

**Composants :** trois niveaux de boutons : bouton principal orange (`.button`), bouton secondaire à bordure (`.button-secondary`), bouton de suppression rouge (`.button-danger`). Vérifié le 2026-12-14 dans Chrome sur 13 écrans : tous les champs ont la même bordure, le même arrondi, la même police et au moins 44 px de haut ; tous les tableaux utilisent le même composant ; aucun débordement horizontal à 1280 px. Deux défauts corrigés : logo coupé sur deux lignes quand le menu est plein, carte « Historique des statuts » collée au tableau.

**Contraste mesuré (ratio WCAG, calcul sur les valeurs de la feuille de style) :**
- texte principal sur fond : 15,5 ; sur carte : 17,2
- texte secondaire (gris) sur carte : 5,4 ; sur fond : 4,9
- bouton principal (texte sombre sur orange) : 5,8
- bouton secondaire : 17,2 ; bouton de suppression (rouge sur rose) : 6,3
- titres vert sombre sur carte : 12,8 ; vert de succès : 6,3
- **texte orange sur carte : 3,0** : insuffisant pour du texte courant. Il n'est utilisé que pour le « -N- » du logo, en gros caractères gras (seuil de 3:1 pour le grand texte). À ne pas étendre à d'autres textes.

**Téléphone (375 px, captures Chrome) :** la mise en page tient en une colonne, les formulaires et boutons sont pleine largeur, la commande et sa fiche sont lisibles. Corrections apportées dans `public/assets/css/style.css` (bloc `max-width: 760px`) :
- navigation : cibles tactiles de 44 px minimum (avant : environ 30 px), adresse du compte sur sa propre ligne ;
- tableaux : la première colonne (nom, numéro) reste visible pendant le défilement horizontal ;
- pagination : cases de 44 px.

Vérification sur un vrai téléphone toujours à faire par le binôme.

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour (base recréée de zéro sans erreur le 2026-12-14)
- [x] Maquettes et charte ajoutées au dépôt (`docs/maquettes/`, `docs/charte.md`)
- [x] Note de recherche complète, sources incluses (`docs/note-de-recherche.md`, à relire par le binôme)

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client (avec le compte administrateur : un compte utilisateur n'est pas lié à un client et ne peut pas commander)
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées (corrigé, voir ci-dessous)
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes (corrigé, voir ci-dessous)
- [x] Changer son mot de passe en saisissant l'ancien

**Résultat du test :** scénario joué par requêtes HTTP sur une copie de la base initialisée (`init-db.php`). Écarts constatés lors de ce premier passage :

- **Suppression logique d'un client ayant des commandes :** la confirmation fonctionne. Mais la liste des commandes affiche toujours les commandes de ce client, alors que le tableau de bord les exclut. La règle n'est pas la même partout.
- **Suppression définitive :** après une suppression logique, `/customers/{id}/purge` renvoie 404 : la fiche n'est plus trouvée. Le message « commandes présentes, suppression définitive bloquée » n'est donc jamais affiché à l'utilisateur.
- **Tableau de bord :** avant suppression, les totaux correspondent aux listes (5 commandes du jour, 195 000 Ar = 135 000 + 60 000, 1 commande en attente). Après la suppression du client, « Commandes du jour » passe à 3 alors que la liste en affiche encore 5.

**Second passage :** scénario rejoué le 2026-12-14 dans Chrome (piloté par script) sur une base neuve. Après la suppression d'un client ayant une commande, le tableau de bord et la liste affichent toujours le même nombre (4), la commande reste consultable, et la page du client supprimé indique que la suppression définitive est bloquée. Deux erreurs 500 trouvées et corrigées à cette occasion : créer un client avec l'e-mail d'un client supprimé, créer un produit avec le nom d'un produit supprimé. Un message sous le champ les remplace. Après correction, les 42 contrôles du script réussissent.

**Reste ouvert :** un produit supprimé logiquement n'a pas d'écran pour être supprimé définitivement (prévu avec la corbeille, niveau 3 partie 2) ; les listes des produits et des commandes ne sont pas paginées.

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 4 | Claude | Relire les formulaires, repérer les écarts entre contrôles client et serveur, corriger les erreurs 500 de commande | Requêtes HTTP sur une copie de la base : client invalide, produit inexistant, prix à 3 décimales, ligne invalide, commande valide, modification de brouillon | Contrôle d'existence des produits, client invalide sans erreur 500, lignes saisies conservées, erreurs près des champs, prix limité à 2 décimales |
| 6 | Claude | Ajouter le tableau de bord : commandes du jour, chiffre d'affaires, commandes en attente, choix de la période et graphique | Requêtes HTTP (accès par rôle, périodes invalides, rendu) ; chiffres comparés à la base de test (450 000 Ar = 135 000 + 315 000, 1 commande du jour, 2 en attente) | Définitions retenues (brouillons et annulées exclus du chiffre d'affaires), périodes rapides, tableau repliable sous le graphique |
| 5 | Claude | Ajouter la suppression logique des produits, la suppression définitive réservée à l'administrateur, le blocage des données liées | Tests HTTP sur une copie de la base par rôle (utilisateur, gestionnaire, administrateur), jeton CSRF absent, contrôle des lignes en base | Commandes conservées quand un client est supprimé logiquement, purge bloquée si commandes ou lignes de commande, message d'erreur sur la page de confirmation |
| 7 | Claude | Ajouter la page profil : nom, e-mail, changement de mot de passe avec l'ancien, et refus de tout champ « rôle » | Tests HTTP sur une copie de la base migrée : validation, e-mail unique, jeton CSRF, mot de passe, rôle et client lié inchangés en base, connexion avec l'ancien et le nouveau mot de passe | Nom stocké sur le compte et non sur la fiche client, script de migration pour les bases existantes, rôle affiché en lecture seule |
| 9 | Claude | Refonte visuelle de l'interface (feuille de style, polices, couleurs) | Contrastes calculés, captures à 375 px, contrôle des composants sur 13 écrans dans Chrome | Cibles tactiles de 44 px, première colonne fixe sur téléphone, logo sur une seule ligne |
| 10 | Claude | Rejouer la démonstration, rédiger la note de recherche, la charte et les maquettes, compléter ce suivi | 42 contrôles dans Chrome sur une base neuve ; pages sources ouvertes le 2026-12-14 | Deux erreurs 500 corrigées ; la note reste à relire par le binôme |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Après l'ajout de la suppression logique avec l'IA, le contrôle d'unicité ignorait les éléments supprimés alors que la contrainte `UNIQUE` de la base les compte. Réutiliser l'adresse d'un client supprimé donnait une erreur 500. Repéré en jouant ce cas dans le navigateur. Correction : le contrôle porte sur toutes les lignes (`Customer::emailExists()`, `Product::nameExists()`). Leçon : tester aussi les données supprimées, pas seulement les données actives.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | … | Étapes 1 à 9 : produits, commandes, filtres, formulaires, suppressions, tableau de bord, profil, navigation, design | Démonstration complète, note de recherche, maquettes | … |
| 2026-12-14 | … | Incohérences du tableau de bord corrigées, démonstration rejouée dans Chrome, note de recherche, charte et maquettes | Test par une personne extérieure, vérification sur un vrai téléphone, commit final | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | D'après les commits : produits et catégories, commandes, tri et filtres, suppressions, profil, design |
| Membre 2 (ETU 2) | D'après les commits : formulaires complets, tableau de bord, navigation et retours à l'utilisateur, images des produits |

---

## Bilan du binôme

**Points réussis :** parcours complet de la commande, total recalculé et prix figé dans chaque ligne, droits vérifiés côté serveur, chiffres du tableau de bord identiques à ceux des listes.

**Difficultés principales du projet :** appliquer partout la même règle aux données supprimées logiquement (liste des commandes, tableau de bord, unicité) : plusieurs écarts ont été trouvés par les tests.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** type `REAL` ou entier pour les prix ; pagination attendue ou non sur les produits et les commandes.
