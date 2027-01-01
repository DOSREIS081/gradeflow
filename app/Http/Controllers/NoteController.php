<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Semestre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NoteController extends Controller
{
    // Lista as notas com filtro opcional por semestre e paginação (protegido pelo middleware 'admin')
    public function index(Request $request): View
    {
        $semestreId = $request->integer('semestre_id') ?: null;

        $notes = Note::with(['etudiant', 'matiere.filiere', 'matiere.niveau', 'semestre'])
            ->when($semestreId, fn ($q) => $q->where('semestre_id', $semestreId))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $semestres = Semestre::orderByDesc('debut')->get();

        return view('admin.notes.index', compact('notes', 'semestres', 'semestreId'));
    }

    // Mostra o formulário de lançamento com pesquisa de estudantes (limite de 200) e semestres abertos
    public function create(Request $request): View
    {
        $recherche = trim((string) $request->query('q', ''));

        $etudiants = Etudiant::active()
            ->with(['inscriptionActuelle.filiere', 'inscriptionActuelle.niveau'])
            ->when($recherche !== '', fn ($q) => $q->where(function ($sub) use ($recherche) {
                $sub->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('matricule', 'like', "%{$recherche}%");
            }))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->limit(200)
            ->get();

        // Não filtra matérias pelo nome do aluno pesquisado
        $matieres = Matiere::active()
            ->with(['filiere', 'niveau'])
            ->orderBy('nom')
            ->get();

        $semestres = Semestre::open()
            ->orderByDesc('debut')
            ->get();

        return view('admin.notes.create', compact('etudiants', 'matieres', 'semestres', 'recherche'));
    }

    // Valida regras académicas e grava ou atualiza a nota única (aluno + matéria + semestre)
    public function store(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'etudiant_id' => ['bail', 'required', 'integer', 'exists:etudiants,id'],
            'matiere_id' => ['bail', 'required', 'integer', 'exists:matieres,id'],
            'semestre_id' => ['bail', 'required', 'integer', 'exists:semestres,id'],
        ]);

        $etudiant = Etudiant::findOrFail((int) $ids['etudiant_id']);
        $matiere = Matiere::findOrFail((int) $ids['matiere_id']);
        $semestre = Semestre::findOrFail((int) $ids['semestre_id']);

        // Bloqueia o lançamento se o semestre estiver encerrado ou o aluno/matéria inativos
        if ($semestre->is_closed) {
            throw ValidationException::withMessages([
                'semestre_id' => 'Impossible d’enregistrer une note : ce semestre est clôturé.',
            ]);
        }

        if (! $etudiant->is_active) {
            throw ValidationException::withMessages([
                'etudiant_id' => 'Cet étudiant est inactif.',
            ]);
        }

        if (! $matiere->is_active) {
            throw ValidationException::withMessages([
                'matiere_id' => 'Cette matière est inactive.',
            ]);
        }

        $this->verifierCoherenceAcademique($etudiant, $matiere, $semestre);

        $data = $this->validatedNoteData($request);

        // Respeita a chave unique(['etudiant_id', 'matiere_id', 'semestre_id']) dentro de transação
        $note = DB::transaction(function () use ($etudiant, $matiere, $semestre, $data): Note {
            $note = Note::firstOrNew([
                'etudiant_id' => $etudiant->id,
                'matiere_id' => $matiere->id,
                'semestre_id' => $semestre->id,
            ]);

            $note->fill($data)->save();

            return $note;
        });

        return redirect()
            ->route('admin.notes.index')
            ->with('success', $note->wasRecentlyCreated
                ? 'Note enregistrée avec succès.'
                : 'Note existante mise à jour.');
    }

    // Mostra o formulário de edição (bloqueia se o semestre já estiver fechado)
    public function edit(Note $note): View|RedirectResponse
    {
        $note->load(['etudiant', 'matiere', 'semestre']);

        if ($note->semestre?->is_closed) {
            return redirect()
                ->route('admin.notes.index')
                ->with('error', 'Impossible de modifier une note d’un semestre clôturé.');
        }

        return view('admin.notes.edit', compact('note'));
    }

    // Atualiza valor e observação (preserva observação existente se o campo não vier no pedido)
    public function update(Request $request, Note $note): RedirectResponse
    {
        $note->load('semestre');

        if ($note->semestre?->is_closed) {
            return redirect()
                ->route('admin.notes.index')
                ->with('error', 'Impossible de modifier une note d’un semestre clôturé.');
        }

        $data = $this->validatedNoteData($request);

        if (! $request->has('observation')) {
            unset($data['observation']);
        }

        $note->update($data);

        return redirect()
            ->route('admin.notes.index')
            ->with('success', 'Note mise à jour.');
    }

    // Apaga a nota apenas se o semestre ainda estiver aberto
    public function destroy(Note $note): RedirectResponse
    {
        $note->load('semestre');

        if ($note->semestre?->is_closed) {
            return redirect()
                ->route('admin.notes.index')
                ->with('error', 'Impossible de supprimer une note d’un semestre clôturé.');
        }

        $note->delete();

        return redirect()
            ->route('admin.notes.index')
            ->with('success', 'Note supprimée.');
    }

    // Normaliza (incluindo vírgula decimal, ex.: 14,50 -> 14.50) e valida valor e observação
    private function validatedNoteData(Request $request): array
    {
        $valeur = $request->input('valeur');

        $request->merge([
            'valeur' => is_string($valeur) ? str_replace(',', '.', trim($valeur)) : $valeur,
            'observation' => $this->normaliserObservation($request),
        ]);

        return $request->validate([
            'valeur' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:20'],
            'observation' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // Remove espaços duplicados/Unicode e converte observação vazia em null
    private function normaliserObservation(Request $request): ?string
    {
        $brut = $request->input('observation');

        if (! is_string($brut)) {
            return null;
        }

        $normalisee = preg_replace('/\s+/u', ' ', trim($brut));

        return ($normalisee ?? '') !== '' ? $normalisee : null;
    }

    // Impede lançar nota numa matéria de outra filière ou outro nível do aluno nesse ano letivo
    private function verifierCoherenceAcademique(
        Etudiant $etudiant,
        Matiere $matiere,
        Semestre $semestre
    ): void {
        $inscription = Inscription::where('etudiant_id', $etudiant->id)
            ->where('annee_scolaire', $semestre->annee_scolaire)
            ->orderByDesc('id')
            ->first();

        if (! $inscription) {
            throw ValidationException::withMessages([
                'etudiant_id' => "Cet étudiant n’est pas inscrit pour l’année scolaire {$semestre->annee_scolaire}.",
            ]);
        }

        if (
            (int) $matiere->filiere_id !== (int) $inscription->filiere_id ||
            (int) $matiere->niveau_id !== (int) $inscription->niveau_id
        ) {
            throw ValidationException::withMessages([
                'matiere_id' => 'Cette matière ne correspond pas à la filière et au niveau de cet étudiant pour cette année scolaire.',
            ]);
        }
    }
}
