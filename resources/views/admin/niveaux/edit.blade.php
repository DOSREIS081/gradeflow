{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Modifier le niveau')

@section('content')
@php
    // Usa os contadores se vierem via loadCount(); caso contrário, consulta diretamente
    $matieresCount = $niveau->matieres_count ?? $niveau->matieres()->count();
    $inscriptionsCount = $niveau->inscriptions_count ?? $niveau->inscriptions()->count();
    $ordreDescribedBy = $errors->has('ordre') ? 'ordre-aide ordre-erreur' : 'ordre-aide';
@endphp

{{-- Cabeçalho com o nome do nível em edição --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier le niveau : {{ $niveau->nom }}</h1>
    <a href="{{ route('admin.niveaux.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via PUT para NiveauController@update --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- Aviso de impacto quando o nível já tem matérias ou inscrições ligadas --}}
        @if (($matieresCount + $inscriptionsCount) > 0)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Ce niveau est utilisé par {{ $matieresCount }} matière(s)
                et {{ $inscriptionsCount }} inscription(s).
                Modifier son nom change l'intitulé de tout l'historique associé.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.niveaux.update', $niveau) }}">
            @csrf
            @method('PUT')

            {{-- Mantém o valor submetido em caso de erro de validação ou usa o valor atual --}}
            <div class="mb-3">
                <label for="nom" class="form-label fw-semibold">Nom</label>
                <input type="text"
                       id="nom"
                       name="nom"
                       value="{{ old('nom', $niveau->nom) }}"
                       maxlength="255"
                       required
                       autocomplete="off"
                       @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                       class="form-control @error('nom') is-invalid @enderror">
                @error('nom')
                    <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Ordem inteira de 1 a 255 (unsignedTinyInteger na base de dados) --}}
            <div class="mb-3">
                <label for="ordre" class="form-label fw-semibold">Ordre d'affichage</label>
                <input type="number"
                       id="ordre"
                       name="ordre"
                       value="{{ old('ordre', $niveau->ordre) }}"
                       min="1"
                       max="255"
                       step="1"
                       inputmode="numeric"
                       required
                       aria-describedby="{{ $ordreDescribedBy }}"
                       @error('ordre') aria-invalid="true" @enderror
                       class="form-control @error('ordre') is-invalid @enderror">
                <div id="ordre-aide" class="form-text">
                    Les niveaux sont affichés du plus petit au plus grand nombre (1 à 255).
                    À numéro égal, le tri se fait par ordre alphabétique.
                </div>
                @error('ordre')
                    <div id="ordre-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Campo hidden garante envio de 0 quando o interruptor fica desmarcado --}}
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox"
                           id="is_active"
                           name="is_active"
                           value="1"
                           role="switch"
                           aria-describedby="is_active-aide"
                           class="form-check-input"
                           @checked(old('is_active', $niveau->is_active))>
                    <label for="is_active" class="form-check-label">Niveau actif</label>
                </div>
                <div id="is_active-aide" class="form-text">
                    Un niveau inactif n'est plus proposé dans les nouveaux formulaires (matières, étudiants),
                    mais reste visible là où il est déjà utilisé.
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                </button>
                <a href="{{ route('admin.niveaux.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
