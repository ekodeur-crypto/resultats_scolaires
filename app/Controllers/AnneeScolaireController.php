<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Http;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\AnneeScolaire;
use App\Services\AuditLog;
use App\Services\Auth;

/**
 * Module "Années scolaires" (sprint 3.1).
 *
 * Droits (vérifiés par config/routes.php, côté serveur) :
 *   consulter (liste, détail)            : tout administrateur connecté
 *   ajouter, modifier, activer, clôturer : droit 'gerer_annees' (le proviseur l'a toujours)
 *   rouvrir une année clôturée           : proviseur uniquement ('rouvrir_annees')
 *
 * Activer, clôturer et rouvrir passent par une page de CONFIRMATION (GET, sans effet)
 * puis une action POST protégée par jeton CSRF. Chaque opération importante est
 * enregistrée dans le journal d'audit (entité 'annee_scolaire').
 */
final class AnneeScolaireController
{
    // --- Consultation ---------------------------------------------------------------

    public function index(): void
    {
        $annees = AnneeScolaire::all();
        View::render('admin/annees/index', [
            'title'   => 'Années scolaires',
            'active'  => 'annees',
            'annees'  => $annees,
            'courante' => AnneeScolaire::current(),
        ]);
    }

    public function show(): void
    {
        $annee = $this->load((int) ($_GET['id'] ?? 0));
        View::render('admin/annees/show', [
            'title'   => 'Année scolaire ' . $annee['libelle'],
            'active'  => 'annees',
            'annee'   => $annee,
            'counts'  => AnneeScolaire::counts((int) $annee['id']),
            'history' => AnneeScolaire::history((int) $annee['id']),
        ]);
    }

    // --- Ajout ----------------------------------------------------------------------

    public function create(): void
    {
        $suggestion = $this->suggestNext();
        View::render('admin/annees/form', [
            'title'  => 'Nouvelle année scolaire',
            'active' => 'annees',
            'mode'   => 'create',
            'annee'  => null,
            'values' => $suggestion,
        ]);
    }

    public function store(): void
    {
        $data = $this->readInput();
        $errors = $this->validate($data, null);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            redirect('annees/create');
        }

        try {
            $id = AnneeScolaire::create($data['libelle'], $data['date_debut'], $data['date_fin']);
        } catch (\PDOException $e) {
            if ($this->isDuplicate($e)) {   // deux administrateurs ont créé le même libellé en même temps
                Session::flash('errors', ['Une année scolaire portant ce libellé existe déjà.']);
                Session::flash('old', $data);
                redirect('annees/create');
            }
            throw $e;
        }

        AuditLog::log($this->me(), 'annee_creee', 'annee_scolaire', $id, [
            'libelle' => $data['libelle'], 'date_debut' => $data['date_debut'], 'date_fin' => $data['date_fin'],
        ]);
        Session::flash('success', "L'année scolaire {$data['libelle']} a été créée. Elle n'est pas encore l'année courante.");
        redirect('annees');
    }

    // --- Modification -----------------------------------------------------------------

    public function edit(): void
    {
        $annee = $this->load((int) ($_GET['id'] ?? 0));
        $this->refuseIfClosed($annee);
        View::render('admin/annees/form', [
            'title'  => 'Modifier l\'année scolaire ' . $annee['libelle'],
            'active' => 'annees',
            'mode'   => 'edit',
            'annee'  => $annee,
            // après une erreur de saisie, on réaffiche ce que la personne a tapé
            'values' => Session::flashed('old', []) ?: ['libelle' => $annee['libelle'], 'date_debut' => $annee['date_debut'], 'date_fin' => $annee['date_fin']],
        ]);
    }

    public function update(): void
    {
        $annee = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $annee['id'];
        $this->refuseIfClosed($annee);

        $data = $this->readInput();
        $errors = $this->validate($data, $id);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            redirect('annees/edit', ['id' => $id]);
        }

        $before = ['libelle' => $annee['libelle'], 'date_debut' => $annee['date_debut'], 'date_fin' => $annee['date_fin']];
        $after  = ['libelle' => $data['libelle'], 'date_debut' => $data['date_debut'], 'date_fin' => $data['date_fin']];
        if ($before === $after) {
            Session::flash('info', 'Aucune modification à enregistrer.');
            redirect('annees');
        }

        try {
            $result = AnneeScolaire::update($id, $data['libelle'], $data['date_debut'], $data['date_fin']);
        } catch (\PDOException $e) {
            if ($this->isDuplicate($e)) {
                Session::flash('errors', ['Une autre année scolaire porte déjà ce libellé.']);
                Session::flash('old', $data);
                redirect('annees/edit', ['id' => $id]);
            }
            throw $e;
        }
        if ($result !== 'ok') {   // clôturée entre-temps par quelqu'un d'autre
            Session::flash('error', "Cette année vient d'être clôturée : elle n'est plus modifiable.");
            redirect('annees/show', ['id' => $id]);
        }

        AuditLog::log($this->me(), 'annee_modifiee', 'annee_scolaire', $id, ['avant' => $before, 'apres' => $after]);
        Session::flash('success', "L'année scolaire {$data['libelle']} a été modifiée.");
        redirect('annees');
    }

    // --- Activation (changement d'année courante) ---------------------------------------

    public function confirmActivate(): void
    {
        $annee = $this->load((int) ($_GET['id'] ?? 0));
        $id = (int) $annee['id'];
        if (AnneeScolaire::statut($annee) === AnneeScolaire::CLOTUREE) {
            Session::flash('error', 'Une année clôturée ne peut pas être activée. Le proviseur peut d\'abord la rouvrir.');
            redirect('annees');
        }
        if (AnneeScolaire::statut($annee) === AnneeScolaire::COURANTE) {
            Session::flash('info', "L'année {$annee['libelle']} est déjà l'année courante.");
            redirect('annees');
        }
        View::render('admin/annees/confirm', [
            'title'    => 'Activer l\'année scolaire ' . $annee['libelle'],
            'active'   => 'annees',
            'action'   => 'activate',
            'annee'    => $annee,
            'courante' => AnneeScolaire::current(),
            'counts'   => AnneeScolaire::counts($id),
        ]);
    }

    public function activate(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if (($_POST['confirm'] ?? '') !== '1') {
            Session::flash('error', 'Cochez la case de confirmation pour changer l\'année courante.');
            redirect('annees/activate', ['id' => $id]);
        }

        $result = AnneeScolaire::activate($id);
        if (!$result['ok']) {
            $this->flashFailure($result['code']);
            redirect('annees');
        }

        $previous = $result['previous'];
        AuditLog::log($this->me(), 'annee_activee', 'annee_scolaire', $id, [
            'libelle'              => $result['target']['libelle'],
            'ancienne_courante_id' => $previous ? (int) $previous['id'] : null,
            'ancienne_courante'    => $previous ? $previous['libelle'] : null,
        ]);
        Session::flash('success', "L'année {$result['target']['libelle']} est maintenant l'année scolaire courante."
            . ($previous ? " L'année {$previous['libelle']} n'est plus courante (elle reste ouverte)." : ''));
        redirect('annees');
    }

    // --- Clôture ---------------------------------------------------------------------------

    public function confirmClose(): void
    {
        $annee = $this->load((int) ($_GET['id'] ?? 0));
        if (AnneeScolaire::statut($annee) === AnneeScolaire::CLOTUREE) {
            Session::flash('info', "L'année {$annee['libelle']} est déjà clôturée.");
            redirect('annees');
        }
        View::render('admin/annees/confirm', [
            'title'  => 'Clôturer l\'année scolaire ' . $annee['libelle'],
            'active' => 'annees',
            'action' => 'close',
            'annee'  => $annee,
            'counts' => AnneeScolaire::counts((int) $annee['id']),
        ]);
    }

    public function close(): void
    {
        $annee = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $annee['id'];

        // Opération lourde de conséquences : il faut retaper le libellé exact de l'année.
        if (trim((string) ($_POST['confirm_libelle'] ?? '')) !== $annee['libelle']) {
            Session::flash('error', 'Le libellé saisi ne correspond pas : la clôture n\'a pas été effectuée.');
            redirect('annees/close', ['id' => $id]);
        }

        $result = AnneeScolaire::close($id, $this->me());
        if (!$result['ok']) {
            $this->flashFailure($result['code']);
            redirect('annees');
        }

        AuditLog::log($this->me(), 'annee_cloturee', 'annee_scolaire', $id, [
            'libelle' => $annee['libelle'], 'etait_courante' => $result['was_current'],
        ]);
        Session::flash('success', "L'année {$annee['libelle']} est clôturée."
            . ($result['was_current'] ? " Il n'y a plus d'année courante : activez-en une autre." : ''));
        redirect('annees');
    }

    // --- Réouverture (proviseur uniquement) ---------------------------------------------------

    public function confirmReopen(): void
    {
        $annee = $this->load((int) ($_GET['id'] ?? 0));
        if (AnneeScolaire::statut($annee) !== AnneeScolaire::CLOTUREE) {
            Session::flash('info', "L'année {$annee['libelle']} n'est pas clôturée.");
            redirect('annees');
        }
        View::render('admin/annees/confirm', [
            'title'  => 'Rouvrir l\'année scolaire ' . $annee['libelle'],
            'active' => 'annees',
            'action' => 'reopen',
            'annee'  => $annee,
            'counts' => AnneeScolaire::counts((int) $annee['id']),
        ]);
    }

    public function reopen(): void
    {
        $annee = $this->load((int) ($_POST['id'] ?? 0));
        $id = (int) $annee['id'];
        $motif = trim((string) ($_POST['motif'] ?? ''));

        $errors = [];
        if (mb_strlen($motif) < 5 || mb_strlen($motif) > 500) {
            $errors[] = 'Le motif est obligatoire (entre 5 et 500 caractères).';
        }
        if (($_POST['confirm'] ?? '') !== '1') {
            $errors[] = 'Cochez la case de confirmation.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('annees/reopen', ['id' => $id]);
        }

        $result = AnneeScolaire::reopen($id);
        if (!$result['ok']) {
            $this->flashFailure($result['code']);
            redirect('annees');
        }

        AuditLog::log($this->me(), 'annee_rouverte', 'annee_scolaire', $id, ['libelle' => $annee['libelle'], 'motif' => $motif]);
        Session::flash('success', "L'année {$annee['libelle']} est rouverte. Elle n'est pas courante : activez-la si nécessaire.");
        redirect('annees');
    }

    // --- Outils internes ----------------------------------------------------------------------------

    private function me(): int
    {
        return (int) Auth::admin()['id'];
    }

    private function load(int $id): array
    {
        $annee = $id > 0 ? AnneeScolaire::findById($id) : null;
        if ($annee === null) {
            Http::abort(404);
        }
        return $annee;
    }

    private function refuseIfClosed(array $annee): void
    {
        if (AnneeScolaire::statut($annee) === AnneeScolaire::CLOTUREE) {
            Session::flash('error', "L'année {$annee['libelle']} est clôturée : elle n'est plus modifiable. Le proviseur peut la rouvrir.");
            redirect('annees/show', ['id' => (int) $annee['id']]);
        }
    }

    private function flashFailure(string $code): void
    {
        $messages = [
            'introuvable'   => 'Année scolaire introuvable.',
            'cloturee'      => 'Cette année est clôturée : opération impossible.',
            'deja_courante' => 'Cette année est déjà l\'année courante.',
            'deja_cloturee' => 'Cette année est déjà clôturée.',
            'non_cloturee'  => 'Cette année n\'est pas clôturée.',
        ];
        Session::flash('error', $messages[$code] ?? 'Opération impossible.');
    }

    private function isDuplicate(\PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;   // code MySQL "Duplicate entry"
    }

    private function readInput(): array
    {
        return [
            'libelle'    => trim((string) ($_POST['libelle'] ?? '')),
            'date_debut' => trim((string) ($_POST['date_debut'] ?? '')),
            'date_fin'   => trim((string) ($_POST['date_fin'] ?? '')),
        ];
    }

    /** @return string[] */
    private function validate(array $d, ?int $exceptId): array
    {
        $errors = [];

        if (!preg_match('/^(\d{4})-(\d{4})$/', $d['libelle'], $m)) {
            $errors[] = 'Le libellé doit avoir la forme 2026-2027.';
        } elseif ((int) $m[2] !== (int) $m[1] + 1) {
            $errors[] = 'Les deux années du libellé doivent se suivre (exemple : 2026-2027).';
        } elseif (AnneeScolaire::libelleExists($d['libelle'], $exceptId)) {
            $errors[] = 'Une année scolaire portant ce libellé existe déjà.';
        }

        $debut = $this->parseDate($d['date_debut']);
        $fin   = $this->parseDate($d['date_fin']);
        if ($debut === null) {
            $errors[] = 'La date de début est obligatoire et doit être une date valide.';
        }
        if ($fin === null) {
            $errors[] = 'La date de fin est obligatoire et doit être une date valide.';
        }
        if ($debut !== null && $fin !== null && $fin <= $debut) {
            $errors[] = 'La date de fin doit être postérieure à la date de début.';
        }
        return $errors;
    }

    /** Accepte uniquement AAAA-MM-JJ et refuse les dates impossibles (ex. 2026-02-31). */
    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }

    /** Pré-remplit le formulaire d'ajout avec l'année qui suit la plus récente (simple suggestion modifiable). */
    private function suggestNext(): array
    {
        $values = Session::flashed('old', []);
        if ($values) {
            return $values;   // retour après une erreur de saisie : on garde ce que la personne a tapé
        }
        $latest = AnneeScolaire::latest();
        if ($latest === null || !preg_match('/^(\d{4})-(\d{4})$/', $latest['libelle'], $m)) {
            return ['libelle' => '', 'date_debut' => '', 'date_fin' => ''];
        }
        $next = function (?string $date): string {
            $d = $date !== null ? \DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10)) : false;
            return $d ? $d->modify('+1 year')->format('Y-m-d') : '';
        };
        return [
            'libelle'    => ((int) $m[1] + 1) . '-' . ((int) $m[2] + 1),
            'date_debut' => $next($latest['date_debut']),
            'date_fin'   => $next($latest['date_fin']),
        ];
    }
}