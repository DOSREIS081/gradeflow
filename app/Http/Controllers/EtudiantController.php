<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EtudiantController extends Controller
{
    // Lista estudantes com paginação, pesquisa por nome/apelido/matrícula e inscrição atual (sem N+1)
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $etudiants = Etudiant::with(['inscriptionActuelle.filiere', 'inscriptionActuelle.niveau'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('prenom', 'like', "%{$search}%")
                    ->orWhere('matricule', 'like', "%{$search}%");
            }))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate(20)
            ->withQueryString();

        return view('admin.etudiants.index', compact('etudiants', 'search'));
    }

    public function create(): View
    {
        $filieres = Filiere::active()->orderBy('code')->get();
        $niveaux = Niveau::where('is_active', true)->orderBy('ordre')->get();
        $anneeScolaire = $this->anneeScolaireCourante();

        return view('admin.etudiants.create', compact('filieres', 'niveaux', 'anneeScolaire'));
    }

    // Cria User, Etudiant e Inscription numa única transação (se algo falhar, desfaz tudo)
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            // forceCreate porque role e email_verified_at não estão em $fillable no User
            $user = User::forceCreate([
                'name' => $data['prenom'].' '.$data['nom'],
                'email' => $data['email'],
                'password' => $data['password'], // o cast 'hashed' faz o hash
                'role' => Role::Etudiant,
                'email_verified_at' => now(),
            ]);

            $etudiant = Etudiant::create([
                'user_id' => $user->id,
                'matricule' => $data['matricule'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'date_naissance' => $data['date_naissance'] ?? null,
                'sexe' => $data['sexe'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'is_active' => true,
            ]);

            Inscription::create([
                'etudiant_id' => $etudiant->id,
                'filiere_id' => $data['filiere_id'],
                'niveau_id' => $data['niveau_id'],
                'annee_scolaire' => $data['annee_scolaire'],
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.etudiants.index')
            ->with('success', 'Étudiant ajouté avec succès.');
    }

    public function show(Etudiant $etudiant): View
    {
        $etudiant->load(['user', 'inscriptions.filiere', 'inscriptions.niveau']);

        return view('admin.etudiants.show', compact('etudiant'));
    }

    public function edit(Etudiant $etudiant): View
    {
        $etudiant->load(['user', 'inscriptionActuelle']);

        $filieres = Filiere::orderBy('code')->get();
        $niveaux = Niveau::orderBy('ordre')->get();
        $anneeScolaire = $etudiant->inscriptionActuelle?->annee_scolaire ?? $this->anneeScolaireCourante();

        return view('admin.etudiants.edit', compact('etudiant', 'filieres', 'niveaux', 'anneeScolaire'));
    }

    public function update(Request $request, Etudiant $etudiant): RedirectResponse
    {
        $data = $this->validated($request, $etudiant);

        DB::transaction(function () use ($data, $request, $etudiant) {
            $etudiant->update([
                'matricule' => $data['matricule'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'date_naissance' => $data['date_naissance'] ?? null,
                'sexe' => $data['sexe'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($etudiant->user) {
                $etudiant->user->name = $data['prenom'].' '.$data['nom'];
                $etudiant->user->email = $data['email'];

                // Só altera a senha se o administrador preencheu uma nova
                if (! empty($data['password'])) {
                    $etudiant->user->password = $data['password'];
                }

                $etudiant->user->save();
            }

            $this->synchroniserInscription($etudiant, $data);
        });

        return redirect()
            ->route('admin.etudiants.index')
            ->with('success', 'Étudiant mis à jour.');
    }

    // Desativa se já tiver notas (preserva o histórico); senão apaga estudante e conta User
    public function destroy(Etudiant $etudiant): RedirectResponse
    {
        // notes tem cascadeOnDelete: apagar o estudante apagaria o histórico de notas
        // Se criar a tabela absences, acrescente: || $etudiant->absences()->exists()
        if ($etudiant->notes()->exists()) {
            $etudiant->update(['is_active' => false]);

            return redirect()
                ->route('admin.etudiants.index')
                ->with('success', 'Étudiant désactivé (des notes y sont liées).');
        }

        DB::transaction(function () use ($etudiant) {
            $user = $etudiant->user;

            $etudiant->delete(); // as inscrições são apagadas em cascata
            $user?->delete();    // remove a conta de login para não ficar órfã
        });

        return redirect()
            ->route('admin.etudiants.index')
            ->with('success', 'Étudiant supprimé.');
    }

    // Grava a inscrição do ano indicado sem desativar a atual ao corrigir um ano antigo
    private function synchroniserInscription(Etudiant $etudiant, array $data): void
    {
        $anneeMax = Inscription::where('etudiant_id', $etudiant->id)->max('annee_scolaire');

        // O formato AAAA-AAAA permite comparar anos como texto
        $estLaPlusRecente = $anneeMax === null || $data['annee_scolaire'] >= $anneeMax;

        $inscription = Inscription::firstOrNew([
            'etudiant_id' => $etudiant->id,
            'annee_scolaire' => $data['annee_scolaire'],
        ]);

        $inscription->filiere_id = $data['filiere_id'];
        $inscription->niveau_id = $data['niveau_id'];

        if ($estLaPlusRecente) {
            $inscription->is_active = true;
        } elseif (! $inscription->exists) {
            $inscription->is_active = false; // inscrição antiga nova: não vira a atual
        }

        $inscription->save();

        if ($estLaPlusRecente) {
            // Só as de anos anteriores deixam de estar ativas
            Inscription::where('etudiant_id', $etudiant->id)
                ->where('annee_scolaire', '<', $data['annee_scolaire'])
                ->update(['is_active' => false]);
        }
    }

    private function validated(Request $request, ?Etudiant $etudiant = null): array
    {
        // /u cobre espaços Unicode (ex.: espaço inquebrável vindo de copiar/colar)
        $request->merge([
            'matricule' => strtoupper(trim((string) $request->input('matricule'))),
            'nom' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nom'))) ?? '',
            'prenom' => preg_replace('/\s+/u', ' ', trim((string) $request->input('prenom'))) ?? '',
            'email' => strtolower(trim((string) $request->input('email'))),
            'annee_scolaire' => trim((string) $request->input('annee_scolaire')),
        ]);

        // Aluno já existente sem conta: o e-mail deixa de ser obrigatório
        $emailObligatoire = ! ($etudiant && ! $etudiant->user_id);

        return $request->validate([
            'matricule' => [
                'required',
                'string',
                'max:20',
                Rule::unique('etudiants', 'matricule')->ignore($etudiant?->id),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => [
                $emailObligatoire ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($etudiant?->user_id),
            ],
            // Obrigatória ao criar; ao editar, vazia mantém a senha atual
            'password' => [$etudiant ? 'nullable' : 'required', 'string', 'min:8'],
            'date_naissance' => ['nullable', 'date', 'before:today'],
            'sexe' => ['nullable', Rule::in(['M', 'F'])],
            'telephone' => ['nullable', 'string', 'max:20'],
            // Se 'filieres' tiver a coluna deleted_at, use:
            // Rule::exists('filieres', 'id')->whereNull('deleted_at')
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'niveau_id' => ['required', 'integer', 'exists:niveaux,id'],
            // 'bail' evita rodar explode() se o formato ainda não for AAAA-AAAA
            'annee_scolaire' => [
                'bail',
                'required',
                'regex:/^\d{4}-\d{4}$/',
                function (string $attribute, mixed $value, Closure $fail) {
                    [$debutAnnee, $finAnnee] = array_map('intval', explode('-', (string) $value));

                    if ($finAnnee !== $debutAnnee + 1) {
                        $fail("L'année scolaire doit être composée de deux années consécutives (ex : 2026-2027).");
                    }
                },
            ],
        ]);
    }

    // O ano letivo começa em setembro: dez/2026 => 2026-2027, mar/2027 => 2026-2027
    private function anneeScolaireCourante(): string
    {
        $debut = now()->month >= 9 ? now()->year : now()->year - 1;

        return $debut.'-'.($debut + 1);
    }
}