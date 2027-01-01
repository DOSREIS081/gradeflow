{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Modifier le semestre')

@section('content')
@php
    // Usa notes_count se vier via loadCount(); caso contrário, consulta diretamente
    $notesCount = $semestre->notes_count ?? $semestre->notes()->count();
    $enUsage = $notesCount > 0;
    $anneeDescribedBy = $errors->has('annee_scolaire') ? 'annee-aide annee-erreur' : 'annee-aide';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier le semestre {{ $semestre->annee_scolaire }} — {{ $semestre->libelle }}</h1>
    <a href="{{ route('admin.semestres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via PUT para SemestreController@update --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- Quando já existem notas ligadas, ano e semestre ficam bloqueados no formulário --}}
        @if ($enUsage)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Ce semestre contient déjà {{ $notesCount }} note(s).
                L'année scolaire et le semestre sont verrouillés pour préserver l'historique des bulletins.
            </div>
        @endif

        <form id="form-semestre"
              method="POST"
              action="{{ route('admin.semestres.update', $semestre) }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="annee_scolaire" class="form-label fw-semibold">Année scolaire</label>
                <input type="text"
                       id="annee_scolaire"
                       name="annee_scolaire"
                       value="{{ old('annee_scolaire', $semestre->annee_scolaire) }}"
                       maxlength="9"
                       pattern="\d{4}-\d{4}"
                       title="Format AAAA-AAAA avec deux années consécutives (ex : 2026-2027)"
                       required
                       autocomplete="off"
                       @readonly($enUsage)
                       aria-describedby="{{ $anneeDescribedBy }}"
                       @error('annee_scolaire') aria-invalid="true" @enderror
                       class="form-control @error('annee_scolaire') is-invalid @enderror {{ $enUsage ? 'bg-light' : '' }}">
                <div id="annee-aide" class="form-text">Deux années consécutives au format AAAA-AAAA.</div>
                @error('annee_scolaire')
                    <div id="annee-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="libelle" class="form-label fw-semibold">Semestre</label>
                {{-- Um select disabled não é enviado no POST: o hidden preserva o valor atual --}}
                @if ($enUsage)
                    <input type="hidden" name="libelle" value="{{ $semestre->libelle }}">
                @endif
                <select id="libelle"
                        name="libelle"
                        required
                        @disabled($enUsage)
                        @error('libelle') aria-invalid="true" aria-describedby="libelle-erreur" @enderror
                        class="form-select @error('libelle') is-invalid @enderror">
                    <option value="S1" @selected(old('libelle', $semestre->libelle) === 'S1')>S1</option>
                    <option value="S2" @selected(old('libelle', $semestre->libelle) === 'S2')>S2</option>
                </select>
                @error('libelle')
                    <div id="libelle-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Inputs type="date" exigem exatamente o formato Y-m-d --}}
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label for="debut" class="form-label fw-semibold">Date de début</label>
                    <input type="date"
                           id="debut"
                           name="debut"
                           value="{{ old('debut', $semestre->debut->format('Y-m-d')) }}"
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
                           value="{{ old('fin', $semestre->fin->format('Y-m-d')) }}"
                           min="{{ old('debut', $semestre->debut->format('Y-m-d')) }}"
                           required
                           @error('fin') aria-invalid="true" aria-describedby="fin-erreur" @enderror
                           class="form-control @error('fin') is-invalid @enderror">
                    @error('fin')
                        <div id="fin-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- O input hidden garante envio de 0 quando o interruptor fica desmarcado --}}
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_closed" value="0">
                    <input type="checkbox"
                           id="is_closed"
                           name="is_closed"
                           value="1"
                           role="switch"
                           aria-describedby="is_closed-aide"
                           class="form-check-input"
                           @checked(old('is_closed', $semestre->is_closed))>
                    <label for="is_closed" class="form-check-label">Semestre clôturé</label>
                </div>
                <div id="is_closed-aide" class="form-text">
                    Un semestre clôturé bloque l'ajout, la modification et la suppression des notes.
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                </button>
                <a href="{{ route('admin.semestres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>

<script>
    // Pede confirmação apenas ao passar de "ouvert" para "clôturé"
    document.getElementById('form-semestre').addEventListener('submit', function (e) {
        const etaitCloture = {{ Js::from((bool) $semestre->is_closed) }};
        const cloture = document.getElementById('is_closed').checked;

        if (cloture && ! etaitCloture && ! window.confirm(
            'Clôturer ce semestre ? Les notes ne pourront plus être modifiées tant qu’il ne sera pas rouvert.'
        )) {
            e.preventDefault();
        }
    });
</script>
@endsection

