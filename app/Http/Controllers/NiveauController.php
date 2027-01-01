<?php

namespace App\Http\Controllers;

use App\Models\Niveau;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NiveauController extends Controller
{
    public function index(): View
    {
        $niveaux = Niveau::withCount(['matieres', 'inscriptions'])
            ->orderBy('ordre')
            ->orderBy('nom')
            ->get();

        return view('admin.niveaux.index', compact('niveaux'));
    }

    public function create(): View
    {
        $prochainOrdre = min(((int) Niveau::max('ordre')) + 1, 255);

        return view('admin.niveaux.create', compact('prochainOrdre'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Niveau::create([
            ...$data,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.niveaux.index')
            ->with('success', 'Niveau ajouté avec succès.');
    }

    public function edit(Niveau $niveau): View
    {
        return view('admin.niveaux.edit', compact('niveau'));
    }

    public function update(Request $request, Niveau $niveau): RedirectResponse
    {
        $data = $this->validated($request, $niveau);

        $niveau->update([
            ...$data,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.niveaux.index')
            ->with('success', 'Niveau mis à jour.');
    }

    public function destroy(Niveau $niveau): RedirectResponse
    {
        if ($niveau->inscriptions()->exists() || $niveau->matieres()->exists()) {
            $niveau->update(['is_active' => false]);

            return redirect()
                ->route('admin.niveaux.index')
                ->with('success', 'Niveau désactivé (des données y sont liées).');
        }

        try {
            $niveau->delete();
        } catch (QueryException) {
            $niveau->update(['is_active' => false]);

            return redirect()
                ->route('admin.niveaux.index')
                ->with('success', 'Niveau désactivé (des données y sont liées).');
        }

        return redirect()
            ->route('admin.niveaux.index')
            ->with('success', 'Niveau supprimé.');
    }

    private function validated(Request $request, ?Niveau $niveau = null): array
    {
        $nomNormalise = preg_replace('/\s+/', ' ', trim((string) $request->input('nom'))) ?? '';

        $request->merge([
            'nom' => $nomNormalise,
        ]);

        return $request->validate([
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('niveaux', 'nom')->ignore($niveau?->id),
            ],
            'ordre' => ['required', 'integer', 'min:1', 'max:255'],
        ]);
    }
}
