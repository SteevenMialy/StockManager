<?php

declare(strict_types=1);

$databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'stockmanager.sqlite';
$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$adminPassword = getenv('STOCK_ADMIN_PASSWORD') ?: 'ChangeMe123!';
$userPassword = getenv('STOCK_USER_PASSWORD') ?: 'ChangeMe123!';

$statement = $pdo->prepare(
    'INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)
     ON CONFLICT(email) DO UPDATE SET nom = excluded.nom, mot_de_passe = excluded.mot_de_passe, role = excluded.role, actif = 1'
);
$statement->execute(['Administrateur', 'admin@stockmanager.local', password_hash($adminPassword, PASSWORD_DEFAULT), 'admin']);
$statement->execute(['Utilisateur de test', 'user@stockmanager.local', password_hash($userPassword, PASSWORD_DEFAULT), 'utilisateur']);

fwrite(STDOUT, "Comptes de développement créés ou mis à jour." . PHP_EOL);
fwrite(STDOUT, "Admin : admin@stockmanager.local / mot de passe fourni par STOCK_ADMIN_PASSWORD ou ChangeMe123!" . PHP_EOL);
fwrite(STDOUT, "Utilisateur : user@stockmanager.local / mot de passe fourni par STOCK_USER_PASSWORD ou ChangeMe123!" . PHP_EOL);
