
@extends('layouts.app')

@section('title', 'VirtualShow - Regardez ensemble')

@section('content')

    <!-- ACCUEIL -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">

                <!-- Texte de présentation -->
                <div class="col-lg-6">

                    <span class="hero-badge">
                        <span class="status-dot"></span>
                        LE VISIONNAGE ENSEMBLE, AUTREMENT
                    </span>

                    <h1 class="hero-title mt-4">
                        Regardez ensemble,
                        <span>même à distance.</span>
                    </h1>

                    <p class="hero-description mt-4">
                        Retrouvez vos amis dans une salle virtuelle,
                        partagez vos vidéos préférées et profitez
                        de chaque moment ensemble.
                    </p>

                    <div class="hero-actions mt-4">

                        <a href="#start" class="btn btn-primary-custom">
                            Créer une salle
                            <span>→</span>
                        </a>

                        <a href="#start" class="btn btn-outline-custom">
                            Rejoindre une salle
                        </a>

                    </div>

                    <div class="hero-info mt-4">
                        <span>✓ Gratuit</span>
                        <span>✓ Simple à utiliser</span>
                        <span>✓ Avec vos amis</span>
                    </div>

                </div>

                <!-- Aperçu visuel -->
                <div class="col-lg-6">

                    <div class="preview-card">

                        <div class="preview-header">
                            <div>
                                <span class="preview-dot"></span>
                                <span class="preview-dot"></span>
                                <span class="preview-dot"></span>
                            </div>

                            <span class="preview-room">
                                SALON DE VISIONNAGE
                            </span>
                        </div>

                        <div class="video-preview">

                            <div class="play-button">
                                ▶
                            </div>

                            <span class="video-label">
                                Votre prochaine soirée commence ici
                            </span>

                        </div>

                        <div class="preview-bottom">

                            <div>
                                <strong>Soirée entre amis</strong>
                                <p>3 participants</p>
                            </div>

                            <div class="participant-list">
                                <span>J</span>
                                <span>M</span>
                                <span>A</span>
                            </div>

                        </div>

                    </div>

                </div>

            </div>
        </div>
    </section>


    <!-- FEATURES SECTION -->
    <section class="features-section" id="features">

        <div class="container">

            <div class="section-heading text-center">

                <span class="section-label">
                    LES FONCTIONNALITÉS
                </span>

                <h2>
                    Tout pour partager de bons moments.
                </h2>

                <p>
                    Une expérience pensée pour profiter
                    de vos contenus avec vos proches.
                </p>

            </div>

            <div class="row g-4 mt-4">

                <div class="col-md-4">

                    <div class="feature-card">

                        <div class="feature-icon">▶</div>

                        <h3>Visionnage synchronisé</h3>

                        <p>
                            Regardez la même vidéo au même moment,
                            sans décalage entre les participants.
                        </p>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="feature-card">

                        <div class="feature-icon">💬</div>

                        <h3>Chat en direct</h3>

                        <p>
                            Discutez et partagez vos réactions
                            pendant le visionnage.
                        </p>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="feature-card">

                        <div class="feature-icon">👥</div>

                        <h3>Salles privées</h3>

                        <p>
                            Créez votre propre espace et invitez
                            facilement vos amis.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- HOW IT WORKS SECTION -->
    <section class="how-section" id="about">

        <div class="container">

            <div class="section-heading text-center">

                <span class="section-label">
                    COMMENT ÇA MARCHE ?
                </span>

                <h2>
                    Trois étapes, et c'est parti !
                </h2>

            </div>

            <div class="row g-4 mt-4">

                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">01</span>
                        <h3>Créez une salle</h3>
                        <p>
                            Lancez votre propre salle de visionnage
                            en quelques secondes.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">02</span>
                        <h3>Invitez vos amis</h3>
                        <p>
                            Partagez un lien pour permettre
                            à vos proches de vous rejoindre.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">03</span>
                        <h3>Profitez ensemble</h3>
                        <p>
                            Choisissez une vidéo et profitez
                            du moment avec vos amis.
                        </p>
                    </div>
                </div>

            </div>

        </div>

    </section>


    <!-- CALL TO ACTION -->
    <section class="cta-section" id="start">

        <div class="container">

            <div class="cta-card text-center">

                <h2>
                    Prêt à regarder ensemble ?
                </h2>

                <p>
                    Retrouvez vos amis et partagez
                    votre prochaine soirée vidéo.
                </p>

                <a href="{{ route('salons.create.form') }}" class="btn btn-primary-custom">
                    Créer ma première salle →
                </a>

                <a href="{{ route('salons.join.form') }}" class="btn btn-primary-custom">
                    Rejoindre une salle →
                </a>

            </div>

        </div>

    </section>

@endsection