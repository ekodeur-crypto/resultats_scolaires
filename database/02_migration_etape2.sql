-- ============================================================================
-- MIGRATION ÉTAPE 2 (à exécuter APRÈS 01_schema_v3.sql)
-- Deux modifications du schéma V3, nécessaires au backend d'authentification.
-- ============================================================================
USE resultats_scolaires;

-- 1. `tentatives_auth` sert aussi à limiter les tentatives des ADMINISTRATEURS :
--    on ajoute trois types d'événements à la liste existante (aucune donnée perdue).
ALTER TABLE tentatives_auth
  MODIFY evenement ENUM(
    'demande_code','verification_echec','verification_ok',
    'admin_connexion_echec','admin_connexion_ok','admin_demande_reinit'
  ) NOT NULL;

-- 2. Jetons de réinitialisation de mot de passe (lien envoyé par e-mail).
--    Seul le HACHAGE SHA-256 du jeton est stocké : une fuite de la base ne
--    permet donc pas d'utiliser les liens. Un jeton est à usage unique et expire.
CREATE TABLE admin_reinitialisations_mdp (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  admin_id    INT UNSIGNED  NOT NULL,
  token_hash  CHAR(64)      NOT NULL,
  expire_le   DATETIME      NOT NULL,
  utilise_le  DATETIME      NULL,
  ip_demande  VARBINARY(16) NULL,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reinit_token (token_hash),
  KEY idx_reinit_admin (admin_id, utilise_le),
  CONSTRAINT fk_reinit_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB;
