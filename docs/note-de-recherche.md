# Note de recherche PICK-N-GO

Une réponse courte par piste du cahier des charges, avec la source et le choix fait dans le projet. Sources consultées le 14/12/2026.

> Rédigée avec l'aide de l'IA (déclaré dans les fichiers d'avancement). Les deux membres doivent la relire et pouvoir expliquer chaque réponse.

## 1. Fonctionnalités

### Authentification

**Comment stocker un mot de passe en sécurité ?** On ne le stocke jamais en clair. On garde une empreinte calculée par un algorithme lent (Argon2id, bcrypt), avec un sel unique par mot de passe pour rendre inutiles les tables précalculées. SHA-256 est trop rapide pour cet usage. La plupart des versions de bcrypt ne traitent que 72 octets. *Projet :* `password_hash()` et `password_verify()`, longueur limitée à 72 octets.
Sources : [OWASP, Password Storage](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html) ; [PHP, password_hash](https://www.php.net/manual/fr/function.password-hash.php)

**Session ou jeton : quelle différence ?** Avec une session, le navigateur ne garde qu'un identifiant sans signification ; les données restent sur le serveur, qui peut les effacer à tout moment. Un jeton signé (JWT) transporte lui-même les informations, mais le révoquer avant son expiration demande un mécanisme en plus. *Projet :* session PHP, plus simple pour un site rendu par un seul serveur, avec un nouvel identifiant à chaque connexion.
Sources : [OWASP, Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) ; [OWASP, JSON Web Token](https://cheatsheetseries.owasp.org/cheatsheets/JSON_Web_Token_Cheat_Sheet.html)

### Autorisation

**Authentification et autorisation : quelle différence ?** L'authentification vérifie qui est la personne. L'autorisation vérifie ce qu'elle a le droit de faire. On peut donc être connecté et recevoir quand même un refus (403).

**Où vérifier les droits ?** Sur le serveur, à chaque requête, en refusant par défaut. Masquer un bouton ne protège rien : l'adresse peut être saisie à la main. *Projet :* `Auth::requireRole()` au début de chaque action protégée ; le rôle est relu en base à chaque appel.
Source : [OWASP, Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

### Navigation

**Que désigne une route ?** L'association entre une adresse (avec une méthode HTTP) et le code qui répond. Exemple : `GET /customers/@id` appelle `CustomerController::show()`. *Projet :* toutes les routes sont dans `app/Routes.php`.

**Comment traiter une adresse inexistante ?** Répondre avec le code HTTP 404 et une page utile. Flight permet de remplacer sa page 404 par défaut. *Projet :* page 404 personnalisée, aussi utilisée pour un identifiant inexistant.
Sources : [Flight, Routing](https://docs.flightphp.com/en/v3/learn/routing) ; [MDN, 404](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404)

### Liste

**Pagination côté client ou côté serveur ?** Côté client, tout est chargé puis découpé : acceptable pour peu de lignes. Côté serveur, seule la page demandée est lue, avec `LIMIT` (nombre de lignes) et `OFFSET` (lignes sautées). *Projet :* pagination serveur pour les clients et la corbeille (10 par page) et le journal (25 par page). **Point ouvert :** les produits et les commandes ne sont pas encore paginés.

**Comment trier et filtrer sans tout charger ?** La base fait le travail avec `WHERE` et `ORDER BY`. Les valeurs passent par des paramètres préparés. Un nom de colonne ne peut pas être un paramètre : il est choisi dans une liste autorisée. *Projet :* tableau `$sortColumns` dans `Order::search()`.
Sources : [SQLite, SELECT](https://www.sqlite.org/lang_select.html) ; [OWASP, SQL Injection Prevention](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html)

### Détail

**En quoi consiste le problème N+1 ?** Une requête lit une liste, puis une requête de plus est faite pour chaque élément : 1 + N requêtes. C'est coûteux quand la base est sur un autre serveur, à cause des allers-retours. La documentation de SQLite précise que ce n'est pas un problème chez elle, car la base tourne dans le même processus. *Projet :* des jointures ; la fiche d'une commande lit toutes ses lignes en une requête.

**Comment réagir à un identifiant inexistant ?** Vérifier que c'est un entier, chercher la ligne, puis répondre 404 si elle n'existe pas. *Projet :* `findCustomer()` et `findProduct()`.
Sources : [SQLite, N+1 Query Problem](https://www.sqlite.org/np1queryprob.html) ; [MDN, 404](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404)

### Formulaire

**Où valider les données ?** Toujours sur le serveur, car un contrôle fait dans le navigateur se contourne. Celui du navigateur reste utile pour prévenir tout de suite l'utilisateur. *Projet :* les deux, avec des règles serveur au moins aussi strictes.

**Comment éviter le double envoi ?** Après un envoi réussi, on redirige vers une page en GET (méthode Post/Redirect/Get) : rafraîchir ne renvoie pas le formulaire. Cela ne couvre pas un nouvel envoi avant la réponse du serveur. *Projet :* redirection, bouton désactivé pendant l'envoi et identifiant unique par formulaire de création (`form_token`), qui permet au serveur de reconnaître un second envoi.
Sources : [OWASP, Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) ; [Wikipedia, Post/Redirect/Get](https://en.wikipedia.org/wiki/Post/Redirect/Get)

### Suppression

**Suppression logique ou définitive ?** La suppression logique marque la ligne comme supprimée sans l'effacer : on garde l'historique et on peut revenir en arrière, mais chaque requête doit penser à filtrer. La suppression définitive efface la ligne. *Projet :* logique par défaut (`deleted_at`), définitive réservée à l'administrateur. Conséquence observée : une contrainte `UNIQUE` compte aussi les lignes supprimées.

**Que devient une donnée liée ?** La clé étrangère décide : `RESTRICT` bloque, `CASCADE` supprime aussi les lignes liées, `SET NULL` vide le lien. *Projet :* `RESTRICT` pour un client ou un produit présent dans une commande, `CASCADE` entre une commande et ses lignes.
Sources : [Microsoft, Query Filters (soft deletion)](https://learn.microsoft.com/en-us/ef/core/querying/filters) ; [SQLite, Foreign Keys](https://www.sqlite.org/foreignkeys.html)

### Tableau de bord

**Quels indicateurs pour ce métier ?** Un tableau de bord tient sur une page et permet d'agir vite. Pour une vente de packs, sont retenus ceux qui aident à décider dans la journée : commandes du jour, chiffre d'affaires de la période, commandes validées à livrer.

**Quel graphique pour quelle donnée ?** Les barres facilitent la comparaison de valeurs ; une courbe montre mieux une tendance dans le temps. *Projet :* barres, car on compare des totaux par jour et qu'un jour sans vente doit se voir. Une courbe serait préférable pour une tendance sur plusieurs mois.
Sources : [NN/g, Dashboards](https://www.nngroup.com/articles/dashboards-preattentive/) ; [NN/g, Choosing Chart Types](https://www.nngroup.com/articles/choosing-chart-types/)

### Profil et paramètres

**Quelles modifications demandent une vérification supplémentaire ?** Les actions sensibles, comme le changement de mot de passe : sans l'ancien mot de passe, une personne qui trouve une session ouverte pourrait prendre le compte. *Projet :* ancien mot de passe exigé ; une nouvelle adresse e-mail n'est active qu'après ouverture du lien reçu ; le rôle n'est jamais modifiable depuis le profil.
Source : [OWASP, Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)

### Retour utilisateur

**Quels états prévoir pour chaque écran ?** Normal, chargement, vide, succès et erreur. L'utilisateur doit savoir si son action a réussi. Une liste vide sans explication laisse croire à une panne : il faut dire ce qui manque et proposer une action.

**Comment présenter une erreur sans détail technique ?** Afficher un message général et écrire le détail seulement dans le journal du serveur. *Projet :* bloc `catch` de `public/index.php`.
Sources : [NN/g, Visibility of System Status](https://www.nngroup.com/articles/visibility-system-status/) ; [NN/g, Empty States](https://www.nngroup.com/articles/empty-state-interface-design/) ; [OWASP, Error Handling](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html)

## 2. Design d'interface

### Comprendre l'utilisateur

**Persona :** description fictive mais réaliste d'un utilisateur type, construite à partir d'une recherche auprès de vrais utilisateurs. **Parcours utilisateur :** représentation des étapes suivies par une personne pour atteindre un but. *Projet :* le parcours principal est « prendre une commande » : se connecter, créer ou choisir un client, ajouter des lignes, enregistrer, valider. **Point ouvert :** aucun persona n'est fourni dans le dépôt.
Sources : [NN/g, Personas](https://www.nngroup.com/articles/persona/) ; [NN/g, Journey Mapping](https://www.nngroup.com/articles/journey-mapping-101/)

### Structurer l'information

**Comment organiser un menu ?** Le garder visible sur grand écran, montrer la page courante, utiliser des libellés clairs et des liens assez grands. **Que montre un tri par cartes ?** Des participants regroupent des cartes selon leur propre logique, ce qui révèle comment ils s'attendent à trouver l'information. *Projet :* menu horizontal dans l'en-tête, page courante soulignée, entrées adaptées au rôle.
Sources : [NN/g, Menu Design](https://www.nngroup.com/articles/menu-design/) ; [NN/g, Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/)

### Identité visuelle

**Que contient une charte graphique ?** Les règles d'utilisation des signes graphiques : logo (versions, zone de protection, interdits), couleurs et polices. Son but est de garder une apparence cohérente. *Projet :* voir [charte.md](charte.md).
Source : [Wikipédia, Charte graphique](https://fr.wikipedia.org/wiki/Charte_graphique)

### Mise en forme

**Grille, espacement, typographie : quelles pratiques courantes ?** Une grille aligne les éléments sur des colonnes. Une échelle d'espacement limite les valeurs possibles : celle de Carbon (IBM) utilise des multiples de 2, 4 et 8. La taille et le contraste indiquent l'ordre de lecture. *Projet :* conteneur de 1140 px, grilles de 2 ou 3 colonnes, titres nettement plus grands que le texte. **Point ouvert :** les espacements de la feuille de style ne suivent pas une échelle unique.
Sources : [Carbon, 2x Grid](https://carbondesignsystem.com/elements/2x-grid/overview/) ; [Carbon, Spacing](https://carbondesignsystem.com/elements/spacing/overview/) ; [NN/g, Visual Hierarchy](https://www.nngroup.com/articles/visual-hierarchy-ux-definition/)

### Couleur et accessibilité

**Quel contraste minimal ?** WCAG 2.2, niveau AA : 4,5:1 pour le texte courant, 3:1 pour le grand texte. **Quelle taille pour une zone tactile ?** 24 × 24 px CSS au minimum (niveau AA), 44 × 44 px au niveau AAA. *Projet :* contrastes calculés dans la charte ; champs et boutons principaux d'au moins 44 px de haut.
Sources : [W3C, Contrast (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html) ; [W3C, Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) ; [W3C, Target Size (Enhanced)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html)

### Composants cohérents

**Que désigne un design system ?** Un ensemble de standards, de composants réutilisables et de règles partagées, qui évite de redessiner les mêmes éléments. Il va plus loin qu'une simple bibliothèque de composants. *Projet :* version réduite : variables CSS, trois niveaux de boutons, un style de champ et un style de tableau.
Source : [NN/g, Design Systems 101](https://www.nngroup.com/articles/design-systems-101/)

### Retour visuel et états

**Quels états dessiner pour un composant ?** Pour un bouton : actif, désactivé, survol, focus et pressé. Le focus est indispensable à la navigation au clavier. *Projet :* `:hover`, `:active`, `:disabled` et `:focus-visible` sont définis dans `style.css`.
Source : [NN/g, Button States](https://www.nngroup.com/articles/button-states-communicate-interaction/)

### Prototyper et tester

**Quels outils de maquette ?** Du papier (rapide, facile à jeter) jusqu'au prototype cliquable proche du produit final, réalisé avec un outil comme Figma ou Penpot. **Comment tester avec peu d'utilisateurs ?** Nielsen conseille plusieurs petits tests de 5 personnes au plus : selon son modèle, 5 personnes trouvent environ 85 % des problèmes. On donne une tâche, on observe sans aider, on corrige, on recommence. **Point ouvert :** le test avec une personne extérieure reste à faire.
Sources : [NN/g, Prototypes](https://www.nngroup.com/articles/ux-prototype-hi-lo-fidelity/) ; [NN/g, Testing with 5 Users](https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/)

## 3. Points ouverts

- Pagination des produits et des commandes.
- Persona et tri par cartes : absents du dépôt.
- Échelle d'espacement unique dans la feuille de style.
- Prix en `REAL` : un entier éviterait tout risque d'arrondi.
- Test avec une personne extérieure au binôme.
