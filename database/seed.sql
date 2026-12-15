-- Jeu de données SQL minimal pour SQLite.
-- Pour le jeu complet et idempotent, utiliser aussi : php database/seed.php
PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO typemouvement (code, libelle) VALUES
    ('entree', 'Entrée'),
    ('sortie', 'Sortie');

-- Les comptes de démonstration sont créés avec une adresse déjà vérifiée.
INSERT OR IGNORE INTO utilisateur (nom, email, mot_de_passe, role, email_verified_at) VALUES
    ('Administrateur', 'admin@stockmanager.local', '$2y$10$wnQE7wEV4tBECr/HmFed5.u2TO5tz9Gn4xD/7L5mbotMYWU3vWpVC', 'admin', CURRENT_TIMESTAMP),
    ('Utilisateur de test', 'user@stockmanager.local', '$2y$10$0qSvAuqJzCCI5i3tpFXPBOC1/f0fJ.ldvpxDRnmEMGNdcGXZrx.nC', 'utilisateur', CURRENT_TIMESTAMP),
    ('Gestionnaire de test', 'manager@stockmanager.local', '$2y$10$SUpybDTkeXRclYpA.a66zOvMTI232nKnXFQ4aKNjAM5B/sONZO3Ie', 'gestionnaire', CURRENT_TIMESTAMP),
    ('Client de démonstration', 'client@stockmanager.local', '$2y$10$0qSvAuqJzCCI5i3tpFXPBOC1/f0fJ.ldvpxDRnmEMGNdcGXZrx.nC', 'visiteur', CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO categorie (nom, actif) VALUES
    ('Alimentation', 1),
    ('Papeterie', 1),
    ('Boissons', 1);

INSERT INTO fournisseur (nom, contact, telephone, email, adresse)
SELECT 'Grossiste Mada', 'Jean Rakoto', '034 00 000 01', 'contact@grossiste-mada.local', 'Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM fournisseur WHERE nom = 'Grossiste Mada');
INSERT INTO fournisseur (nom, contact, telephone, email, adresse)
SELECT 'Bureau Pro', 'Hanta Rabe', '034 00 000 02', 'vente@bureau-pro.local', 'Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM fournisseur WHERE nom = 'Bureau Pro');

INSERT OR IGNORE INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte)
SELECT 'SKU-001', 'Riz 5 kg', 'Sac de riz blanc de 5 kg', id, 15000, 18000, 10 FROM categorie WHERE nom = 'Alimentation';
INSERT OR IGNORE INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte)
SELECT 'SKU-002', 'Cahier 200 pages', 'Cahier grand format', id, 4500, 6000, 5 FROM categorie WHERE nom = 'Papeterie';
INSERT OR IGNORE INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte)
SELECT 'SKU-003', 'Eau minérale 1,5 L', 'Bouteille d’eau minérale', id, 1200, 1800, 5 FROM categorie WHERE nom = 'Boissons';

-- Les mouvements de démonstration complets sont générés par database/seed.php.
