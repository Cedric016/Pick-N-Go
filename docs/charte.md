# Charte graphique PICK-N-GO

Les valeurs viennent de `public/assets/css/style.css` (variables `:root`), qui fait foi.

**Logo :** texte « PICK-N-GO » en Bricolage Grotesque gras, « -N- » en orange, précédé d'un carré orange incliné. Toujours sur une seule ligne.

| Couleur | Valeur | Usage |
|---|---|---|
| Vert sombre (principale) | `#16352b` | Bloc d'accueil, page courante de la pagination, graphique |
| Orange (accent) | `#ff5a1f` | Bouton principal, soulignement du menu |
| Encre | `#101a16` | Texte |
| Gris | `#5d6b63` | Texte secondaire |
| Papier / carte | `#eef0ea` / `#fbfbf8` | Fond de page / fond des blocs |
| Rouge | `#a3262b` | Erreurs et suppressions |
| Vert succès | `#1d6b45` | Confirmations |

**Polices :** Bricolage Grotesque (titres), Instrument Sans (texte, 16 px).

**Boutons, trois niveaux :** principal `.button`, secondaire `.button-secondary`, suppression `.button-danger`.

**Champs :** 44 px de haut au minimum, libellé visible, erreur écrite sous le champ. **Tableaux :** `.data-table` dans `.table-wrapper`.

**Ton des messages :** phrases courtes, vouvoiement, préfixe « Succès : » ou « Erreur : » ; jamais la couleur seule, jamais de détail technique.

**Contraste calculé (seuil WCAG AA : 4,5 pour le texte, 3 pour le grand texte) :** texte sur fond 15,5 ; gris sur fond 4,9 ; bouton principal 5,8 ; bouton de suppression 6,3 ; surtitre `#c2410c` sur fond 4,51 (juste au-dessus du seuil, ne pas l'éclaircir). L'orange sur carte n'atteint que 3,0 : réservé au logo.

## Maquettes

Schémas réalisés **après** le développement, le 14/12/2026, pour documenter la structure des écrans.

| Écran | Maquette | Capture |
|---|---|---|
| Connexion | [01](maquettes/01-connexion.svg) | [capture](captures/connexion.png) |
| Liste des clients | [02](maquettes/02-liste-clients.svg) | [capture](captures/clients-liste.png) |
| Formulaire client | [03](maquettes/03-formulaire-client.svg) | [capture](captures/client-formulaire.png) |
| Liste des commandes | [04](maquettes/04-liste-commandes.svg) | [capture](captures/commandes-liste.png) |
| Prendre une commande | [05](maquettes/05-formulaire-commande.svg) | [capture](captures/commande-formulaire.png) |
| Tableau de bord | [06](maquettes/06-tableau-de-bord.svg) | [capture](captures/tableau-de-bord.png) |
| Commandes sur téléphone | [07](maquettes/07-mobile-commandes.svg) | [capture](captures/mobile-commandes.png) |
