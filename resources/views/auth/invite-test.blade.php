<h1>Connexion en tant qu'invite</h1>

<form method="POST" action="{{ route('invite.submit') }}">

    @csrf

    <label>Pseudo :</label>

    <input type="text" name="name" required>

    <button type="submit">Rejoindre</button>

    <p>{{ $errors->first() }}</p>

</form>
