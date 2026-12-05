@extends('layouts.app')

@section('title', 'Créer un salon - VirtualShow')

@section('content')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
                    <div class="p-4 rounded-4 shadow" style="background: var(--bg-secondary);">

            <h1 class="text-center mb-2">Créer un salon</h1>

            <p class="text-center mb-4"
               style="color: var(--text-secondary);">
                Crée ton espace et invite tes amis à te rejoindre.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <p class="mb-0">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('salons.create.submit') }}">
                @csrf

                {{-- Nom du salon --}}
                <div class="mb-4">
                    <label for="nom" class="form-label">
                        Nom du salon
                    </label>

                    <input
                        type="text"
                        name="nom"
                        id="nom"
                        class="form-control"
                        value="{{ old('nom') }}"
                        placeholder="Exemple : Soirée cinéma"
                        maxlength="255"
                        required
                    >
                </div>

                {{-- Visibilité --}}
                <div class="mb-4">
                    <label class="form-label">
                        Visibilité du salon
                    </label>

                    <div class="form-check">
                        <input
                            type="radio"
                            name="visibilite"
                            id="public"
                            value="PUBLIC"
                            class="form-check-input"
                            {{ old('visibilite', 'PUBLIC') === 'PUBLIC' ? 'checked' : '' }}
                        >
                        <label for="public" class="form-check-label">
                            Public
                        </label>
                    </div>

                    <div class="form-check">
                        <input
                            type="radio"
                            name="visibilite"
                            id="prive"
                            value="PRIVE"
                            class="form-check-input"
                            {{ old('visibilite') === 'PRIVE' ? 'checked' : '' }}
                        >
                        <label for="prive" class="form-check-label">
                            Privé
                        </label>
                    </div>
                </div>

                {{-- Mot de passe --}}
                <div class="mb-4" id="passwordContainer"
                     style="{{ old('visibilite') === 'PRIVE' ? '' : 'display: none;' }}">

                    <label for="mot_de_passe" class="form-label">
                        Mot de passe du salon
                    </label>

                    <input
                        type="password"
                        name="mot_de_passe"
                        id="mot_de_passe"
                        class="form-control"
                        placeholder="Choisis un mot de passe"
                        minlength="8"
                    >
                </div>

                <button type="submit"
                        class="btn w-100 mt-2"
                        style="background: var(--color-primary); color: white;">
                    Créer mon salon
                </button>

            </form>

        </div>
    </div>
</div>
</div>

<script>
    const publicRadio = document.getElementById('public');
    const priveRadio = document.getElementById('prive');
    const passwordContainer = document.getElementById('passwordContainer');
    const passwordInput = document.getElementById('mot_de_passe');

    function updatePasswordField() {
        const isPrivate = priveRadio.checked;

        passwordContainer.style.display = isPrivate ? 'block' : 'none';
        passwordInput.required = isPrivate;

        if (!isPrivate) {
            passwordInput.value = '';
        }
    }

    publicRadio.addEventListener('change', updatePasswordField);
    priveRadio.addEventListener('change', updatePasswordField);
</script>

@endsection