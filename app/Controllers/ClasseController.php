<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Http;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\ClasseRef;
use App\Services\AuditLog;
use App\Services\Auth;

/**
 * Module "Classes" (sprint 3.2.1).
 * Consulter (liste, détail) : tout administrateur connecté.
 * Ajouter, modifier, désactiver, réactiver : droit 'gerer_classes' (le proviseur l'a toujours).
 * Les droits sont vérifiés côté serveur par config/routes.php. Il n'existe volontairement
 * AUCUNE suppression : une classe se désactive.
 */
final class ClasseController
{
    public function index(): void
    {
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $statut = (string) ($_GET['statut'] ?? 'toutes');
        if (!in_array($statut, ['toutes', 'actives', 'desactivees'], true)) {
            $statut = 'toutes';
        }
        View::render('admin/classes/index', [
            'title'   => 'Classes',
            'active'  => 'classes',
            'classes' => ClasseRef::all($q, $statut),
            'counts'  => ClasseRef::counts(),
            'q'       => $q,
            'statut'  => $statut,
        ]);
    }

    public function show(): void
    {
        $classe = $this->load((int) ($_GET['id'] ?? 0));
        View::render('admin/classes/show', [
            'title'   => 'Classe ' . $classe['nom'],
            'active'  => 'classes',
            'classe'  => $classe,
            'history' => ClasseRef::history((int) $classe['id']),
        ]);
    }

    public function create(): void
    {
        View::render('admin/classes/form', [
            'title' => 'Nouvelle classe', 'active' => 'classes', 'classe' => null,
            'values' => Session::flashed('old', ['nom' => '', 'description' => '']),
        ]);
    }

    public function store(): void
    {
        $data = $this->readInput();
        $errors = $this->validate($data, null);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            redirect('classes/create');
        }

        try {
            $id = ClasseRef::create($data['nom'], $data['description'], $this->me());
        } catch (\PDOException $e) {
            if ($this->isDuplicate($e)) {
                Session::flash('errors', ['Une classe portant ce nom existe déjà.']);
                Session::flash('old', $data);
                redirect('classes/create');
            }
            throw $e;
        }

        AuditLog::log($this->me(), 'classe_creee', 'classe', $id, ['nom' => $data['nom'], 'description' => $data['description']]);
        Session::flash('success', "La classe {$data['nom']} a été créée.");
        redirect('classes/show', ['id' => $id]);
    }

    public function edit(): void
    {
        $classe = $this->load((int) ($_GET['id'] ?? 0));
        View::render('admin/classes/form', [
            'title' => 'Modifier la classe ' . $classe['nom'], 'active' => 'classes', 'classe' => $classe,
            'values' => Session::flashed('old', ['nom' => $classe['nom'], 'description' => (string) $classe['description']]),
        ]);
    }

    public function update(): void
    {
        $classe = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $classe['id'];
        $data = $this->readInput();
        $errors = $this->validate($data, $id);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            redirect('classes/edit', ['id' => $id]);
        }

        $before = ['nom' => $classe['nom'], 'description' => $classe['description']];
        $after  = ['nom' => $data['nom'], 'description' => $data['description']];
        if ($before === $after) {
            Session::flash('info', 'Aucune modification à enregistrer.');
            redirect('classes/show', ['id' => $id]);
        }

        try {
            ClasseRef::update($id, $data['nom'], $data['description']);
        } catch (\PDOException $e) {
            if ($this->isDuplicate($e)) {
                Session::flash('errors', ['Une autre classe porte déjà ce nom.']);
                Session::flash('old', $data);
                redirect('classes/edit', ['id' => $id]);
            }
            throw $e;
        }

        AuditLog::log($this->me(), 'classe_modifiee', 'classe', $id, ['avant' => $before, 'apres' => $after]);
        Session::flash('success', "La classe {$data['nom']} a été modifiée.");
        redirect('classes/show', ['id' => $id]);
    }

    public function deactivate(): void
    {
        $classe = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $classe['id'];
        if (!ClasseRef::deactivate($id)) {
            Session::flash('info', "La classe {$classe['nom']} est déjà désactivée.");
            redirect('classes/show', ['id' => $id]);
        }
        AuditLog::log($this->me(), 'classe_desactivee', 'classe', $id, ['nom' => $classe['nom']]);
        Session::flash('success', "La classe {$classe['nom']} est désactivée. Elle n'est pas supprimée et peut être réactivée.");
        redirect('classes/show', ['id' => $id]);
    }

    public function reactivate(): void
    {
        $classe = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $classe['id'];
        if (!ClasseRef::reactivate($id)) {
            Session::flash('info', "La classe {$classe['nom']} est déjà active.");
            redirect('classes/show', ['id' => $id]);
        }
        AuditLog::log($this->me(), 'classe_reactivee', 'classe', $id, ['nom' => $classe['nom']]);
        Session::flash('success', "La classe {$classe['nom']} est réactivée.");
        redirect('classes/show', ['id' => $id]);
    }

    // --- Outils internes ----------------------------------------------------------------

    private function me(): int
    {
        return (int) Auth::admin()['id'];
    }

    private function load(int $id): array
    {
        $classe = $id > 0 ? ClasseRef::findById($id) : null;
        if ($classe === null) {
            Http::abort(404);
        }
        return $classe;
    }

    private function isDuplicate(\PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;   // "Duplicate entry"
    }

    /** Nettoie la saisie : espaces superflus supprimés ("Term  D1 " devient "Term D1"). */
    private function readInput(): array
    {
        $nom = (string) preg_replace('/\s+/u', ' ', trim((string) ($_POST['nom'] ?? '')));
        $description = (string) preg_replace('/\s+/u', ' ', trim((string) ($_POST['description'] ?? '')));
        return ['nom' => $nom, 'description' => $description !== '' ? $description : null];
    }

    /** @return string[] */
    private function validate(array $d, ?int $exceptId): array
    {
        $errors = [];
        $len = mb_strlen($d['nom']);
        if ($len < 2 || $len > 80) {
            $errors[] = 'Le nom de la classe est obligatoire (2 à 80 caractères).';
        } elseif (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .\'’&()\/\-]*$/u', $d['nom'])) {
            $errors[] = 'Le nom ne peut contenir que des lettres, des chiffres, des espaces et les signes . \' & ( ) / -';
        } elseif (ClasseRef::nomExists($d['nom'], $exceptId)) {
            $errors[] = 'Une classe portant ce nom existe déjà (la casse et les accents ne comptent pas).';
        }
        if ($d['description'] !== null && mb_strlen($d['description']) > 255) {
            $errors[] = 'La description ne doit pas dépasser 255 caractères.';
        }
        return $errors;
    }
}