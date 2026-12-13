import { demarrerSync } from './video-sync';
const element = document.getElementById('lecteur-youtube');

if (element) {
    const urlSourceVideo = element.dataset.url;
    const jetonVideo = element.dataset.csrf;
    demarrerSync(element.dataset.urlVideo, jetonVideo);
    
    let videoActuelle = null;
    let videoDemandee = null;
    let lecteur = null;
    let lecteurPret = false;
    
    // Extraire l'identifiant YouTube
    function extraireIdentifiant(lien) {
        try {
            const url = new URL(lien);
            let identifiant = null;
    
            if (url.hostname === 'youtu.be') {
                identifiant = url.pathname.split('/')[1];
            } else if (['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(url.hostname)) {
                identifiant = url.searchParams.get('v');
            }
    
            if (/^[a-zA-Z0-9_-]{11}$/.test(identifiant || '')) {
                return identifiant;
            }
        } catch (erreur) {
            return null;
        }
    
        return null;
    }
    
    // Afficher la video choisie
    function afficherVideo() {
        if (!window.YT || !window.YT.Player) return;
    
        if (!videoDemandee) {
            if (lecteurPret && videoActuelle) {
                lecteur.stopVideo();
            }
    
            videoActuelle = null;
            return;
        }
    
        if (!lecteur) {
            videoActuelle = videoDemandee;
    
            lecteur = new YT.Player('lecteur-youtube', {
                width: '100%',
                height: '100%',
                videoId: videoActuelle,
                playerVars: {
                    origin: window.location.origin
                },
                events: {
                    onReady: function(evenement) {
                        lecteurPret = true;
                        window.lecteurVideo = evenement.target;
                        afficherVideo();
                    }
                }
            });
    
        } else if (lecteurPret && videoActuelle !== videoDemandee) {
            videoActuelle = videoDemandee;
            lecteur.cueVideoById(videoActuelle);
        }
    }
    
    // Recuperer la video du salon
    let recuperationEnCours = false;
    
    async function recupererVideo() {
        if (recuperationEnCours) return;
    
        recuperationEnCours = true;
    
        try {
            const reponse = await fetch(urlSourceVideo, {
                headers: {'Accept': 'application/json'}
            });
    
            if (!reponse.ok) return;
    
            const donnees = await reponse.json();
    
            videoDemandee = donnees.video_id;
            afficherVideo();
    
        } catch (erreur) {
            console.error(erreur);
        } finally {
            recuperationEnCours = false;
        }
    }
    
    // Changer la video du salon
    const formulaireVideo = document.getElementById('formulaire-video');
    
    if (formulaireVideo) {
        formulaireVideo.addEventListener('submit', async function(evenement) {
            evenement.preventDefault();
    
            const lien = document.getElementById('lien-video').value;
            const identifiant = extraireIdentifiant(lien);
            const info = document.getElementById('info-video');
    
            if (!identifiant) {
                info.textContent = 'Lien YouTube invalide.';
                return;
            }
    
            try {
                const reponse = await fetch(urlSourceVideo, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': jetonVideo
                    },
                    body: JSON.stringify({
                        video_id: identifiant
                    })
                });
    
                if (reponse.ok) {
                    info.textContent = 'Vidéo ajoutée.';
                    recupererVideo();
                } else {
                    info.textContent = 'Impossible de changer la vidéo.';
                }
            } catch (erreur) {
                info.textContent = 'Erreur de connexion.';
            }
        });
    }
    
    window.onYouTubeIframeAPIReady = afficherVideo;
    
    // Charger l'API YouTube
    const scriptYoutube = document.createElement('script');
    scriptYoutube.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(scriptYoutube);
    
    // Actualiser la video toutes les deux secondes
    recupererVideo();
    setInterval(recupererVideo, 2000);
}
