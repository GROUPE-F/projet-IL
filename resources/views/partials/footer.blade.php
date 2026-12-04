
<footer class="main-footer">

    <div class="container">

        <div class="row gy-4">

            <!-- Présentation -->
            <div class="col-md-5">

                <a href="{{ route('home') }}" class="footer-brand">
                    <span class="brand-icon">▶</span>
                    VirtualShow
                </a>

                <p class="footer-description mt-3">
                    Retrouvez vos amis et partagez vos vidéos
                    préférées, ensemble, où que vous soyez.
                </p>

            </div>

            <!-- Navigation -->
            <div class="col-md-3">

                <h6>Navigation</h6>

                <ul class="footer-links">
                    <li><a href="{{ route('home') }}">Accueil</a></li>
                    <li><a href="#about">À propos</a></li>
                    <li><a href="#features">Fonctionnalités</a></li>
                </ul>

            </div>

            <!-- Informations -->
            <div class="col-md-4">

                <h6>Informations</h6>

                <ul class="footer-links">
                    <li><a href="#">Conditions d'utilisation</a></li>
                    <li><a href="#">Politique de confidentialité</a></li>
                    <li><a href="#">Nous contacter</a></li>
                </ul>

            </div>

        </div>

        <hr class="footer-divider">

        <div class="footer-bottom">
            <p>
                &copy; {{ date('Y') }} VirtualShow.
                Tous droits réservés.
            </p>
        </div>

    </div>

</footer>
