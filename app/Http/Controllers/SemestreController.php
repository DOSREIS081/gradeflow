<?php

namespace App\Http\Controllers;

use App\Models\Semestre;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemestreController extends Controller
{
    // Lista todos os semestres com o total de notas associadas
    public function index(): View
    {
        $semestres = Semestre::withCount('notes')
            ->orderByDesc('annee_scolaire')
            ->orderBy('libelle')
            ->get();

        return view('admin.semestres.index', compact('semestres'));
    }

    // Mostra o formulário para criar um novo semestre
    public function create(): View
    {
        return view('admin.semestres.create');
    }

    // Guarda o semestre; o evento saving() do model valida sobreposição de datas
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Semestre::create($data);

        return redirect()
            ->route('admin.semestres.index')
            ->with('success', 'Semestre créé avec succès.');
    }

    // Mostra o formulário de edição de um semestre existente
    public function edit(Semestre $semestre): View
    {
        return view('admin.semestres.edit', compact('semestre'));
    }

    // Atualiza os dados e o estado de fecho (is_closed) num único UPDATE
    public function update(Request $request, Semestre $semestre): RedirectResponse
    {
        $data = $this->validated($request, $semestre);

        // is_closed não está em $fillable no model Semestre, por isso atribuímos diretamente
        $semestre->fill($data);
        $semestre->is_closed = $request->boolean('is_closed');
        $semestre->save();

        return redirect()
            ->route('admin.semestres.index')
            ->with('success', 'Semestre mis à jour.');
    }

    // Impede apagar semestres que já tenham notas ligadas
    public function destroy(Semestre $semestre): RedirectResponse
    {
        if ($semestre->notes()->exists()) {
            return redirect()
                ->route('admin.semestres.index')
                ->with('error', 'Impossible de supprimer un semestre contenant des notes.');
        }

        try {
            $semestre->delete();
        } catch (QueryException $e) {
            // 1451 = violação de chave estrangeira no MySQL (restrictOnDelete); outros erros sobem
            if (($e->errorInfo[1] ?? null) !== 1451) {
                throw $e;
            }

            return redirect()
                ->route('admin.semestres.index')
                ->with('error', 'Impossible de supprimer un semestre contenant des notes.');
        }

        return redirect()
            ->route('admin.semestres.index')
            ->with('success', 'Semestre supprimé.');
    }

    // Normaliza e valida os campos partilhados entre store() e update()
    private function validated(Request $request, ?Semestre $semestre = null): array
    {
        // Limpa espaços e uniformiza S1/S2 antes da regra unique
        $annee = trim((string) $request->input('annee_scolaire'));
        $libelle = strtoupper(trim((string) $request->input('libelle')));

        $request->merge([
            'annee_scolaire' => $annee,
            'libelle' => $libelle,
        ]);

        return $request->validate([
            // 'bail' para a validação assim que regex falhar, evitando explode() inválido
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
            // Garante que não existem dois S1 ou dois S2 no mesmo ano letivo
            'libelle' => [
                'required',
                Rule::in(['S1', 'S2']),
                Rule::unique('semestres', 'libelle')
                    ->where(fn ($query) => $query->where('annee_scolaire', $annee))
                    ->ignore($semestre?->id),
            ],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:debut'],
        ]);
    }
}
