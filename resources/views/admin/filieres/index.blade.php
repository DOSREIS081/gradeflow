{{-- Herda o layout principal com barra lateral do administrador e alertas --}}
@extends('layouts.gradeflow')

@section('title', 'Filières')

@section('content')
{{-- Cabeçalho da listagem com botão para criar uma nova filière --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Filières</h1>
        <p class="text-muted mb-0">Gestion des filières de formation.</p>
    </div>

    <a href="{{ route('admin.filieres.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Nouvelle filière
    </a>
</div>

{{-- Tabela responsiva com as filières ordenadas por code no FiliereController --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th class="text-center">Matières</th>
                    <th class="text-center">Inscriptions</th>
                    <th class="text-center">Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($filieres as $filiere)
                    {{-- Uma filière "em uso" tem matières ou inscriptions: o controller desativa em vez de apagar --}}
                    @php
                        $enUsage = ($filiere->matieres_count + $filiere->inscriptions_count) > 0;
                        $messageConfirmation = ($enUsage ? 'Désactiver' : 'Supprimer définitivement')
                            .' la filière '.$filiere->code.' ?';
                    @endphp

                    <tr>
                        <td class="fw-semibold">{{ $filiere->code }}</td>
                        <td>{{ $filiere->nom }}</td>
                        {{-- Totais carregados via withCount(['matieres', 'inscriptions']) --}}
                        <td class="text-center">{{ $filiere->matieres_count }}</td>
                        <td class="text-center">{{ $filiere->inscriptions_count }}</td>
                        <td class="text-center">
                            @if ($filiere->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.filieres.edit', $filiere) }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Modifier
                            </a>

                            {{-- Se já está inativa e em uso, desativar de novo não muda nada: esconde o botão --}}
                            @if (! ($enUsage && ! $filiere->is_active))
                                <form method="POST"
                                      action="{{ route('admin.filieres.destroy', $filiere) }}"
                                      class="d-inline"
                                      onsubmit="return confirm({{ Js::from($messageConfirmation) }});">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>
                                        {{ $enUsage ? 'Désactiver' : 'Supprimer' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Aucune filière enregistrée pour le moment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection