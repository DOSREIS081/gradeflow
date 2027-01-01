{{-- Herda o layout principal (para estudantes exibe a barra superior simples) --}}
@extends('layouts.gradeflow')

@section('title', 'Mon bulletin')

@section('content')
@php
    $nomComplet = trim("{$etudiant->prenom} {$etudiant->nom}");
    // Define a cor do selo conforme a média ponderada (null quando ainda não há média calculável)
    $badgeMention = match (true) {
        $moyenne === null => 'bg-secondary',
        $moyenne >= 14 => 'bg-success',
        $moyenne >= 10 => 'bg-primary',
        default => 'bg-danger',
    };
    $qtdSemCoeff = (int) ($notesSansCoefficient ?? 0);

    // Soma os pontos pondérés apenas das notas com coeficiente válido (espelha BulletinController)
    $totalPoints = $notes->reduce(function (float $carry, $note): float {
        $coeff = (float) ($note->matiere?->coefficient ?? 0);

        if ($coeff <= 0) {
            return $carry;
        }

        $valeur = max(0.0, min(20.0, (float) $note->valeur));

        return $carry + ($valeur * $coeff);
    }, 0.0);
@endphp

{{-- Cabeçalho com nome do estudante, matrícula e botão de download do PDF --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Mon bulletin de notes</h1>
        <p class="text-muted mb-0">
            <strong>{{ $nomComplet }}</strong>
            — Matricule : <strong>{{ $etudiant->matricule }}</strong>
        </p>
    </div>

    {{-- A autorização (próprio estudante ou admin) é imposta no servidor por BulletinController@telechargerPdf --}}
    @if ($semestreSelectionne)
        <a href="{{ route('bulletin.pdf', ['etudiant' => $etudiant->id, 'semestre_id' => $semestreSelectionne->id]) }}"
           class="btn btn-success btn-sm">
            <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>Télécharger en PDF
        </a>
    @endif
</div>

{{-- Seletor GET de semestre consultável (apenas semestres já iniciados) --}}
@if ($semestres->isNotEmpty())
    <form method="GET" action="{{ route('etudiant.bulletin') }}" class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-5 col-lg-4">
                    <label for="semestre_id" class="visually-hidden">Choisir un semestre</label>
                    <select id="semestre_id" name="semestre_id" class="form-select form-select-sm">
                        @foreach ($semestres as $semestre)
                            <option value="{{ $semestre->id }}"
                                    @selected((int) $semestreSelectionne?->id === (int) $semestre->id)>
                                {{ $semestre->annee_scolaire }} — {{ $semestre->libelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Afficher
                    </button>
                </div>
            </div>
        </div>
    </form>
@endif

{{-- Três cartões de resumo: inscrição do ano do semestre, média ponderada e menção --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Filière et niveau</div>
                @if ($inscription)
                    <div class="fw-bold">
                        {{ $inscription->filiere?->code ?? '—' }} — {{ $inscription->filiere?->nom ?? '—' }}
                    </div>
                    <div class="text-muted small">
                        {{ $inscription->niveau?->nom ?? '—' }} ({{ $inscription->annee_scolaire }})
                    </div>
                @else
                    <div class="fw-semibold text-muted">Non renseigné</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Moyenne générale pondérée</div>
                <div class="fs-3 fw-bold {{ $moyenne === null ? 'text-muted' : ($moyenne >= 10 ? 'text-success' : 'text-danger') }}">
                    @if ($moyenne !== null)
                        {{ number_format($moyenne, 2, ',', ' ') }}
                        <span class="fs-6 fw-normal text-muted">/ 20</span>
                    @else
                        —
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Résultat / Mention</div>
                <div class="mt-1">
                    <span class="badge {{ $badgeMention }} fs-6">{{ $mention }}</span>
                </div>
                <div class="text-muted small mt-2">
                    Total coefficients : {{ number_format((float) $totalCoeffs, 1, ',', ' ') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Avisa se alguma nota ficou fora da média por falta de coeficiente válido --}}
@if ($qtdSemCoeff > 0)
    <div class="alert alert-warning small" role="note">
        <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
        {{ $qtdSemCoeff }} {{ $qtdSemCoeff > 1 ? 'notes' : 'note' }} sans coefficient valide
        {{ $qtdSemCoeff > 1 ? "n'ont" : "n'a" }} pas été {{ $qtdSemCoeff > 1 ? 'incluses' : 'incluse' }}
        dans le calcul de la moyenne.
    </div>
@endif

{{-- Tabela detalhada das notas do semestre selecionado --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold py-3">
        Détail des notes
        @if ($semestreSelectionne)
            — {{ $semestreSelectionne->annee_scolaire }} ({{ $semestreSelectionne->libelle }})
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Détail des notes du semestre</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Matière</th>
                    <th scope="col" class="text-end text-nowrap">Coefficient</th>
                    <th scope="col" class="text-end text-nowrap">Note / 20</th>
                    <th scope="col" class="text-end text-nowrap">Points pondérés</th>
                    <th scope="col">Observation</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notes as $note)
                    @php
                        $coeff = (float) ($note->matiere?->coefficient ?? 0);
                        // Limita a 0–20 tal como no cálculo oficial do BulletinController
                        $valeur = max(0.0, min(20.0, (float) $note->valeur));
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $note->matiere?->nom ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            {{ $coeff > 0 ? number_format($coeff, 1, ',', ' ') : '—' }}
                        </td>
                        <td class="text-end text-nowrap fw-bold {{ $valeur >= 10 ? 'text-success' : 'text-danger' }}">
                            {{ number_format($valeur, 2, ',', ' ') }}
                        </td>
                        <td class="text-end text-nowrap">
                            {{ $coeff > 0 ? number_format($valeur * $coeff, 2, ',', ' ') : '—' }}
                        </td>
                        <td class="small">{{ $note->observation ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Aucune note publiée pour ce semestre.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($notes->isNotEmpty() && $moyenne !== null)
                <tfoot class="table-light">
                    <tr>
                        <th scope="row">Moyenne générale pondérée</th>
                        <td class="text-end text-nowrap fw-semibold">
                            {{ number_format((float) $totalCoeffs, 1, ',', ' ') }}
                        </td>
                        <td class="text-end text-nowrap fw-bold {{ $moyenne >= 10 ? 'text-success' : 'text-danger' }}">
                            {{ number_format($moyenne, 2, ',', ' ') }}
                        </td>
                        <td class="text-end text-nowrap fw-semibold">
                            {{ number_format($totalPoints, 2, ',', ' ') }}
                        </td>
                        <td><span class="badge {{ $badgeMention }}">{{ $mention }}</span></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
