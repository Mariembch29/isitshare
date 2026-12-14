-- =====================================================================
--  ISITShare — Plateforme de partage de cours pour les étudiants d'ISITCom
--  Script de création de la base de données MySQL / MariaDB
--
--  Auteurs : Mariem Baccouche & Aziz Arfaoui
--  Version : 1.0 (étape 1 — conception)
--
--  UTILISATION (XAMPP) :
--    1. Démarrer Apache + MySQL
--    2. phpMyAdmin  ->  Importer  ->  choisir ce fichier  ->  Exécuter
--    ou en ligne de commande :
--    C:\xampp\mysql\bin\mysql -u root -p < database/isitshare.sql
--
--  ATTENTION : ce script SUPPRIME la base isitshare si elle existe.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS isitshare;
CREATE DATABASE isitshare
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE isitshare;

-- ---------------------------------------------------------------------
-- 1. NIVEAUX UNIVERSITAIRES
-- ---------------------------------------------------------------------
CREATE TABLE levels (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code     VARCHAR(10)  NOT NULL,
  name     VARCHAR(50)  NOT NULL,
  position TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_levels_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. SPÉCIALITÉS
-- ---------------------------------------------------------------------
CREATE TABLE specialties (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(10)  NOT NULL,
  name VARCHAR(80)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_specialties_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. UTILISATEURS (étudiants + administrateurs)
--    password_hash = résultat de password_hash($mdp, PASSWORD_DEFAULT)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name    VARCHAR(60)  NOT NULL,
  last_name     VARCHAR(60)  NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','admin') NOT NULL DEFAULT 'student',
  level_id      INT UNSIGNED NULL,
  specialty_id  INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY fk_users_level (level_id),
  KEY fk_users_specialty (specialty_id),
  CONSTRAINT fk_users_level
    FOREIGN KEY (level_id) REFERENCES levels (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_users_specialty
    FOREIGN KEY (specialty_id) REFERENCES specialties (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. MATIÈRES
-- ---------------------------------------------------------------------
CREATE TABLE subjects (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(120) NOT NULL,
  code         VARCHAR(20)  NULL,
  specialty_id INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_subjects_name (name),
  KEY fk_subjects_specialty (specialty_id),
  CONSTRAINT fk_subjects_specialty
    FOREIGN KEY (specialty_id) REFERENCES specialties (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. CATÉGORIES DE DOCUMENTS
--    Cours, Résumés, TD, TP, Examens, Corrections
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(50)  NOT NULL,
  slug VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. DOCUMENTS PARTAGÉS
--    file_name = nom physique généré (uploads/documents/)
--    status    = published (visible) / hidden (masqué par l'admin)
-- ---------------------------------------------------------------------
CREATE TABLE documents (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  subject_id    INT UNSIGNED NOT NULL,
  level_id      INT UNSIGNED NOT NULL,
  specialty_id  INT UNSIGNED NULL,
  category_id   INT UNSIGNED NOT NULL,
  title         VARCHAR(180) NOT NULL,
  description   TEXT NULL,
  semester      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  file_name     VARCHAR(120) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  file_size     INT UNSIGNED NOT NULL DEFAULT 0,
  downloads     INT UNSIGNED NOT NULL DEFAULT 0,
  status        ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_documents_filters (status, level_id, subject_id, category_id, semester),
  KEY idx_documents_recent (status, created_at),
  KEY idx_documents_user (user_id),
  KEY idx_documents_downloads (downloads),
  KEY fk_documents_subject (subject_id),
  KEY fk_documents_level (level_id),
  KEY fk_documents_specialty (specialty_id),
  KEY fk_documents_category (category_id),
  CONSTRAINT chk_documents_semester CHECK (semester IN (1, 2)),
  CONSTRAINT fk_documents_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_documents_subject
    FOREIGN KEY (subject_id) REFERENCES subjects (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_documents_level
    FOREIGN KEY (level_id) REFERENCES levels (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_documents_specialty
    FOREIGN KEY (specialty_id) REFERENCES specialties (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_documents_category
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  DONNÉES D'EXEMPLE
-- =====================================================================

-- Niveaux
INSERT INTO levels (id, code, name, position) VALUES
  (1, 'L1',  '1ère année Licence',  1),
  (2, 'L2',  '2ème année Licence',  2),
  (3, 'L3',  '3ème année Licence',  3),
  (4, 'M1',  '1ère année Master',   4),
  (5, 'M2',  '2ème année Master',   5);

-- Spécialités
INSERT INTO specialties (id, code, name) VALUES
  (1, 'GL',  'Génie Logiciel'),
  (2, 'SI',  'Systèmes d''Information'),
  (3, 'RS',  'Réseaux et Sécurité'),
  (4, 'MDW', 'Multimédia et Développement Web');

-- Matières
INSERT INTO subjects (id, name, code, specialty_id) VALUES
  (1,  'Programmation Web',                    'PW',   1),
  (2,  'Bases de données',                     'BDD',  2),
  (3,  'Algorithmique et structures de données','ASD', 1),
  (4,  'Réseaux informatiques',                'RES',  3),
  (5,  'Systèmes d''exploitation',             'SE',   2),
  (6,  'Génie logiciel',                       'GL',   1),
  (7,  'Mathématiques pour l''informatique',   'MATH', NULL),
  (8,  'Anglais technique',                    'ANG',  NULL),
  (9,  'Sécurité informatique',                'SEC',  3),
  (10, 'Développement mobile',                 'MOB',  4);

-- Catégories (types de documents)
INSERT INTO categories (id, name, slug) VALUES
  (1, 'Cours',      'cours'),
  (2, 'Résumés',    'resumes'),
  (3, 'TD',         'td'),
  (4, 'TP',         'tp'),
  (5, 'Examens',    'examens'),
  (6, 'Corrections', 'corrections');

-- Utilisateurs
--   admin    : admin@isitshare.tn        / admin123
--   étudiants: ...@isitcom.tn            / etudiant123
--   (hachages bcrypt générés avec password_hash)
INSERT INTO users (id, first_name, last_name, email, password_hash, role, level_id, specialty_id) VALUES
  (1, 'Administrateur', 'ISITShare', 'admin@isitshare.tn',
      '$2b$10$iqX6xR6wnWsMszc650CIJ.49q254DQ8c/5CwxZ7z2y4E2HLsSjmI2', 'admin',   NULL, NULL),
  (2, 'Mariem', 'Baccouche', 'mariem.baccouche@isitcom.tn',
      '$2b$10$9qY196zzEjKeX4BDro.GX.OPMH5aVjyuCd9tT00flDQwcUayA.kme', 'student', 3, 1),
  (3, 'Aziz', 'Arfaoui', 'aziz.arfaoui@isitcom.tn',
      '$2b$10$5buVGWKjx5mX6n916rFa.upFLa0vrBZdX2Nj.dTWPwVT9.1NGKTrG', 'student', 2, 1),
  (4, 'Ines', 'Ben Salah', 'ines.bensalah@isitcom.tn',
      '$2b$10$Uo9aYDnhsAMdMK71Da7A2.lIXeCWxgVheeFv.k76FkzJ5rMImxIgq', 'student', 4, 2),
  (5, 'Yassine', 'Trabelsi', 'yassine.trabelsi@isitcom.tn',
      '$2b$10$9qY196zzEjKeX4BDro.GX.OPMH5aVjyuCd9tT00flDQwcUayA.kme', 'student', 1, 4);

-- Documents
--   Les fichiers PDF correspondants doivent être placés dans uploads/documents/
INSERT INTO documents
  (user_id, subject_id, level_id, specialty_id, category_id,
   title, description, semester, file_name, original_name, file_size, downloads, status)
VALUES
  (2, 1, 2, 1, 1,
   'Cours complet HTML5 & CSS3',
   'Support de cours de 42 pages : structure HTML, sémantique, Flexbox, Grid, responsive design et bonnes pratiques d''accessibilité.',
   1, 'exemple-cours-html-css.pdf', 'cours-html-css.pdf', 969, 47, 'published'),

  (3, 2, 2, 1, 3,
   'TD 3 : requêtes SQL avancées',
   'Série de 12 exercices sur les jointures, les sous-requêtes, les agrégats et les vues, avec les données de test à importer.',
   2, 'exemple-td-sql.pdf', 'td3-sql.pdf', 977, 31, 'published'),

  (2, 2, 3, 1, 4,
   'TP : créer une base MySQL et la piloter en PHP avec PDO',
   'Énoncé pas à pas : modélisation, script de création, connexion PDO, requêtes préparées et gestion des erreurs.',
   1, 'exemple-tp-pdo.pdf', 'tp-pdo.pdf', 975, 58, 'published'),

  (5, 3, 1, 4, 2,
   'Résumé d''algorithmique — chapitres 1 à 4',
   'Fiche de révision de 8 pages : variables, conditions, boucles, tableaux et complexité des algorithmes de tri.',
   1, 'exemple-resume-algo.pdf', 'resume-algo.pdf', 959, 72, 'published'),

  (2, 4, 3, 3, 5,
   'Examen Réseaux informatiques 2025',
   'Sujet complet de l''examen (2 heures) : modèle OSI, adressage IPv4, routage statique et protocoles TCP/UDP.',
   1, 'exemple-examen-reseaux.pdf', 'examen-reseaux-2025.pdf', 967, 65, 'published'),

  (2, 4, 3, 3, 6,
   'Correction du TD adressage IP',
   'Corrigé détaillé des exercices de découpage en sous-réseaux, calcul de masques et de plages d''adresses.',
   1, 'exemple-correction-ip.pdf', 'correction-adressage-ip.pdf', 963, 39, 'published'),

  (4, 9, 4, 2, 1,
   'Cours Sécurité des applications web',
   'Injection SQL, XSS, CSRF, gestion des sessions, hachage des mots de passe et validation des entrées. Nombreux exemples en PHP.',
   1, 'exemple-cours-securite.pdf', 'cours-securite-web.pdf', 965, 88, 'published'),

  (4, 10, 4, 4, 4,
   'TP Développement mobile — première application',
   'Mise en place de l''environnement, première interface, navigation entre écrans et appel d''une API distante.',
   2, 'exemple-tp-mobile.pdf', 'tp-mobile-1.pdf', 960, 26, 'published'),

  -- Document masqué : sert à tester la modération dans le dashboard admin
  (3, 5, 2, 2, 5,
   'Examen Systèmes d''exploitation 2024',
   'Sujet de l''examen de 2024 (gestion des processus, ordonnancement, mémoire virtuelle). Masqué par l''administrateur.',
   2, 'exemple-examen-se.pdf', 'examen-se-2024.pdf', 969, 12, 'hidden');

-- =====================================================================
--  VÉRIFICATIONS RAPIDES
-- =====================================================================
-- SELECT COUNT(*) FROM users;        -- 5
-- SELECT COUNT(*) FROM documents;    -- 9 (dont 1 masqué)
-- SELECT COUNT(*) FROM subjects;     -- 10
-- SELECT COUNT(*) FROM categories;   -- 6
