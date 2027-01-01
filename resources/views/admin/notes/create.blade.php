{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Saisir une note')

@section('content')
@php
    $preRequisManquants = $etudiants->isEmpty() || $matieres->isEmpty() || $semestres->isEmpty();
    // Pré-seleciona automaticamente quando existe apenas um semestre aberto
    $semestreParDefaut = $semestres->count() === 1 ? $semestres->first()->id : null;
    $etudiantDescribedBy = collect([
        $etudiants->count() >= 200 ? 'etudiant-limite' : null,
        $errors->has('etudiant_id') ? 'etudiant-erreur' : null,
    ])->filter()->implode(' ');
    $valeurDescribedBy = $errors->has('valeur') ? 'valeur-aide valeur-erreur' : 'valeur-aide';
    $observationDescribedBy = $errors->has('observation') ? 'observation-aide observation-erreur' : 'observation-aide';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Saisir une note</h1>
    <a href="{{ route('admin.notes.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Pesquisa GET (?q=) para filtrar a lista de estudantes (limite de 200 no NoteController@create) --}}
<form method="GET"
      action="{{ route('admin.notes.create') }}"
      class="card border-0 shadow-sm mb-3"
      style="max-width: 720px;">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-sm-8">
                <label for="q" class="visually-hidden">Filtrer les étudiants</label>
                <input type="search"
                       id="q"
                       name="q"
                       value="{{ $recherche ?? '' }}"
                       placeholder="Filtrer les étudiants par nom, prénom ou matricule..."
                       class="form-control form-control-sm">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Filtrer
                </button>
                @if (filled($recherche ?? null))
                    <a href="{{ route('admin.notes.create') }}" class="btn btn-sm btn-light border">
                        Réinitialiser
                    </a>
                @endif
            </div>
        </div>
        <div class="form-text mt-1">
            Filtrez d'abord l'étudiant avant de remplir les autres champs ci-dessous.
        </div>
    </div>
</form>

{{-- Formulário enviado via POST para NoteController@store (cria ou atualiza a nota única) --}}
<div class="card border-0 shadow-sm" style="max-width: 720px;">
    <div class="card-body">
        @if ($preRequisManquants)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Un étudiant actif, une matière active et un semestre ouvert sont nécessaires pour saisir une note.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.notes.store') }}">
            @csrf

            <fieldset @disabled($preRequisManquants)>
                {{-- Lista apenas estudantes ativos; mostra filière e nível atuais para facilitar a escolha --}}
                <div class="mb-3">
                    <label for="etudiant_id" class="form-label fw-semibold">Étudiant</label>
                    <select id="etudiant_id"
                            name="etudiant_id"
                            required
                            @if ($etudiantDescribedBy !== '') aria-describedby="{{ $etudiantDescribedBy }}" @endif
                            @error('etudiant_id') aria-invalid="true" @enderror
                            class="form-select @error('etudiant_id') is-invalid @enderror">
                        <option value="">Choisir un étudiant</option>
                        @foreach ($etudiants as $etudiant)
                            @php
                                $inscription = $etudiant->inscriptionActuelle;
                                $turma = $inscription
                                    ? ' — '.($inscription->filiere?->code ?? '?').' / '.($inscription->niveau?->nom ?? '?')
                                    : '';
                            @endphp
                            <option value="{{ $etudiant->id }}"
                                    @selected((string) old('etudiant_id') === (string) $etudiant->id)>
                                {{ $etudiant->matricule }} — {{ $etudiant->nom }} {{ $etudiant->prenom }}{{ $turma }}
                            </option>
                        @endforeach
                    </select>
                    @if ($etudiants->count() >= 200)
                        <div id="etudiant-limite" class="form-text">
                            Affichage limité aux 200 premiers résultats : utilisez le filtre ci-dessus pour affiner.
                        </div>
                    @endif
                    @error('etudiant_id')
                        <div id="etudiant-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- verifierCoherenceAcademique() confirma no servidor se a matéria bate com a turma do aluno --}}
                <div class="mb-3">
                    <label for="matiere_id" class="form-label fw-semibold">Matière</label>
                    <select id="matiere_id"
                            name="matiere_id"
                            required
                            @error('matiere_id') aria-invalid="true" aria-describedby="matiere-erreur" @enderror
                            class="form-select @error('matiere_id') is-invalid @enderror">
                        <option value="">Choisir une matière</option>
                        @foreach ($matieres as $matiere)
                            <option value="{{ $matiere->id }}"
                                    @selected((string) old('matiere_id') === (string) $matiere->id)>
                                {{ $matiere->nom }}
                                ({{ $matiere->filiere?->code ?? '—' }} — {{ $matiere->niveau?->nom ?? '—' }},
                                coef. {{ number_format((float) $matiere->coefficient, 1, ',', ' ') }})
                            </option>
                        @endforeach
                    </select>
                    @error('matiere_id')
                        <div id="matiere-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Lista apenas semestres abertos (Semestre::open()) --}}
                <div class="mb-3">
                    <label for="semestre_id" class="form-label fw-semibold">Semestre</label>
                    <select id="semestre_id"
                            name="semestre_id"
                            required
                            @error('semestre_id') aria-invalid="true" aria-describedby="semestre-erreur" @enderror
                            class="form-select @error('semestre_id') is-invalid @enderror">
                        <option value="">Choisir un semestre</option>
                        @foreach ($semestres as $semestre)
                            <option value="{{ $semestre->id }}"
                                    @selected((string) old('semestre_id', $semestreParDefaut) === (string) $semestre->id)>
                                {{ $semestre->annee_scolaire }} — {{ $semestre->libelle }}
                            </option>
                        @endforeach
                    </select>
                    @error('semestre_id')
                        <div id="semestre-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- decimal(4,2) na tabela notes: escala 0 a 20 com até 2 casas decimais --}}
                <div class="mb-3">
                    <label for="valeur" class="form-label fw-semibold">Note (/ 20)</label>
                    <input type="number"
                           id="valeur"
                           name="valeur"
                           value="{{ old('valeur') }}"
                           min="0"
                           max="20"
                           step="0.01"
                           inputmode="decimal"
                           required
                           placeholder="Ex : 14.50"
                           aria-describedby="{{ $valeurDescribedBy }}"
                           @error('valeur') aria-invalid="true" @enderror
                           class="form-control @error('valeur') is-invalid @enderror">
                    <div id="valeur-aide" class="form-text">
                        Valeur entre 0 et 20 (2 décimales maximum). Si une note existe déjà pour ce trio, elle sera mise à jour.
                    </div>
                    @error('valeur')
                        <div id="valeur-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="observation" class="form-label fw-semibold">Observation</label>
                    <input type="text"
                           id="observation"
                           name="observation"
                           value="{{ old('observation') }}"
                           maxlength="255"
                           autocomplete="off"
                           placeholder="Ex : Très bon travail"
                           aria-describedby="{{ $observationDescribedBy }}"
                           @error('observation') aria-invalid="true" @enderror
                           class="form-control @error('observation') is-invalid @enderror">

                           Facultatif (255 caractères maximum).
@error('observation')
{{ $message }}
@enderror

<button type="submit" class="btn btn-primary" @disabled($preRequisManquants)>
Enregistrer

Annuler

@endsection