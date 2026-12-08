<?php
// Script d'initialisation : (re)crée la base SQLite à partir de schema.sql et seed.sql.
// Utilisation : php database/init.php

$dbPath = __DIR__ . '/gargote.sqlite';

// On repart d'une base vide à chaque exécution
if (file_exists($dbPath)) {
    unlink($dbPath);
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// SQLite n'applique les clés étrangères que si on l'active à chaque connexion
$pdo->exec('PRAGMA foreign_keys = ON');

// Création des tables
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

// Comptes de démonstration (mots de passe hachés par PHP)
$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
);
$comptes = [
    ['Admin',   'admin@gargote.mg',   'admin123',   'administrateur'],
    ['Gérant',  'gerant@gargote.mg',  'gerant123',  'gestionnaire'],
    ['Serveur', 'serveur@gargote.mg', 'serveur123', 'utilisateur'],
];
foreach ($comptes as [$nom, $email, $mdp, $role]) {
    $stmt->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT), $role]);
}

// Données de démonstration (si le fichier existe et n'est pas vide)
$seed = __DIR__ . '/seed.sql';
if (file_exists($seed)) {
    $sql = trim(file_get_contents($seed));
    if ($sql !== '') {
        $pdo->exec($sql);
    }
}

echo "Base créée.\n";