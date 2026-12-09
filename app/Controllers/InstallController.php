<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Csrf;
use App\Helpers\Http;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\Admin;
use App\Services\AuditLog;
use App\Services\Auth;
use App\Services\Database;
use App\Services\PasswordPolicy;

/**
 * Installation : création du PREMIER compte principal (le proviseur).
 * Aucun compte ni mot de passe n'est prédéfini. La page ne fonctionne que si :
 *   - INSTALL_ENABLED=true dans .env ;
 *   - aucun compte principal n'existe (vérifié aussi dans la transaction) ;
 *   - le fichier storage/installed.lock n'existe pas ;
 *   - (si INSTALL_TOKEN est défini) le code d'installation est saisi.
 * Après succès : verrou créé, et public/install.php tente de se supprimer lui-même.
 */
final class InstallController
{
    private const LOCK = '/storage/installed.lock';

    public function handle(string $scriptFile): void
    {
        if (!config('app.install_enabled')) {
            $this->show('closed', 'Installation désactivée', "L'installation est désactivée (INSTALL_ENABLED=false dans .env).");
        }
        if (is_file(BASE_DIR . self::LOCK)) {
            $this->show('closed', 'Déjà installé', "Le compte principal existe déjà. Supprimez le fichier public/install.php et mettez INSTALL_ENABLED=false dans .env.");
        }
        try {
            $ready = (int) Database::run("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('admins','journal_audit','tentatives_auth','admin_reinitialisations_mdp')")->fetchColumn() === 4;
        } catch (\PDOException $e) {
            $ready = false;
        }
        if (!$ready) {
            $this->show('closed', 'Base non prête', "Importez d'abord database/01_schema_v3.sql puis database/02_migration_etape2.sql (voir README, étape 3).");
        }
        if (Admin::principalExists()) {
            file_put_contents(BASE_DIR . self::LOCK, date('c'));
            $this->show('closed', 'Déjà installé', "Un compte principal existe déjà. Supprimez le fichier public/install.php et mettez INSTALL_ENABLED=false dans .env.");
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->create($scriptFile);
        }
        View::render('auth/install', ['title' => 'Installation', 'tokenRequired' => config('app.install_token') !== ''], 'layouts/auth');
    }

    private function create(string $scriptFile): never
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            Http::abort(419);
        }
        $token = (string) config('app.install_token');
        if ($token !== '' && !hash_equals($token, (string) ($_POST['install_token'] ?? ''))) {
            Session::flash('errors', ["Le code d'installation est incorrect."]);
            $this->back();
        }

        $nom = trim((string) ($_POST['nom'] ?? ''));
        $prenoms = trim((string) ($_POST['prenoms'] ?? ''));
        $email = Admin::normalizeEmail((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($nom === '' || mb_strlen($nom) > 100) { $errors[] = 'Le nom est obligatoire (100 caractères maximum).'; }
        if ($prenoms === '' || mb_strlen($prenoms) > 150) { $errors[] = 'Le ou les prénoms sont obligatoires (150 caractères maximum).'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) { $errors[] = "L'adresse e-mail n'est pas valide."; }
        $errors = array_merge($errors, PasswordPolicy::validate($password));
        if ($password !== $confirm) { $errors[] = 'Les deux mots de passe ne correspondent pas.'; }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', ['nom' => $nom, 'prenoms' => $prenoms, 'email' => $email]);
            $this->back();
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // Vérification DANS la transaction : deux installations simultanées ne peuvent pas réussir
            // (l'index unique uq_admins_principal de la base est un second garde-fou).
            $exists = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE role = 'principal' FOR UPDATE")->fetchColumn();
            if ($exists > 0) {
                $pdo->rollBack();
                Http::abort(403);
            }
            $id = Admin::createPrincipal($nom, $prenoms, $email, Auth::hashPassword($password));
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        AuditLog::log($id, 'installation_compte_principal', 'admin', $id, ['email' => $email]);
        file_put_contents(BASE_DIR . self::LOCK, date('c'));

        $deleted = @unlink($scriptFile);   // le script de création disparaît après usage
        $this->show('done', 'Installation terminée', $deleted
            ? "Le compte principal a été créé et le fichier install.php a été supprimé. Mettez maintenant INSTALL_ENABLED=false dans .env."
            : "Le compte principal a été créé. Supprimez à la main le fichier public/install.php et mettez INSTALL_ENABLED=false dans .env.");
    }

    private function show(string $state, string $title, string $message): never
    {
        View::render('auth/install_message', ['title' => $title, 'state' => $state, 'message' => $message], 'layouts/auth');
        exit;
    }

    /** Retour vers la page d'installation (messages d'erreur affichés au chargement suivant). */
    private function back(): never
    {
        Http::redirect(Http::basePath() . '/install.php');
    }
}
