{{-- Layout base para páginas públicas (login, registo e recuperação de palavra-passe) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'GradeFlow') }}</title>

    {{-- Bootstrap 5.3.3 e Font Awesome 6.5.2 com caminhos completos e SRI --}}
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
</head>
<body class="bg-light text-dark">
    {{-- Cartão centralizado com o conteúdo injetado pelo Laravel Breeze em $slot --}}
    <main class="min-vh-100 d-flex flex-column justify-content-center align-items-center p-3">
        <a href="{{ url('/') }}" class="text-decoration-none fs-3 fw-bold mb-4" style="color: #1e3a8a;">
            <i class="fa-solid fa-graduation-cap me-2" aria-hidden="true"></i>{{ config('app.name', 'GradeFlow') }}
        </a>

        <div class="card border-0 shadow-sm w-100" style="max-width: 440px;">
            <div class="card-body p-4">
                {{ $slot }}
            </div>
        </div>
    </main>

    {{-- JavaScript do Bootstrap 5.3.3 validado por hash SRI --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"
            referrerpolicy="no-referrer"></script>
</body>
</html>
