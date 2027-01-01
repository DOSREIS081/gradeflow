{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Semestres')

@section('content')
{{-- Cabeçalho da listagem com botão para criar um novo semestre --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Semestres</h1>
        <p class="text-muted mb-0">Gestion des années scolaires, des périodes et de leur clôture.</p>
    </div>

    <a href="{{ route('admin.semestres.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Nouveau semestre
    </a>
</div>

{{-- Tabela ordenada por annee_scolaire (desc) e libelle (S1, S2) no SemestreController@index --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Liste des semestres et périodes scolaires</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Année scolaire</th>
                    <th scope="col">Semestre</th>
                    <th scope="col">Début</th>
                    <th scope="col">Fin</th>
                    <th scope="col" class="text-center">Notes</th>
                    <th scope="col" class="text-center">Statut</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($semestres as $semestre)
                    {{-- Semestres com notas ligadas não podem ser apagados (restrictOnDelete no MySQL) --}}
                    @php
                        $contientNotes = $semestre->notes_count > 0;
                        $periodeLabel = "{$semestre->annee_scolaire} — {$semestre->libelle}";
                        $messageConfirmation = "Supprimer définitivement le semestre {$periodeLabel} ?";

                        // debut e fin têm cast 'date' (Carbon); between() inclui os dois extremos
                        $enCours = today()->between($semestre->debut, $semestre->fin);
                        $termineNonCloture = $semestre->fin->isPast() && ! $enCours && ! $semestre->is_closed;
                    @endphp

                    <tr>
                        <td class="fw-semibold">{{ $semestre->annee_scolaire }}</td>
                        <td>{{ $semestre->libelle }}</td>
                        <td>{{ $semestre->debut->format('d/m/Y') }}</td>
                        <td>{{ $semestre->fin->format('d/m/Y') }}</td>
                        {{-- Total carregado via withCount('notes') no SemestreController@index --}}
                        <td class="text-center">{{ $semestre->notes_count }}</td>
                        <td class="text-center">
                            @if ($semestre->is_closed)
                                <span class="badge bg-danger">Clôturé</span>
                            @else
                                <span class="badge bg-success">Ouvert</span>
                            @endif

                            @if ($enCours)
                                <span class="badge bg-primary">En cours</span>
                            @elseif ($termineNonCloture)
                                <span class="badge bg-warning text-dark"
                                      title="La période est terminée mais n'est pas encore clôturée">
                                    À clôturer
                                </span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.semestres.edit', $semestre) }}"
                               aria-label="Modifier le semestre {{ $periodeLabel }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                            </a>

                            {{-- Só mostra o botão de apagar quando o semestre ainda não tem notas --}}
                            @if (! $contientNotes)
                                <form method="POST"
                                      action="{{ route('admin.semestres.destroy', $semestre) }}"
                                      class="d-inline"
                                      data-confirm="{{ $messageConfirmation }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Supprimer le semestre {{ $periodeLabel }}"
                                            class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>Supprimer
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <div>Aucun semestre enregistré pour le moment.</div>
                            <a href="{{ route('admin.semestres.create') }}" class="d-inline-block mt-1">
                                Créer le premier semestre
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
