@extends('layouts.app')

@section('title', 'Rejoindre un salon - VirtualShow')

@section('content')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4">
            <h1 class="text-center mb-4">Rejoindre un salon</h1>

            <form id="join-form" method="POST" action="{{ route('salons.join.submit') }}">
                @csrf

                <div class="mb-3">
                    <label for="code" class="form-label">Code du salon</label>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        class="form-control"
                        value="{{ old('code') }}"
                        placeholder="Exemple : ABCD1234"
                        maxlength="8"
                        required
                    >

                    @error('code')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3" id="password-container">
                    <label for="mot_de_passe" class="form-label">Mot de passe du salon</label>
                    <input
                        type="password"
                        id="mot_de_passe"
                        name="mot_de_passe"
                        class="form-control"
                        placeholder="Mot de passe (si salon privé)"
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Rejoindre le salon
                </button>
            </form>

        </div>
    </div>
</div>

</div>
<script>
    document.getElementById('join-form').addEventListener('submit', function (event) {
        const code = document.getElementById('code').value.trim();

        if (!code) {
            event.preventDefault();
            return;
        }

        const url = @json(route('salons.join.submit',['code' => '__CODE__']));

        this.action = url.replace('__CODE__', encodeURIComponent(code));
    });
</script>

@endsection