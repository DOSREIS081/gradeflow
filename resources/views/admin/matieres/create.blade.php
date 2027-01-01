{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Nouvelle matière')

@section('content')
@php
    $coeffDescribedBy = $errors->has('coefficient') ? 'coeff-aide coeff-erreur' : 'coeff-aide';
    $preRequisManquants = $filieres->isEmpty() || $niveaux->isEmpty();
    // Se só existir uma opção ativa, pré-seleciona automaticamente
    $filiereParDefaut = $filieres->count() === 1 ? $filieres->first()->id : null;
    $niveauParDefaut = $niveaux->count() === 1 ? $niveaux->first()->id : null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Nouvelle matière</h1>
    <a href="{{ route('admin.matieres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via POST para MatiereController@store --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- Avisa se faltar alguma filière ou nível ativo antes de preencher --}}
        @if ($preRequisManquants)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Au moins une
                <a href="{{ route('admin.filieres.create') }}" class="alert-link">filière active</a>
                et un
                <a href="{{ route('admin.niveaux.create') }}" class="alert-link">niveau actif</a>
                sont nécessaires pour créer une matière.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.matieres.store') }}">
            @csrf

            {{-- Bloqueia todo o formulário se faltar filière ou nível ativo --}}
            <fieldset @disabled($preRequisManquants)>
                {{-- Lista apenas filières ativas enviadas pelo MatiereController@create --}}
                <div class="mb-3">
                    <label for="filiere_id" class="form-label fw-semibold">Filière</label>
                    <select id="filiere_id"
                            name="filiere_id"
                            required
                            @error('filiere_id') aria-invalid="true" aria-describedby="filiere-erreur" @enderror
                            class="form-select @error('filiere_id') is-invalid @enderror">
                        <option value="">Choisir une filière</option>
                        @foreach ($filieres as $filiere)
                            <option value="{{ $filiere->id }}"
                                    @selected((string) old('filiere_id', $filiereParDefaut) === (string) $filiere->id)>
                                {{ $filiere->code }} — {{ $filiere->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('filiere_id')
                        <div id="filiere-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Lista apenas níveis ativos enviados pelo MatiereController@create --}}
                <div class="mb-3">
                    <label for="niveau_id" class="form-label fw-semibold">Niveau</label>
                    <select id="niveau_id"
                            name="niveau_id"
                            required
                            @error('niveau_id') aria-invalid="true" aria-describedby="niveau-erreur" @enderror
                            class="form-select @error('niveau_id') is-invalid @enderror">
                        <option value="">Choisir un niveau</option>
                        @foreach ($niveaux as $niveau)
                            <option value="{{ $niveau->id }}"
                                    @selected((string) old('niveau_id', $niveauParDefaut) === (string) $niveau->id)>
                                {{ $niveau->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('niveau_id')
                        <div id="niveau-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- O servidor normaliza espaços e valida unicidade dentro de (filiere_id, niveau_id) --}}
                <div class="mb-3">
                    <label for="nom" class="form-label fw-semibold">Nom de la matière</label>
                    <input type="text"
                           id="nom"
                           name="nom"
                           value="{{ old('nom') }}"
                           maxlength="255"
                           required
                           autocomplete="off"
                           placeholder="Ex : Développement Web Laravel"
                           @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                           class="form-control @error('nom') is-invalid @enderror">
                    @error('nom')
                        <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- decimal:0,1 no controller (coluna decimal(3,1): de 0.5 a 99.9 com até 1 casa decimal) --}}
                <div class="mb-4">
                    <label for="coefficient" class="form-label fw-semibold">Coefficient</label>
                    <input type="number"
                           id="coefficient"
                           name="coefficient"
                           value="{{ old('coefficient', '1.0') }}"
                           min="0.5"
                           max="99.9"
                           step="0.1"
                           inputmode="decimal"
                           required
                           aria-describedby="{{ $coeffDescribedBy }}"
                           @error('coefficient') aria-invalid="true" @enderror
                           class="form-control @error('coefficient') is-invalid @enderror">
                    <div id="coeff-aide" class="form-text">Valeur entre 0,5 et 99,9 (1 décimale maximum).</div>
                    @error('coefficient')
                        <div id="coeff-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </fieldset>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" @disabled($preRequisManquants)>
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Enregistrer
                </button>
                <a href="{{ route('admin.matieres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
