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
                    
                    @guest

                    @else
                    @if (!Auth::user()->est_invite)
                    <li class="nav-item">
                        <a href="{{ route('salons.create.form') }}" class="btn btn-create">
                            + Créer une salle
                        </a>
                    </li>
                    @endif
                    @endguest
                    

                    <li class="nav-item">
                        <a href="{{ route('salons.join.form') }}" class="btn btn-create">
                            Rejoindre un salon
                        </a>
                    </li>

                    @guest
                        {{-- Utilisateur non connecté --}}
                        <a href="{{ route('login.form') }}" class="btn btn-outline-light">
                            Connexion
                        </a>

                        <a href="{{ route('register.form') }}" class="btn btn-primary">
                            Inscription
                        </a>
                    @else
                        {{-- Utilisateur connecté --}}
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-danger">
                                Déconnexion
                            </button>
                        </form>
                    @endguest

                </ul>

            </div>

        </div>

    </nav>
</header>