{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Nouveau semestre')

@section('content')
@php
    // Calcula o ano letivo atual (arranca em setembro) caso o controller não envie $anneeParDefaut
    $anneeDebut = now()->month >= 9 ? now()->year : now()->year - 1;
    $anneeParDefaut = $anneeParDefaut ?? ($anneeDebut.'-'.($anneeDebut + 1));
    $anneeDescribedBy = $errors->has('annee_scolaire') ? 'annee-aide annee-erreur' : 'annee-aide';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Nouveau semestre</h1>
    <a href="{{ route('admin.semestres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via POST para SemestreController@store --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.semestres.store') }}">
            @csrf

            {{-- O controller valida o regex AAAA-AAAA e se os dois anos são consecutivos --}}
            <div class="mb-3">
                <label for="annee_scolaire" class="form-label fw-semibold">Année scolaire</label>
                <input type="text"
                       id="annee_scolaire"
                       name="annee_scolaire"
                       value="{{ old('annee_scolaire', $anneeParDefaut) }}"
                       maxlength="9"
                       pattern="\d{4}-\d{4}"
                       title="Format AAAA-AAAA avec deux années consécutives (ex : 2026-2027)"
                       required
                       autofocus
                       autocomplete="off"
                       placeholder="Ex : 2026-2027"
                       aria-describedby="{{ $anneeDescribedBy }}"
                       @error('annee_scolaire') aria-invalid="true" @enderror
                       class="form-control @error('annee_scolaire') is-invalid @enderror">
                <div id="annee-aide" class="form-text">Deux années consécutives au format AAAA-AAAA.</div>
                @error('annee_scolaire')
                    <div id="annee-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- A chave unique (annee_scolaire, libelle) impede dois S1 ou dois S2 no mesmo ano letivo --}}
            <div class="mb-3">
                <label for="libelle" class="form-label fw-semibold">Semestre</label>
                <select id="libelle"
                        name="libelle"
                        required
                        @error('libelle') aria-invalid="true" aria-describedby="libelle-erreur" @enderror
                        class="form-select @error('libelle') is-invalid @enderror">
                    <option value="">Choisir un semestre</option>
                    <option value="S1" @selected(old('libelle') === 'S1')>S1</option>
                    <option value="S2" @selected(old('libelle') === 'S2')>S2</option>
                </select>
                @error('libelle')
                    <div id="libelle-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- O hook saving() do model recusa datas que se sobreponham a outro semestre do mesmo ano --}}
            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label for="debut" class="form-label fw-semibold">Date de début</label>
                    <input type="date"
                           id="debut"
                           name="debut"
                           value="{{ old('debut') }}"
                           required
                           oninput="document.getElementById('fin').min = this.value;"
                           @error('debut') aria-invalid="true" aria-describedby="debut-erreur" @enderror
                           class="form-control @error('debut') is-invalid @enderror">
                    @error('debut')
                        <div id="debut-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-sm-6">
                    <label for="fin" class="form-label fw-semibold">Date de fin</label>
                    <input type="date"
                           id="fin"
                           name="fin"
                           value="{{ old('fin') }}"
                           @if (old('debut')) min="{{ old('debut') }}" @endif
                           required
                           @error('fin') aria-invalid="true" aria-describedby="fin-erreur" @enderror
                           class="form-control @error('fin') is-invalid @enderror">
                    @error('fin')
                        <div id="fin-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Enregistrer
                </button>
                <a href="{{ route('admin.semestres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
