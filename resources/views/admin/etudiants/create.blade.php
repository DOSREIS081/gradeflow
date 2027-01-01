{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Nouvel étudiant')

@section('content')
@php
    $preRequisManquants = $filieres->isEmpty() || $niveaux->isEmpty();
    // Pré-seleciona automaticamente quando existe apenas uma opção ativa
    $filiereParDefaut = $filieres->count() === 1 ? $filieres->first()->id : null;
    $niveauParDefaut = $niveaux->count() === 1 ? $niveaux->first()->id : null;
    // Monta aria-describedby sem espaço extra quando não há erro de validação
    $passwordDescribedBy = $errors->has('password') ? 'password-aide password-erreur' : 'password-aide';
    $anneeDescribedBy = $errors->has('annee_scolaire') ? 'annee-aide annee-erreur' : 'annee-aide';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 fw-bold mb-0">Nouvel étudiant</h1>
    <a href="{{ route('admin.etudiants.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via POST para EtudiantController@store (cria User + Etudiant + Inscription) --}}
<div class="card border-0 shadow-sm w-100" style="max-width: 960px;">
    <div class="card-body">
        {{-- Avisa e bloqueia os campos se faltar alguma filière ou nível ativo --}}
        @if ($preRequisManquants)
            <div class="alert alert-warning small" role="note">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                Au moins une
                <a href="{{ route('admin.filieres.create') }}" class="alert-link">filière active</a>
                et un
                <a href="{{ route('admin.niveaux.create') }}" class="alert-link">niveau actif</a>
                sont nécessaires pour inscrire un étudiant.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.etudiants.store') }}">
            @csrf

            <fieldset @disabled($preRequisManquants)>
                {{-- Dados pessoais do estudante --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Identité</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="matricule" class="form-label fw-semibold">Matricule</label>
                        <input type="text"
                               id="matricule"
                               name="matricule"
                               value="{{ old('matricule') }}"
                               maxlength="20"
                               pattern="[A-Za-z0-9\-]+"
                               title="Lettres, chiffres et tirets uniquement"
                               required
                               autofocus
                               autocomplete="off"
                               placeholder="Ex : EST-2026-002"
                               @error('matricule') aria-invalid="true" aria-describedby="matricule-erreur" @enderror
                               class="form-control text-uppercase @error('matricule') is-invalid @enderror">
                        @error('matricule')
                            <div id="matricule-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="nom" class="form-label fw-semibold">Nom</label>
                        <input type="text"
                               id="nom"
                               name="nom"
                               value="{{ old('nom') }}"
                               maxlength="255"
                               required
                               autocomplete="off"
                               @error('nom') aria-invalid="true" aria-describedby="nom-erreur" @enderror
                               class="form-control @error('nom') is-invalid @enderror">
                        @error('nom')
                            <div id="nom-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="prenom" class="form-label fw-semibold">Prénom</label>
                        <input type="text"
                               id="prenom"
                               name="prenom"
                               value="{{ old('prenom') }}"
                               maxlength="255"
                               required
                               autocomplete="off"
                               @error('prenom') aria-invalid="true" aria-describedby="prenom-erreur" @enderror
                               class="form-control @error('prenom') is-invalid @enderror">
                        @error('prenom')
                            <div id="prenom-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- before:today no controller: limita até ontem no seletor de data --}}
                    <div class="col-md-4">
                        <label for="date_naissance" class="form-label fw-semibold">Date de naissance</label>
                        <input type="date"
                               id="date_naissance"
                               name="date_naissance"
                               value="{{ old('date_naissance') }}"
                               max="{{ today()->subDay()->format('Y-m-d') }}"
                               @error('date_naissance') aria-invalid="true" aria-describedby="naissance-erreur" @enderror
                               class="form-control @error('date_naissance') is-invalid @enderror">
                        @error('date_naissance')
                            <div id="naissance-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="sexe" class="form-label fw-semibold">Sexe</label>
                        <select id="sexe"
                                name="sexe"
                                @error('sexe') aria-invalid="true" aria-describedby="sexe-erreur" @enderror
                                class="form-select @error('sexe') is-invalid @enderror">
                            <option value="">Non précisé</option>
                            <option value="M" @selected(old('sexe') === 'M')>Masculin (M)</option>
                            <option value="F" @selected(old('sexe') === 'F')>Féminin (F)</option>
                        </select>
                        @error('sexe')
                            <div id="sexe-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="telephone" class="form-label fw-semibold">Téléphone</label>
                        <input type="tel"
                               id="telephone"
                               name="telephone"
                               value="{{ old('telephone') }}"
                               maxlength="20"
                               inputmode="tel"
                               autocomplete="off"
                               @error('telephone') aria-invalid="true" aria-describedby="telephone-erreur" @enderror
                               class="form-control @error('telephone') is-invalid @enderror">
                        @error('telephone')
                            <div id="telephone-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                {{-- Credenciais da conta User criada automaticamente na transação --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Compte de connexion</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Adresse e-mail</label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               maxlength="255"
                               required
                               autocomplete="off"
                               @error('email') aria-invalid="true" aria-describedby="email-erreur" @enderror
                               class="form-control @error('email') is-invalid @enderror">
                        @error('email')
                            <div id="email-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Obrigatória ao criar (mínimo 8 caracteres); o cast 'hashed' do User faz o hash --}}
                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold">Mot de passe initial</label>
                        <input type="password"
                               id="password"
                               name="password"
                               minlength="8"
                               required
                               autocomplete="new-password"
                               aria-describedby="{{ $passwordDescribedBy }}"
                               @error('password') aria-invalid="true" @enderror
                               class="form-control @error('password') is-invalid @enderror">
                        <div id="password-aide" class="form-text">8 caractères minimum.</div>
                        @error('password')
                            <div id="password-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Inscrição inicial no ano letivo (3 colunas: Filière, Niveau e Année scolaire) --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Inscription</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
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

                    <div class="col-md-4">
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

                    <div class="col-md-4">
                        <label for="annee_scolaire" class="form-label fw-semibold">Année scolaire</label>
                        <input type="text"
                               id="annee_scolaire"
                               name="annee_scolaire"
                               value="{{ old('annee_scolaire', $anneeScolaire ?? '') }}"
                               maxlength="9"
                               pattern="\d{4}-\d{4}"
                               title="Format AAAA-AAAA avec deux années consécutives (ex : 2026-2027)"
                               required
                               autocomplete="off"
                               placeholder="2026-2027"
                               aria-describedby="{{ $anneeDescribedBy }}"
                               @error('annee_scolaire') aria-invalid="true" @enderror
                               class="form-control @error('annee_scolaire') is-invalid @enderror">
                        <div id="annee-aide" class="form-text">Format AAAA-AAAA (ex : 2026-2027).</div>
                        @error('annee_scolaire')
                            <div id="annee-erreur" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </fieldset>

            {{-- Botão para gravar o novo estudante --}}
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" @disabled($preRequisManquants)>
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Enregistrer
                </button>
                <a href="{{ route('admin.etudiants.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
