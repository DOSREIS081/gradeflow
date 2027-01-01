{{-- Página de início de sessão estilizada em Bootstrap 5 dentro de layouts/guest.blade.php --}}
<x-guest-layout>
    {{-- Mensagem de estado da sessão (ex.: após redefinir a palavra-passe) --}}
    @if (session('status'))
        <div class="alert alert-success small mb-3" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        {{-- Endereço de e-mail (mantém o valor em caso de erro de autenticação) --}}
        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Adresse e-mail</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   maxlength="255"
                   required
                   autofocus
                   autocomplete="username"
                   @error('email') aria-invalid="true" aria-describedby="email-erreur" @enderror
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div id="email-erreur" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- Palavra-passe com botão opcional para alternar visibilidade --}}
        <div class="mb-3">
            <label for="password" class="form-label fw-semibold">Mot de passe</label>
            <div class="input-group has-validation">
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       @error('password') aria-invalid="true" aria-describedby="password-erreur" @enderror
                       class="form-control @error('password') is-invalid @enderror">
                <button type="button"
                        class="btn btn-outline-secondary"
                        aria-label="Afficher ou masquer le mot de passe"
                        aria-pressed="false"
                        onclick="const input = document.getElementById('password'); const visible = input.type === 'text'; input.type = visible ? 'password' : 'text'; this.setAttribute('aria-pressed', String(! visible));">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                </button>
                @error('password')
                    <div id="password-erreur" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Mantém a opção marcada caso a tentativa anterior falhe --}}
        <div class="form-check mb-3">
            <input id="remember_me"
                   type="checkbox"
                   name="remember"
                   value="1"
                   @checked(old('remember'))
                   class="form-check-input">
            <label for="remember_me" class="form-check-label small">Se souvenir de moi</label>
        </div>

        {{-- Link de recuperação de palavra-passe e botão principal --}}
        <div class="d-flex justify-content-between align-items-center gap-2">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="small text-decoration-none">
                    Mot de passe oublié ?
                </a>
            @endif

            <button type="submit" class="btn btn-primary ms-auto">
                <i class="fa-solid fa-right-to-bracket me-1" aria-hidden="true"></i>Se connecter
            </button>
        </div>
    </form>
</x-guest-layout>
