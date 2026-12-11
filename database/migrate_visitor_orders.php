<?php

declare(strict_types=1);

$databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'stockmanager.sqlite';
$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = OFF');

try {
    $pdo->beginTransaction();
    $tableSql = (string) $pdo->query(
        "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'utilisateur'"
    )->fetchColumn();

    if (strpos($tableSql, "'visiteur'") === false) {
        $pdo->exec(
            "CREATE TABLE utilisateur_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                mot_de_passe TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'utilisateur'
                    CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'admin')),
                actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $pdo->exec(
            'INSERT INTO utilisateur_new (id, nom, email, mot_de_passe, role, actif, created_at, updated_at)
             SELECT id, nom, email, mot_de_passe, role, actif, created_at, updated_at FROM utilisateur'
        );
        $pdo->exec('DROP TABLE utilisateur');
        $pdo->exec('ALTER TABLE utilisateur_new RENAME TO utilisateur');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS commande (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_utilisateur INTEGER NOT NULL,
            nom_livraison TEXT NOT NULL,
            telephone_livraison TEXT NOT NULL,
            adresse_livraison TEXT NOT NULL,
            statut TEXT NOT NULL DEFAULT 'nouvelle'
                CHECK (statut IN ('nouvelle', 'confirmee', 'preparation', 'expediee', 'livree', 'annulee')),
            total REAL NOT NULL CHECK (total >= 0),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
        )"
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS ligne_commande (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_commande INTEGER NOT NULL,
            id_produit INTEGER NOT NULL,
            reference_produit TEXT NOT NULL,
            nom_produit TEXT NOT NULL,
            quantite INTEGER NOT NULL CHECK (quantite > 0),
            prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
            FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            FOREIGN KEY (id_produit) REFERENCES produit(id) ON UPDATE CASCADE ON DELETE RESTRICT
        )'
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS commande_mouvement (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_commande INTEGER NOT NULL,
            id_mouvement INTEGER NOT NULL UNIQUE,
            action TEXT NOT NULL CHECK (action IN ('reservation', 'liberation')),
            FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            FOREIGN KEY (id_mouvement) REFERENCES mouvement_stock(id) ON UPDATE CASCADE ON DELETE RESTRICT
        )"
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS historique_commande (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_commande INTEGER NOT NULL,
            id_utilisateur INTEGER NOT NULL,
            ancien_statut TEXT,
            nouveau_statut TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commande_client_date ON commande(id_utilisateur, created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commande_statut_date ON commande(statut, created_at)');
    $pdo->commit();
    $pdo->exec('PRAGMA foreign_keys = ON');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
    throw $exception;
}

fwrite(STDOUT, "Migration visiteur et commandes terminee." . PHP_EOL);
