<?php

declare(strict_types=1);

$databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'stockmanager.sqlite';
$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->beginTransaction();

$adminPassword = getenv('STOCK_ADMIN_PASSWORD') ?: 'ChangeMe123!';
$userPassword = getenv('STOCK_USER_PASSWORD') ?: 'ChangeMe123!';
$managerPassword = getenv('STOCK_MANAGER_PASSWORD') ?: 'ChangeMe123!';

$statement = $pdo->prepare(
    'INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)
     ON CONFLICT(email) DO UPDATE SET nom = excluded.nom, mot_de_passe = excluded.mot_de_passe, role = excluded.role, actif = 1'
);
$statement->execute(['Administrateur', 'admin@stockmanager.local', password_hash($adminPassword, PASSWORD_DEFAULT), 'admin']);
$statement->execute(['Utilisateur de test', 'user@stockmanager.local', password_hash($userPassword, PASSWORD_DEFAULT), 'utilisateur']);
$statement->execute(['Gestionnaire de test', 'manager@stockmanager.local', password_hash($managerPassword, PASSWORD_DEFAULT), 'gestionnaire']);

$categoryStatement = $pdo->prepare('INSERT OR IGNORE INTO categorie (nom, actif) VALUES (?, 1)');
foreach (['Alimentation', 'Papeterie', 'Boissons'] as $categoryName) {
    $categoryStatement->execute([$categoryName]);
}

$supplierStatement = $pdo->prepare('SELECT id FROM fournisseur WHERE nom = ? LIMIT 1');
$insertSupplier = $pdo->prepare('INSERT INTO fournisseur (nom, contact, telephone, email, adresse) VALUES (?, ?, ?, ?, ?)');
$suppliers = [];
foreach ([
    ['Grossiste Mada', 'Jean Rakoto', '034 00 000 01', 'contact@grossiste-mada.local', 'Antananarivo'],
    ['Bureau Pro', 'Hanta Rabe', '034 00 000 02', 'vente@bureau-pro.local', 'Antananarivo'],
] as $supplierData) {
    $supplierStatement->execute([$supplierData[0]]);
    $supplierId = $supplierStatement->fetchColumn();
    if ($supplierId === false) {
        $insertSupplier->execute($supplierData);
        $supplierId = $pdo->lastInsertId();
    }
    $suppliers[$supplierData[0]] = (int) $supplierId;
}

$categoryIds = [];
$categoryLookup = $pdo->prepare('SELECT id FROM categorie WHERE nom = ? LIMIT 1');
foreach (['Alimentation', 'Papeterie', 'Boissons'] as $categoryName) {
    $categoryLookup->execute([$categoryName]);
    $categoryIds[$categoryName] = (int) $categoryLookup->fetchColumn();
}

$productStatement = $pdo->prepare(
    'INSERT OR IGNORE INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$products = [
    ['SKU-001', 'Riz 5 kg', 'Sac de riz blanc de 5 kg', $categoryIds['Alimentation'], 15000, 18000, 10],
    ['SKU-002', 'Cahier 200 pages', 'Cahier grand format', $categoryIds['Papeterie'], 4500, 6000, 5],
    ['SKU-003', 'Eau minérale 1,5 L', 'Bouteille d’eau minérale', $categoryIds['Boissons'], 1200, 1800, 5],
    ['SKU-004', 'Stylo bleu', 'Stylo à bille bleu', $categoryIds['Papeterie'], 500, 800, 10],
];
foreach ($products as $product) {
    $productStatement->execute($product);
}

$adminLookup = $pdo->prepare('SELECT id FROM utilisateur WHERE email = ? LIMIT 1');
$adminLookup->execute(['admin@stockmanager.local']);
$adminId = (int) $adminLookup->fetchColumn();
$movementType = $pdo->prepare('SELECT id FROM typemouvement WHERE code = ? LIMIT 1');
$movementType->execute(['entree']);
$entryTypeId = (int) $movementType->fetchColumn();
$movementType->execute(['sortie']);
$exitTypeId = (int) $movementType->fetchColumn();
$productLookup = $pdo->prepare('SELECT id FROM produit WHERE reference = ? LIMIT 1');
$movementInsert = $pdo->prepare(
    'INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

// Seules les lignes marquées [DEMO] sont remplacées lors d'une nouvelle initialisation.
$pdo->exec("DELETE FROM mouvement_stock WHERE motif LIKE '[DEMO]%'");
$demoMovements = [
    ['SKU-001', $entryTypeId, 40, 15000, $suppliers['Grossiste Mada'], '[DEMO] Livraison initiale', date('Y-m-d H:i:s', strtotime('-2 days'))],
    ['SKU-001', $exitTypeId, 15, null, null, '[DEMO] Vente', date('Y-m-d H:i:s', strtotime('-1 day'))],
    ['SKU-002', $entryTypeId, 10, 4500, $suppliers['Bureau Pro'], '[DEMO] Livraison initiale', date('Y-m-d H:i:s', strtotime('-3 days'))],
    ['SKU-002', $exitTypeId, 8, null, null, '[DEMO] Vente', date('Y-m-d H:i:s', strtotime('-1 day'))],
    ['SKU-003', $entryTypeId, 5, 1200, $suppliers['Grossiste Mada'], '[DEMO] Livraison initiale', date('Y-m-d H:i:s', strtotime('-2 days'))],
    ['SKU-003', $exitTypeId, 5, null, null, '[DEMO] Vente', date('Y-m-d H:i:s')],
    ['SKU-004', $entryTypeId, 30, 500, $suppliers['Bureau Pro'], '[DEMO] Livraison initiale', date('Y-m-d H:i:s')],
];
foreach ($demoMovements as $movement) {
    $productLookup->execute([$movement[0]]);
    $productId = (int) $productLookup->fetchColumn();
    $movementInsert->execute([$productId, $movement[1], $movement[2], $movement[3], $movement[4], $movement[5], $movement[6], $adminId]);
}

$pdo->commit();

fwrite(STDOUT, "Comptes de développement créés ou mis à jour." . PHP_EOL);
fwrite(STDOUT, "Admin : admin@stockmanager.local / mot de passe fourni par STOCK_ADMIN_PASSWORD ou ChangeMe123!" . PHP_EOL);
fwrite(STDOUT, "Utilisateur : user@stockmanager.local / mot de passe fourni par STOCK_USER_PASSWORD ou ChangeMe123!" . PHP_EOL);
fwrite(STDOUT, "Gestionnaire : manager@stockmanager.local / mot de passe fourni par STOCK_MANAGER_PASSWORD ou ChangeMe123!" . PHP_EOL);
fwrite(STDOUT, "Données de démonstration : catégories, fournisseurs, produits et mouvements ajoutés." . PHP_EOL);
