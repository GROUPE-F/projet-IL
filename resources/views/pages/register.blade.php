
@extends('layouts.app')

@section('title', 'Inscription - VirtualShow')

@section('content')

<section class="auth-section">
    <div class="container">
        <div class="auth-card">

            <div class="text-center mb-4">
                <div class="auth-logo">
                    <span class="brand-icon">▶</span>
                    VirtualShow
                </div>

                <h1 class="mt-4">Créer un compte</h1>
                <p class="auth-description">
                    Rejoins tes amis et partage tes vidéos préférées !
                </p>
            </div>

            <form action="{{ route('register.submit') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">
                        Nom d'utilisateur
                    </label>

                    <input
                        type="text"
                        class="form-control @error('name') is-invalid @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Ton nom"
                        required
                        autocomplete="name"
                    >

                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Adresse e-mail
                    </label>

                    <input
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="exemple@email.com"
                        required
                        autocomplete="email"
                    >

                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Mot de passe
                    </label>

                    <input
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        id="password"
                        name="password"
                        placeholder="Choisis un mot de passe"
                        required
                        autocomplete="new-password"
                    >

                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">
                        Confirmer le mot de passe
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Répète ton mot de passe"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn btn-register w-100">
                    Créer mon compte
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="auth-footer-text">
                    Tu as déjà un compte ?
                    <a href="{{ route('login.form') }}">Connecte-toi</a>
                </p>
            </div>

        </div>
    </div>
</section>

@endsection
