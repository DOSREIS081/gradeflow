{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Étudiants')

@section('content')
@php
    $recherche = $search ?? '';
@endphp

{{-- Cabeçalho da listagem com botão para inscrever um novo estudante --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Étudiants</h1>
        <p class="text-muted mb-0">Gestion des dossiers étudiants, des comptes d'accès et des inscriptions.</p>
    </div>

    <a href="{{ route('admin.etudiants.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>Nouvel étudiant
    </a>
</div>

{{-- Pesquisa GET com parâmetro ?q= lido por $request->query('q') no EtudiantController@index --}}
<form method="GET" action="{{ route('admin.etudiants.index') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-5">
                <label for="q" class="visually-hidden">Rechercher un étudiant</label>
                <input type="search"
                       id="q"
                       name="q"
                       value="{{ $recherche }}"
                       placeholder="Rechercher par nom, prénom ou matricule..."
                       class="form-control form-control-sm">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Rechercher
                </button>
                @if (filled($recherche))
                    <a href="{{ route('admin.etudiants.index') }}" class="btn btn-sm btn-light border">
                        Réinitialiser
                    </a>
                @endif
            </div>
        </div>
    </div>
</form>

{{-- Tabela paginada (20 por página) com inscrição atual carregada sem N+1 --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Liste des étudiants inscrits</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Matricule</th>
                    <th scope="col">Nom complet</th>
                    <th scope="col">Filière</th>
                    <th scope="col">Niveau</th>
                    <th scope="col">Année</th>
                    <th scope="col" class="text-center">Statut</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($etudiants as $etudiant)
                    @php
                        $inscription = $etudiant->inscriptionActuelle;
                        $nomComplet = trim("{$etudiant->prenom} {$etudiant->nom}");
                        // Usa notes_count se vier via withCount('notes'); senão consulta diretamente
                        $notesCount = (int) ($etudiant->notes_count ?? $etudiant->notes()->count());
                        $enUsage = $notesCount > 0;
                        $actionLabel = $enUsage ? 'Désactiver' : 'Supprimer';
                        // text-dark corrige o baixo contraste do amarelo claro de btn-outline-warning sobre branco
                        $actionClass = $enUsage ? 'btn-outline-warning text-dark' : 'btn-outline-danger';
                        $actionIcon = $enUsage ? 'fa-ban' : 'fa-trash';
                        $messageConfirmation = ($enUsage ? 'Désactiver' : 'Supprimer définitivement')
                            ." l'étudiant {$nomComplet} ({$etudiant->matricule}) ?";
                    @endphp

                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $etudiant->matricule }}</td>
                        <td>{{ $nomComplet }}</td>
                        <td>
                            @if ($inscription?->filiere)
                                {{ $inscription->filiere->code }} — {{ $inscription->filiere->nom }}
                                @if (! $inscription->filiere->is_active)
                                    <span class="text-muted small">(inactive)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($inscription?->niveau)
                                {{ $inscription->niveau->nom }}
                                @if (! $inscription->niveau->is_active)
                                    <span class="text-muted small">(inactif)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $inscription?->annee_scolaire ?? '—' }}</td>
                        <td class="text-center">
                            @if ($etudiant->is_active)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-secondary">Inactif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            {{-- Ficha detalhada com histórico de inscrições (admin.etudiants.show) --}}
                            <a href="{{ route('admin.etudiants.show', $etudiant) }}"
                               aria-label="Voir le dossier de {{ $nomComplet }}"
                               class="btn btn-sm btn-outline-secondary">
                                <i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Dossier
                            </a>

                            <a href="{{ route('admin.etudiants.edit', $etudiant) }}"
                               aria-label="Modifier l'étudiant {{ $nomComplet }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                            </a>

                            {{-- Se já está inativo e tem notas ligadas, esconde o botão (reativar faz-se em Modifier) --}}
                            @if (! ($enUsage && ! $etudiant->is_active))
                                <form method="POST"
                                      action="{{ route('admin.etudiants.destroy', $etudiant) }}"
                                      class="d-inline"
                                      data-confirm="{{ $messageConfirmation }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="{{ $actionLabel }} l'étudiant {{ $nomComplet }}"
                                            class="btn btn-sm {{ $actionClass }}">
                                        <i class="fa-solid {{ $actionIcon }} me-1" aria-hidden="true"></i>{{ $actionLabel }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            @if (filled($recherche))
                                <div>Aucun étudiant ne correspond à « {{ $recherche }} ».</div>
                            @else
                                <div>Aucun étudiant enregistré pour le moment.</div>
                                <a href="{{ route('admin.etudiants.create') }}" class="d-inline-block mt-1">
                                    Inscrire le premier étudiant
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação Bootstrap 5 mantendo o filtro ?q= via withQueryString() --}}
    @if ($etudiants->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $etudiants->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
