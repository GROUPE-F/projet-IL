
@extends('layouts.app')

@section('title', 'Créer un salon')

@section('content')
<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">

            <div class="card shadow border-0 rounded-4">
                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">
                        <h1 class="h3 fw-bold">Créer un salon</h1>
                        <p class="text-muted">
                            Crée ton espace et invite tes amis à te rejoindre.
                        </p>
                    </div>

                    <form action="{{ route('salons.store') }}" method="POST">
                        @csrf

                        {{-- Nom du salon --}}
                        <div class="mb-3">
                            <label for="nom" class="form-label">
                                Nom du salon
                            </label>

                            <input
                                type="text"
                                class="form-control @error('nom') is-invalid @enderror"
                                id="nom"
                                name="nom"
                                value="{{ old('nom') }}"
                                placeholder="Ex : Soirée cinéma"
                                required
                                maxlength="255"
                            >

                            @error('nom')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Visibilité --}}
                        <div class="mb-3">
                            <label for="visibilite" class="form-label">
                                Visibilité du salon
                            </label>

                            <select
                                class="form-select @error('visibilite') is-invalid @enderror"
                                id="visibilite"
                                name="visibilite"
                                required
                            >
                                <option value="public"
                                    {{ old('visibilite', 'public') === 'public' ? 'selected' : '' }}>
                                    Public — Tout le monde peut le rejoindre
                                </option>

                                <option value="prive"
                                    {{ old('visibilite') === 'prive' ? 'selected' : '' }}>
                                    Privé — Accès protégé par mot de passe
                                </option>
                            </select>

                            @error('visibilite')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Mot de passe --}}
                        <div class="mb-4" id="password-container" hidden>
                            <label for="mot_de_passe" class="form-label">
                                Mot de passe du salon
                            </label>

                            <input
                                type="password"
                                class="form-control @error('mot_de_passe') is-invalid @enderror"
                                id="mot_de_passe"
                                name="mot_de_passe"
                                placeholder="Choisis un mot de passe"
                            >

                            @error('mot_de_passe')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Boutons --}}
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                Créer mon salon
                            </button>

                            <a href="{{ route('home') }}"
                               class="btn btn-outline-secondary">
                                Annuler
                            </a>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>

<script>
    const visibilite = document.getElementById('visibilite');
    const passwordContainer = document.getElementById('password-container');
    const passwordInput = document.getElementById('mot_de_passe');

    function updatePasswordField() {
        const isPrivate = visibilite.value === 'prive';

        passwordContainer.hidden = !isPrivate;
        passwordInput.required = isPrivate;

        if (!isPrivate) {
            passwordInput.value = '';
        }
    }

    visibilite.addEventListener('change', updatePasswordField);
    updatePasswordField();
</script>
@endsection
