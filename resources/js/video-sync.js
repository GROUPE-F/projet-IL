export function demarrerSync(url, csrf) {
    let applique = false;
    let dernierEtat = null;

    const lecteur = () => window.lecteurVideo;

    function envoyer(etat) {
        const p = lecteur();
        if (!p || applique) return;
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ etat, position: p.getCurrentTime() }),
        });
    }

    function surChangement(e) {
        if (e.data === 1) envoyer('lecture');
        if (e.data === 2) envoyer('pause');
    }

    function appliquer(etat) {
        const p = lecteur();
        if (!p) return;
        applique = true;
        if (Math.abs(p.getCurrentTime() - etat.position) > 2) {
            p.seekTo(etat.position, true);
        }
        if (etat.etat === 'lecture') p.playVideo();
        if (etat.etat === 'pause') p.pauseVideo();
        setTimeout(() => { applique = false; }, 1500);
    }

    function interroger() {
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => (r.ok ? r.json() : null))
            .then(etat => {
                if (!etat) return;
                const p = lecteur();
                if (etat.etat !== dernierEtat) {
                    dernierEtat = etat.etat;
                    appliquer(etat);
                } else if (p && Math.abs(p.getCurrentTime() - etat.position) > 2) {
                    appliquer(etat);
                }
            });
    }

    const attente = setInterval(() => {
        const p = lecteur();
        if (p && p.addEventListener) {
            clearInterval(attente);
            p.addEventListener('onStateChange', surChangement);

            let derniere = p.getCurrentTime();
            setInterval(() => {
                const t = p.getCurrentTime();
                if (p.getPlayerState() === 2 && Math.abs(t - derniere) > 1) envoyer('seek');
                derniere = t;
            }, 1000);

            interroger();
            setInterval(interroger, 1000);
        }
    }, 500);
}
