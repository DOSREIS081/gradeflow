<?php

namespace App\Http\Controllers;

use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Niveau;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatiereController extends Controller
{
    // Lista todas as matérias com a filière, o nível e o total de notas (evita N+1)
    public function index(): View
    {
        $matieres = Matiere::with(['filiere', 'niveau'])
            ->withCount('notes')
            ->orderBy('filiere_id')
            ->orderBy('niveau_id')
            ->orderBy('nom')
            ->get();

        return view('admin.matieres.index', compact('matieres'));
    }

    // Mostra o formulário de criação apenas com filières e níveis ativos
    public function create(): View
    {
        $filieres = Filiere::active()->orderBy('code')->get();
        $niveaux = Niveau::where('is_active', true)->orderBy('ordre')->get();

        return view('admin.matieres.create', compact('filieres', 'niveaux'));
    }

    // Valida e guarda uma nova matéria sempre ativa por padrão
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Matiere::create([
            ...$data,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.matieres.index')
            ->with('success', 'Matière ajoutée avec succès.');
    }

    // Mostra o formulário de edição (inclui registos inativos para não perder o valor atual)
    public function edit(Matiere $matiere): View
    {
        $filieres = Filiere::orderBy('code')->get();
        $niveaux = Niveau::orderBy('ordre')->get();

        return view('admin.matieres.edit', compact('matiere', 'filieres', 'niveaux'));
    }

    // Atualiza a matéria e o seu estado ativo/inativo
    public function update(Request $request, Matiere $matiere): RedirectResponse
    {
        $data = $this->validated($request, $matiere);

        // Com notas ou absences ligadas, mudar filière ou nível deixaria os registos numa turma errada
        $changeDeTurma = (int) $data['filiere_id'] !== (int) $matiere->filiere_id
            || (int) $data['niveau_id'] !== (int) $matiere->niveau_id;

        if ($changeDeTurma && $this->estUtilisee($matiere)) {
            return back()
                ->withInput()
                ->withErrors([
                    'filiere_id' => 'Impossible de changer la filière ou le niveau : des notes ou des absences sont liées à cette matière.',
                ]);
        }

        $matiere->update([
            ...$data,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.matieres.index')
            ->with('success', 'Matière mise à jour.');
    }

    // Desativa a matéria se já estiver em uso; caso contrário, apaga definitivamente
    public function destroy(Matiere $matiere): RedirectResponse
    {
        if ($this->estUtilisee($matiere)) {
            $matiere->update(['is_active' => false]);

            return redirect()
                ->route('admin.matieres.index')
                ->with('success', 'Matière désactivée (des données y sont liées).');
        }

        try {
            $matiere->delete();
        } catch (QueryException $e) {
            // 1451 = violação de chave estrangeira no MySQL (restrictOnDelete); outros erros sobem
            if (($e->errorInfo[1] ?? null) !== 1451) {
                throw $e;
            }

            $matiere->update(['is_active' => false]);

            return redirect()
                ->route('admin.matieres.index')
                ->with('success', 'Matière désactivée (des données y sont liées).');
        }

        return redirect()
            ->route('admin.matieres.index')
            ->with('success', 'Matière supprimée.');
    }

    // Uma matéria está em uso se tiver notas ou absences
    private function estUtilisee(Matiere $matiere): bool
    {
        return $matiere->notes()->exists() || $matiere->absences()->exists();
    }

    // Normaliza e valida os campos partilhados entre store() e update()
    private function validated(Request $request, ?Matiere $matiere = null): array
    {
        // /u faz o \s apanhar também espaços Unicode (ex.: espaço inquebrável vindo de copiar/colar)
        $nomNormalise = preg_replace('/\s+/u', ' ', trim((string) $request->input('nom'))) ?? '';

        $request->merge([
            'nom' => $nomNormalise,
        ]);

        return $request->validate([
            'filiere_id' => ['bail', 'required', 'integer', 'exists:filieres,id'],
            'niveau_id' => ['bail', 'required', 'integer', 'exists:niveaux,id'],
            // Garante que não existe matéria com o mesmo nome na mesma filière e nível
            'nom' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::unique('matieres', 'nom')
                    ->where(fn ($query) => $query
                        ->where('filiere_id', $request->input('filiere_id'))
                        ->where('niveau_id', $request->input('niveau_id'))
                    )
                    ->ignore($matiere?->id),
            ],
            // decimal:0,1 impede aceitar 1.25 (que o MySQL arredondaria em decimal(3,1))
            'coefficient' => ['bail', 'required', 'numeric', 'decimal:0,1', 'min:0.5', 'max:99.9'],
        ]);
    }
}