{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', "Modifier l'étudiant")

@section('content')
@php
    $inscription = $etudiant->inscriptionActuelle;
    // Só exige e ativa credenciais quando existe uma conta User ligada ao estudante
    $compteAssocie = $etudiant->user !== null;
    // Monta aria-describedby sem espaço extra quando não há erro de validação
    $passwordDescribedBy = $errors->has('password') ? 'password-aide password-erreur' : 'password-aide';
    $anneeDescribedBy = $errors->has('annee_scolaire') ? 'annee-aide annee-erreur' : 'annee-aide';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 fw-bold mb-0">Modifier : {{ $etudiant->prenom }} {{ $etudiant->nom }}</h1>
    <a href="{{ route('admin.etudiants.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Retour
    </a>
</div>

{{-- Formulário enviado via PUT para EtudiantController@update --}}
<div class="card border-0 shadow-sm w-100" style="max-width: 960px;">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.etudiants.update', $etudiant) }}">
            @csrf
            @method('PUT')

            {{-- Dados pessoais do estudante --}}
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Identité</h2>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="matricule" class="form-label fw-semibold">Matricule</label>
                    <input type="text"
                           id="matricule"
                           name="matricule"
                           value="{{ old('matricule', $etudiant->matricule) }}"
                           maxlength="20"
                           pattern="[A-Za-z0-9\-]+"
                           title="Lettres, chiffres et tirets uniquement"
                           required
                           autocomplete="off"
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
                           value="{{ old('nom', $etudiant->nom) }}"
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
                           value="{{ old('prenom', $etudiant->prenom) }}"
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
                           value="{{ old('date_naissance', $etudiant->date_naissance?->format('Y-m-d')) }}"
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
                        <option value="M" @selected(old('sexe', $etudiant->sexe) === 'M')>Masculin (M)</option>
                        <option value="F" @selected(old('sexe', $etudiant->sexe) === 'F')>Féminin (F)</option>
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
                           value="{{ old('telephone', $etudiant->telephone) }}"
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
            {{-- Conta User associada ao estudante --}}
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Compte de connexion</h2>
            @if (! $compteAssocie)
                <div class="alert alert-warning small" role="note">
                    <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                    Aucun compte utilisateur n'est associé à ce dossier étudiant.
                </div>
            @endif
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="email" class="form-label fw-semibold">Adresse e-mail</label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $etudiant->user?->email) }}"
                           maxlength="255"
                           @required($compteAssocie)
                           @disabled(! $compteAssocie)
                           autocomplete="off"
                           @error('email') aria-invalid="true" aria-describedby="email-erreur" @enderror
                           class="form-control @error('email') is-invalid @enderror">
                    @error('email')
                        <div id="email-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Deixar vazio mantém a palavra-passe atual no EtudiantController@update --}}
                <div class="col-md-6">
                    <label for="password" class="form-label fw-semibold">Nouveau mot de passe</label>
                    <input type="password"
                           id="password"
                           name="password"
                           minlength="8"
                           @disabled(! $compteAssocie)
                           autocomplete="new-password"
                           aria-describedby="{{ $passwordDescribedBy }}"
                           @error('password') aria-invalid="true" @enderror
                           class="form-control @error('password') is-invalid @enderror">
                    <div id="password-aide" class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                    @error('password')
                        <div id="password-erreur" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Inscrição atual (3 colunas: Filière, Niveau e Année scolaire) --}}
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Inscription</h2>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="filiere_id" class="form-label fw-semibold">Filière</label>
                    <select id="filiere_id"
                            name="filiere_id"
                            required
                            @error('filiere_id') aria-invalid="true" aria-describedby="filiere-erreur" @enderror
                            class="form-select @error('filiere_id') is-invalid @enderror">
                        @foreach ($filieres as $filiere)
                            <option value="{{ $filiere->id }}"
                                    @selected((string) old('filiere_id', $inscription?->filiere_id) === (string) $filiere->id)>
                                {{ $filiere->code }} — {{ $filiere->nom }}{{ ! $filiere->is_active ? ' (inactive)' : '' }}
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
                        @foreach ($niveaux as $niveau)
                            <option value="{{ $niveau->id }}"
                                    @selected((string) old('niveau_id', $inscription?->niveau_id) === (string) $niveau->id)>
                                {{ $niveau->nom }}{{ ! $niveau->is_active ? ' (inactif)' : '' }}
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
                           value="{{ old('annee_scolaire', $inscription?->annee_scolaire ?? $anneeScolaire ?? '') }}"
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
                           @checked(old('is_active', $etudiant->is_active))>
                    <label for="is_active" class="form-check-label">Étudiant actif</label>
                </div>
                <div id="is_active-aide" class="form-text">
                    Un étudiant inactif n'est plus proposé lors de la saisie de nouvelles notes,
                    mais son historique reste consultable.
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Mettre à jour
                </button>
                <a href="{{ route('admin.etudiants.index') }}" class="btn btn-light border">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
