
@extends('layouts.app')

@section('title', 'Rejoindre un salon')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">

            <div class="card shadow border-0 rounded-4">
                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">
                        <h1 class="h3 fw-bold">Rejoindre un salon</h1>
                        <p class="text-muted">
                            Saisis le code du salon pour retrouver tes amis.
                        </p>
                    </div>

                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form action="{{ route('salons.join') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="code" class="form-label">
                                Code du salon
                            </label>

                            <input
                                type="text"
                                id="code"
                                name="code"
                                class="form-control text-uppercase @error('code') is-invalid @enderror"
                                value="{{ old('code') }}"
                                placeholder="Ex : AB12CD34"
                                maxlength="8"
                                required
                            >

                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="mot_de_passe" class="form-label">
                                Mot de passe
                                <span class="text-muted">(si le salon est privé)</span>
                            </label>

                            <input
                                type="password"
                                id="mot_de_passe"
                                name="mot_de_passe"
                                class="form-control @error('mot_de_passe') is-invalid @enderror"
                                placeholder="Mot de passe du salon"
                            >

                            @error('mot_de_passe')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                Rejoindre le salon
                            </button>

                            <a href="{{ route('home') }}"
                               class="btn btn-outline-secondary">
                                Retour à l'accueil
                            </a>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>
@endsection
