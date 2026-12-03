<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - VirtualShow</title>
</head>
<body>

    <h1>Connexion à VirtualShow</h1>

    <p>Page temporaire de test du backend.</p>

    @if ($errors->any())
        @foreach ($errors->all() as $erreur)
            <p style="color: red;">{{ $erreur }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('login.submit') }}">

        @csrf

        <label>Email :</label>
        <input type="email" name="email" value="{{ old('email') }}" required>

        <br><br>

        <label>Mot de passe :</label>
        <input type="password" name="password" required>

        <br><br>

        <button type="submit">Se connecter</button>

    </form>

</body>
</html>

<form method="POST" action="{{ route('logout') }}">

    @csrf

    <button type="submit">Se deconnecter</button>

</form>
