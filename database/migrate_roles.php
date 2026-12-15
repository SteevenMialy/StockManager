<?php

declare(strict_types=1);

$databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'stockmanager.sqlite';
$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = OFF');
$pdo->beginTransaction();

$pdo->exec(
    "CREATE TABLE utilisateur_new (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        mot_de_passe TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'utilisateur' CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'admin')),
        actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);
$pdo->exec('INSERT INTO utilisateur_new (id, nom, email, mot_de_passe, role, actif, created_at, updated_at) SELECT id, nom, email, mot_de_passe, role, actif, created_at, updated_at FROM utilisateur');
$pdo->exec('DROP TABLE utilisateur');
$pdo->exec('ALTER TABLE utilisateur_new RENAME TO utilisateur');
$pdo->commit();
$pdo->exec('PRAGMA foreign_keys = ON');

fwrite(STDOUT, "Migration des roles terminee : utilisateur, gestionnaire, admin." . PHP_EOL);
