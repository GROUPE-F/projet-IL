
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VirtualShow - Salon</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #10131d;
            color: #fff;
        }

        .header {
            height: 70px;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #191e2c;
            border-bottom: 1px solid #303748;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #8b7cff;
        }

        .room-info {
            color: #b7bdd0;
            font-size: 14px;
        }

        .container {
            max-width: 1500px;
            margin: auto;
            padding: 25px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px;
            gap: 25px;
        }

        .video-section,
        .sidebar {
            background: #191e2c;
            border: 1px solid #303748;
            border-radius: 12px;
            padding: 20px;
        }

        .video-section h2 {
            margin-top: 0;
        }

        .video-container {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #080a10;
            border-radius: 10px;
            overflow: hidden;
        }

        .video-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }

        .video-controls {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        button {
            cursor: pointer;
            border: none;
            border-radius: 7px;
            padding: 11px 16px;
            background: #7564ee;
            color: white;
            font-weight: bold;
        }

        button:hover {
            background: #6251d8;
        }

        .tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
            border-bottom: 1px solid #303748;
        }

        .tab {
            background: transparent;
            color: #aeb5c8;
            padding: 12px 8px;
            flex: 1;
        }

        .tab.active {
            color: #a99cff;
            border-bottom: 2px solid #8b7cff;
        }

        .panel {
            display: none;
        }

        .panel.active {
            display: block;
        }

        .participant {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #303748;
        }

        .avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #7564ee;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
        }

        .messages {
            height: 300px;
            overflow-y: auto;
            margin-bottom: 15px;
        }

        .message {
            background: #252c3c;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            overflow-wrap: anywhere;
        }

        .message strong {
            color: #a99cff;
        }

        .chat-form {
            display: flex;
            gap: 7px;
        }

        .chat-form input {
            width: 100%;
            min-width: 0;
            padding: 12px;
            border: 1px solid #40495e;
            border-radius: 7px;
            background: #252c3c;
            color: white;
        }

        .status {
            color: #64d99b;
            font-size: 13px;
        }

        @media (max-width: 850px) {
            .container {
                grid-template-columns: 1fr;
                padding: 12px;
            }

            .header {
                padding: 0 15px;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <div class="logo">VirtualShow</div>

    <div class="room-info">
        Salon : {{ $salon->nom ?? 'Démonstration' }}
    </div>

    <span class="status">● En ligne</span>
</header>

<main class="container">

    <section class="video-section">
        <h2>Salle de visionnage</h2>

        <div class="video-container">
            <iframe
                src="https://www.youtube-nocookie.com/embed/jfKfPfyJRdk"
                title="Lecteur vidéo VirtualShow"
                allow="autoplay; encrypted-media; picture-in-picture"
                allowfullscreen>
            </iframe>
        </div>

        <div class="video-controls">
            <button type="button" id="playButton">▶ Lecture</button>
            <button type="button" id="pauseButton">⏸ Pause</button>
        </div>

        <p style="color:#aeb5c8;font-size:13px;">
            Les commandes de synchronisation vidéo seront intégrées
            dans une prochaine étape.
        </p>
    </section>

    <aside class="sidebar">

        <div class="tabs">
            <button class="tab active" data-tab="chat">Chat</button>
            <button class="tab" data-tab="users">Membres</button>
            <button class="tab" data-tab="management">Gestion</button>
        </div>

        <section class="panel active" id="chat">

            <h3>Discussion</h3>

            <div class="messages" id="messages">
                <div class="message">
                    <strong>VirtualShow</strong>
                    <p>Bienvenue dans le salon !</p>
                </div>
            </div>

            <form class="chat-form" id="chatForm">
                <input
                    type="text"
                    id="messageInput"
                    placeholder="Écrire un message..."
                    autocomplete="off"
                    maxlength="255"
                    required>

                <button type="submit">Envoyer</button>
            </form>

        </section>

        <section class="panel" id="users">

            <h3>Participants</h3>

            <div id="participantsList">
                <p>Chargement des participants...</p>
            </div>

        </section>

        <section class="panel" id="management">

            <h3>Gestion du salon</h3>

            <p>Paramètres du salon</p>

            <button type="button" id="copyButton">
                Copier le lien du salon
            </button>

            <p style="color:#aeb5c8;font-size:13px;">
                Les paramètres avancés seront ajoutés
                lors de l'intégration avec le back-end.
            </p>

        </section>

    </aside>

</main>

<script>
    // --------------------------------------------------
    // Configuration des URL générées par Laravel
    // --------------------------------------------------

    const code = @json($salon->code);

    const messagesUrl = @json(url('/salon/'.$salon->code.'/messages'));
    const messageUrl = @json(url('/salon/'.$salon->code.'/message'));
    const participantsUrl = @json(url('/salon/'.$salon->code.'/participants'));
    const videoUrl = @json(url('/salon/'.$salon->code.'/video'));

    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        .content;

    // --------------------------------------------------
    // Éléments HTML
    // --------------------------------------------------

    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const messages = document.getElementById('messages');
    const participantsList = document.getElementById('participantsList');

    // --------------------------------------------------
    // Afficher un message de manière sécurisée
    // --------------------------------------------------

    function afficherMessage(message) {
        const element = document.createElement('div');
        element.className = 'message';

        const auteur = document.createElement('strong');

        auteur.textContent =
            message.auteur ??
            `Utilisateur #${message.utilisateur_id ?? ''}`;

        const contenu = document.createElement('p');
        contenu.textContent = message.contenu ?? '';

        element.append(auteur, contenu);
        messages.appendChild(element);

        messages.scrollTop = messages.scrollHeight;
    }

    // --------------------------------------------------
    // Charger l'historique des messages
    // --------------------------------------------------

    async function chargerMessages() {
        try {
            const response = await fetch(messagesUrl, {
                headers: {
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            const historique = Array.isArray(data)
                ? data
                : (data.messages ?? data.data ?? []);

            messages.replaceChildren();

            historique.forEach(afficherMessage);

        } catch (error) {
            console.error(
                'Erreur chargement historique :',
                error
            );
        }
    }

    // --------------------------------------------------
    // Charger et afficher les vrais participants du salon
    // --------------------------------------------------

    async function chargerParticipants() {
        try {
            const response = await fetch(participantsUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const participants = await response.json();

            participantsList.replaceChildren();

            if (!Array.isArray(participants) || participants.length === 0) {
                const message = document.createElement('p');
                message.textContent = 'Aucun participant présent.';
                participantsList.appendChild(message);
                return;
            }

            const roles = {
                ADMIN: 'Administrateur',
                MODERATEUR: 'Modérateur',
                MEMBRE: 'Membre'
            };

            participants.forEach(personne => {
                const ligne = document.createElement('div');
                ligne.className = 'participant';

                const avatar = document.createElement('div');
                avatar.className = 'avatar';
                avatar.textContent = (personne.pseudo || '?')
                    .trim()
                    .charAt(0)
                    .toUpperCase();

                const informations = document.createElement('div');

                const pseudo = document.createElement('strong');
                pseudo.textContent = personne.pseudo || 'Utilisateur';

                const role = document.createElement('div');
                role.className = 'status';
                role.textContent = roles[personne.role] || personne.role || 'Membre';

                const statut = document.createElement('div');
                statut.style.fontSize = '12px';
                statut.style.color = '#aeb5c8';
                statut.textContent = personne.muet
                    ? '🔇 En sourdine'
                    : '● Connecté';

                if (personne.est_invite) {
                    statut.textContent += ' · Invité';
                }

                informations.append(pseudo, role, statut);
                ligne.append(avatar, informations);
                participantsList.appendChild(ligne);
            });

        } catch (error) {
            console.error('Erreur chargement participants :', error);

            participantsList.replaceChildren();
            const message = document.createElement('p');
            message.textContent = 'Impossible de charger les participants.';
            participantsList.appendChild(message);
        }
    }

    // --------------------------------------------------
    // Envoyer un message au serveur
    // --------------------------------------------------

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const contenu = messageInput.value.trim();

        if (!contenu) {
            return;
        }

        try {
            const response = await fetch(messageUrl, {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },

                credentials: 'same-origin',

                body: JSON.stringify({
                    contenu: contenu
                })
            });

            if (!response.ok) {
                const erreur = await response.text();

                throw new Error(
                    `Erreur HTTP ${response.status} : ${erreur}`
                );
            }

            messageInput.value = '';

        } catch (error) {
            console.error('Erreur envoi message :', error);

            alert("Le message n'a pas pu être envoyé.");
        }
    });

    // --------------------------------------------------
    // Écouter les nouveaux messages avec Laravel Echo
    // Canal public temporaire : à adapter après confirmation
    // de Meriem pour les canaux privés.
    // --------------------------------------------------

    if (window.Echo) {
        window.Echo
            .channel('salon.' + code)
            .listen('MessageSent', (event) => {
                afficherMessage(event);
            });
    } else {
        console.error("Laravel Echo n'est pas initialisé.");
    }

    // --------------------------------------------------
    // Gestion des onglets
    // --------------------------------------------------

    document.querySelectorAll('.tab').forEach(button => {
        button.addEventListener('click', () => {

            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            document.querySelectorAll('.panel').forEach(panel => {
                panel.classList.remove('active');
            });

            button.classList.add('active');

            document
                .getElementById(button.dataset.tab)
                .classList.add('active');
        });
    });

    // --------------------------------------------------
    // Copier le lien du salon
    // --------------------------------------------------

    document.getElementById('copyButton')
        .addEventListener('click', async () => {

            try {
                await navigator.clipboard.writeText(
                    window.location.href
                );

                alert('Lien du salon copié !');

            } catch (error) {
                console.error(error);
                alert('Impossible de copier le lien.');
            }
        });

    // --------------------------------------------------
    // Démarrer le chat et charger les participants
    // --------------------------------------------------

    chargerMessages();
    chargerParticipants();

    // Actualiser la liste des participants toutes les 15 secondes
    const participantsRefresh = setInterval(chargerParticipants, 15000);

    // Arrêter l'actualisation lorsque la page est quittée
    window.addEventListener('pagehide', () => {
        clearInterval(participantsRefresh);
    });

</script>

</body>
</html>
