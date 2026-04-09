-- ==========================================
-- GRÂMASÉDUCTION — Base de données MySQL
-- ==========================================

CREATE DATABASE IF NOT EXISTS gramasedution
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gramasedution;

-- ── TABLE admins ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100)  NOT NULL,
  email      VARCHAR(150)  NOT NULL UNIQUE,
  password   VARCHAR(255)  NOT NULL COMMENT 'bcrypt hash — généré via PHP password_hash()',
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- Admin par défaut : password = admin123
-- (remplacer le hash ci-dessous par votre propre hash généré avec hash.php)
INSERT INTO admins (nom, email, password) VALUES
('Administrateur', 'admin@gramasedution.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ── TABLE categories ─────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(100)  NOT NULL,
  slug        VARCHAR(100)  NOT NULL UNIQUE,
  description TEXT,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (nom, slug, description) VALUES
('Brassières',        'brassieres',      'Brassières pour femme, sport et élégance'),
('Lingerie',          'lingerie',        'Lingerie luxe et séduction pour femme'),
('Anti-transpirants', 'antitranspirant', 'Produits anti-transpirants homme et femme'),
('Savons Corporels',  'savons',          'Savons corporels naturels et artisanaux'),
('Sacs Personnalisés','sacs',            'Sacs personnalisés pour femme');

-- ── TABLE produits ───────────────────────────────────
CREATE TABLE IF NOT EXISTS produits (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id     INT           NOT NULL,
  nom              VARCHAR(200)  NOT NULL,
  description      TEXT,
  prix             DECIMAL(10,2) NOT NULL,
  stock            INT           DEFAULT 0,
  image_principale VARCHAR(300)  COMMENT 'Chemin relatif : /uploads/produits/nom.jpg',
  badge            VARCHAR(50)   COMMENT 'Ex : New, Promo, Populaire',
  is_active        TINYINT(1)    DEFAULT 1,
  created_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- ── TABLE produit_images (galerie) ───────────────────
CREATE TABLE IF NOT EXISTS produit_images (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT          NOT NULL,
  image      VARCHAR(300) NOT NULL,
  ordre      INT          DEFAULT 0,
  FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);

-- ── TABLE clients ────────────────────────────────────
CREATE TABLE IF NOT EXISTS clients (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  prenom     VARCHAR(100) NOT NULL,
  telephone  VARCHAR(20),
  adresse    TEXT,
  ville      VARCHAR(100),
  email      VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── TABLE commandes ──────────────────────────────────
CREATE TABLE IF NOT EXISTS commandes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  client_id  INT           NOT NULL,
  total      DECIMAL(10,2) NOT NULL DEFAULT 0,
  statut     ENUM('en_attente','validee','livree') DEFAULT 'en_attente',
  message    TEXT          COMMENT 'Message optionnel du client',
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
);

-- ── TABLE commande_details ───────────────────────────
CREATE TABLE IF NOT EXISTS commande_details (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT           NOT NULL,
  produit_id  INT           NOT NULL,
  quantite    INT           NOT NULL DEFAULT 1,
  prix        DECIMAL(10,2) NOT NULL COMMENT 'Prix au moment de la commande',
  FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  FOREIGN KEY (produit_id)  REFERENCES produits(id)  ON DELETE RESTRICT
);

-- ── VUE commandes avec infos client ─────────────────
CREATE OR REPLACE VIEW vue_commandes AS
SELECT
  co.id,
  co.statut,
  co.total,
  co.message,
  co.created_at,
  cl.nom,
  cl.prenom,
  cl.telephone,
  cl.adresse,
  cl.ville,
  cl.email
FROM commandes co
JOIN clients cl ON co.client_id = cl.id;

-- ── INDEX pour les performances ──────────────────────
CREATE INDEX idx_produits_categorie ON produits(categorie_id);
CREATE INDEX idx_produits_active    ON produits(is_active);
CREATE INDEX idx_commandes_statut   ON commandes(statut);
CREATE INDEX idx_commandes_client   ON commandes(client_id);
CREATE INDEX idx_details_commande   ON commande_details(commande_id);