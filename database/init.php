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

// Données de démonstration (si le fichier existe et n'est pas vide)
$seed = __DIR__ . '/seed.sql';
if (file_exists($seed)) {
    $sql = trim(file_get_contents($seed));
    if ($sql !== '') {
        $pdo->exec($sql);
    }
}

echo "Base créée.\n";