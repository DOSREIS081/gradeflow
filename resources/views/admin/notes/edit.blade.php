{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Modifier la note')

@section('content')
@php
    $etudiant = $note->etudiant;
    $nomComplet = $etudiant ? trim("{$etudiant->prenom} {$etudiant->nom}") : '—';
    $semestreCloture = (bool) $note->semestre?->is_closed;
    // Mantém o filtro do semestre ao voltar para a listagem (gerado internamente por route())
    $urlRetour = $note->semestre_id
        ? route('admin.notes.index', ['semestre_id' => $note->semestre_id])
        : route('admin.notes.index');
    $valeurDescribedBy = $errors->has('valeur') ? 'valeur-aide valeur-erreur' : 'valeur-aide';
    $observationDescribedBy = $errors->has('observation') ? 'observation-aide observation-erreur' : 'observation-aide';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier la note</h1>
    <a href="{{ $urlRetour }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Edição enviada via PUT para NoteController@update (altera apenas valeur e observation) --}}
<div class="card border-0 shadow-sm" style="max-width: 720px;">
    <div class="card-body">
        {{-- Resumo fixo do trio (étudiant, matière, semestre), que não muda na edição --}}
        <div class="bg-light border rounded p-3 mb-4 small">
            <div class="row g-2">
                <div class="col-md-4">
                    <div class="text-muted">Étudiant</div>
                    <div class="fw-semibold">{{ $nomComplet }}</div>
                    @if ($etudiant?->matricule)
                        <div class="text-muted">{{ $etudiant->matricule }}</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Matière</div>
                    <div class="fw-semibold">{{ $note->matiere?->nom ?? '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">Semestre</div>
                    <div class="fw-semibold">
                        @if ($note->semestre)
                            {{ $note->semestre->annee_scolaire }} — {{ $note->semestre->libelle }}
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Não renderiza o formulário nem o endpoint PUT se o semestre já estiver encerrado --}}
        @if ($semestreCloture)
            <div class="alert alert-warning small mb-3" role="note">
                <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>
                Ce semestre est clôturé. La note est verrouillée et ne peut plus être modifiée.
            </div>
            <a href="{{ $urlRetour }}" class="btn btn-light border">Retour à la liste</a>
        @else
            <form method="POST" action="{{ route('admin.notes.update', $note) }}">
                @csrf
                @method('PUT')

                {{-- decimal(4,2) na tabela notes: escala 0 a 20 com até 2 casas decimais --}}
                <div class="mb-3">
                    <label for="valeur" class="form-label fw-semibold">Note (/ 20)</label>
                    <input type="number"
                           id="valeur"
                           name="valeur"
                           value="{{ old('valeur', $note->valeur) }}"
                           min="0"
                           max="20"
                           step="0.01"
                           inputmode="decimal"
                           required
                           autofocus
                           aria-describedby="{{ $valeurDescribedBy }}"
                           @error('valeur') aria-invalid="true" @enderror
                           class="form-control @error('valeur') is-invalid @enderror">
                    <div id="valeur-aide" class="form-text">Valeur entre 0 et 20 (2 décimales maximum).</div>
                    @error('valeur')
                        <div id="valeur-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="observation" class="form-label fw-semibold">Observation</label>
                    <input type="text"
                           id="observation"
                           name="observation"
                           value="{{ old('observation', $note->observation) }}"
                           maxlength="255"
                           autocomplete="off"
                           placeholder="Ex : Très bon travail"
                           aria-describedby="{{ $observationDescribedBy }}"
                           @error('observation') aria-invalid="true" @enderror
                           class="form-control @error('observation') is-invalid @enderror">
                    <div id="observation-aide" class="form-text">Facultatif (255 caractères maximum).</div>
                    @error('observation')
                        <div id="observation-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                    </button>
                    <a href="{{ $urlRetour }}" class="btn btn-light border">Annuler</a>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
