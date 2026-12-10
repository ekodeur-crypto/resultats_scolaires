<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Http;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\Admin;
use App\Models\PasswordReset;
use App\Services\AuditLog;
use App\Services\Auth;
use App\Services\PasswordPolicy;
use App\Services\Permissions;

/**
 * Gestion des comptes administrateurs — RÉSERVÉE AU PROVISEUR.
 * La route est déjà protégée par 'perm:gerer_admins' (config/routes.php) ; chaque
 * action revérifie en plus les règles métier (le compte du proviseur est intouchable).
 */
final class AdminController
{
    public function index(): void
    {
        View::render('admin/admins/index', [
            'title'  => 'Administrateurs',
            'active' => 'admins',
            'admins' => Admin::all(),
        ]);
    }

    public function create(): void
    {
        View::render('admin/admins/create', ['title' => 'Nouvel administrateur', 'active' => 'admins']);
    }

    public function store(): void
    {
        $data = $this->readInput();
        $errors = $this->validate($data, null);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            redirect('admins/create');
        }

        $me = (int) Auth::admin()['id'];
        $temp = PasswordPolicy::generateTemporary();
        $id = Admin::create([
            'nom' => $data['nom'], 'prenoms' => $data['prenoms'], 'email' => $data['email'],
            'mot_de_passe_hash' => Auth::hashPassword($temp),
            'peut_publier' => $data['peut_publier'], 'peut_deverrouiller' => $data['peut_deverrouiller'],
            'peut_gerer_annees' => $data['peut_gerer_annees'],
            'cree_par' => $me,
        ]);
        AuditLog::log($me, 'admin_cree', 'admin', $id, [
            'email' => $data['email'], 'peut_publier' => $data['peut_publier'], 'peut_deverrouiller' => $data['peut_deverrouiller'],
            'peut_gerer_annees' => $data['peut_gerer_annees'],
        ]);

        // Le mot de passe temporaire n'est affiché qu'UNE fois (message flash), jamais stocké en clair.
        Session::flash('temp_password', ['email' => $data['email'], 'password' => $temp]);
        Session::flash('success', 'Compte créé. Transmettez le mot de passe temporaire à la personne concernée.');
        redirect('admins/edit', ['id' => $id]);
    }

    public function edit(): void
    {
        $admin = $this->loadTarget((int) ($_GET['id'] ?? 0));
        View::render('admin/admins/edit', [
            'title' => 'Modifier un administrateur', 'active' => 'admins', 'target' => $admin,
        ]);
    }

    public function update(): void
    {
        $target = $this->loadTarget((int) ($_POST['id'] ?? 0));
        $id = (int) $target['id'];
        $data = $this->readInput();
        $errors = $this->validate($data, $id);
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('admins/edit', ['id' => $id]);
        }

        $me = (int) Auth::admin()['id'];
        $changedProfile = $data['nom'] !== $target['nom'] || $data['prenoms'] !== $target['prenoms'] || $data['email'] !== $target['email'];
        if ($changedProfile) {
            Admin::updateProfile($id, $data['nom'], $data['prenoms'], $data['email']);
            AuditLog::log($me, 'admin_modifie', 'admin', $id, ['ancien_email' => $target['email'], 'nouvel_email' => $data['email']]);
        }

        // Les droits du proviseur ne se modifient pas (il les a tous) : on ignore les cases cochées.
        if (!Permissions::isPrincipal($target)) {
            $before = [
                'peut_publier' => (int) $target['peut_publier'],
                'peut_deverrouiller' => (int) $target['peut_deverrouiller'],
                'peut_gerer_annees' => (int) $target['peut_gerer_annees'],
            ];
            $after = [
                'peut_publier' => $data['peut_publier'],
                'peut_deverrouiller' => $data['peut_deverrouiller'],
                'peut_gerer_annees' => $data['peut_gerer_annees'],
            ];
            if ($before !== $after) {
                Admin::updatePermissions($id, (bool) $after['peut_publier'], (bool) $after['peut_deverrouiller'], (bool) $after['peut_gerer_annees']);
                AuditLog::log($me, 'permissions_modifiees', 'admin', $id, ['avant' => $before, 'apres' => $after]);
            }
        }

                // Droit « gérer les classes » (sprint 3.2.1) : seulement pour un administrateur ordinaire
        if (!Permissions::isPrincipal($target)) {
            $canClasses = isset($_POST['peut_gerer_classes']);
            if ($canClasses !== ((int) $target['peut_gerer_classes'] === 1)) {
                Admin::setCanManageClasses($id, $canClasses);
                AuditLog::log($me, 'permissions_modifiees', 'admin', $id, ['peut_gerer_classes' => $canClasses ? 1 : 0]);
            }
        }
        
        Session::flash('success', 'Modifications enregistrées.');
        redirect('admins/edit', ['id' => $id]);
    }

    /** Active ou désactive un compte (jamais le proviseur, jamais soi-même). */
    public function toggle(): void
    {
        $target = $this->loadTarget((int) ($_POST['id'] ?? 0));
        $id = (int) $target['id'];
        $me = (int) Auth::admin()['id'];

        if (Permissions::isPrincipal($target) || $id === $me) {
            Session::flash('error', 'Ce compte ne peut pas être désactivé.');
            redirect('admins/edit', ['id' => $id]);
        }

        $newState = (int) $target['actif'] !== 1;
        Admin::setActive($id, $newState);
        if (!$newState) {
            PasswordReset::invalidateAllFor($id);   // un compte désactivé n'a plus aucun lien valable
        }
        AuditLog::log($me, $newState ? 'compte_active' : 'compte_desactive', 'admin', $id, ['email' => $target['email']]);

        Session::flash('success', $newState ? 'Compte activé.' : 'Compte désactivé : la personne est déconnectée à sa prochaine action.');
        redirect('admins/edit', ['id' => $id]);
    }

    /** Génère un nouveau mot de passe temporaire (affiché une seule fois). */
    public function resetPassword(): void
    {
        $target = $this->loadTarget((int) ($_POST['id'] ?? 0));
        $id = (int) $target['id'];
        $me = (int) Auth::admin()['id'];

        if ($id === $me) {
            Session::flash('error', 'Pour votre propre compte, utilisez « Changer mon mot de passe ».');
            redirect('admins/edit', ['id' => $id]);
        }

        $temp = PasswordPolicy::generateTemporary();
        Admin::setPassword($id, Auth::hashPassword($temp), true);   // changement obligatoire à la prochaine connexion
        PasswordReset::invalidateAllFor($id);
        AuditLog::log($me, 'mdp_reinitialise_par_proviseur', 'admin', $id, ['email' => $target['email']]);

        Session::flash('temp_password', ['email' => $target['email'], 'password' => $temp]);
        Session::flash('success', 'Mot de passe réinitialisé. Transmettez le mot de passe temporaire à la personne concernée.');
        redirect('admins/edit', ['id' => $id]);
    }

    // --- Outils internes ------------------------------------------------------------------

    private function loadTarget(int $id): array
    {
        $admin = $id > 0 ? Admin::findById($id) : null;
        if ($admin === null) {
            Http::abort(404);
        }
        return $admin;
    }

    private function readInput(): array
    {
        return [
            'nom'                => trim((string) ($_POST['nom'] ?? '')),
            'prenoms'            => trim((string) ($_POST['prenoms'] ?? '')),
            'email'              => Admin::normalizeEmail((string) ($_POST['email'] ?? '')),
            'peut_publier'       => isset($_POST['peut_publier']) ? 1 : 0,
            'peut_deverrouiller' => isset($_POST['peut_deverrouiller']) ? 1 : 0,
            'peut_gerer_annees'  => isset($_POST['peut_gerer_annees']) ? 1 : 0,
        ];
    }

    /** @return string[] */
    private function validate(array $d, ?int $exceptId): array
    {
        $errors = [];
        if ($d['nom'] === '' || mb_strlen($d['nom']) > 100) {
            $errors[] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($d['prenoms'] === '' || mb_strlen($d['prenoms']) > 150) {
            $errors[] = 'Le ou les prénoms sont obligatoires (150 caractères maximum).';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 190) {
            $errors[] = "L'adresse e-mail n'est pas valide.";
        } elseif (Admin::emailExists($d['email'], $exceptId)) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
        return $errors;
    }
}