# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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
| Contexte choisi (gargote, papeterie, autre) | autre : e-commerce généraliste |
| Nom du projet | PICK-N-GO |
| Adresse du dépôt Git | https://github.com/Cedric016/Pick-N-Go |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour (le `README` a été complété avec la commande `migrate-product-catalog.php`, absente jusqu'ici)

**Points du niveau 2 encore fragiles à corriger avant de continuer :** corrigés. (1) Les commandes d'un client supprimé logiquement restent dans la liste et sont désormais comptées dans le tableau de bord, qui reste cohérent avec la liste. (2) Un client supprimé logiquement est accessible à l'administrateur via « Voir les clients supprimés » (remplacé depuis par la corbeille, partie 2) ; la suppression définitive y est bloquée s'il a des commandes, avec le message correspondant. (3) Réutiliser l'e-mail d'un client supprimé ou le nom d'un produit supprimé provoquait une erreur 500 ; un message sous le champ l'explique désormais.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-14 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-14 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-14 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-14 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 2026-12-14 |
| 6 | Jalon de la partie 1 | Terminé | 2026-12-14 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-14 | … |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-14 | … |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-14 | … |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-14 | … |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-14 | … |
| Message identique que le compte existe ou non | [x] | 2026-12-14 | … |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-14 | … |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes. Assez long pour lire l'e-mail, assez court pour qu'un lien intercepté ou oublié dans une boîte mail ne reste pas utilisable longtemps. Une nouvelle demande invalide aussi les liens précédents.
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256). Le lien contient le jeton, la base ne garde que son empreinte : une fuite de la base ne permet pas de réinitialiser un mot de passe. Vérifié : aucune occurrence du jeton dans la base.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé. Chaque e-mail est écrit dans `storage/mails/` (un fichier par message), car aucun serveur d'envoi n'est disponible en projet. Ce dossier est exclu du dépôt (`.gitignore`) parce qu'il contient des liens valides.
- Limite : trois demandes maximum par adresse sur 15 minutes. Au-delà, rien n'est envoyé, et la réponse reste la même. Le compte inconnu est compté aussi, sinon la limite révélerait l'existence du compte.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un lien de réinitialisation donne le droit de changer le mot de passe sans le connaître. S'il expire, une personne qui le trouve plus tard (boîte mail partagée, historique, transfert) ne peut plus s'en servir. S'il ne sert qu'une fois, un lien déjà ouvert ou intercepté ne peut pas être rejoué pour reprendre le compte.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-14 | … |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-14 | … |
| Renvoi possible du lien | [x] | 2026-12-14 | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-14 | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-14 | … |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-14 | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Avant vérification, le compte peut se connecter, consulter le catalogue, les commandes et son profil, et gérer son adresse (renvoi du lien, changement). Il ne peut pas créer ni modifier de clients, produits ou commandes : `Auth::requireVerified()` est appelé dans toutes les actions d'écriture. Justification : un e-mail non vérifié peut être faux ; bloquer l'écriture limite les comptes créés avec une adresse qui ne reçoit rien. Les comptes existant avant la migration sont considérés comme vérifiés, pour ne pas les bloquer. Test : un compte non vérifié qui tente d'enregistrer un client est renvoyé vers le profil avec un message, et le client n'est pas créé.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-14 | … |
| Connexions échouées enregistrées | [x] | 2026-12-14 | … |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-14 | … |
| Changements de rôle enregistrés | [x] | 2026-12-14 | … |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-14 | … |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-14 | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-14 | … |

Note : la table s'appelle `audit_logs` (convention SQL du projet). Le rôle se gère sur `/admin/utilisateurs`, réservé à l'administrateur, qui ne peut pas modifier son propre rôle.

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée (`login_failed`) | Repérer une tentative de deviner un mot de passe. Seul l'e-mail saisi est gardé, jamais le mot de passe. |
| Compte créé (`account_created`) | Savoir quand et comment un compte est apparu. |
| Adresse vérifiée (`email_verified`), changement d'adresse demandé et effectué (`email_change_requested`, `email_changed`) | Tracer la prise de contrôle d'un compte par son adresse. |
| Lien de vérification envoyé (`verification_sent`) | Base de la limite de renvois. |
| Mot de passe changé (`password_changed`) ; réinitialisation demandée (`password_reset_requested`) et effectuée (`password_reset_completed`) | Détecter une réinitialisation inattendue ; la demande sert aussi à la limite. |
| Client ou produit supprimé logiquement ou définitivement (`customer_deleted`, `customer_purged`, `product_deleted`, `product_purged`) | Une suppression est une action sensible : qui a supprimé quoi, et quand. |
| Rôle modifié (`role_changed`) | Une élévation de droits doit être visible ; le détail indique l'ancien et le nouveau rôle. |

Les changements de statut de commande ne passent pas par ce journal : ils ont leur propre historique (étape 4).

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-14 | … |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-14 | … |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-14 | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-14 | … |

L'enregistrement est dans la même transaction que la mise à jour du statut : si l'écriture de l'historique échoue, le statut n'est pas modifié. La création de commande ajoute aussi une ligne (« Création : Brouillon »).

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon | Validée, Annulée | Gestionnaire, administrateur |
| Validée | Livrée, Annulée | Gestionnaire, administrateur |
| Livrée | aucun (état final) | — |
| Annulée | aucun (état final) | — |

Ces règles sont dans `Order::setStatus()`, appelée par le contrôleur après vérification du rôle. Test : une commande livrée ne repasse pas en validée (refus, aucune ligne ajoutée à l'historique).

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : « Ce lien n’est plus valable… » (jeton expiré forcé en base) |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé au second envoi, même message ; le mot de passe n'est pas changé |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message (« Si un compte existe… »), redirection identique ; aucun e-mail pour l'adresse inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | 3 demandes envoyées, la 4e refusée sans envoi, même message |
| Accès au journal avec un compte non administrateur | Refus (403) | 403 pour un utilisateur ; 403 aussi sur la gestion des rôles |
| Changement de statut non autorisé par un utilisateur | Refus | 403 pour un compte « utilisateur » ; statut inchangé |

**Autres tests réalisés :** sur une base neuve (`init-db.php`, migration testée sur une base ancienne et relancée sans effet) :

- inscription, e-mail de vérification reçu, écriture refusée avant vérification, lien valide puis lien réutilisé refusé ;
- changement d'adresse : l'ancienne reste active tant que le lien n'est pas ouvert, puis la nouvelle remplace l'ancienne ;
- mot de passe : l'ancien est refusé, le nouveau accepté, aucune trace du mot de passe ni du jeton dans la base ou le journal ; jeton stocké haché ;
- journal : connexion échouée, suppression, changement de rôle visibles, filtres par action et e-mail ;
- rôles : un administrateur ne peut pas modifier son propre rôle ; un utilisateur ne peut pas changer de rôle (403) ;
- historique : création, validée, livrée ; passage de livrée à validée refusé, sans trace.

Ces tests ont d'abord été faits en HTTP sur une copie de la base. Un bug a été trouvé et corrigé pendant les tests : la réinitialisation appelait une méthode inexistante (erreur 500).

Les six tests du tableau ont ensuite été rejoués le 2026-12-14 dans Chrome (piloté par script) sur une base neuve, avec les résultats attendus. Le changement d'adresse e-mail n'a pas été rejoué dans le navigateur.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible (partie 1 enregistrée dans le commit `0687d5a`)
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour (`seed.sql` ne contient aucun compte : les comptes se créent par inscription ou `create-admin.php`)
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/Cedric016/Pick-N-Go/commit/0687d5a8ea995172916426abab2bc18954d345f4**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 6 (mot de passe oublié, vérification, journal, historique, tests) | Claude (Claude Code) | Implémenter les quatre fonctions de la partie 1 dans le projet existant (Flight PHP, SQLite, contrôleurs et vues déjà présents) | Lecture du code produit, `php -l`, puis tests HTTP sur une copie de la base : chaque scénario de l'étape 5 et des tests complémentaires a été joué, les résultats sont notés ci-dessus | Correction d'un bug trouvé par les tests (voir l'exemple ci-dessous). Les choix (durée des jetons, limites, règle d'accès avant vérification) restent à valider par le binôme |
| Prérequis et étape 5 (vérification) | Claude (Claude Code) | Rejouer les tests dans un navigateur et compléter ce suivi | 42 contrôles dans Chrome sur une base neuve, tous réussis après correction | Contrôle d'unicité étendu aux clients et produits supprimés |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le contrôleur de réinitialisation appelait `User::setPassword()`, une méthode que l'IA avait annoncée mais qui n'existait pas dans le modèle : la page répondait en erreur 500. Repéré par le test de réinitialisation (code 500 au lieu de la redirection attendue) puis confirmé dans le journal du serveur (« Call to undefined method »). Correction : utiliser la méthode existante `User::updatePassword()`. Leçon : une méthode proposée par l'IA se vérifie dans le code avant d'être utilisée.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-14 | … | Étapes 1 à 6 implémentées et testées (mot de passe oublié, vérification d'e-mail, journal, historique des statuts, rôles, tests de sécurité) ; migration `scripts/migrate-security-part1.php` ; README complété ; trois points fragiles du niveau 2 corrigés ; tests rejoués dans Chrome | Choix à valider en binôme | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | D'après les commits : mot de passe oublié, vérification d'e-mail, journal, historique des statuts |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** les quatre fonctions sont en place et les six tests de sécurité donnent le résultat attendu ; aucun jeton ni mot de passe n'est lisible dans la base ou le journal.

**Difficultés principales :** ne pas révéler l'existence d'un compte, même par la limite de demandes ; enregistrer l'historique et le statut dans la même transaction.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
