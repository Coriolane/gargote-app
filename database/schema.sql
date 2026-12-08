-- Schéma de la base de données de la gargote
-- Tables : users, customers (les autres seront ajoutées ensuite)

-- Comptes de l'application (le rôle "visiteur" n'est pas stocké : il n'est pas connecté)
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Clients de la gargote
CREATE TABLE customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    phone      TEXT,
    email      TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);