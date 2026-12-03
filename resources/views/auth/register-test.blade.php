<h1>Inscription</h1>

<form method="POST" action="{{ route('register.submit') }}">

    @csrf

    <p>Nom :</p>
    <input type="text" name="name" required>

    <p>Email :</p>
    <input type="email" name="email" required>

    <p>Mot de passe :</p>
    <input type="password" name="password" required>

    <p>Confirmer le mot de passe :</p>
    <input type="password" name="password_confirmation" required>

    <p>{{ $errors->first() }}</p>

    <button type="submit">S'inscrire</button>

</form>
