{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Modifier la matière')

@section('content')
@php
    // Usa notes_count se vier via loadCount(); caso contrário, consulta diretamente
    $notesCount = (int) ($matiere->notes_count ?? $matiere->notes()->count());
    $enUsage = $notesCount > 0;
    $coeffDescribedBy = $errors->has('coefficient') ? 'coeff-aide coeff-erreur' : 'coeff-aide';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier la matière : {{ $matiere->nom }}</h1>
    <a href="{{ route('admin.matieres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via PUT para MatiereController@update --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- Espelha a regra $changeDeTurma do MatiereController@update quando já há notas --}}
        @if ($enUsage)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Cette matière contient déjà {{ $notesCount }} note(s).
                La filière et le niveau sont verrouillés pour préserver la cohérence des bulletins.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.matieres.update', $matiere) }}">
            @csrf
            @method('PUT')

            {{-- Um select disabled não é enviado no POST: o hidden mantém o filiere_id atual sem duplicar name --}}
            <div class="mb-3">
                <label for="filiere_id" class="form-label fw-semibold">Filière</label>
                @if ($enUsage)
                    <input type="hidden" name="filiere_id" value="{{ $matiere->filiere_id }}">
                @endif
                <select id="filiere_id"
                        @unless ($enUsage) name="filiere_id" @endunless
                        required
                        @disabled($enUsage)
                        @error('filiere_id') aria-invalid="true" aria-describedby="filiere-erreur" @enderror
                        class="form-select @error('filiere_id') is-invalid @enderror">
                    @foreach ($filieres as $filiere)
                        <option value="{{ $filiere->id }}"
                                @selected((string) old('filiere_id', $matiere->filiere_id) === (string) $filiere->id)>
                            {{ $filiere->code }} — {{ $filiere->nom }}{{ ! $filiere->is_active ? ' (inactive)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('filiere_id')
                    <div id="filiere-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Um select disabled não é enviado no POST: o hidden mantém o niveau_id atual sem duplicar name --}}
            <div class="mb-3">
                <label for="niveau_id" class="form-label fw-semibold">Niveau</label>
                @if ($enUsage)
                    <input type="hidden" name="niveau_id" value="{{ $matiere->niveau_id }}">
                @endif
                <select id="niveau_id"
                        @unless ($enUsage) name="niveau_id" @endunless
                        required
                        @disabled($enUsage)
                        @error('niveau_id') aria-invalid="true" aria-describedby="niveau-erreur" @enderror
                        class="form-select @error('niveau_id') is-invalid @enderror">
                    @foreach ($niveaux as $niveau)
                        <option value="{{ $niveau->id }}"
                                @selected((string) old('niveau_id', $matiere->niveau_id) === (string) $niveau->id)>
                            {{ $niveau->nom }}{{ ! $niveau->is_active ? ' (inactif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('niveau_id')
                    <div id="niveau-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="nom" class="form-label fw-semibold">Nom de la matière</label>
                <input type="text"
                       id="nom"
                       name="nom"
                       value="{{ old('nom', $matiere->nom) }}"
                       maxlength="255"
                       required
                       autocomplete="off"
                       @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                       class="form-control @error('nom') is-invalid @enderror">
                @error('nom')
                    <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- decimal:0,1 no controller (coluna decimal(3,1): de 0.5 a 99.9 com até 1 casa decimal) --}}
            <div class="mb-3">
                <label for="coefficient" class="form-label fw-semibold">Coefficient</label>
                <input type="number"
                       id="coefficient"
                       name="coefficient"
                       value="{{ old('coefficient', $matiere->coefficient) }}"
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

            {{-- O input hidden garante envio de 0 quando o interruptor fica desmarcado --}}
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
                           @checked(old('is_active', $matiere->is_active))>
                    <label for="is_active" class="form-check-label">Matière active</label>
                </div>
                <div id="is_active-aide" class="form-text">
                    Une matière inactive n'est plus proposée lors de la saisie de nouvelles notes,
                    mais reste visible sur les bulletins existants.
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                </button>
                <a href="{{ route('admin.matieres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
