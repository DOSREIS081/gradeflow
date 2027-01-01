{{-- Herda o layout principal --}}
@extends('layouts.gradeflow')

@section('title', 'Nouveau niveau')

@section('content')
{{-- Cabeçalho com botão de regresso à listagem --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Nouveau niveau</h1>
    <a href="{{ route('admin.niveaux.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via POST para NiveauController@store --}}
<div class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        {{-- Desativa o botão no primeiro envio; pageshow reativa se o utilizador voltar pelo histórico --}}
        <form method="POST"
              action="{{ route('admin.niveaux.store') }}"
              onsubmit="const btn = this.querySelector('[type=submit]'); if (btn) { btn.disabled = true; }">
            @csrf

            {{-- Nome único do nível (espaços repetidos são normalizados no servidor) --}}
            <div class="mb-3">
                <label for="nom" class="form-label fw-semibold">Nom</label>
                <input type="text"
                       id="nom"
                       name="nom"
                       value="{{ old('nom') }}"
                       maxlength="255"
                       required
                       autofocus
                       autocomplete="off"
                       placeholder="Ex : 1ère année, Licence, Master"
                       @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                       class="form-control @error('nom') is-invalid @enderror">
                @error('nom')
                    <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Monta aria-describedby sem espaço à direita quando não há erro em ordre --}}
            @php
                $ordreDescribedBy = $errors->has('ordre') ? 'ordre-aide ordre-erreur' : 'ordre-aide';
            @endphp

            {{-- Pré-preenche com $prochainOrdre do controller (fallback 1) dentro do limite 1–255 --}}
            <div class="mb-4">
                <label for="ordre" class="form-label fw-semibold">Ordre d'affichage</label>
                <input type="number"
                       id="ordre"
                       name="ordre"
                       value="{{ old('ordre', $prochainOrdre ?? 1) }}"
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

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Enregistrer
                </button>
                <a href="{{ route('admin.niveaux.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>

{{-- Garante que o botão de envio volta a ficar ativo se o navegador restaurar a página do cache --}}
<script>
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form button[type="submit"]').forEach((btn) => {
            btn.disabled = false;
        });
    });
</script>
@endsection
