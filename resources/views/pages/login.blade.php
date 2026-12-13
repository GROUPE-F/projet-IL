@extends('layouts.app')

@section('title', 'Connexion - VirtualShow')

@section('content')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="p-4 rounded-4 shadow"
             style="background: var(--bg-secondary);">

            <h1 class="text-center mb-2">Bienvenue !</h1>
            <p class="text-center mb-4"
               style="color: var(--text-secondary);">
                Connecte-toi à ton compte VirtualShow.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <p class="mb-0">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if (session('message'))
                <div class="alert alert-info">
                    {{ session('message') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Adresse e-mail
                    </label>
                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="exemple@email.com"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Mot de passe
                    </label>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Ton mot de passe"
                        required
                    >
                </div>

                <button type="submit"
                        class="btn w-100 mt-3"
                        style="background: var(--color-primary); color: white;">
                    Se connecter
                </button>
            </form>

            <div class="mt-4">
                <div class="text-center mb-3">
                    <span>Ou continuer sans compte</span>
                </div>

                <form action="{{ route('invite.submit') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="guest-name" class="form-label">Ton pseudo</label>
                        <input
                            type="text"
                            id="guest-name"
                            name="name"
                            class="form-control"
                            placeholder="Choisis un pseudo"
                            value="{{ old('name') }}"
                            maxlength="50"
                            required
                        >

                        @error('name')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-outline-light w-100">
                        Continuer en tant qu'invité
                    </button>
                </form>
            </div>

            <p class="text-center mt-4 mb-0">
                Pas encore de compte ?
                <a href="{{ route('register.form') }}">
                    Inscris-toi
                </a>
            </p>

        </div>
    </div>
</div>
</div>
@endsection