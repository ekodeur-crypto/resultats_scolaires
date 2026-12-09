-- ============================================================================
-- PLATEFORME DE GESTION ET DE CONSULTATION DES RÉSULTATS SCOLAIRES
-- Étape 1 : schéma de base de données — VERSION 3
-- Cible : MySQL 8.0.16+ (CHECK appliqués) ou MariaDB 10.4+ (XAMPP récent).
-- Moteur InnoDB, utf8mb4. Aucune donnée personnelle ni identité d'établissement.
-- Aucune fonction d'arrondi n'est utilisée : la moyenne officielle est TRONQUÉE.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS resultats_scolaires
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resultats_scolaires;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;   -- même collation que la base : évite les conflits dans les vues (UNION)

-- ----------------------------------------------------------------------------
-- 1. PARAMÈTRES DE L'ÉTABLISSEMENT (valeurs fournies plus tard)
-- ----------------------------------------------------------------------------
CREATE TABLE parametres (
  cle         VARCHAR(60)  NOT NULL,
  valeur      TEXT         NULL,
  description VARCHAR(255) NULL,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cle)
) ENGINE=InnoDB;

INSERT INTO parametres (cle, valeur, description) VALUES
  ('etablissement_nom',  NULL, 'Nom de l''établissement (à fournir)'),
  ('logo_chemin',        NULL, 'Chemin du logo dans /public/assets/uploads (à fournir)'),
  ('adresse',            NULL, 'Adresse postale'),
  ('telephone',          NULL, 'Téléphone'),
  ('email_contact',      NULL, 'E-mail de contact public'),
  ('couleur_principale', NULL, 'Couleur principale (hexadécimal)'),
  ('couleur_secondaire', NULL, 'Couleur secondaire (hexadécimal)');

-- ----------------------------------------------------------------------------
-- 2. ADMINISTRATEURS (1 seul compte « principal » = proviseur)
-- ----------------------------------------------------------------------------
CREATE TABLE admins (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                VARCHAR(100) NOT NULL,
  prenoms            VARCHAR(150) NOT NULL,
  email              VARCHAR(190) NOT NULL,
  mot_de_passe_hash  VARCHAR(255) NOT NULL,              -- password_hash() PHP
  role               ENUM('principal','administrateur') NOT NULL DEFAULT 'administrateur',
  peut_publier       TINYINT(1)   NOT NULL DEFAULT 0,    -- le principal a tous les droits
  peut_deverrouiller TINYINT(1)   NOT NULL DEFAULT 0,
  actif              TINYINT(1)   NOT NULL DEFAULT 1,
  doit_changer_mdp   TINYINT(1)   NOT NULL DEFAULT 1,
  cree_par           INT UNSIGNED NULL,
  derniere_connexion DATETIME     NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Vaut 1 pour le principal, NULL sinon : l'index UNIQUE ignore les NULL,
  -- donc la base garantit qu'il n'existe qu'UN SEUL compte principal.
  principal_unique   TINYINT GENERATED ALWAYS AS (IF(role = 'principal', 1, NULL)) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email),
  UNIQUE KEY uq_admins_principal (principal_unique),
  CONSTRAINT fk_admins_cree_par FOREIGN KEY (cree_par) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. ANNÉES SCOLAIRES
-- ----------------------------------------------------------------------------
CREATE TABLE annees_scolaires (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle          VARCHAR(9)   NOT NULL,                 -- ex. 2026-2027
  date_debut       DATE         NULL,
  date_fin         DATE         NULL,
  est_courante     TINYINT(1)   NOT NULL DEFAULT 0,
  courante_unique  TINYINT GENERATED ALWAYS AS (IF(est_courante = 1, 1, NULL)) STORED,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_annee_libelle (libelle),
  UNIQUE KEY uq_annee_courante (courante_unique),          -- une seule année courante
  CONSTRAINT ck_annee_libelle CHECK (libelle REGEXP '^[0-9]{4}-[0-9]{4}$'),
  CONSTRAINT ck_annee_dates   CHECK (date_fin IS NULL OR date_debut IS NULL OR date_fin > date_debut)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. NIVEAUX ET FILIÈRES
--    niveau  = Troisième, Première, Terminale…
--    filière = « famille » de classes permanente, indépendante des années :
--              Terminale D (D1, D2…), Terminale A4, Première D, Troisième…
--    C'est la filière qui définit la COMPATIBILITÉ (regroupements, configurations).
-- ----------------------------------------------------------------------------
CREATE TABLE niveaux (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom   VARCHAR(60)  NOT NULL,
  ordre SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_niveau_nom (nom)
) ENGINE=InnoDB;

INSERT INTO niveaux (nom, ordre) VALUES ('Troisième', 1), ('Première', 2), ('Terminale', 3);

CREATE TABLE filieres (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  niveau_id INT UNSIGNED NOT NULL,
  nom       VARCHAR(80)  NOT NULL,                        -- ex. Terminale D
  PRIMARY KEY (id),
  UNIQUE KEY uq_filiere_nom (nom),
  KEY idx_filiere_niveau (niveau_id),
  CONSTRAINT fk_filieres_niveau FOREIGN KEY (niveau_id) REFERENCES niveaux (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. CLASSES (créées librement, propres à une année scolaire)
-- ----------------------------------------------------------------------------
CREATE TABLE classes (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  filiere_id        INT UNSIGNED NOT NULL,
  nom               VARCHAR(80)  NOT NULL,                -- ex. Terminale D1
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classe_annee_nom (annee_scolaire_id, nom),
  -- Clés « de référence » pour les clés étrangères composées
  UNIQUE KEY uq_classe_id_annee (id, annee_scolaire_id),
  UNIQUE KEY uq_classe_id_annee_filiere (id, annee_scolaire_id, filiere_id),
  KEY idx_classe_filiere (filiere_id),
  CONSTRAINT fk_classes_annee   FOREIGN KEY (annee_scolaire_id) REFERENCES annees_scolaires (id) ON DELETE RESTRICT,
  CONSTRAINT fk_classes_filiere FOREIGN KEY (filiere_id)        REFERENCES filieres (id)         ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. REGROUPEMENTS DE CLASSES (même année, même filière)
-- ----------------------------------------------------------------------------
CREATE TABLE regroupements (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  filiere_id        INT UNSIGNED NOT NULL,
  nom               VARCHAR(80)  NOT NULL,                -- ex. Terminale D
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_regroupement_annee_nom (annee_scolaire_id, nom),
  UNIQUE KEY uq_regroupement_id_annee (id, annee_scolaire_id),
  UNIQUE KEY uq_regroupement_id_annee_filiere (id, annee_scolaire_id, filiere_id),
  CONSTRAINT fk_regroupements_annee   FOREIGN KEY (annee_scolaire_id) REFERENCES annees_scolaires (id) ON DELETE RESTRICT,
  CONSTRAINT fk_regroupements_filiere FOREIGN KEY (filiere_id)        REFERENCES filieres (id)         ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE regroupement_classes (
  regroupement_id   INT UNSIGNED NOT NULL,
  classe_id         INT UNSIGNED NOT NULL,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  filiere_id        INT UNSIGNED NOT NULL,
  PRIMARY KEY (regroupement_id, classe_id),
  UNIQUE KEY uq_une_classe_un_regroupement (classe_id),   -- une classe dans 1 seul regroupement
  -- Les deux FK composées imposent : même année ET même filière
  CONSTRAINT fk_rc_regroupement FOREIGN KEY (regroupement_id, annee_scolaire_id, filiere_id)
    REFERENCES regroupements (id, annee_scolaire_id, filiere_id) ON DELETE CASCADE,
  CONSTRAINT fk_rc_classe FOREIGN KEY (classe_id, annee_scolaire_id, filiere_id)
    REFERENCES classes (id, annee_scolaire_id, filiere_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. MATIÈRES ET MODÈLES DE CONFIGURATION (indépendants des classes et des années)
-- ----------------------------------------------------------------------------
CREATE TABLE matieres (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom         VARCHAR(100) NOT NULL,
  abreviation VARCHAR(20)  NULL,
  actif       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_matiere_nom (nom)
) ENGINE=InnoDB;

CREATE TABLE configurations_matieres (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  filiere_id  INT UNSIGNED NOT NULL,
  nom         VARCHAR(100) NOT NULL,                      -- ex. « Terminale D — standard »
  description VARCHAR(255) NULL,
  archivee    TINYINT(1)   NOT NULL DEFAULT 0,            -- on archive au lieu de supprimer
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_config_filiere_nom (filiere_id, nom),
  UNIQUE KEY uq_config_id_filiere (id, filiere_id),
  CONSTRAINT fk_config_filiere FOREIGN KEY (filiere_id) REFERENCES filieres (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE configuration_matieres_lignes (
  configuration_id INT UNSIGNED  NOT NULL,
  matiere_id       INT UNSIGNED  NOT NULL,
  coefficient      DECIMAL(4,2)  NOT NULL,
  ordre            SMALLINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (configuration_id, matiere_id),
  CONSTRAINT ck_cml_coef CHECK (coefficient > 0),
  CONSTRAINT fk_cml_config  FOREIGN KEY (configuration_id) REFERENCES configurations_matieres (id) ON DELETE CASCADE,
  CONSTRAINT fk_cml_matiere FOREIGN KEY (matiere_id)       REFERENCES matieres (id)               ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. CONTACTS E-MAIL, ÉLÈVES, INSCRIPTIONS
--    Un e-mail (contact) peut être associé à plusieurs élèves.
-- ----------------------------------------------------------------------------
CREATE TABLE contacts_email (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(190) NOT NULL,                       -- minuscules, normalisé par l'application
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contact_email (email)
) ENGINE=InnoDB;

CREATE TABLE eleves (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,        -- identifiant unique
  matricule  VARCHAR(50)  NULL,                           -- optionnel, utile contre les homonymes
  nom        VARCHAR(100) NOT NULL,
  prenoms    VARCHAR(150) NOT NULL,                       -- un ou plusieurs prénoms
  contact_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_eleve_matricule (matricule),
  KEY idx_eleves_tri_alpha (nom, prenoms),
  KEY idx_eleves_contact (contact_id),
  CONSTRAINT fk_eleves_contact FOREIGN KEY (contact_id) REFERENCES contacts_email (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE inscriptions (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  eleve_id          INT UNSIGNED NOT NULL,
  classe_id         INT UNSIGNED NOT NULL,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inscription_eleve_annee (eleve_id, annee_scolaire_id),   -- 1 classe par année
  UNIQUE KEY uq_inscription_id_classe (id, classe_id),
  KEY idx_inscription_classe (classe_id),
  CONSTRAINT fk_inscriptions_eleve  FOREIGN KEY (eleve_id) REFERENCES eleves (id) ON DELETE RESTRICT,
  CONSTRAINT fk_inscriptions_classe FOREIGN KEY (classe_id, annee_scolaire_id)
    REFERENCES classes (id, annee_scolaire_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. EXAMENS
-- ----------------------------------------------------------------------------
CREATE TABLE examens (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  nom               VARCHAR(150) NOT NULL,                -- ex. Examen blanc n° 1
  date_examen       DATE         NULL,
  description       VARCHAR(255) NULL,
  cree_par          INT UNSIGNED NULL,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_examen_annee_nom (annee_scolaire_id, nom),
  UNIQUE KEY uq_examen_id_annee (id, annee_scolaire_id),
  CONSTRAINT fk_examens_annee FOREIGN KEY (annee_scolaire_id) REFERENCES annees_scolaires (id) ON DELETE RESTRICT,
  CONSTRAINT fk_examens_admin FOREIGN KEY (cree_par)          REFERENCES admins (id)           ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 10. CLASSEMENTS D'EXAMEN = UNITÉ DE PUBLICATION
--     Un classement est soit un regroupement entier (classement commun), soit une
--     classe seule. Statut, verrouillage, matières/coefficients, composition et
--     résultats sont portés par le classement : toutes les classes d'un
--     regroupement partagent donc obligatoirement le même état de publication.
-- ----------------------------------------------------------------------------
CREATE TABLE examen_classements (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  examen_id         INT UNSIGNED NOT NULL,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  filiere_id        INT UNSIGNED NOT NULL,
  regroupement_id   INT UNSIGNED NULL,                    -- NULL = classe seule
  configuration_id  INT UNSIGNED NULL,                    -- modèle copié (provenance)
  statut            ENUM('brouillon','pret_a_publier','publie') NOT NULL DEFAULT 'brouillon',
  verrouille        TINYINT(1)   NOT NULL DEFAULT 0,
  date_publication  DATETIME     NULL,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cl_examen_regroupement (examen_id, regroupement_id),   -- 1 classement par regroupement et par examen
  UNIQUE KEY uq_cl_ref_classes (id, examen_id, annee_scolaire_id, filiere_id),
  UNIQUE KEY uq_cl_ref_regroupement (id, regroupement_id),
  KEY idx_cl_statut (statut),
  CONSTRAINT ck_cl_verrou CHECK (statut = 'publie' OR verrouille = 0),
  CONSTRAINT ck_cl_date   CHECK ((statut = 'publie') = (date_publication IS NOT NULL)),
  CONSTRAINT fk_cl_examen FOREIGN KEY (examen_id, annee_scolaire_id)
    REFERENCES examens (id, annee_scolaire_id) ON DELETE RESTRICT,
  CONSTRAINT fk_cl_filiere FOREIGN KEY (filiere_id) REFERENCES filieres (id) ON DELETE RESTRICT,
  -- Regroupement : même année et même filière que le classement
  CONSTRAINT fk_cl_regroupement FOREIGN KEY (regroupement_id, annee_scolaire_id, filiere_id)
    REFERENCES regroupements (id, annee_scolaire_id, filiere_id) ON DELETE RESTRICT,
  -- Configuration : doit appartenir à la même filière que le classement
  CONSTRAINT fk_cl_config FOREIGN KEY (configuration_id, filiere_id)
    REFERENCES configurations_matieres (id, filiere_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Classes membres d'un classement (photographie de la composition au moment de l'examen).
CREATE TABLE examen_classes (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  classement_id     INT UNSIGNED NOT NULL,
  examen_id         INT UNSIGNED NOT NULL,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  filiere_id        INT UNSIGNED NOT NULL,
  classe_id         INT UNSIGNED NOT NULL,
  regroupement_id   INT UNSIGNED NULL,                    -- recopie de celui du classement
  PRIMARY KEY (id),
  UNIQUE KEY uq_ec_examen_classe (examen_id, classe_id),            -- une classe dans UN seul classement par examen
  UNIQUE KEY uq_ec_classement_classe (classement_id, classe_id),
  KEY idx_ec_classe (classe_id),
  CONSTRAINT fk_ec_classement FOREIGN KEY (classement_id, examen_id, annee_scolaire_id, filiere_id)
    REFERENCES examen_classements (id, examen_id, annee_scolaire_id, filiere_id) ON DELETE CASCADE,
  CONSTRAINT fk_ec_classe FOREIGN KEY (classe_id, annee_scolaire_id, filiere_id)
    REFERENCES classes (id, annee_scolaire_id, filiere_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ec_classement_regroupement FOREIGN KEY (classement_id, regroupement_id)
    REFERENCES examen_classements (id, regroupement_id) ON DELETE CASCADE,
  CONSTRAINT fk_ec_membre_regroupement FOREIGN KEY (regroupement_id, classe_id)
    REFERENCES regroupement_classes (regroupement_id, classe_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 11. COMPOSITION FIGÉE : élèves concernés par un classement d'examen
--     Une ligne = une inscription retenue dans ce classement, avec sa classe
--     d'origine AU MOMENT de l'examen. Notes et résultats s'appuient sur elle.
--     La FK vers `inscriptions (id, classe_id)` interdit de changer la classe d'une
--     inscription tant qu'elle figure dans un classement : la composition d'un
--     ancien examen ne peut donc pas être modifiée indirectement.
-- ----------------------------------------------------------------------------
CREATE TABLE examen_inscriptions (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  classement_id  INT UNSIGNED NOT NULL,
  classe_id      INT UNSIGNED NOT NULL,                   -- classe d'origine de l'élève pour cet examen
  inscription_id INT UNSIGNED NOT NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ei_classement_inscription (classement_id, inscription_id),  -- un élève une seule fois par classement
  KEY idx_ei_classe (classement_id, classe_id),
  KEY idx_ei_inscription (inscription_id),
  -- La classe d'origine fait bien partie du classement
  CONSTRAINT fk_ei_classe_classement FOREIGN KEY (classement_id, classe_id)
    REFERENCES examen_classes (classement_id, classe_id) ON DELETE CASCADE,
  -- L'inscription appartient bien à cette classe
  CONSTRAINT fk_ei_inscription FOREIGN KEY (inscription_id, classe_id)
    REFERENCES inscriptions (id, classe_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Matières et coefficients PROPRES au classement de l'examen (copie du modèle).
-- Toutes les classes d'un regroupement ont donc les mêmes matières et coefficients,
-- condition indispensable pour comparer leurs moyennes.
CREATE TABLE examen_matieres (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  classement_id INT UNSIGNED NOT NULL,
  matiere_id    INT UNSIGNED NOT NULL,
  coefficient   DECIMAL(4,2) NOT NULL,
  ordre         SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_em_classement_matiere (classement_id, matiere_id),
  UNIQUE KEY uq_em_id_classement (id, classement_id),
  CONSTRAINT ck_em_coef CHECK (coefficient > 0),
  CONSTRAINT fk_em_classement FOREIGN KEY (classement_id) REFERENCES examen_classements (id) ON DELETE CASCADE,
  CONSTRAINT fk_em_matiere    FOREIGN KEY (matiere_id)    REFERENCES matieres (id)           ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 12. NOTES — NULL = pas encore saisie ; 0 = note valide
--     Une note s'appuie sur la composition figée (élève du classement) et sur
--     une matière du MÊME classement. Une ligne absente = note jamais créée.
-- ----------------------------------------------------------------------------
CREATE TABLE notes (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  classement_id     INT UNSIGNED    NOT NULL,
  inscription_id    INT UNSIGNED    NOT NULL,
  examen_matiere_id INT UNSIGNED    NOT NULL,
  valeur            DECIMAL(5,2)    NULL,
  saisi_par         INT UNSIGNED    NULL,
  created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_note_inscription_matiere (inscription_id, examen_matiere_id),
  KEY idx_notes_examen_matiere (examen_matiere_id),
  KEY idx_notes_classement (classement_id, inscription_id),
  -- Barème /20 supposé (à confirmer)
  CONSTRAINT ck_notes_valeur CHECK (valeur IS NULL OR (valeur >= 0 AND valeur <= 20)),
  CONSTRAINT fk_notes_composition FOREIGN KEY (classement_id, inscription_id)
    REFERENCES examen_inscriptions (classement_id, inscription_id) ON DELETE CASCADE,
  CONSTRAINT fk_notes_examen_matiere FOREIGN KEY (examen_matiere_id, classement_id)
    REFERENCES examen_matieres (id, classement_id) ON DELETE CASCADE,
  CONSTRAINT fk_notes_admin FOREIGN KEY (saisi_par) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 13. RÉSULTATS FIGÉS (moyennes officielles tronquées + rangs communs)
--     Écrits uniquement à la (re)publication d'un classement. L'espace
--     élèves/parents lit ces résultats, jamais les notes brutes.
-- ----------------------------------------------------------------------------
CREATE TABLE resultats_examens (
  id                  BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  classement_id       INT UNSIGNED      NOT NULL,
  inscription_id      INT UNSIGNED      NOT NULL,
  total_pondere       DECIMAL(12,4)     NOT NULL DEFAULT 0, -- Σ(note × coefficient), exact
  total_coefficients  DECIMAL(6,2)      NOT NULL DEFAULT 0, -- Σ coefficients du classement
  notes_manquantes    SMALLINT UNSIGNED NOT NULL DEFAULT 0, -- notes absentes ou NULL
  -- MOYENNE OFFICIELLE : TRONCATURE à 2 décimales (jamais d'arrondi), calculée par la
  -- base elle-même : aucune application ne peut y écrire une valeur arrondie.
  moyenne             DECIMAL(5,2) GENERATED ALWAYS AS (
                        IF(notes_manquantes = 0 AND total_coefficients > 0,
                           TRUNCATE(total_pondere / total_coefficients, 2),
                           NULL)
                      ) STORED,
  rang                INT UNSIGNED      NULL,               -- NULL = non classé ; commun au classement
  effectif_classement INT UNSIGNED      NULL,               -- nb d'élèves classés dans le classement
  calcule_le          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resultat_classement_inscription (classement_id, inscription_id),
  KEY idx_resultat_classement (classement_id, moyenne),
  KEY idx_resultat_inscription (inscription_id),
  -- rang et effectif vont toujours ensemble ; le rang est compris entre 1 et l'effectif
  CONSTRAINT ck_res_rang CHECK (
    (rang IS NULL AND effectif_classement IS NULL)
    OR (rang IS NOT NULL AND effectif_classement IS NOT NULL AND rang >= 1 AND rang <= effectif_classement)),
  -- Un élève sans moyenne valide ne peut pas avoir de rang
  CONSTRAINT ck_res_rang_moyenne CHECK (rang IS NULL OR moyenne IS NOT NULL),
  CONSTRAINT fk_res_composition FOREIGN KEY (classement_id, inscription_id)
    REFERENCES examen_inscriptions (classement_id, inscription_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 14. PUBLICATIONS (historique des changements d'état et de verrouillage)
-- ----------------------------------------------------------------------------
CREATE TABLE publications (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  classement_id  INT UNSIGNED    NOT NULL,
  action         ENUM('marquer_pret','repasser_brouillon','publier','deverrouiller','reverrouiller') NOT NULL,
  ancien_statut  ENUM('brouillon','pret_a_publier','publie') NULL,
  nouveau_statut ENUM('brouillon','pret_a_publier','publie') NULL,
  admin_id       INT UNSIGNED    NULL,
  motif          VARCHAR(500)    NULL,                     -- obligatoire côté application pour déverrouiller
  created_at     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pub_classement (classement_id, created_at),
  CONSTRAINT fk_pub_classement FOREIGN KEY (classement_id) REFERENCES examen_classements (id) ON DELETE RESTRICT,
  CONSTRAINT fk_pub_admin      FOREIGN KEY (admin_id)      REFERENCES admins (id)             ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 15. AUTHENTIFICATION ÉLÈVES / PARENTS (code à 6 chiffres)
-- ----------------------------------------------------------------------------
CREATE TABLE codes_verification (
  id             BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  contact_id     INT UNSIGNED     NOT NULL,
  code_hash      CHAR(64)         NOT NULL,               -- HMAC-SHA256, jamais le code en clair
  expire_le      DATETIME         NOT NULL,
  utilise_le     DATETIME         NULL,                   -- usage unique
  tentatives     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_tentatives TINYINT UNSIGNED NOT NULL DEFAULT 5,
  ip_demande     VARBINARY(16)    NULL,                   -- inet_pton()
  created_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_code_contact (contact_id, created_at),
  KEY idx_code_expire (expire_le),
  CONSTRAINT fk_code_contact FOREIGN KEY (contact_id) REFERENCES contacts_email (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tentatives_auth (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email_hash CHAR(64)        NOT NULL,                    -- SHA-256 de l'e-mail normalisé
  ip         VARBINARY(16)   NOT NULL,
  evenement  ENUM('demande_code','verification_echec','verification_ok') NOT NULL,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ta_ip (ip, created_at),
  KEY idx_ta_email (email_hash, created_at)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 16. IMPORTATION EXCEL (aperçu persistant avant confirmation)
-- ----------------------------------------------------------------------------
CREATE TABLE imports_eleves (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id          INT UNSIGNED NULL,
  annee_scolaire_id INT UNSIGNED NOT NULL,
  classe_id         INT UNSIGNED NULL,                    -- si la classe est choisie à l'import
  nom_fichier       VARCHAR(255) NOT NULL,
  statut            ENUM('apercu','confirme','annule') NOT NULL DEFAULT 'apercu',
  nb_lignes         INT UNSIGNED NOT NULL DEFAULT 0,
  nb_valides        INT UNSIGNED NOT NULL DEFAULT 0,
  nb_doublons       INT UNSIGNED NOT NULL DEFAULT 0,
  nb_erreurs        INT UNSIGNED NOT NULL DEFAULT 0,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  confirme_le       DATETIME     NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_imp_admin  FOREIGN KEY (admin_id)          REFERENCES admins (id)           ON DELETE SET NULL,
  CONSTRAINT fk_imp_annee  FOREIGN KEY (annee_scolaire_id) REFERENCES annees_scolaires (id) ON DELETE RESTRICT,
  -- La classe choisie doit appartenir à l'année de l'importation (non vérifié si classe_id = NULL)
  CONSTRAINT fk_imp_classe_annee FOREIGN KEY (classe_id, annee_scolaire_id)
    REFERENCES classes (id, annee_scolaire_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE imports_eleves_lignes (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  import_id          INT UNSIGNED    NOT NULL,
  numero_ligne       INT UNSIGNED    NOT NULL,            -- numéro dans le fichier Excel
  matricule          VARCHAR(50)     NULL,
  nom                VARCHAR(100)    NULL,
  prenoms            VARCHAR(150)    NULL,
  email              VARCHAR(190)    NULL,
  classe_nom         VARCHAR(80)     NULL,                -- résolu côté PHP par (année de l'import, nom)
  statut             ENUM('valide','doublon','erreur','importee','ignoree') NOT NULL DEFAULT 'valide',
  message            VARCHAR(500)    NULL,
  eleve_existant_id  INT UNSIGNED    NULL,                -- doublon potentiel détecté
  PRIMARY KEY (id),
  KEY idx_il_import (import_id, statut),
  CONSTRAINT fk_il_import FOREIGN KEY (import_id) REFERENCES imports_eleves (id) ON DELETE CASCADE,
  CONSTRAINT fk_il_eleve  FOREIGN KEY (eleve_existant_id) REFERENCES eleves (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 17. JOURNAL D'AUDIT
-- ----------------------------------------------------------------------------
CREATE TABLE journal_audit (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id   INT UNSIGNED    NULL,
  action     VARCHAR(80)     NOT NULL,
  entite     VARCHAR(60)     NOT NULL,
  entite_id  BIGINT UNSIGNED NULL,
  details    JSON            NULL,
  ip         VARBINARY(16)   NULL,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_entite (entite, entite_id),
  KEY idx_audit_admin (admin_id, created_at),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 18. VUES
-- ----------------------------------------------------------------------------

-- Résultats des classements PUBLIÉS uniquement : base de l'espace de consultation.
-- Rang et moyenne sont ceux du classement commun (regroupement ou classe seule).
-- L'application filtre par contact_id pour savoir quels classements un utilisateur
-- peut ouvrir ; elle affiche alors le classement complet.
CREATE VIEW v_classements_publies AS
SELECT
  cl.id                 AS classement_id,
  ex.id                 AS examen_id,
  ex.nom                AS examen_nom,
  ex.date_examen        AS date_examen,
  ex.annee_scolaire_id  AS annee_scolaire_id,
  cl.regroupement_id    AS regroupement_id,
  rg.nom                AS regroupement_nom,
  r.inscription_id      AS inscription_id,
  el.id                 AS eleve_id,
  el.nom                AS eleve_nom,
  el.prenoms            AS eleve_prenoms,
  el.contact_id         AS contact_id,
  c.id                  AS classe_origine_id,
  c.nom                 AS classe_origine_nom,
  r.moyenne             AS moyenne,
  r.rang                AS rang,
  r.effectif_classement AS effectif_classement
FROM examen_classements cl
JOIN examens ex            ON ex.id = cl.examen_id
JOIN resultats_examens r   ON r.classement_id = cl.id
JOIN examen_inscriptions ei ON ei.classement_id = r.classement_id AND ei.inscription_id = r.inscription_id
JOIN inscriptions i        ON i.id = ei.inscription_id
JOIN eleves el             ON el.id = i.eleve_id
JOIN classes c             ON c.id = ei.classe_id
LEFT JOIN regroupements rg ON rg.id = cl.regroupement_id
WHERE cl.statut = 'publie';

-- Contrôle de cohérence STRUCTURELLE des classements : doit retourner ZÉRO ligne.
-- Garde-fou de ce que les clés étrangères ne peuvent pas couvrir (une FK n'est pas
-- vérifiée quand une de ses colonnes vaut NULL, et ne peut pas compter des lignes).
CREATE VIEW v_controle_classements AS
-- 1. Le regroupement recopié dans examen_classes diffère de celui du classement
SELECT cl.id AS classement_id,
       'regroupement_incoherent_entre_classe_et_classement' AS anomalie,
       c.nom AS detail
FROM examen_classes ec
JOIN examen_classements cl ON cl.id = ec.classement_id
JOIN classes c             ON c.id = ec.classe_id
WHERE NOT (ec.regroupement_id <=> cl.regroupement_id)
UNION ALL
-- 2. Un classement non regroupé doit contenir exactement une classe
SELECT cl.id, 'classement_non_regroupe_doit_avoir_une_seule_classe',
       CONCAT(COUNT(ec.id), ' classe(s)')
FROM examen_classements cl
LEFT JOIN examen_classes ec ON ec.classement_id = cl.id
WHERE cl.regroupement_id IS NULL
GROUP BY cl.id
HAVING COUNT(ec.id) <> 1
UNION ALL
-- 3. Un classement regroupé doit contenir au moins deux classes
SELECT cl.id, 'classement_regroupe_avec_moins_de_deux_classes',
       CONCAT(COUNT(ec.id), ' classe(s)')
FROM examen_classements cl
LEFT JOIN examen_classes ec ON ec.classement_id = cl.id
WHERE cl.regroupement_id IS NOT NULL
GROUP BY cl.id
HAVING COUNT(ec.id) < 2
UNION ALL
-- 4. Une classe du regroupement est ABSENTE du classement
SELECT cl.id, 'classe_du_regroupement_absente_du_classement', c.nom
FROM examen_classements cl
JOIN regroupement_classes rc ON rc.regroupement_id = cl.regroupement_id
JOIN classes c               ON c.id = rc.classe_id
LEFT JOIN examen_classes ec  ON ec.classement_id = cl.id AND ec.classe_id = rc.classe_id
WHERE ec.id IS NULL
UNION ALL
-- 5. Une classe du classement n'est PAS membre du regroupement associé
SELECT cl.id, 'classe_du_classement_non_membre_du_regroupement', c.nom
FROM examen_classements cl
JOIN examen_classes ec ON ec.classement_id = cl.id
JOIN classes c         ON c.id = ec.classe_id
LEFT JOIN regroupement_classes rc ON rc.regroupement_id = cl.regroupement_id AND rc.classe_id = ec.classe_id
WHERE cl.regroupement_id IS NOT NULL AND rc.classe_id IS NULL
UNION ALL
-- 6. Un classement sorti du brouillon doit avoir des matières
SELECT cl.id, 'classement_sans_matiere', cl.statut
FROM examen_classements cl
LEFT JOIN examen_matieres em ON em.classement_id = cl.id
WHERE cl.statut <> 'brouillon'
GROUP BY cl.id, cl.statut
HAVING COUNT(em.id) = 0
UNION ALL
-- 7. Une classe d'un classement sorti du brouillon n'a aucun élève dans la composition
SELECT cl.id, 'classe_sans_eleve_dans_la_composition', c.nom
FROM examen_classements cl
JOIN examen_classes ec ON ec.classement_id = cl.id
JOIN classes c         ON c.id = ec.classe_id
LEFT JOIN examen_inscriptions ei ON ei.classement_id = cl.id AND ei.classe_id = ec.classe_id
WHERE cl.statut <> 'brouillon'
GROUP BY cl.id, c.id, c.nom
HAVING COUNT(ei.id) = 0;

-- Contrôle EXHAUSTIF avant publication : une ligne = un BLOCAGE. La publication d'un
-- classement est interdite s'il apparaît au moins une ligne le concernant.
-- Usage :  SELECT * FROM v_blocages_publication WHERE classement_id = :id;
-- Ne concerne que les classements modifiables (non publiés, ou publiés mais déverrouillés).
CREATE VIEW v_blocages_publication AS
-- A. Note jamais créée (ligne absente) ou NULL : produit élèves × matières du classement
SELECT cl.id AS classement_id,
       IF(n.id IS NULL, 'note_inexistante', 'note_non_saisie') AS blocage,
       ei.inscription_id AS inscription_id,
       em.id AS examen_matiere_id,
       CONCAT(el.nom, ' ', el.prenoms, ' / ', m.nom) AS detail
FROM examen_classements cl
JOIN examen_inscriptions ei ON ei.classement_id = cl.id
JOIN examen_matieres em     ON em.classement_id = cl.id
JOIN matieres m             ON m.id = em.matiere_id
JOIN inscriptions i         ON i.id = ei.inscription_id
JOIN eleves el              ON el.id = i.eleve_id
LEFT JOIN notes n ON n.classement_id = cl.id
                 AND n.inscription_id = ei.inscription_id
                 AND n.examen_matiere_id = em.id
WHERE (cl.statut <> 'publie' OR cl.verrouille = 0)
  AND (n.id IS NULL OR n.valeur IS NULL)
UNION ALL
-- B. Classement sans aucun élève dans la composition
SELECT cl.id, 'composition_vide', NULL, NULL, NULL
FROM examen_classements cl
LEFT JOIN examen_inscriptions ei ON ei.classement_id = cl.id
WHERE (cl.statut <> 'publie' OR cl.verrouille = 0)
GROUP BY cl.id
HAVING COUNT(ei.id) = 0
UNION ALL
-- C. Classement sans matière (donc aucune moyenne calculable)
SELECT cl.id, 'aucune_matiere', NULL, NULL, NULL
FROM examen_classements cl
LEFT JOIN examen_matieres em ON em.classement_id = cl.id
WHERE (cl.statut <> 'publie' OR cl.verrouille = 0)
GROUP BY cl.id
HAVING COUNT(em.id) = 0
UNION ALL
-- D. Élève inscrit dans une classe du classement mais absent de la composition
SELECT ec.classement_id, 'eleve_inscrit_absent_de_la_composition', i.id, NULL,
       CONCAT(el.nom, ' ', el.prenoms)
FROM examen_classements cl
JOIN examen_classes ec ON ec.classement_id = cl.id
JOIN inscriptions i    ON i.classe_id = ec.classe_id
JOIN eleves el         ON el.id = i.eleve_id
LEFT JOIN examen_inscriptions ei ON ei.classement_id = ec.classement_id AND ei.inscription_id = i.id
WHERE (cl.statut <> 'publie' OR cl.verrouille = 0)
  AND ei.id IS NULL
UNION ALL
-- E. Anomalies structurelles du classement (voir v_controle_classements)
SELECT v.classement_id, CONCAT('structure : ', v.anomalie), NULL, NULL, v.detail
FROM v_controle_classements v
JOIN examen_classements cl ON cl.id = v.classement_id
WHERE (cl.statut <> 'publie' OR cl.verrouille = 0);

-- ============================================================================
-- Le compte du proviseur n'est PAS inséré ici (aucune donnée inventée) :
-- il sera créé par un script d'installation (étape 2).
-- ============================================================================
