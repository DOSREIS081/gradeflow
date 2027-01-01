{{-- Layout principal do GradeFlow (barra lateral para Admin, barra superior para Estudante) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GradeFlow') — GradeFlow</title>

    {{-- Bootstrap 5.3.3 e Font Awesome 6.5.2 com caminhos completos e hash SRI --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous"
          referrerpolicy="no-referrer">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
          rel="stylesheet"
          integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
          crossorigin="anonymous"
          referrerpolicy="no-referrer">

    {{-- Estilos próprios do layout diretamente na view (dispensa Vite / npm) --}}
    <style>
        body {
            background-color: #f8fafc;
            color: #0f172a;
        }
        .sidebar {
            width: 245px;
            min-height: 100vh;
            background-color: #1e3a8a;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.85);
            border-radius: 0.5rem;
            padding: 0.6rem 0.9rem;
            margin-bottom: 0.25rem;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }
    </style>
</head>
<body>
<div class="d-flex">
    {{-- Barra lateral exclusiva para o Administrador --}}
    @if (auth()->check() && auth()->user()->isAdmin())
        <aside class="sidebar text-white p-3 d-flex flex-column">
            <a href="{{ route('dashboard') }}" class="text-white text-decoration-none fs-4 fw-bold mb-4 px-2">
                <i class="fa-solid fa-graduation-cap me-2" aria-hidden="true"></i>GradeFlow
            </a>

            <nav class="nav flex-column flex-grow-1" aria-label="Navigation principale">
                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-line me-2" aria-hidden="true"></i>Dashboard
                </a>
                <a href="{{ route('admin.filieres.index') }}"
                   class="nav-link {{ request()->routeIs('admin.filieres.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group me-2" aria-hidden="true"></i>Filières
                </a>
                <a href="{{ route('admin.niveaux.index') }}"
                   class="nav-link {{ request()->routeIs('admin.niveaux.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-stairs me-2" aria-hidden="true"></i>Niveaux
                </a>
                <a href="{{ route('admin.semestres.index') }}"
                   class="nav-link {{ request()->routeIs('admin.semestres.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-days me-2" aria-hidden="true"></i>Semestres
                </a>
                <a href="{{ route('admin.matieres.index') }}"
                   class="nav-link {{ request()->routeIs('admin.matieres.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-book me-2" aria-hidden="true"></i>Matières
                </a>
                <a href="{{ route('admin.etudiants.index') }}"
                   class="nav-link {{ request()->routeIs('admin.etudiants.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-graduate me-2" aria-hidden="true"></i>Étudiants
                </a>
                <a href="{{ route('admin.notes.index') }}"
                   class="nav-link {{ request()->routeIs('admin.notes.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-pen-to-square me-2" aria-hidden="true"></i>Notes
                </a>
            </nav>

            {{-- Dados da sessão atual e botão de saída via POST com @csrf --}}
            <div class="border-top border-light border-opacity-25 pt-3 mt-3 small">
                <div class="px-2 mb-2">
                    <div class="fw-semibold">{{ auth()->user()->name }}</div>
                    <div class="text-white-50">{{ auth()->user()->role->label() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light w-100">
                        <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>Déconnexion
                    </button>
                </form>
            </div>
        </aside>
    @endif

    {{-- Área principal --}}
    <div class="flex-grow-1 d-flex flex-column min-vh-100">
        {{-- Barra superior simples quando quem entrou é Estudante --}}
        @if (auth()->check() && ! auth()->user()->isAdmin())
            <header class="navbar navbar-dark px-4" style="background-color: #1e3a8a;">
                <a href="{{ route('etudiant.bulletin') }}" class="navbar-brand fw-bold">
                    <i class="fa-solid fa-graduation-cap me-2" aria-hidden="true"></i>GradeFlow
                </a>
                <div class="d-flex align-items-center gap-3 text-white small">
                    <span>{{ auth()->user()->name }} ({{ auth()->user()->role->label() }})</span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">
                            <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>Déconnexion
                        </button>
                    </form>
                </div>
            </header>
        @endif

        <main class="container-fluid p-4 flex-grow-1">
            {{-- Mensagem de sucesso vinda de ->with('success', ...) --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            @endif

            {{-- Mensagem de erro vinda de ->with('error', ...) --}}
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            @endif

            {{-- Erros de validação dos formulários --}}
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- JavaScript do Bootstrap 5.3.3 validado por hash SRI --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
        referrerpolicy="no-referrer"></script>

{{-- Confirmação global para data-confirm e proteção contra duplo envio --}}
<script>
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (! (form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }

        if (form.dataset.confirm && ! window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = '1';
    });

    // Limpa o estado caso o navegador restaure a página pelo histórico (bfcache)
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting]').forEach((form) => {
            delete form.dataset.submitting;
        });
    });
</script>
</body>
</html>
