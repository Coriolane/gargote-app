# Schéma du modèle de données

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "saisit"
    CUSTOMERS ||--o{ ORDERS : "passe"
    ORDERS ||--|{ ORDER_LINES : "contient"
    PRODUCTS ||--o{ ORDER_LINES : "concerne"
    CATEGORIES ||--o{ PRODUCTS : "classe"
    USERS ||--o{ ACTION_LOGS : "trace"
    USERS ||--o{ EMAIL_VERIFICATION_TOKENS : "vérifie"
    USERS ||--o| USER_PREFERENCES : "configure"
    USERS ||--o{ PASSWORD_RESET_TOKENS : "réinitialise"
    USERS ||--o{ ORDER_STATUS_HISTORY : "modifie"
    ORDERS ||--o{ ORDER_STATUS_HISTORY : "historise"
    USERS ||--o{ FORM_SUBMISSIONS : "envoie"

    USERS {
        INTEGER id PK
        TEXT name
        TEXT email UK
        TEXT password_hash
        TEXT role
        TEXT created_at
        TEXT deleted_at
        TEXT email_verified_at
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
    ACTION_LOGS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT action
        TEXT entity
        INTEGER entity_id
        TEXT details
        TEXT created_at
    }
    EMAIL_VERIFICATION_TOKENS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT token_hash UK
        TEXT expires_at
        TEXT used_at
        TEXT created_at
    }
    PASSWORD_RESET_TOKENS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT token_hash UK
        TEXT expires_at
        TEXT used_at
        TEXT created_at
    }
    USER_PREFERENCES {
        INTEGER user_id PK FK
        TEXT language
        INTEGER notifications_enabled
    }
    ORDER_STATUS_HISTORY {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER user_id FK
        TEXT old_status
        TEXT new_status
        TEXT changed_at
    }
    FORM_SUBMISSIONS {
        TEXT submission_key PK
        INTEGER user_id FK
        TEXT target_path
        TEXT created_at
    }
```

## Lecture du schéma

- Un client passe plusieurs commandes ; un employé (user) en saisit plusieurs.
- Une commande contient une ou plusieurs lignes.
- Chaque ligne concerne un produit ; chaque produit appartient à une catégorie.
- `unit_price` copie le prix du produit au moment de la commande ; à la modification d'une commande, un produit déjà présent garde son prix d'origine.
- `order_status_history` garde chaque changement de statut (qui, quand, de quel statut vers quel statut).
- `form_submissions` mémorise la clé de chaque envoi de formulaire pour éviter les doublons lors d'un nouvel essai.