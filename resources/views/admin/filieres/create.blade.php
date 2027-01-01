{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Nouvelle filière')

@section('content')
{{-- Cabeçalho com botão de regresso à listagem --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Nouvelle filière</h1>
    <a href="{{ route('admin.filieres.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via POST para FiliereController@store --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- O botão é desativado no primeiro envio para evitar duplo clique --}}
        <form method="POST"
              action="{{ route('admin.filieres.store') }}"
              onsubmit="this.querySelector('[type=submit]').disabled = true;">
            @csrf

            {{-- O código é convertido para maiúsculas e validado (letras, números e hífens) no servidor --}}
            <div class="mb-3">
                <label for="code" class="form-label fw-semibold">Code</label>
                <input type="text"
                       id="code"
                       name="code"
                       value="{{ old('code') }}"
                       maxlength="10"
                       pattern="[A-Za-z0-9\-]+"
                       title="Lettres, chiffres et tirets uniquement"
                       required
                       autofocus
                       autocomplete="off"
                       placeholder="Ex : GI, DAI"
                       aria-describedby="code-aide @error('code') code-erreur @enderror"
                       @error('code') aria-invalid="true" @enderror
                       class="form-control text-uppercase @error('code') is-invalid @enderror">
                <div id="code-aide" class="form-text">Lettres, chiffres et tirets (10 caractères maximum).</div>
                @error('code')
                    <div id="code-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Nome completo da filière (espaços repetidos são normalizados no servidor) --}}
            <div class="mb-4">
                <label for="nom" class="form-label fw-semibold">Nom</label>
                <input type="text"
                       id="nom"
                       name="nom"
                       value="{{ old('nom') }}"
                       maxlength="255"
                       required
                       placeholder="Ex : Génie Informatique"
                       @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                       class="form-control @error('nom') is-invalid @enderror">
                @error('nom')
                    <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Enregistrer
                </button>
                <a href="{{ route('admin.filieres.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection