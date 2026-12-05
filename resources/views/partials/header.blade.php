<header class="main-header">
    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container">

            <!-- Logo -->
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">
                <span class="brand-icon">▶</span>
                VirtualShow
            </a>

            <!-- Menu mobile -->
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
                        <a class="nav-link" href="#about">
                            À propos
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#features">
                            Fonctionnalités
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('salons.create.form') }}" class="btn btn-create">
                            + Créer une salle
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('register.form') }}" class="btn btn-login">
                            Inscription
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('login.form') }}" class="btn btn-login">
                            Connexion
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>
</header>