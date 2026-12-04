
<header class="main-header">
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">

            <!-- Logo -->
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">
                <span class="brand-icon">▶</span>
                VirtualShow
            </a>

            <!-- Bouton menu mobile -->
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Ouvrir le menu"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation -->
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}">
                            Accueil
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}{{ route('home') }}#about">
                            À propos
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}{{ route('home') }}#features">
                            Fonctionnalités
                        </a>
                    </li>

                    @auth
                        <li class="nav-item">
                            <a href="{{ route('salons.create') }}" class="btn btn-create">
                                + Créer un salon
                            </a>
                        </li>
                        </a>
                    </li>

                    @auth
                        <li class="nav-item">
                            <a href="{{ route('salons.create') }}" class="btn btn-create">
                                + Créer un salon
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('salons.join.form') }}" class="btn btn-login">
                                Rejoindre un salon
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('salons.join.form') }}" class="btn btn-login">
                                Rejoindre un salon
                            </a>
                        </li>

                        <li class="nav-item">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-light">
                                    Déconnexion
                                </button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item">
                            <a href="{{ route('login') }}" class="btn btn-login">
                                Connexion
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('register') }}" class="btn btn-create">
                                Inscription
                            </a>
                        </li>
                    @endauth

                </ul>
            </div>

        </div>
    </nav>
</header>
