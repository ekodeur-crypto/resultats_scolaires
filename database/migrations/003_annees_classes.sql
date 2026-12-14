-- ============================================================================
-- MIGRATION 003 : années scolaires (sprint 3.1) et classes (sprint 3.2.1)
-- Colonnes et table utilisées par le code des sprints 3.1 et 3.2.1 mais
-- qui n'avaient jamais été ajoutées au schéma.
-- ============================================================================

-- 1. Nouveaux droits des administrateurs ordinaires (le proviseur a tous les droits).
ALTER TABLE admins
  ADD COLUMN peut_gerer_annees  TINYINT(1) NOT NULL DEFAULT 0 AFTER peut_deverrouiller,
  ADD COLUMN peut_gerer_classes TINYINT(1) NOT NULL DEFAULT 0 AFTER peut_gerer_annees;

-- 2. Clôture d'une année scolaire.
--    Une année clôturée n'est jamais l'année courante (garanti aussi par la base).
ALTER TABLE annees_scolaires
  ADD COLUMN cloturee     TINYINT(1)   NOT NULL DEFAULT 0 AFTER est_courante,
  ADD COLUMN cloturee_le  DATETIME     NULL AFTER cloturee,
  ADD COLUMN cloturee_par INT UNSIGNED NULL AFTER cloturee_le,
  ADD CONSTRAINT fk_annee_cloturee_par FOREIGN KEY (cloturee_par) REFERENCES admins (id) ON DELETE SET NULL,
  ADD CONSTRAINT ck_annee_cloturee_pas_courante CHECK (cloturee = 0 OR est_courante = 0);

-- 3. Référentiel des classes de l'établissement (indépendant des années).
--    Jamais supprimée : une classe se désactive (actif = 0).
--    Collation utf8mb4_unicode_ci : l'index unique ignore la casse et les accents
--    (« terminale d1 » et « Terminale D1 » sont le même nom).
CREATE TABLE classes_ref (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom            VARCHAR(80)  NOT NULL,
  description    VARCHAR(255) NULL,
  actif          TINYINT(1)   NOT NULL DEFAULT 1,
  desactivee_le  DATETIME     NULL,
  cree_par       INT UNSIGNED NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classes_ref_nom (nom),
  KEY idx_classes_ref_actif (actif, nom),
  CONSTRAINT fk_classes_ref_cree_par FOREIGN KEY (cree_par) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB;
