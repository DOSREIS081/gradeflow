<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Semestre;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user->isAdmin()) {
            return redirect()->route('etudiant.bulletin');
        }

        $semestreActuel = Semestre::current()->first()
            ?? Semestre::orderByDesc('debut')->first();
        $semestreId = $semestreActuel?->id;

        $totalEtudiants = Etudiant::active()->count();
        $totalFilieres = Filiere::active()->count();
        $totalMatieres = Matiere::active()->count();

        $moyenneGenerale = 0.0;
        $tauxReussite = 0.0;

        if ($semestreId) {
            // Alunos ativos com notas no semestre + matérias (sem N+1)
            $etudiantsAvecNotes = Etudiant::active()
                ->whereHas('notes', fn ($q) => $q->where('semestre_id', $semestreId))
                ->with([
                    'notes' => fn ($q) => $q->where('semestre_id', $semestreId)->with('matiere'),
                ])
                ->get();

            // Média ponderada de cada aluno
            $moyennes = $etudiantsAvecNotes
                ->map(function (Etudiant $etudiant) {
                    $points = 0.0;
                    $coeffs = 0.0;

                    foreach ($etudiant->notes as $note) {
                        if ($note->matiere) {
                            $coeff = (float) $note->matiere->coefficient;
                            $points += (float) $note->valeur * $coeff;
                            $coeffs += $coeff;
                        }
                    }

                    return $coeffs > 0 ? $points / $coeffs : null;
                })
                ->filter(fn ($m) => $m !== null);

            if ($moyennes->isNotEmpty()) {
                $moyenneGenerale = round($moyennes->avg(), 2);
                $tauxReussite = round(
                    ($moyennes->filter(fn ($m) => $m >= 10)->count() / $moyennes->count()) * 100,
                    1
                );
            }
        }

        return view('admin.dashboard', compact(
            'totalEtudiants',
            'totalFilieres',
            'totalMatieres',
            'moyenneGenerale',
            'tauxReussite',
            'semestreActuel'
        ));
    }
}