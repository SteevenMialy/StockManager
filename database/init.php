<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$databaseDirectory = $root . DIRECTORY_SEPARATOR . 'database';
$databasePath = $databaseDirectory . DIRECTORY_SEPARATOR . 'stockmanager.sqlite';

if (!is_dir($databaseDirectory)) {
    mkdir($databaseDirectory, 0775, true);
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$schema = file_get_contents($databaseDirectory . DIRECTORY_SEPARATOR . 'schema.sql');
if ($schema === false) {
    throw new RuntimeException('Impossible de lire database/schema.sql.');
}

$pdo->exec($schema);

// Rend l'initialisation idempotente pour les bases créées avant l'ajout de
// la suppression logique. SQLite ne supporte pas ADD COLUMN IF NOT EXISTS.
foreach (['utilisateur', 'categorie', 'fournisseur', 'produit'] as $table) {
    $columns = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('deleted_at', $columns, true)) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at TEXT NULL');
    }
}

// Vérification de l'adresse e-mail (niveau 3). Les comptes créés avant cette
// fonction sont considérés comme vérifiés, pour ne pas bloquer les comptes existants.
$userColumns = $pdo->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('email_verified_at', $userColumns, true)) {
    $pdo->exec('ALTER TABLE utilisateur ADD COLUMN email_verified_at TEXT NULL');
    $pdo->exec('UPDATE utilisateur SET email_verified_at = CURRENT_TIMESTAMP');
}
if (!in_array('email_en_attente', $userColumns, true)) {
    $pdo->exec('ALTER TABLE utilisateur ADD COLUMN email_en_attente TEXT NULL COLLATE NOCASE');
}

fwrite(STDOUT, "Base SQLite initialisee : {$databasePath}" . PHP_EOL);
