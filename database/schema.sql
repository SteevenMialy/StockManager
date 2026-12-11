PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur' CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'admin')),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    -- NULL tant que l'adresse e-mail n'a pas été confirmée par le lien envoyé.
    email_verified_at TEXT NULL,
    -- Nouvelle adresse demandée depuis le profil : elle ne remplace "email"
    -- qu'une fois confirmée, l'ancienne reste active jusque-là.
    email_en_attente TEXT NULL COLLATE NOCASE,
    deleted_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fournisseur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    contact TEXT,
    telephone TEXT,
    email TEXT,
    adresse TEXT,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE COLLATE NOCASE,
    nom TEXT NOT NULL,
    description TEXT,
    id_categorie INTEGER NOT NULL,
    prix_achat REAL NOT NULL DEFAULT 0 CHECK (prix_achat >= 0),
    prix_vente REAL NOT NULL DEFAULT 0 CHECK (prix_vente >= 0),
    seuil_alerte REAL NOT NULL DEFAULT 0 CHECK (seuil_alerte >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_categorie) REFERENCES categorie(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS typemouvement (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE CHECK (code IN ('entree', 'sortie')),
    libelle TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS mouvement_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_produit INTEGER NOT NULL,
    id_type_mouvement INTEGER NOT NULL,
    quantite REAL NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL CHECK (prix_unitaire IS NULL OR prix_unitaire >= 0),
    id_fournisseur INTEGER,
    motif TEXT NOT NULL,
    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produit) REFERENCES produit(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_type_mouvement) REFERENCES typemouvement(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_fournisseur) REFERENCES fournisseur(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commande (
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
);

CREATE TABLE IF NOT EXISTS ligne_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    reference_produit TEXT NOT NULL,
    nom_produit TEXT NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_produit) REFERENCES produit(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commande_mouvement (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL,
    id_mouvement INTEGER NOT NULL UNIQUE,
    action TEXT NOT NULL CHECK (action IN ('reservation', 'liberation')),
    FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_mouvement) REFERENCES mouvement_stock(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS historique_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_commande INTEGER NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_commande) REFERENCES commande(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Demandes de réinitialisation du mot de passe.
-- Une ligne est créée pour chaque demande, même pour une adresse inconnue
-- (id_utilisateur et token_hash à NULL) afin de pouvoir limiter le nombre de
-- demandes sans révéler si le compte existe. Seul le hash SHA-256 du jeton est
-- stocké : une fuite de la base ne donne pas de lien utilisable.
CREATE TABLE IF NOT EXISTS reinitialisation_mdp (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL COLLATE NOCASE,
    id_utilisateur INTEGER NULL,
    token_hash TEXT NULL UNIQUE,
    ip TEXT NULL,
    expires_at TEXT NULL,
    used_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
);

-- Liens de vérification d'adresse e-mail (inscription ou changement d'adresse).
-- "email" est l'adresse à confirmer : l'adresse actuelle du compte, ou
-- l'adresse en attente lors d'un changement. Seul le hash du jeton est stocké.
CREATE TABLE IF NOT EXISTS verification_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
);

-- Préférences de chaque utilisateur, enregistrées côté serveur pour être
-- retrouvées depuis n'importe quel navigateur. Une ligne absente signifie
-- "valeurs par défaut" (français, notifications activées).
CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
);

-- Requêtes déjà traitées (idempotence). Chaque formulaire sensible envoie une
-- clé unique : si la connexion coupe après l'enregistrement et que l'utilisateur
-- réessaie, la clé est reconnue et l'action n'est pas refaite. La clé est
-- insérée dans la même transaction que l'action elle-même.
CREATE TABLE IF NOT EXISTS requete_traitee (
    cle TEXT PRIMARY KEY,
    id_utilisateur INTEGER NOT NULL,
    route TEXT NOT NULL,
    resultat TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE CASCADE
);

-- Journal des actions sensibles (AuditLog). Aucune donnée secrète n'y est
-- écrite : les clés sensibles (mot de passe, jeton, CSRF) sont retirées de
-- "details" par app/Utils/AuditLogger.php avant l'insertion.
CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL,
    id_utilisateur INTEGER NULL,
    cible_type TEXT NULL,
    cible_id INTEGER NULL,
    details TEXT NULL,
    ip TEXT NULL,
    user_agent TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_produit_categorie ON produit(id_categorie);
CREATE INDEX IF NOT EXISTS idx_audit_action_date ON audit_log(action, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_utilisateur_date ON audit_log(id_utilisateur, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_date ON audit_log(created_at);
CREATE INDEX IF NOT EXISTS idx_verification_utilisateur_date ON verification_email(id_utilisateur, created_at);
CREATE INDEX IF NOT EXISTS idx_reinitialisation_email_date ON reinitialisation_mdp(email, created_at);
CREATE INDEX IF NOT EXISTS idx_reinitialisation_ip_date ON reinitialisation_mdp(ip, created_at);
CREATE INDEX IF NOT EXISTS idx_mouvement_produit_date ON mouvement_stock(id_produit, date_mouvement);
CREATE INDEX IF NOT EXISTS idx_mouvement_type ON mouvement_stock(id_type_mouvement);
CREATE INDEX IF NOT EXISTS idx_mouvement_fournisseur ON mouvement_stock(id_fournisseur);
CREATE INDEX IF NOT EXISTS idx_commande_client_date ON commande(id_utilisateur, created_at);
CREATE INDEX IF NOT EXISTS idx_commande_statut_date ON commande(statut, created_at);

INSERT OR IGNORE INTO typemouvement (code, libelle) VALUES
    ('entree', 'Entrée'),
    ('sortie', 'Sortie');

DROP VIEW IF EXISTS v_stock_actuel;
CREATE VIEW v_stock_actuel AS
SELECT
    p.id AS id_produit,
    p.reference,
    p.nom,
    p.id_categorie,
    p.seuil_alerte,
    COALESCE(SUM(
        CASE
            WHEN tm.code = 'entree' THEN ms.quantite
            WHEN tm.code = 'sortie' THEN -ms.quantite
            ELSE 0
        END
    ), 0) AS stock_actuel
FROM produit p
LEFT JOIN mouvement_stock ms ON ms.id_produit = p.id
LEFT JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
GROUP BY p.id, p.reference, p.nom, p.id_categorie, p.seuil_alerte;
