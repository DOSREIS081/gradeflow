{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Notes')

@section('content')
@php
    // Verifica se existe pelo menos um semestre aberto para habilitar o botão de lançamento
    $aSemestreOuvert = $semestres->contains(fn ($semestre) => ! $semestre->is_closed);
@endphp

{{-- Cabeçalho da listagem com atalho para lançar uma nova nota --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Notes</h1>
        <p class="text-muted mb-0">Consultation, filtrage par semestre et gestion des notes enregistrées.</p>
    </div>

    @if ($aSemestreOuvert)
        <a href="{{ route('admin.notes.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Saisir une note
        </a>
    @else
        <button type="button"
                class="btn btn-outline-secondary btn-sm"
                disabled
                title="Aucun semestre ouvert pour la saisie des notes">
            <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Saisir une note
        </button>
    @endif
</div>

{{-- Filtro GET por semestre lido via $request->integer('semestre_id') no NoteController@index --}}
<form method="GET" action="{{ route('admin.notes.index') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5 col-lg-4">
                <label for="semestre_id" class="visually-hidden">Filtrer par semestre</label>
                <select id="semestre_id" name="semestre_id" class="form-select form-select-sm">
                    <option value="">Tous les semestres</option>
                    @foreach ($semestres as $semestre)
                        <option value="{{ $semestre->id }}"
                                @selected((int) ($semestreId ?? 0) === (int) $semestre->id)>
                            {{ $semestre->annee_scolaire }} — {{ $semestre->libelle }}
                            ({{ $semestre->is_closed ? 'Clôturé' : 'Ouvert' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-filter me-1" aria-hidden="true"></i>Filtrer
                </button>
                @if (filled($semestreId))
                    <a href="{{ route('admin.notes.index') }}" class="btn btn-sm btn-light border">
                        Réinitialiser
                    </a>
                @endif
            </div>
        </div>
    </div>
</form>

{{-- Tabela paginada (25 por página) com relações carregadas sem N+1 --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Liste des notes enregistrées</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Étudiant</th>
                    <th scope="col">Matière</th>
                    <th scope="col">Semestre</th>
                    <th scope="col" class="text-center">Note / 20</th>
                    <th scope="col">Observation</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notes as $note)
                    @php
                        $etudiant = $note->etudiant;
                        $nomComplet = $etudiant
                            ? trim("{$etudiant->prenom} {$etudiant->nom}")
                            : '—';
                        $matiereNom = $note->matiere?->nom ?? '—';
                        $semestreCloture = (bool) $note->semestre?->is_closed;
                        $valeur = (float) $note->valeur;
                        $messageConfirmation = "Supprimer définitivement la note de {$nomComplet} en {$matiereNom} ?";
                    @endphp

                    <tr>
                        <td>
                            @if ($etudiant)
                                <a href="{{ route('admin.etudiants.show', $etudiant) }}"
                                   class="fw-semibold text-decoration-none">
                                    {{ $nomComplet }}
                                </a>
                                <div class="text-muted small">{{ $etudiant->matricule }}</div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $matiereNom }}</div>
                            @if ($note->matiere?->filiere || $note->matiere?->niveau)
                                <div class="text-muted small">
                                    {{ $note->matiere?->filiere?->code ?? '—' }}
                                    —
                                    {{ $note->matiere?->niveau?->nom ?? '—' }}
                                </div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($note->semestre)
                                {{ $note->semestre->annee_scolaire }} — {{ $note->semestre->libelle }}
                                @if ($semestreCloture)
                                    <span class="badge bg-danger ms-1">Clôturé</span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        {{-- Destaca a verde notas >= 10 e a vermelho notas abaixo de 10 --}}
                        <td class="text-center fw-bold {{ $valeur >= 10 ? 'text-success' : 'text-danger' }}">
                            {{ number_format($valeur, 2, ',', ' ') }}
                        </td>
                        {{-- Trunca observações longas na tabela mantendo o texto completo no atributo title --}}
                        <td class="small" @if (filled($note->observation)) title="{{ $note->observation }}" @endif>
                            {{ filled($note->observation) ? \Illuminate\Support\Str::limit($note->observation, 40) : '—' }}
                        </td>
                        <td class="text-end text-nowrap">
                            {{-- Semestre fechado bloqueia edição e eliminação (espelha NoteController) --}}
                            @if (! $semestreCloture)
                                <a href="{{ route('admin.notes.edit', $note) }}"
                                   aria-label="Modifier la note de {{ $nomComplet }} en {{ $matiereNom }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                                </a>

                                <form method="POST"
                                      action="{{ route('admin.notes.destroy', $note) }}"
                                      class="d-inline"
                                      data-confirm="{{ $messageConfirmation }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Supprimer la note de {{ $nomComplet }} en {{ $matiereNom }}"
                                            class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>Supprimer
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">
                                    <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Verrouillée
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            @if (filled($semestreId))
                                <div>Aucune note enregistrée pour ce semestre.</div>
                            @else
                                <div>Aucune note enregistrée pour le moment.</div>
                                @if ($aSemestreOuvert)
                                    <a href="{{ route('admin.notes.create') }}" class="d-inline-block mt-1">
                                        Saisir la première note
                                    </a>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação Bootstrap 5 preservando ?semestre_id= via withQueryString() --}}
    @if ($notes->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $notes->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
