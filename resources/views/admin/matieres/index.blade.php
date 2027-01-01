{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Matières')

@section('content')
{{-- Cabeçalho da listagem com botão para criar uma nova matéria --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Matières</h1>
        <p class="text-muted mb-0">Gestion des matières, de leur filière, niveau et coefficient.</p>
    </div>

    <a href="{{ route('admin.matieres.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Nouvelle matière
    </a>
</div>

{{-- Tabela ordenada por filiere_id, niveau_id e nom no MatiereController@index --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Liste des matières enseignées</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Matière</th>
                    <th scope="col">Filière</th>
                    <th scope="col">Niveau</th>
                    <th scope="col" class="text-center">Coefficient</th>
                    <th scope="col" class="text-center">Notes</th>
                    <th scope="col" class="text-center">Statut</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matieres as $matiere)
                    {{-- Com notas ligadas, o controller desativa (is_active = false) em vez de apagar --}}
                    @php
                        $enUsage = $matiere->notes_count > 0;
                        $actionLabel = $enUsage ? 'Désactiver' : 'Supprimer';
                        // text-dark corrige o baixo contraste do amarelo claro de btn-outline-warning sobre branco
                        $actionClass = $enUsage ? 'btn-outline-warning text-dark' : 'btn-outline-danger';
                        $actionIcon = $enUsage ? 'fa-ban' : 'fa-trash';
                        $messageConfirmation = ($enUsage ? 'Désactiver' : 'Supprimer définitivement')
                            .' la matière '.$matiere->nom.' ?';
                    @endphp

                    <tr>
                        <td class="fw-semibold">{{ $matiere->nom }}</td>
                        <td>
                            @if ($matiere->filiere)
                                {{ $matiere->filiere->code }} — {{ $matiere->filiere->nom }}
                                @if (! $matiere->filiere->is_active)
                                    <span class="text-muted small">(inactive)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($matiere->niveau)
                                {{ $matiere->niveau->nom }}
                                @if (! $matiere->niveau->is_active)
                                    <span class="text-muted small">(inactif)</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        {{-- decimal:1 no model Matiere: formata sempre com uma casa decimal --}}
                        <td class="text-center">{{ number_format((float) $matiere->coefficient, 1, ',', ' ') }}</td>
                        {{-- Total carregado via withCount('notes') no MatiereController@index --}}
                        <td class="text-center">{{ $matiere->notes_count }}</td>
                        <td class="text-center">
                            @if ($matiere->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.matieres.edit', $matiere) }}"
                               aria-label="Modifier la matière {{ $matiere->nom }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                            </a>

                            {{-- Se já está inativa e em uso, esconde o botão (reativar faz-se em Modifier) --}}
                            @if (! ($enUsage && ! $matiere->is_active))
                                <form method="POST"
                                      action="{{ route('admin.matieres.destroy', $matiere) }}"
                                      class="d-inline"
                                      data-confirm="{{ $messageConfirmation }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="{{ $actionLabel }} la matière {{ $matiere->nom }}"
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
                            <div>Aucune matière enregistrée pour le moment.</div>
                            <a href="{{ route('admin.matieres.create') }}" class="d-inline-block mt-1">
                                Créer la première matière
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
