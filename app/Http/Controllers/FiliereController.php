<?php

namespace App\Http\Controllers;

use App\Models\Filiere;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FiliereController extends Controller
{
    public function index(): View
    {
        $filieres = Filiere::withCount(['matieres', 'inscriptions'])
            ->orderBy('code')
            ->get();

        return view('admin.filieres.index', compact('filieres'));
    }

    public function create(): View
    {
        return view('admin.filieres.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Filiere::create([
            ...$data,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.filieres.index')
            ->with('success', 'Filière ajoutée avec succès.');
    }

    public function edit(Filiere $filiere): View
    {
        return view('admin.filieres.edit', compact('filiere'));
    }

    public function update(Request $request, Filiere $filiere): RedirectResponse
    {
        $data = $this->validated($request, $filiere);

        $filiere->update([
            ...$data,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.filieres.index')
            ->with('success', 'Filière mise à jour.');
    }

    public function destroy(Filiere $filiere): RedirectResponse
    {
        if ($filiere->inscriptions()->exists() || $filiere->matieres()->exists()) {
            $filiere->update(['is_active' => false]);

            return redirect()
                ->route('admin.filieres.index')
                ->with('success', 'Filière désactivée (des données y sont liées).');
        }

        try {
            $filiere->delete();
        } catch (QueryException) {
            $filiere->update(['is_active' => false]);

            return redirect()
                ->route('admin.filieres.index')
                ->with('success', 'Filière désactivée (des données y sont liées).');
        }

        return redirect()
            ->route('admin.filieres.index')
            ->with('success', 'Filière supprimée.');
    }

    private function validated(Request $request, ?Filiere $filiere = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'nom' => trim((string) $request->input('nom')),
        ]);

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('filieres', 'code')->ignore($filiere?->id),
            ],
            'nom' => ['required', 'string', 'max:255'],
        ]);
    }
}
