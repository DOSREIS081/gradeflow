{{-- Herda o layout principal com barra lateral do administrador e alertas de sessão --}}
@extends('layouts.gradeflow')

{{-- Define o título exibido no separador do navegador --}}
@section('title', 'Dashboard')

@section('content')
{{-- Cabeçalho com período letivo ativo e botões de ação rápida --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Tableau de bord</h1>
        <p class="text-muted mb-0">
            {{-- $semestreActuel vem do DashboardController (pode ser null se não houver semestres) --}}
            @if ($semestreActuel)
                Période active :
                <strong>{{ $semestreActuel->annee_scolaire }} — {{ $semestreActuel->libelle }}</strong>
                {{-- Mostra selo vermelho se o semestre estiver encerrado ou verde se estiver aberto --}}
                @if ($semestreActuel->is_closed)
                    <span class="badge bg-danger ms-1">Clôturé</span>
                @else
                    <span class="badge bg-success ms-1">Ouvert</span>
                @endif
            @else
                Aucun semestre configuré pour le moment.
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        {{-- Atalho direto para criar um novo estudante e a sua inscrição inicial --}}
        <a href="{{ route('admin.etudiants.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>Nouvel étudiant
        </a>

        {{-- Só ativa o botão de lançar notas quando existe um semestre aberto --}}
        @if ($semestreActuel && ! $semestreActuel->is_closed)
            <a href="{{ route('admin.notes.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Saisir une note
            </a>
        @else
            <button type="button"
                    class="btn btn-outline-secondary btn-sm"
                    disabled
                    title="Aucun semestre ouvert pour la saisie des notes">
                <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Saisir une note
            </button>
        @endif
    </div>
</div>

{{-- Grelha responsiva com os 5 indicadores principais do estabelecimento --}}
<div class="row g-3 mb-4">
    {{-- Total de estudantes com is_active = true --}}
    <div class="col-md-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Étudiants actifs</div>
                <div class="fs-3 fw-bold text-primary">{{ $totalEtudiants }}</div>
            </div>
        </div>
    </div>

    {{-- Total de filières com is_active = true --}}
    <div class="col-md-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Filières actives</div>
                <div class="fs-3 fw-bold">{{ $totalFilieres }}</div>
            </div>
        </div>
    </div>

    {{-- Total de matérias com is_active = true --}}
    <div class="col-md-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Matières actives</div>
                <div class="fs-3 fw-bold">{{ $totalMatieres }}</div>
            </div>
        </div>
    </div>

    {{-- Média ponderada geral formatada com vírgula decimal; mostra travessão se for null --}}
    <div class="col-md-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Moyenne générale</div>
                @if ($moyenneGenerale !== null)
                    <div class="fs-3 fw-bold">
                        {{ number_format($moyenneGenerale, 2, ',', ' ') }}
                        <span class="fs-6 fw-normal text-muted">/ 20</span>
                    </div>
                @else
                    <div class="fs-3 fw-bold text-muted">—</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Percentagem de alunos com média >= 10: verde se >= 50%, vermelho abaixo disso --}}
    <div class="col-md-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Taux de réussite</div>
                @if ($tauxReussite !== null)
                    <div class="fs-3 fw-bold {{ $tauxReussite >= 50 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($tauxReussite, 1, ',', ' ') }} %
                    </div>
                @else
                    <div class="fs-3 fw-bold text-muted">—</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Cartão com ligações diretas para as listagens dos 6 módulos administrativos --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold py-3">
        Accès rapides
    </div>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.filieres.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-layer-group me-2 text-primary" aria-hidden="true"></i>Gérer les filières
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.niveaux.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-stairs me-2 text-primary" aria-hidden="true"></i>Gérer les niveaux
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.semestres.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-calendar-days me-2 text-primary" aria-hidden="true"></i>Gérer les semestres
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.matieres.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-book me-2 text-primary" aria-hidden="true"></i>Gérer les matières
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.etudiants.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-user-graduate me-2 text-primary" aria-hidden="true"></i>Gérer les étudiants
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('admin.notes.index') }}" class="btn btn-light border w-100 text-start">
                    <i class="fa-solid fa-pen-to-square me-2 text-primary" aria-hidden="true"></i>Gérer les notes
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
