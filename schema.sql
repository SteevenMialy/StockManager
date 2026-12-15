-- =====================================================================
-- StockManager — Schéma de base de données (Phase 0 — Ensemble)
-- =====================================================================
-- Tables : utilisateur, categorie, fournisseur, produit, typemouvement,
-- mouvement_stock + vue v_stock_actuel
-- =====================================================================

DROP VIEW IF EXISTS v_stock_actuel;
DROP TABLE IF EXISTS mouvement_stock;
DROP TABLE IF EXISTS typemouvement;
DROP TABLE IF EXISTS produit;
DROP TABLE IF EXISTS fournisseur;
DROP TABLE IF EXISTS categorie;
DROP TABLE IF EXISTS utilisateur;

-- --------------------------------------------------------
-- Utilisateurs (authentification + autorisation)
-- --------------------------------------------------------
CREATE TABLE utilisateur (
	id_utilisateur      INT UNSIGNED NOT NULL AUTO_INCREMENT,
	nom                 VARCHAR(100) NOT NULL,
	email               VARCHAR(150) NOT NULL,
	password_hash       VARCHAR(255) NOT NULL,
	role                ENUM('admin', 'utilisateur') NOT NULL DEFAULT 'utilisateur',
	date_creation       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id_utilisateur),
	UNIQUE KEY uq_utilisateur_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Catégories de produits
-- --------------------------------------------------------
CREATE TABLE categorie (
	id_categorie        INT UNSIGNED NOT NULL AUTO_INCREMENT,
	nom                 VARCHAR(100) NOT NULL,
	description         TEXT,
	date_creation       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id_categorie),
	UNIQUE KEY uq_categorie_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Fournisseurs
-- --------------------------------------------------------
CREATE TABLE fournisseur (
	id_fournisseur      INT UNSIGNED NOT NULL AUTO_INCREMENT,
	nom                 VARCHAR(150) NOT NULL,
	contact             VARCHAR(100),
	telephone           VARCHAR(30),
	adresse             TEXT,
	date_creation       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id_fournisseur),
	UNIQUE KEY uq_fournisseur_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Produits
-- --------------------------------------------------------
CREATE TABLE produit (
	id_produit          INT UNSIGNED NOT NULL AUTO_INCREMENT,
	reference           VARCHAR(50) NOT NULL,
	nom                 VARCHAR(150) NOT NULL,
	description         TEXT,
	id_categorie        INT UNSIGNED,
	prix_achat          DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
	prix_vente          DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
	seuil_alerte        INT NOT NULL DEFAULT 0,
	date_creation       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (id_produit),
	UNIQUE KEY uq_produit_reference (reference),
	KEY fk_produit_categorie (id_categorie),
	CONSTRAINT fk_produit_categorie FOREIGN KEY (id_categorie)
		REFERENCES categorie (id_categorie) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Types de mouvement (entrée / sortie)
-- --------------------------------------------------------
CREATE TABLE typemouvement (
	id_type_mouvement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
	type                ENUM('entree', 'sortie') NOT NULL,
	libelle             VARCHAR(50) NOT NULL,
	PRIMARY KEY (id_type_mouvement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Mouvements de stock
-- --------------------------------------------------------
CREATE TABLE mouvement_stock (
	id_mouvement        INT UNSIGNED NOT NULL AUTO_INCREMENT,
	id_produit          INT UNSIGNED NOT NULL,
	id_type_mouvement   INT UNSIGNED NOT NULL,
	quantite            INT NOT NULL,
	prix_unitaire       DECIMAL(12, 2),
	id_fournisseur      INT UNSIGNED,
	motif               VARCHAR(100),
	date_mouvement      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	id_utilisateur      INT UNSIGNED NOT NULL,
	PRIMARY KEY (id_mouvement),
	KEY fk_mouvement_produit (id_produit),
	KEY fk_mouvement_type (id_type_mouvement),
	KEY fk_mouvement_fournisseur (id_fournisseur),
	KEY fk_mouvement_utilisateur (id_utilisateur),
	CONSTRAINT fk_mouvement_produit FOREIGN KEY (id_produit)
		REFERENCES produit (id_produit) ON DELETE RESTRICT,
	CONSTRAINT fk_mouvement_type FOREIGN KEY (id_type_mouvement)
		REFERENCES typemouvement (id_type_mouvement) ON DELETE RESTRICT,
	CONSTRAINT fk_mouvement_fournisseur FOREIGN KEY (id_fournisseur)
		REFERENCES fournisseur (id_fournisseur) ON DELETE SET NULL,
	CONSTRAINT fk_mouvement_utilisateur FOREIGN KEY (id_utilisateur)
		REFERENCES utilisateur (id_utilisateur) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Vue : stock actuel calculé par produit
-- ==> stock_actuel = SUM(entrées) - SUM(sorties)
-- --------------------------------------------------------
CREATE VIEW v_stock_actuel AS
SELECT
	p.id_produit,
	p.reference,
	p.nom AS nom_produit,
	c.nom AS categorie,
	p.seuil_alerte,
	COALESCE(SUM(CASE tm.type WHEN 'entree' THEN ms.quantite ELSE -ms.quantite END), 0) AS stock_actuel,
	CASE
		WHEN COALESCE(SUM(CASE tm.type WHEN 'entree' THEN ms.quantite ELSE -ms.quantite END), 0) <= 0 THEN 'Rupture'
		WHEN COALESCE(SUM(CASE tm.type WHEN 'entree' THEN ms.quantite ELSE -ms.quantite END), 0) <= p.seuil_alerte THEN 'En alerte'
		ELSE 'Tous'
	END AS statut
FROM produit p
LEFT JOIN mouvement_stock ms ON ms.id_produit = p.id_produit
LEFT JOIN typemouvement tm ON tm.id_type_mouvement = ms.id_type_mouvement
LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
GROUP BY p.id_produit;
