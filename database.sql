-- CloudAI Catalogue — database schema
-- MySQL 8 / MariaDB 10.4+

CREATE DATABASE IF NOT EXISTS aicloud_catalogue
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aicloud_catalogue;

-- ── Admin users ────────────────────────────────────────────────
CREATE TABLE admin_users (
  admin_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(60)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Demo login: admin / Admin@1234
INSERT INTO admin_users (username, password_hash, full_name) VALUES
('admin', '$2b$10$x3WO1StmmyKuQwhDVUY1P.Vrg7kRHm6z1CNrxbyA0a9zbd7LA7iVa', 'Site Administrator');

-- ── Providers ──────────────────────────────────────────────────
CREATE TABLE providers (
  provider_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  logo_class    VARCHAR(40)  DEFAULT 'prov-generic',
  website_url   VARCHAR(200) DEFAULT NULL,
  founded_year  SMALLINT UNSIGNED DEFAULT NULL,
  hq_country    VARCHAR(60)  DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO providers (name, logo_class, website_url, founded_year, hq_country) VALUES
('Amazon Web Services', 'prov-aws',    'https://aws.amazon.com',    2006, 'United States'),
('Microsoft Azure',     'prov-azure',  'https://azure.microsoft.com', 2010, 'United States'),
('Google Cloud',        'prov-gcp',    'https://cloud.google.com',  2008, 'United States'),
('IBM Cloud',           'prov-ibm',    'https://www.ibm.com/cloud', 2011, 'United States'),
('OpenAI',              'prov-openai', 'https://openai.com',        2015, 'United States');

-- ── Services ───────────────────────────────────────────────────
CREATE TABLE services (
  service_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider_id     INT UNSIGNED NOT NULL,
  service_name    VARCHAR(150) NOT NULL,
  category        ENUM('NLP','Vision','Speech','ML Platform','Data Analytics',
                        'Automation','Security','Generative AI') NOT NULL,
  description     TEXT NOT NULL,
  pricing_model   ENUM('Pay-as-you-go','Subscription','Free Tier + PAYG','Custom/Enterprise') NOT NULL,
  price_from_usd  DECIMAL(10,5) DEFAULT NULL,
  price_unit      VARCHAR(60)  DEFAULT NULL,
  free_tier       TINYINT(1) NOT NULL DEFAULT 0,
  launch_year     SMALLINT UNSIGNED DEFAULT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (provider_id) REFERENCES providers(provider_id) ON DELETE CASCADE,
  INDEX idx_category (category),
  INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- ── Use cases ──────────────────────────────────────────────────
CREATE TABLE use_cases (
  use_case_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(80) NOT NULL,
  icon         VARCHAR(40) NOT NULL DEFAULT 'fa-robot',
  description  TEXT DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO use_cases (name, icon, description) VALUES
('Customer Support', 'fa-headset', 'Automating and augmenting customer-facing conversations.'),
('Fraud Detection', 'fa-shield-halved', 'Spotting anomalous or fraudulent activity in real time.'),
('Content Generation', 'fa-pen-nib', 'Drafting text, images, or media at scale.'),
('Healthcare', 'fa-heart-pulse', 'Clinical, diagnostic, and health-data applications.'),
('Retail & E-commerce', 'fa-cart-shopping', 'Recommendation engines, search, and personalisation.'),
('Process Automation', 'fa-gears', 'Streamlining repetitive business workflows.');

-- ── Service ↔ Use case (many-to-many) ─────────────────────────
CREATE TABLE service_use_cases (
  service_id   INT UNSIGNED NOT NULL,
  use_case_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (service_id, use_case_id),
  FOREIGN KEY (service_id)  REFERENCES services(service_id)   ON DELETE CASCADE,
  FOREIGN KEY (use_case_id) REFERENCES use_cases(use_case_id) ON DELETE CASCADE
) ENGINE=InnoDB;
