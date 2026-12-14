# Modèle de données PICK-N-GO

Schéma décrit à partir de `database/schema.sql`. Il n'est pas la source de vérité : en cas d'écart, c'est `schema.sql` qui fait foi.

```mermaid
erDiagram
    customers ||--o{ orders : "passe"
    customers |o--o| users : "peut être lié à"
    users ||--o| user_preferences : "règle"
    users ||--o{ form_submissions : "envoie"
    categories ||--o{ products : "classe"
    products ||--o{ order_lines : "figure dans"
    orders ||--o{ order_lines : "contient"

    users {
        INTEGER id PK
        INTEGER customer_id FK "nullable"
        TEXT email UK
        TEXT password_hash
        TEXT first_name "nullable, profil"
        TEXT last_name "nullable, profil"
        TEXT role "utilisateur, gestionnaire, administrateur"
        INTEGER is_active "0 ou 1"
        TEXT created_at
        TEXT updated_at
    }

    form_submissions {
        TEXT token PK "identifiant unique du formulaire"
        INTEGER user_id FK
        TEXT form "customer, product, order"
        INTEGER result_id "élément créé"
        TEXT created_at
    }

    user_preferences {
        INTEGER user_id PK, FK
        TEXT language "fr ou en"
        INTEGER notifications_enabled "0 ou 1"
        TEXT updated_at
    }

    customers {
        INTEGER id PK
        TEXT first_name
        TEXT last_name
        TEXT email UK "nullable"
        TEXT phone
        TEXT address
        TEXT deleted_at "suppression logique"
        TEXT created_at
        TEXT updated_at
    }

    categories {
        INTEGER id PK
        TEXT name UK
        TEXT description
        TEXT deleted_at "suppression logique"
        TEXT created_at
        TEXT updated_at
    }

    products {
        INTEGER id PK
        INTEGER category_id FK
        TEXT name
        TEXT description
        REAL price "supérieur ou égal à 0"
        INTEGER stock_quantity "supérieur ou égal à 0"
        TEXT deleted_at "suppression logique"
        TEXT created_at
        TEXT updated_at
    }

    orders {
        INTEGER id PK
        INTEGER customer_id FK
        TEXT order_number UK
        TEXT status "draft, validated, delivered, cancelled"
        REAL total_amount "supérieur ou égal à 0"
        TEXT created_at
        TEXT updated_at
    }

    order_lines {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER product_id FK
        INTEGER quantity "supérieur à 0"
        REAL unit_price "supérieur ou égal à 0"
    }
```

## Contraintes de suppression (d'après `schema.sql`)

| Relation | Comportement à la suppression |
|---|---|
| `users.customer_id` → `customers` | `SET NULL` : le compte reste, sans client lié |
| `user_preferences.user_id` → `users` | `CASCADE` : les préférences disparaissent avec le compte |
| `form_submissions.user_id` → `users` | `CASCADE` : les envois disparaissent avec le compte |
| `products.category_id` → `categories` | `RESTRICT` : une catégorie utilisée ne peut pas être supprimée |
| `orders.customer_id` → `customers` | `RESTRICT` : un client ayant des commandes ne peut pas être supprimé |
| `order_lines.order_id` → `orders` | `CASCADE` : supprimer une commande supprime ses lignes |
| `order_lines.product_id` → `products` | `RESTRICT` : un produit présent dans une commande ne peut pas être supprimé |

Autres contraintes : `products` a l'unicité `(category_id, name)`. Les index sont sur `products.category_id`, `orders.customer_id` et `order_lines.order_id`.

## Commandes et prix unitaire

Une commande contient une ou plusieurs lignes dans `order_lines`. Chaque ligne copie le prix actuel du produit dans `unit_price` au moment de la création ou de la modification de la commande. Le total est recalculé depuis `unit_price * quantity` puis enregistré dans `orders.total_amount`. Les statuts sont `draft`, `validated`, `delivered` et `cancelled` ; une commande `draft` peut être validée ou annulée, une commande `validated` peut être livrée ou annulée.
