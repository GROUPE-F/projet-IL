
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
        <h2> Salle de visionnage</h2>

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
            Les commandes de synchronisation seront intégrées
            ultérieurement.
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
                    required>

                <button type="submit">Envoyer</button>
            </form>

        </section>

        <section class="panel" id="users">

            <h3>Participants</h3>

            <div class="participant">
                <div class="avatar">F</div>
                <div>
                    <strong>Florian</strong>
                    <div class="status">● Connecté</div>
                </div>
            </div>

            <div class="participant">
                <div class="avatar">A</div>
                <div>
                    <strong>Alice</strong>
                    <div class="status">● Connectée</div>
                </div>
            </div>

            <div class="participant">
                <div class="avatar">T</div>
                <div>
                    <strong>Thomas</strong>
                    <div class="status">● Connecté</div>
                </div>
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
    // Gestion des onglets
    document.querySelectorAll('.tab').forEach(button => {
        button.addEventListener('click', () => {

            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            document.querySelectorAll('.panel').forEach(panel => {
                panel.classList.remove('active');
            });

            button.classList.add('active');

            document.getElementById(
                button.dataset.tab
            ).classList.add('active');
        });
    });

    // Chat de démonstration local
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const messages = document.getElementById('messages');

    chatForm.addEventListener('submit', event => {
        event.preventDefault();

        const message = messageInput.value.trim();

        if (!message) return;

        const messageElement = document.createElement('div');
        messageElement.className = 'message';

        const author = document.createElement('strong');
        author.textContent = 'Florian';

        const content = document.createElement('p');
        content.textContent = message;

        messageElement.append(author, content);
        messages.appendChild(messageElement);

        messageInput.value = '';
        messages.scrollTop = messages.scrollHeight;
    });

    // Commandes vidéo : placeholders pour la future intégration
    document.getElementById('playButton').addEventListener('click', () => {
        alert('La commande Lecture sera connectée au lecteur synchronisé.');
    });

    document.getElementById('pauseButton').addEventListener('click', () => {
        alert('La commande Pause sera connectée au lecteur synchronisé.');
    });

    // Copier le lien du salon
    document.getElementById('copyButton').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            alert('Lien du salon copié !');
        } catch (error) {
            alert('Impossible de copier le lien.');
        }
    });
</script>

</body>
</html>
