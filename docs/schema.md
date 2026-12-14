# Schéma du modèle de données

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "saisit"
    CUSTOMERS ||--o{ ORDERS : "passe"
    ORDERS ||--|{ ORDER_LINES : "contient"
    PRODUCTS ||--o{ ORDER_LINES : "concerne"
    CATEGORIES ||--o{ PRODUCTS : "classe"

    USERS {
        INTEGER id PK
        TEXT name
        TEXT email UK
        TEXT password_hash
        TEXT role
        TEXT created_at
        TEXT deleted_at
    }
    CUSTOMERS {
        INTEGER id PK
        TEXT name
        TEXT phone
        TEXT email
        TEXT created_at
        TEXT deleted_at
    }
    CATEGORIES {
        INTEGER id PK
        TEXT name UK
    }
    PRODUCTS {
        INTEGER id PK
        TEXT name
        INTEGER price
        INTEGER stock
        INTEGER category_id FK
        TEXT deleted_at
    }
    ORDERS {
        INTEGER id PK
        INTEGER customer_id FK
        INTEGER user_id FK
        TEXT status
        TEXT created_at
        TEXT deleted_at
    }
    ORDER_LINES {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER product_id FK
        INTEGER quantity
        INTEGER unit_price
    }
```

## Lecture du schéma

- Un client passe plusieurs commandes ; un employé (user) en saisit plusieurs.
- Une commande contient une ou plusieurs lignes.
- Chaque ligne concerne un produit ; chaque produit appartient à une catégorie.
- `unit_price` copie le prix du produit au moment de la commande.