-- =====================================================================
-- StockManager — Jeu de données de démonstration (Phase 3 — Ensemble)
-- Comptes : admin / utilisateur
-- =====================================================================

-- Mot de passe pour les deux comptes : "password123" (hash bcrypt)
-- utilisateur 'admin'
INSERT INTO utilisateur (nom, email, password_hash, role) VALUES
('Admin Système', 'admin@stockmanager.local', '$2y$10$fwSKIlh67BA7hJQf0Tsg..dzpNohFQt1fSXXQMn5bXY1GqExc1bdS', 'admin'),
('Utilisateur Test', 'utilisateur@stockmanager.local', '$2y$10$fwSKIlh67BA7hJQf0Tsg..dzpNohFQt1fSXXQMn5bXY1GqExc1bdS', 'utilisateur');

-- Catégories
INSERT INTO categorie (nom, description) VALUES
('Informatique', 'Matériel et accessoires informatiques'),
('Bureautique', 'Fournitures de bureau'),
('Consommable', 'Consommables divers');

-- Fournisseurs
INSERT INTO fournisseur (nom, contact, telephone, adresse) VALUES
('TechDistrib', 'Marie Dupont', '01 40 00 00 01', '10 rue de la Tech, 75000 Paris'),
('BuroPlus', 'Jean Martin', '01 40 00 00 02', '25 avenue des Bureaux, 69000 Lyon'),
('Papeterie du Centre', 'Sophie Laurent', '01 40 00 00 03', '5 place du Marché, 13000 Marseille');

-- Produits (certains sous le seuil d'alerte)
INSERT INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte) VALUES
('REF-001', 'Ordinateur portable', 'PC portable 14 pouces', 1, 600.00, 899.00, 5),
('REF-002', 'Souris sans fil', 'Souris ergonomique USB', 1, 15.00, 29.00, 10),
('REF-003', 'Clavier mécanique', 'Clavier tactile silencieux', 1, 45.00, 89.00, 8),
('REF-004', 'Ramette papier A4', 'Ramette 500 feuilles 80g', 2, 4.00, 6.50, 20),
('REF-005', 'Stylos bille (boîte 12)', 'Boîte de stylos bleus', 2, 8.00, 14.00, 30),
('REF-006', 'Agrafeuse', 'Agrafeuse de bureau', 2, 12.00, 22.00, 5),
('REF-007', 'Cartouche d\'encre noire', 'Cartouche compatible', 3, 25.00, 45.00, 15),
('REF-008', 'Disque dur externe 1 To', 'Stockage externe USB 3.0', 1, 70.00, 110.00, 4);

-- Types de mouvement
INSERT INTO typemouvement (type, libelle) VALUES
('entree', 'Entrée de stock'),
('sortie', 'Sortie de stock');

-- Mouvements d'exemple (id_utilisateur = 1 admin)
INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur) VALUES
(1, 1, 10, 600.00, 1, 'Réapprovisionnement initial', '2026-11-01 09:00:00', 1),
(2, 1, 50, 15.00, 1, 'Réapprovisionnement initial', '2026-11-01 09:05:00', 1),
(3, 1, 20, 45.00, 1, 'Réapprovisionnement initial', '2026-11-01 09:10:00', 1),
(4, 1, 100, 4.00, 2, 'Réapprovisionnement initial', '2026-11-01 09:15:00', 1),
(5, 1, 200, 8.00, 2, 'Réapprovisionnement initial', '2026-11-01 09:20:00', 1),
(6, 1, 30, 12.00, 2, 'Réapprovisionnement initial', '2026-11-01 09:25:00', 1),
(7, 1, 60, 25.00, 3, 'Réapprovisionnement initial', '2026-11-01 09:30:00', 1),
(8, 1, 25, 70.00, 1, 'Réapprovisionnement initial', '2026-11-01 09:35:00', 1),
-- Quelques sorties pour avoir du mouvement et des seuils
(1, 2, 3, NULL, NULL, 'Vente', '2026-11-05 14:00:00', 1),
(2, 2, 10, NULL, NULL, 'Vente', '2026-11-06 10:00:00', 1),
(4, 2, 60, NULL, NULL, 'Consommation interne', '2026-11-07 16:00:00', 1),
(5, 2, 120, NULL, NULL, 'Vente', '2026-11-08 11:00:00', 1);
