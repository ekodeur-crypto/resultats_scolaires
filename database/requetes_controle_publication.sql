-- ============================================================================
-- REQUÊTES DE CONTRÔLE ET PROCÉDURE DE PUBLICATION — Étape 1 (version 3)
-- À utiliser avec le schéma de database/migrations/ (001_schema_v3.sql et suivantes).
-- Dans le code PHP, remplacer @classement par un paramètre PDO (:classement) et
-- @admin par l'identifiant de l'administrateur connecté (:admin).
-- Aucune fonction d'arrondi : la moyenne est tronquée par la colonne générée.
-- ============================================================================

-- ==== SECTION: 1_composition
-- 1. COMPOSITION FIGÉE : à exécuter à la création du classement (état brouillon),
--    puis à nouveau tant qu'il est en brouillon pour intégrer un élève inscrit
--    tardivement. Les lignes déjà présentes ne sont jamais modifiées.
INSERT INTO examen_inscriptions (classement_id, classe_id, inscription_id)
SELECT ec.classement_id, ec.classe_id, i.id
FROM examen_classes ec
JOIN inscriptions i ON i.classe_id = ec.classe_id
WHERE ec.classement_id = @classement
ON DUPLICATE KEY UPDATE classe_id = examen_inscriptions.classe_id;

-- ==== SECTION: 2_blocages
-- 2. CONTRÔLE EXHAUSTIF AVANT « PRÊT À PUBLIER » ET AVANT PUBLICATION.
--    Une ligne = un blocage. Aucune ligne = publication autorisée.
--    Détecte : note jamais créée (ligne absente), note NULL, composition vide,
--    classement sans matière, élève inscrit absent de la composition, et toutes
--    les anomalies de regroupement (classement regroupé incomplet, etc.).
SELECT blocage, inscription_id, examen_matiere_id, detail
FROM v_blocages_publication
WHERE classement_id = @classement
ORDER BY blocage, detail;

-- ==== SECTION: 3_publication
-- 3. PUBLICATION D'UN CLASSEMENT (une seule transaction).
--    PHP : exécuter la section 2 ; s'il y a une ligne, ne pas continuer.
START TRANSACTION;

-- 3.0 Verrou sur le classement (évite deux publications simultanées).
--     PHP : refuser si statut = 'publie' ET verrouille = 1.
SELECT id, statut, verrouille FROM examen_classements WHERE id = @classement FOR UPDATE;

-- 3.1 RÉINITIALISER les anciens rangs et effectifs de TOUS les résultats du classement.
--     Doit précéder le recalcul des totaux (la contrainte ck_res_rang_moyenne interdit
--     un rang sur un résultat dont la moyenne devient NULL).
UPDATE resultats_examens
SET rang = NULL, effectif_classement = NULL
WHERE classement_id = @classement;

-- 3.2 RECALCULER les totaux de chaque élève de la composition. Une note absente ou NULL
--     compte dans notes_manquantes (la moyenne devient alors NULL : élève non classé).
--     La moyenne officielle tronquée est calculée par la colonne générée `moyenne`.
INSERT INTO resultats_examens (classement_id, inscription_id, total_pondere, total_coefficients, notes_manquantes)
SELECT ei.classement_id, ei.inscription_id,
       COALESCE(SUM(n.valeur * em.coefficient), 0),
       COALESCE(SUM(em.coefficient), 0),
       COALESCE(SUM(n.valeur IS NULL), 0)
FROM examen_inscriptions ei
JOIN examen_matieres em ON em.classement_id = ei.classement_id
LEFT JOIN notes n ON n.classement_id = ei.classement_id
                 AND n.inscription_id = ei.inscription_id
                 AND n.examen_matiere_id = em.id
WHERE ei.classement_id = @classement
GROUP BY ei.classement_id, ei.inscription_id
ON DUPLICATE KEY UPDATE
  total_pondere      = VALUES(total_pondere),
  total_coefficients = VALUES(total_coefficients),
  notes_manquantes   = VALUES(notes_manquantes),
  calcule_le         = NOW();

-- 3.3 POST-CONTRÔLE : doit retourner ZÉRO ligne, sinon ROLLBACK.
SELECT ei.inscription_id, 'resultat_manquant' AS blocage
FROM examen_inscriptions ei
LEFT JOIN resultats_examens r ON r.classement_id = ei.classement_id AND r.inscription_id = ei.inscription_id
WHERE ei.classement_id = @classement AND r.id IS NULL
UNION ALL
SELECT r.inscription_id, 'moyenne_non_calculable'
FROM resultats_examens r
WHERE r.classement_id = @classement AND r.moyenne IS NULL;

-- 3.4 RANGS COMMUNS à tout le classement, sur la moyenne officielle tronquée.
--     RANK() : ex æquo = même rang, puis saut (1, 2, 2, 4). Seuls les élèves ayant
--     une moyenne valide sont classés.
UPDATE resultats_examens r
JOIN (
  SELECT id,
         RANK()   OVER (PARTITION BY classement_id ORDER BY moyenne DESC) AS rg,
         COUNT(*) OVER (PARTITION BY classement_id)                      AS eff
  FROM resultats_examens
  WHERE classement_id = @classement AND moyenne IS NOT NULL
) x ON x.id = r.id
SET r.rang = x.rg, r.effectif_classement = x.eff;

-- 3.5 POST-CONTRÔLE DES RANGS : doit retourner ZÉRO ligne, sinon ROLLBACK.
SELECT inscription_id, 'eleve_avec_moyenne_sans_rang' AS blocage
FROM resultats_examens
WHERE classement_id = @classement AND moyenne IS NOT NULL AND rang IS NULL;

-- 3.6 HISTORIQUE puis PASSAGE À « PUBLIÉ » ET VERROUILLAGE.
--     Action : 'publier' (1re publication) ou 'reverrouiller' (republication après déverrouillage).
INSERT INTO publications (classement_id, action, ancien_statut, nouveau_statut, admin_id)
SELECT id, IF(statut = 'publie', 'reverrouiller', 'publier'), statut, 'publie', @admin
FROM examen_classements WHERE id = @classement;

UPDATE examen_classements
SET statut = 'publie', verrouille = 1, date_publication = NOW()
WHERE id = @classement;

COMMIT;

-- ==== SECTION: 4_deverrouillage
-- 4. DÉVERROUILLAGE (droit « peut_deverrouiller » et motif obligatoires, vérifiés en PHP).
--    Les élèves continuent de voir les résultats figés jusqu'à la republication (section 3).
START TRANSACTION;
INSERT INTO publications (classement_id, action, ancien_statut, nouveau_statut, admin_id, motif)
SELECT id, 'deverrouiller', statut, statut, @admin, 'motif saisi par l''administrateur'
FROM examen_classements WHERE id = @classement AND statut = 'publie' AND verrouille = 1;
UPDATE examen_classements SET verrouille = 0 WHERE id = @classement AND statut = 'publie';
COMMIT;

-- ==== SECTION: 5_imports
-- 5. COHÉRENCE DE L'IMPORTATION EXCEL.
--    5.1 Garantie par la base : la classe choisie dans imports_eleves appartient à
--        l'année de l'importation (clé étrangère composée fk_imp_classe_annee).
--    5.2 Validation PHP à l'aperçu, pour chaque ligne du fichier : résoudre la classe
--        dans l'année de l'importation ; aucune ligne => statut « erreur ».
SELECT c.id
FROM imports_eleves ie
JOIN classes c ON c.annee_scolaire_id = ie.annee_scolaire_id AND c.nom = 'Terminale D1'
WHERE ie.id = 1;
--    5.3 À la confirmation, l'inscription créée est protégée par la FK
--        (classe_id, annee_scolaire_id) → classes : impossible d'inscrire un élève
--        dans une classe d'une autre année.
