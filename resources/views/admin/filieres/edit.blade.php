{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Modifier la filière')

@section('content')
{{-- Cabeçalho com o código da filière em edição --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier la filière {{ $filiere->code }}</h1>
    <a href="{{ route('admin.filieres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via PUT para FiliereController@update --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- O botão é desativado no primeiro envio para evitar duplo clique --}}
        <form method="POST"
              action="{{ route('admin.filieres.update', $filiere) }}"
              onsubmit="this.querySelector('[type=submit]').disabled = true;">
            @csrf
            @method('PUT')

            {{-- Mantém o valor submetido se houver erro de validação ou carrega o valor atual --}}
            <div class="mb-3">
                <label for="code" class="form-label fw-semibold">Code</label>
                <input type="text"
                       id="code"
                       name="code"
                       value="{{ old('code', $filiere->code) }}"
                       maxlength="10"
                       pattern="[A-Za-z0-9\-]+"
                       title="Lettres, chiffres et tirets uniquement"
                       required
                       autocomplete="off"
                       aria-describedby="code-aide @error('code') code-erreur @enderror"
                       @error('code') aria-invalid="true" @enderror
                       class="form-control text-uppercase @error('code') is-invalid @enderror">
                <div id="code-aide" class="form-text">Lettres, chiffres et tirets (10 caractères maximum).</div>
                @error('code')
                    <div id="code-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Nome completo da filière --}}
            <div class="mb-3">
                <label for="nom" class="form-label fw-semibold">Nom</label>
                <input type="text"
                       id="nom"
                       name="nom"
                       value="{{ old('nom', $filiere->nom) }}"
                       maxlength="255"
                       required
                       @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                       class="form-control @error('nom') is-invalid @enderror">
                @error('nom')
                    <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- O input hidden garante o envio de 0 quando o interruptor fica desmarcado --}}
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
                           @checked(old('is_active', $filiere->is_active))>
                    <label for="is_active" class="form-check-label">Filière active</label>
                </div>
                <div id="is_active-aide" class="form-text">
                    Une filière inactive n'est plus proposée dans les formulaires (matières, étudiants),
                    mais reste visible là où elle est déjà utilisée.
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                </button>
                <a href="{{ route('admin.filieres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection