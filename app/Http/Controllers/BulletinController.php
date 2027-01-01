<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Semestre;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BulletinController extends Controller
{
    // Área privada do estudante autenticado (usa sempre a relação do utilizador, nunca um ID no URL)
    public function monBulletin(Request $request): View
    {
        $etudiant = $request->user()?->etudiant;

        abort_unless($etudiant, 403, 'Aucun dossier étudiant associé à ce compte.');

        $semestres = $this->semestresConsultables();

        $semestreSelectionne = $this->resoudreSemestre(
            $semestres,
            $request->integer('semestre_id') ?: null
        );

        $donnees = $this->chargerDonneesBulletin($etudiant, $semestreSelectionne);

        return view('etudiant.bulletin', [
            ...$donnees,
            'etudiant' => $etudiant,
            'semestres' => $semestres,
            'semestreSelectionne' => $semestreSelectionne,
        ]);
    }

    // Gera e descarrega o boletim oficial em PDF (Admin ou o próprio Estudante)
    public function telechargerPdf(Request $request, Etudiant $etudiant): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        // Compara por is() para impedir que um estudante baixe o boletim de outro colega
        if (! $user->isAdmin()) {
            abort_unless(
                $user->etudiant?->is($etudiant),
                403,
                'Accès non autorisé à ce bulletin.'
            );
        }

        $semestreSelectionne = $this->resoudreSemestre(
            $this->semestresConsultables($user->isAdmin()),
            $request->integer('semestre_id') ?: null
        );

        $donnees = $this->chargerDonneesBulletin($etudiant, $semestreSelectionne);

        $pdf = Pdf::loadView('pdf.bulletin', [
            ...$donnees,
            'etudiant' => $etudiant,
            'semestre' => $semestreSelectionne,
        ])->setPaper('a4', 'portrait');

        // ?: trata string vazia quando todos os caracteres são removidos pelo regex
        $matricule = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $etudiant->matricule) ?: 'etudiant';
        $periode = $semestreSelectionne
            ? Str::slug($semestreSelectionne->annee_scolaire.'_'.$semestreSelectionne->libelle, '_')
            : 'annuel';

        return $pdf->download("Bulletin_{$matricule}_{$periode}.pdf");
    }

    // Estudantes veem apenas semestres já iniciados; administradores podem consultar todos
    private function semestresConsultables(bool $inclureFuturs = false): Collection
    {
        return Semestre::query()
            ->when(! $inclureFuturs, fn ($q) => $q->where('debut', '<=', now()))
            ->orderByDesc('debut')
            ->get();
    }

    // Escolhe o semestre pedido; caso contrário, o semestre atual ou o mais recente
    private function resoudreSemestre(Collection $semestres, ?int $id): ?Semestre
    {
        if ($id && ($choisi = $semestres->firstWhere('id', $id))) {
            return $choisi;
        }

        $courant = Semestre::current();

        return ($courant instanceof Semestre ? $courant : $courant->first())
            ?? $semestres->first();
    }

    // Reúne inscrição do ano certo, notas ordenadas, média ponderada (float|null) e menção
    private function chargerDonneesBulletin(Etudiant $etudiant, ?Semestre $semestre): array
    {
        $inscription = $semestre
            ? Inscription::with(['filiere', 'niveau'])
                ->where('etudiant_id', $etudiant->id)
                ->where('annee_scolaire', $semestre->annee_scolaire)
                ->orderByDesc('id')
                ->first()
            : $etudiant->inscriptionActuelle()->with(['filiere', 'niveau'])->first();

        $notes = $etudiant->notes()
            ->with('matiere')
            ->when($semestre, fn ($q) => $q->where('semestre_id', $semestre->id))
            ->get()
            ->sortBy(fn ($note) => $note->matiere?->nom ?? '')
            ->values();

        $totalPoints = 0.0;
        $totalCoeffs = 0.0;
        $notesSansCoefficient = 0;

        foreach ($notes as $note) {
            $coeff = (float) ($note->matiere?->coefficient ?? 0);

            if ($coeff <= 0) {
                $notesSansCoefficient++;

                continue;
            }

            // Garante que a nota usada no cálculo fica dentro da escala 0–20
            $totalPoints += max(0.0, min(20.0, (float) $note->valeur)) * $coeff;
            $totalCoeffs += $coeff;
        }

        // null distingue "sem média calculável" de uma média real igual a 0.00
        $moyenne = $totalCoeffs > 0 ? round($totalPoints / $totalCoeffs, 2) : null;

        $mention = match (true) {
            $notes->isEmpty() => 'Aucune note',
            $moyenne === null => 'Coefficients manquants',
            $moyenne >= 16 => 'Très Bien (Admis)',
            $moyenne >= 14 => 'Bien (Admis)',
            $moyenne >= 12 => 'Assez Bien (Admis)',
            $moyenne >= 10 => 'Passable (Admis)',
            $moyenne >= 8 => 'Rattrapage',
            default => 'Ajourné',
        };

        return compact(
            'inscription',
            'notes',
            'totalCoeffs',
            'notesSansCoefficient',
            'moyenne',
            'mention'
        );
    }
}