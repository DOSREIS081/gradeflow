{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', "Dossier de {$etudiant->prenom} {$etudiant->nom}")

@section('content')
@php
    $nomComplet = trim("{$etudiant->prenom} {$etudiant->nom}");
    $sexeLabel = match ($etudiant->sexe) {
        'M' => 'Masculin (M)',
        'F' => 'Féminin (F)',
        default => '—',
    };
    // Ordena do ano letivo mais recente para o mais antigo (EtudiantController@show não ordena a relação)
    $inscriptions = $etudiant->inscriptions
        ->sortByDesc(fn ($item) => sprintf('%s-%010d', $item->annee_scolaire, $item->id))
        ->values();
@endphp

{{-- Cabeçalho com estado do estudante e ações rápidas --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">{{ $nomComplet }}</h1>
        <p class="text-muted mb-0">
            Matricule : <strong>{{ $etudiant->matricule }}</strong>
            @if ($etudiant->is_active)
                <span class="badge bg-success ms-2">Actif</span>
            @else
                <span class="badge bg-secondary ms-2">Inactif</span>
            @endif
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('bulletin.pdf', $etudiant) }}" class="btn btn-outline-success btn-sm">
            <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>Bulletin PDF
        </a>

        <a href="{{ route('admin.etudiants.edit', $etudiant) }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
        </a>

        <a href="{{ route('admin.etudiants.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
        </a>
    </div>
</div>

{{-- Dados pessoais e conta de ligação carregada via $etudiant->load('user') --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold py-3">Informations personnelles</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Adresse e-mail</div>
                <div class="fw-semibold">
                    @if ($etudiant->user?->email)
                        {{ $etudiant->user->email }}
                    @else
                        <span class="text-muted">Aucun compte associé</span>
                    @endif
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Date de naissance</div>
                <div class="fw-semibold">{{ $etudiant->date_naissance?->format('d/m/Y') ?? '—' }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-muted small">Sexe</div>
                <div class="fw-semibold">{{ $sexeLabel }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Téléphone</div>
                <div class="fw-semibold">{{ $etudiant->telephone ?: '—' }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Histórico de inscrições carregado via $etudiant->load(['inscriptions.filiere', 'inscriptions.niveau']) --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold py-3">Historique des inscriptions</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Historique des inscriptions de {{ $nomComplet }}</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Année scolaire</th>
                    <th scope="col">Filière</th>
                    <th scope="col">Niveau</th>
                    <th scope="col" class="text-center">Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inscriptions as $inscription)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $inscription->annee_scolaire }}</td>
                        <td>
                            @if ($inscription->filiere)
                                {{ $inscription->filiere->code }} — {{ $inscription->filiere->nom }}
                                @if (! $inscription->filiere->is_active)
                                    <span class="text-muted small">(inactive)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($inscription->niveau)
                                {{ $inscription->niveau->nom }}
                                @if (! $inscription->niveau->is_active)
                                    <span class="text-muted small">(inactif)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($inscription->is_active)
                                <span class="badge bg-success">Actuelle</span>
                            @else
                                <span class="badge bg-secondary">Archivée</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            Aucune inscription enregistrée pour cet étudiant.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
