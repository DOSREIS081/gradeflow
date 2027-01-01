{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Niveaux')

@section('content')
{{-- Cabeçalho da listagem com botão para adicionar um novo nível --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Niveaux</h1>
        <p class="text-muted mb-0">Gestion des niveaux d'étude et de leur ordre d'affichage.</p>
    </div>

    <a href="{{ route('admin.niveaux.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Nouveau niveau
    </a>
</div>

{{-- Tabela responsiva ordenada por ordre e nom no NiveauController@index --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Liste des niveaux d'étude</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col" class="text-center">Ordre</th>
                    <th scope="col">Nom</th>
                    <th scope="col" class="text-center">Matières</th>
                    <th scope="col" class="text-center">Inscriptions</th>
                    <th scope="col" class="text-center">Statut</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($niveaux as $niveau)
                    {{-- Em uso = tem matérias ou inscrições ligadas; o controller desativa em vez de apagar --}}
                    @php
                        $enUsage = ($niveau->matieres_count + $niveau->inscriptions_count) > 0;
                        $actionLabel = $enUsage ? 'Désactiver' : 'Supprimer';
                        $messageConfirmation = ($enUsage ? 'Désactiver' : 'Supprimer définitivement')
                            .' le niveau '.$niveau->nom.' ?';
                    @endphp

                    <tr>
                        {{-- Número de ordem (1 a 255) guardado na coluna unsignedTinyInteger ordre --}}
                        <td class="text-center fw-semibold">{{ $niveau->ordre }}</td>
                        <td>{{ $niveau->nom }}</td>
                        {{-- Totais carregados via withCount(['matieres', 'inscriptions']) --}}
                        <td class="text-center">{{ $niveau->matieres_count }}</td>
                        <td class="text-center">{{ $niveau->inscriptions_count }}</td>
                        <td class="text-center">
                            @if ($niveau->is_active)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-secondary">Inactif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            {{-- Usa o parâmetro explícito {niveau} definido em routes/web.php --}}
                            <a href="{{ route('admin.niveaux.edit', $niveau) }}"
                               aria-label="Modifier le niveau {{ $niveau->nom }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                            </a>

                            {{-- Se já está inativo e em uso, esconde o botão (reativar faz-se em Modifier) --}}
                            @if (! ($enUsage && ! $niveau->is_active))
                                {{-- Só desativa o botão depois de confirmar, evitando duplo DELETE --}}
                                <form method="POST"
                                      action="{{ route('admin.niveaux.destroy', $niveau) }}"
                                      class="d-inline"
                                      onsubmit="if (! confirm({{ Js::from($messageConfirmation) }})) { return false; } const btn = this.querySelector('[type=submit]'); if (btn) { btn.disabled = true; }">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="{{ $actionLabel }} le niveau {{ $niveau->nom }}"
                                            class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>{{ $actionLabel }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <div>Aucun niveau enregistré pour le moment.</div>
                            <a href="{{ route('admin.niveaux.create') }}" class="d-inline-block mt-1">
                                Créer le premier niveau
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Reativa botões de ação se o navegador restaurar a página pelo histórico (bfcache) --}}
<script>
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form button[type="submit"]').forEach((btn) => {
            btn.disabled = false;
        });
    });
</script>
@endsection
