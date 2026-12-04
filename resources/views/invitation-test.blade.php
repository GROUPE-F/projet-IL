<h1>Invitation</h1>

<p>Salon : {{ $salon->nom }}</p>

<form method="POST" action="{{ url('/invitation/' . $invitation->token) }}">

    @csrf

    @if ($salon->visibilite === 'PRIVE')

        <p>Mot de passe du salon :</p>
        <input type="password" name="mot_de_passe" required>

    @endif

    <p>{{ $errors->first() }}</p>

    <button type="submit">Rejoindre le salon</button>

</form>
