
@extends('layouts.app')

@section('title', 'VirtualShow - Salon')

@section('content')
<style>
    * { box-sizing: border-box; }

    .salon-page {
        min-height: 80vh;
        padding: 24px;
        background: #10131d;
        color: #fff;
        font-family: Arial, sans-serif;
    }

    .salon-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 18px 22px;
        margin-bottom: 20px;
        background: #191e2c;
        border: 1px solid #303748;
        border-radius: 12px;
    }

    .salon-header h1 {
        margin: 0;
        color: #a99cff;
        font-size: 22px;
    }

    .salon-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 360px;
        gap: 20px;
        max-width: 1500px;
        margin: auto;
    }

    .salon-card {
        min-width: 0;
        padding: 20px;
        background: #191e2c;
        border: 1px solid #303748;
        border-radius: 12px;
    }

    .video-frame {
        width: 100%;
        aspect-ratio: 16 / 9;
        border: 0;
        border-radius: 10px;
        background: #080a10;
    }

    .tabs {
        display: flex;
        gap: 5px;
        margin-bottom: 18px;
        border-bottom: 1px solid #303748;
    }

    .tab {
        flex: 1;
        padding: 12px 6px;
        border: 0;
        border-radius: 0;
        background: transparent;
        color: #aeb5c8;
        cursor: pointer;
    }

    .tab.active {
        color: #a99cff;
        border-bottom: 2px solid #8b7cff;
    }

    .panel { display: none; }
    .panel.active { display: block; }

    .messages {
        height: 340px;
        overflow-y: auto;
        padding: 8px;
        margin-bottom: 14px;
        background: #111622;
        border-radius: 8px;
    }

    .message {
        padding: 10px;
        margin-bottom: 9px;
        overflow-wrap: anywhere;
        background: #252c3c;
        border-radius: 8px;
    }

    .message strong {
        display: block;
        margin-bottom: 5px;
        color: #a99cff;
    }

    .message p { margin: 0; }

    .message {
        cursor: context-menu;
    }

    .message-context-menu {
        display: none;
        position: fixed;
        z-index: 10000;
        min-width: 190px;
        padding: 6px;
        background: #252c3c;
        border: 1px solid #40495e;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, .4);
    }

    .message-context-menu button {
        width: 100%;
        padding: 10px;
        text-align: left;
        color: #ff8585;
        background: transparent;
        border: 0;
        border-radius: 5px;
        cursor: pointer;
    }

    .message-context-menu button:hover {
        background: #3a3040;
    }

    .chat-form {
        display: flex;
        gap: 8px;
    }

    .chat-form input {
        flex: 1;
        min-width: 0;
        padding: 12px;
        color: white;
        background: #252c3c;
        border: 1px solid #40495e;
        border-radius: 7px;
    }

    .salon-page button.send-button,
    .salon-page button.action-button {
        padding: 11px 15px;
        color: white;
        background: #7564ee;
        border: 0;
        border-radius: 7px;
        cursor: pointer;
    }

    .salon-page button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .participant {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #303748;
        cursor: context-menu;
    }

    .avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        color: white;
        background: #7564ee;
        border-radius: 50%;
        font-weight: bold;
    }

    .participant-status {
        margin-top: 4px;
        color: #aeb5c8;
        font-size: 12px;
    }

    .connection-status {
        margin: 10px 0;
        color: #aeb5c8;
        font-size: 13px;
    }

    .connection-status.connected { color: #64d99b; }
    .connection-status.error { color: #ff8585; }

    .sanctions-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1001;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(0, 0, 0, .7);
    }

    .sanctions-modal-content {
        width: 100%;
        max-width: 500px;
        max-height: 80vh;
        overflow-y: auto;
        padding: 20px;
        color: white;
        background: #252c3c;
        border: 1px solid #40495e;
        border-radius: 10px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, .5);
    }

    .sanctions-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }

    .sanctions-modal-header h2 {
        margin: 0;
    }

    .sanctions-close-button {
        padding: 6px 10px;
        color: white;
        background: #40495e;
        border: 0;
        border-radius: 5px;
        cursor: pointer;
    }

    /* Présentation des durées d'exclusion. */
    #dureesRapides {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin: 15px 0 20px;
    }

    #dureesRapides button {
        min-height: 42px;
        padding: 9px;
        color: white;
        background: #353e52;
        border: 1px solid #59647d;
        border-radius: 7px;
        cursor: pointer;
    }

    #dureesRapides button:hover {
        background: #554a91;
        border-color: #a99cff;
    }

    #dureesRapides button.active {
        background: #554a91;
        border: 2px solid #a99cff;
        color: #ffffff;
        font-weight: bold;
    }

    #dureeSelectionnee {
        color: #a99cff;
    }

    #dureeExclusion {
        display: block;
        width: 100%;
        margin: 18px 0;
        accent-color: #8b7cff;
        cursor: pointer;
    }

    #confirmerExclusion {
        width: 100%;
        margin-top: 10px;
    }

    @media (max-width: 850px) {
        .salon-grid { grid-template-columns: 1fr; }
        .salon-page { padding: 12px; }
        .salon-header {
            align-items: flex-start;
            flex-direction: column;
        }
        .tabs {
            gap: 3px;
        }

        .tab {
            min-width: 0;
            padding: 10px 3px;
            font-size: 13px;
            white-space: nowrap;
        }

        .chat-form {
            gap: 6px;
        }

        .chat-form input {
            padding: 10px;
            font-size: 14px;
        }

        .salon-page .chat-form .send-button {
            padding: 10px 12px;
            white-space: nowrap;
        }

        .messages {
            height: 45vh;
            min-height: 220px;
            max-height: 320px;
        }

        #management .action-button {
            width: 100%;
            margin-bottom: 8px;
        }

        .sanctions-modal {
            padding: 10px;
        }

        .sanctions-modal-content {
            max-height: 85vh;
            padding: 15px;
        }

        .sanctions-modal-content .message p {
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .sanctions-modal-content .message button {
            width: 100%;
            margin-top: 10px;
        }

        .participant {
            align-items: flex-start;
            gap: 10px;
            padding: 14px 0;
        }

        .participant > div:last-child {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .participant-status {
            line-height: 1.4;
        }

        .message-context-menu {
            min-width: 210px;
            max-width: calc(100vw - 20px);
        }

        .message-context-menu button {
            min-height: 44px;
            padding: 12px;
            font-size: 14px;
        }
    }

    .salon-header > div {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 18px;
    }

    .salon-header > div span {
        display: inline-block;
        padding: 7px 10px;
        color: #c5c9d8;
        font-size: 14px;
        background: #252c3c;
        border: 1px solid #40495e;
        border-radius: 7px;
    }
</style>

<div class="salon-page">
    <header class="salon-header">
        <h1>VirtualShow</h1>
        <div>
            <span>Salon : {{ $salon->nom }}</span>
            <span>Code : {{ $salon->code }}</span>
            <span>
                Visibilité :
                {{ $salon->visibilite === 'PRIVE' ? 'Privé' : 'Public' }}
            </span>
        </div>
    </header>

    <main class="salon-grid">
        <section class="salon-card">
            <h2>Salle de visionnage</h2>

            @include('partials.video-salon')
        </section>

        <aside class="salon-card">
            <nav class="tabs">
                <button type="button" class="tab active" data-tab="chat">
                    Chat
                </button>
                <button type="button" class="tab" data-tab="users">
                    Membres
                </button>
                <button type="button" class="tab" data-tab="management">
                    Gestion
                </button>
            </nav>

            <section class="panel active" id="chat">
                <h2>Discussion</h2>

                <p id="chatStatus" class="connection-status">
                    Actualisation automatique des messages...
                </p>

                <div
                    class="messages"
                    id="messages"
                    aria-live="polite"
                    aria-label="Messages du salon">
                </div>

                <div id="messageContextMenu" class="message-context-menu">
                    <button type="button" id="deleteMessageButton">
                        🗑️ Supprimer le message
                    </button>
                </div>

                <form class="chat-form" id="chatForm">
                    <input
                        type="text"
                        id="messageInput"
                        maxlength="255"
                        placeholder="Écrire un message..."
                        autocomplete="off"
                        required>

                    <button class="send-button" id="sendButton" type="submit">
                        Envoyer
                    </button>
                </form>
            </section>

            <section class="panel" id="users">
                <h2>Participants</h2>
                <div id="participantsList">
                    Chargement des participants...
                </div>
                <div id="participantContextMenu" class="message-context-menu">
                    <button type="button" data-action="moderateur" id="nommerModerateurButton">
                        Nommer modérateur
                    </button>
                    <button type="button" data-action="membre" id="retrograderMembreButton">
                        Rétrograder en membre
                    </button>
                    <button type="button" data-action="muet">
                        Mettre en sourdine
                    </button>
                    <button type="button" data-action="exclure">
                        Exclure du salon
                    </button>
                    <button type="button" data-action="bannir">
                        Bannir du salon
                    </button>
                    <button type="button" data-action="sanctions">
                        Voir les sanctions
                    </button>
                </div>
                <div id="sanctionsModal" class="sanctions-modal">
                    <div class="sanctions-modal-content" role="dialog" aria-modal="true" aria-labelledby="sanctionsTitle">
                        <div class="sanctions-modal-header">
                            <h2 id="sanctionsTitle">Sanctions actives</h2>

                            <button
                                type="button"
                                id="closeSanctionsModal"
                                class="sanctions-close-button">
                                Fermer
                            </button>
                        </div>

                        <div id="sanctionsList">
                            Chargement des sanctions...
                        </div>
                    </div>
                </div>
                <div id="exclusionModal" class="sanctions-modal">
                    <div class="sanctions-modal-content" role="dialog" aria-modal="true" aria-labelledby="exclusionTitle">
                        <div class="sanctions-modal-header">
                            <h2 id="exclusionTitle">Exclure un participant</h2>
                            <button type="button" id="annulerExclusion" class="sanctions-close-button">
                                Annuler
                            </button>
                        </div>

                        <p>Choisissez la durée de l'exclusion :</p>

                        <div id="dureesRapides">
                            <button type="button" data-duree="5">5 minutes</button>
                            <button type="button" data-duree="15">15 minutes</button>
                            <button type="button" data-duree="60">1 heure</button>
                            <button type="button" data-duree="1440">24 heures</button>
                            <button type="button" data-duree="4320">3 jours</button>
                            <button type="button" data-duree="7200">5 jours</button>
                            <button type="button" data-duree="10080">7 jours</button>
                        </div>

                        <p>
                            Ou choisissez une durée personnalisée :
                            <strong id="dureeSelectionnee">30 minutes</strong>
                        </p>

                        <input
                            type="range"
                            id="dureeExclusion"
                            min="30"
                            max="10080"
                            step="5"
                            value="30"
                        >

                        <div>
                            <button type="button" id="confirmerExclusion" class="action-button">
                                Confirmer l'exclusion
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel" id="management">
                <h2>Gestion du salon</h2>

                <form
                    method="POST"
                    action="{{ url('/salon/'.$salon->code.'/quitter') }}"
                    id="quitterSalonForm"
                    onsubmit="return confirm('Voulez-vous vraiment quitter ce salon ?');"
                >
                    @csrf
                    <button type="submit" class="action-button" id="quitterSalonButton" hidden>
                        Quitter le salon
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ url('/salon/'.$salon->code.'/fermer') }}"
                    id="fermerSalonForm"
                    onsubmit="return confirm('Voulez-vous vraiment fermer ce salon ?');"
                >
                    @csrf
                    <button type="submit" class="action-button" id="fermerSalonButton" hidden>
                        Fermer le salon
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ url('/salon/'.$salon->code.'/sauvegarder') }}"
                    id="sauvegarderSalonForm"
                    onsubmit="return confirm('Voulez-vous vraiment sauvegarder ce salon ?');"
                >
                    @csrf
                    <button type="submit" class="action-button" id="sauvegarderSalonButton" hidden>
                        Sauvegarder le salon
                    </button>
                </form>

                <button type="button" class="action-button" id="invitationButton" hidden>
                    Générer une invitation
                </button>

                <div id="invitationResult" style="display: none; margin-top: 12px;">
                    <p id="invitationExpiration"></p>
                    <input
                        type="text"
                        id="invitationLink"
                        readonly
                        style="width: 100%; padding: 10px; margin-bottom: 8px;"
                    >
                    <button type="button" class="action-button" id="copyInvitationButton">
                        Copier l'invitation
                    </button>
                </div>
            </section>
        </aside>
    </main>
</div>

<script>
(() => {
    'use strict';

    // URLs générées par Laravel : compatibles avec le chemin du serveur.
    const code = @json($salon->code);
    const messagesUrl = @json(url('/salon/'.$salon->code.'/messages'));
    const messageUrl = @json(url('/salon/'.$salon->code.'/message'));
    const participantsUrl = @json(url('/salon/'.$salon->code.'/participants'));
    const moderationUrl = @json(url('/salon/'.$salon->code));
    const sanctionsUrl = @json(url('/salon/'.$salon->code.'/sanctions'));
    const invitationUrl = @json(url('/salon/'.$salon->code.'/invitation'));
    const csrfToken = @json(csrf_token());
    const currentUserId = @json(auth()->id());
    const deleteMessageButton = document.getElementById('deleteMessageButton');
    const messageContextMenu = document.getElementById('messageContextMenu');
    const participantContextMenu = document.getElementById('participantContextMenu');
    const nommerModerateurButton = document.getElementById('nommerModerateurButton');
    const retrograderMembreButton = document.getElementById('retrograderMembreButton');
    const mettreEnSourdineButton = participantContextMenu.querySelector('[data-action="muet"]');
    const exclureParticipantButton = participantContextMenu.querySelector('[data-action="exclure"]');
    const bannirParticipantButton = participantContextMenu.querySelector('[data-action="bannir"]');
    const voirSanctionsButton = participantContextMenu.querySelector('[data-action="sanctions"]');
    const sanctionsModal = document.getElementById('sanctionsModal');
    const closeSanctionsModalButton = document.getElementById('closeSanctionsModal');
    const exclusionModal = document.getElementById('exclusionModal');
    const annulerExclusionButton = document.getElementById('annulerExclusion');
    const confirmerExclusionButton = document.getElementById('confirmerExclusion');
    const dureeExclusionSlider = document.getElementById('dureeExclusion');
    const dureeSelectionnee = document.getElementById('dureeSelectionnee');
    const dureesRapides = document.getElementById('dureesRapides');

    let dureeChoisie = 30;

    function formaterDuree(minutes) {
        if (minutes < 60) {
            return `${minutes} minute${minutes > 1 ? 's' : ''}`;
        }

        if (minutes < 1440) {
            const heures = minutes / 60;
            return `${heures} heure${heures > 1 ? 's' : ''}`;
        }

        const jours = minutes / 1440;
        return `${jours} jour${jours > 1 ? 's' : ''}`;
    }

    function actualiserDureeSelectionnee() {
        dureeSelectionnee.textContent = formaterDuree(dureeChoisie);
    }

    function actualiserChoixRapide() {
        dureesRapides.querySelectorAll('button[data-duree]').forEach(bouton => {
            bouton.classList.toggle(
                'active',
                Number(bouton.dataset.duree) === dureeChoisie
            );
        });
    }

    let participantSelectionne = null;
    let peutSupprimerMessages = false;
    let roleConnecte = null;
    let messageSelectionne = null;

    const messagesElement = document.getElementById('messages');
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    const chatStatus = document.getElementById('chatStatus');
    const participantsList = document.getElementById('participantsList');
    const sanctionsList = document.getElementById('sanctionsList');

    async function chargerSanctions() {
        sanctionsList.textContent = 'Chargement des sanctions...';

        try {
            const response = await fetch(sanctionsUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const sanctions = await response.json();

            sanctionsList.replaceChildren();

            if (!Array.isArray(sanctions)) {
                sanctionsList.textContent = 'Format de sanctions invalide.';
                return;
            }

            const sanctionsDuParticipant = sanctions.filter(sanction =>
                Number(sanction.utilisateur_id) === Number(participantSelectionne)
            );

            if (sanctionsDuParticipant.length === 0) {
                sanctionsList.textContent = 'Aucune sanction active pour ce participant.';
                return;
            }

            sanctionsDuParticipant.forEach(sanction => {
                const bloc = document.createElement('div');
                bloc.className = 'message';

                const pseudo = document.createElement('strong');
                pseudo.textContent = sanction.pseudo || 'Utilisateur';

                const details = document.createElement('p');

                const expiration = sanction.date_expiration
                    ? new Date(sanction.date_expiration).toLocaleString('fr-FR')
                    : null;

                details.textContent =
                    `${sanction.type} — ${sanction.motif || 'Aucun motif'} — ${sanction.date || ''}` +
                    (expiration ? ` — Fin prévue : ${expiration}` : '');

                const boutonLever = document.createElement('button');
                boutonLever.type = 'button';
                boutonLever.textContent = 'Lever la sanction';
                boutonLever.dataset.sanctionId = sanction.id;
                boutonLever.className = 'action-button';

                bloc.append(pseudo, details, boutonLever);
                sanctionsList.appendChild(bloc);
            });

        } catch (error) {
            console.error('Erreur de chargement des sanctions :', error);
            sanctionsList.textContent = 'Impossible de charger les sanctions.';
        }
    }

    // Conserve les messages par identifiant pour éviter les doublons.
    const messagesById = new Map();
    let temporaryId = 0;

    function afficherMessages() {
        const messages = Array.from(messagesById.values());

        messages.sort((a, b) => {
            const dateA = new Date(a.date_envoi || 0).getTime();
            const dateB = new Date(b.date_envoi || 0).getTime();

            if (dateA !== dateB) return dateA - dateB;
            return Number(a.id || 0) - Number(b.id || 0);
        });

        const etaitEnBas =
            messagesElement.scrollHeight -
            messagesElement.scrollTop -
            messagesElement.clientHeight < 60;

        messagesElement.replaceChildren();

        messages.forEach(message => {
            const bloc = document.createElement('div');
            bloc.className = 'message';

            bloc.dataset.messageId = message.id;

            const auteur = document.createElement('strong');
            auteur.textContent =
                message.auteur ||
                (message.utilisateur_id
                    ? `Utilisateur #${message.utilisateur_id}`
                    : 'Utilisateur');

            const contenu = document.createElement('p');
            contenu.textContent = message.contenu || '';

            bloc.append(auteur, contenu);
            messagesElement.appendChild(bloc);
        });

        if (etaitEnBas) {
            messagesElement.scrollTop = messagesElement.scrollHeight;
        }
    }

    function ajouterMessage(message) {
        if (!message || typeof message.contenu !== 'string') return;

        // Les événements et l'historique contiennent normalement un ID.
        if (message.id !== undefined && message.id !== null) {
            const id = String(message.id);

            if (messagesById.has(id)) return;

            messagesById.set(id, message);
        } else {
            // Repli si l'API ne fournit pas d'identifiant.
            messagesById.set(`temp-${++temporaryId}`, message);
        }

        afficherMessages();
    }

    async function chargerMessages() {
        try {
            const response = await fetch(messagesUrl, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
				credentials: 'same-origin',
				cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            const historique = Array.isArray(data)
                ? data
                : (data.messages ?? data.data ?? []);

            // Synchroniser les messages avec l'historique du serveur.
            messagesById.clear();

            historique.forEach(message => {
                if (message && message.id !== undefined && message.id !== null) {
                    messagesById.set(String(message.id), message);
                }
            });

        afficherMessages();
        } catch (error) {
            console.error('Erreur de chargement des messages :', error);
            chatStatus.textContent =
                'Impossible de charger l’historique des messages.';
            chatStatus.className = 'connection-status error';
        }
    }

    chatForm.addEventListener('submit', async event => {
        event.preventDefault();

        const contenu = messageInput.value.trim();
        if (!contenu) return;

        sendButton.disabled = true;

        try {
            const response = await fetch(messageUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ contenu })
            });

            if (!response.ok) {
                const detail = await response.text();
                throw new Error(`Erreur HTTP ${response.status} : ${detail}`);
            }

            messageInput.value = '';
			messageInput.focus();

			// Récupérer immédiatement le message enregistré
			await chargerMessages();
        } catch (error) {
            console.error('Erreur lors de l’envoi :', error);
            alert("Le message n'a pas pu être envoyé.");
        } finally {
            sendButton.disabled = false;
        }
    });

    async function chargerParticipants() {
        try {
            const response = await fetch(participantsUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();
            const participants = Array.isArray(data)
                ? data
                : (data.participants ?? data.data ?? []);
            const participantConnecte = participants.find(
                personne => Number(personne.id) === Number(currentUserId)
            );

            roleConnecte = participantConnecte?.role || null;

            document.getElementById('quitterSalonButton').hidden =
                roleConnecte === 'ADMIN' || !roleConnecte;

            document.getElementById('fermerSalonButton').hidden =
                roleConnecte !== 'ADMIN';

            document.getElementById('sauvegarderSalonButton').hidden =
                roleConnecte !== 'ADMIN';

            document.getElementById('invitationButton').hidden =
                !['ADMIN', 'MODERATEUR'].includes(roleConnecte);

            peutSupprimerMessages = Boolean(
                participantConnecte &&
                ['ADMIN', 'MODERATEUR'].includes(participantConnecte.role)
            );

            participantsList.replaceChildren();

            if (!participants.length) {
                participantsList.textContent =
                    'Aucun participant présent.';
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

                ligne.dataset.participantId = personne.id;
                ligne.dataset.participantRole = personne.role || '';
                ligne.dataset.participantMuet = personne.muet ? '1' : '0';
                ligne.dataset.participantPseudo = personne.pseudo || 'Utilisateur';
                ligne.dataset.participantInvite = personne.est_invite ? '1' : '0';
                ligne.dataset.participantBanni = personne.banni ? '1' : '0';
                ligne.dataset.participantExclu = personne.exclu ? '1' : '0';

                const avatar = document.createElement('div');
                avatar.className = 'avatar';
                avatar.textContent =
                    (personne.pseudo || '?').trim().charAt(0).toUpperCase();

                const informations = document.createElement('div');

                const pseudo = document.createElement('strong');
                pseudo.textContent = personne.pseudo || 'Utilisateur';

                const role = document.createElement('div');
                role.className = 'participant-status';
                role.textContent =
                    roles[personne.role] || personne.role || 'Membre';

                const statut = document.createElement('div');
                statut.className = 'participant-status';
                if (personne.banni) {
                    statut.textContent = '⛔ Banni';
                } else if (personne.exclu) {
                    statut.textContent = '🚫 Exclu';
                } else if (personne.muet) {
                    statut.textContent = '🔇 En sourdine';
                } else {
                    statut.textContent = '● Connecté';
                }

                if (personne.est_invite) {
                    statut.textContent += ' · Invité';
                }

                informations.append(pseudo, role, statut);
                ligne.append(avatar, informations);
                participantsList.appendChild(ligne);
            });
        } catch (error) {
            console.error('Erreur chargement participants :', error);
            participantsList.textContent =
                'Impossible de charger les participants.';
        }
    }

    // Ouvrir le menu contextuel avec le clic droit.
    messagesElement.addEventListener('contextmenu', event => {
        const bloc = event.target.closest('.message');

        messageContextMenu.style.display = 'none';
        messageSelectionne = null;

        if (!bloc || !peutSupprimerMessages) {
            return;
        }

        event.preventDefault();

        messageSelectionne = bloc.dataset.messageId;

        messageContextMenu.style.display = 'block';

        const largeur = messageContextMenu.offsetWidth;
        const hauteur = messageContextMenu.offsetHeight;

        messageContextMenu.style.left =
            Math.min(event.clientX, window.innerWidth - largeur - 8) + 'px';

        messageContextMenu.style.top =
            Math.min(event.clientY, window.innerHeight - hauteur - 8) + 'px';
    });

    // Ouvrir le menu de suppression au toucher sur mobile.
    messagesElement.addEventListener('click', event => {
        if (!window.matchMedia('(hover: none)').matches) return;

        const bloc = event.target.closest('.message');

        if (!bloc || !peutSupprimerMessages) return;

        event.stopPropagation();

        messageSelectionne = bloc.dataset.messageId;
        messageContextMenu.style.display = 'block';

        const largeur = messageContextMenu.offsetWidth;
        const hauteur = messageContextMenu.offsetHeight;

        messageContextMenu.style.left =
            Math.min(event.clientX, window.innerWidth - largeur - 8) + 'px';

        messageContextMenu.style.top =
            Math.min(event.clientY, window.innerHeight - hauteur - 8) + 'px';
    });

    // Ouvrir le menu contextuel d'un participant.
    participantsList.addEventListener('contextmenu', event => {
        const ligne = event.target.closest('.participant');

        participantContextMenu.style.display = 'none';
        participantSelectionne = null;

        if (!ligne || !['ADMIN', 'MODERATEUR'].includes(roleConnecte)) {
            return;
        }

        // Empêcher la modération de son propre compte.
        if (Number(ligne.dataset.participantId) === Number(currentUserId)) {
            return;
        }

        // Seul l'administrateur peut promouvoir un membre non invité.
        nommerModerateurButton.hidden = !(
            roleConnecte === 'ADMIN' &&
            ligne.dataset.participantRole === 'MEMBRE' &&
            ligne.dataset.participantInvite !== '1'
        );

        retrograderMembreButton.hidden = !(
            roleConnecte === 'ADMIN' &&
            ligne.dataset.participantRole === 'MODERATEUR'
        );

        const cibleEstMembre = ligne.dataset.participantRole === 'MEMBRE';
        const cibleEstSanctionnee =
            ligne.dataset.participantBanni === '1' ||
            ligne.dataset.participantExclu === '1';

        mettreEnSourdineButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        exclureParticipantButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        bannirParticipantButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        voirSanctionsButton.hidden = !cibleEstMembre;

        event.preventDefault();

        participantSelectionne = ligne.dataset.participantId;

        participantContextMenu.style.display = 'block';

        const largeur = participantContextMenu.offsetWidth;
        const hauteur = participantContextMenu.offsetHeight;

        participantContextMenu.style.left =
            Math.min(event.clientX, window.innerWidth - largeur - 8) + 'px';

        participantContextMenu.style.top =
            Math.min(event.clientY, window.innerHeight - hauteur - 8) + 'px';
    });

    // Ouvrir le menu de modération au toucher sur mobile.
    participantsList.addEventListener('click', event => {
        if (!window.matchMedia('(hover: none)').matches) return;

        const ligne = event.target.closest('.participant');

        if (!ligne || !['ADMIN', 'MODERATEUR'].includes(roleConnecte)) {
            return;
        }

        if (Number(ligne.dataset.participantId) === Number(currentUserId)) {
            return;
        }

        nommerModerateurButton.hidden = !(
            roleConnecte === 'ADMIN' &&
            ligne.dataset.participantRole === 'MEMBRE' &&
            ligne.dataset.participantInvite !== '1'
        );

        retrograderMembreButton.hidden = !(
            roleConnecte === 'ADMIN' &&
            ligne.dataset.participantRole === 'MODERATEUR'
        );

        const cibleEstMembre = ligne.dataset.participantRole === 'MEMBRE';
        const cibleEstSanctionnee =
            ligne.dataset.participantBanni === '1' ||
            ligne.dataset.participantExclu === '1';

        mettreEnSourdineButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        exclureParticipantButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        bannirParticipantButton.hidden = !cibleEstMembre || cibleEstSanctionnee;
        voirSanctionsButton.hidden = !cibleEstMembre;

        event.stopPropagation();

        participantSelectionne = ligne.dataset.participantId;
        participantContextMenu.style.display = 'block';

        const largeur = participantContextMenu.offsetWidth;
        const hauteur = participantContextMenu.offsetHeight;

        participantContextMenu.style.left =
            Math.min(event.clientX, window.innerWidth - largeur - 8) + 'px';

        participantContextMenu.style.top =
            Math.min(event.clientY, window.innerHeight - hauteur - 8) + 'px';
    });

    // Fermer les menus en cliquant ailleurs.
    document.addEventListener('click', event => {
        if (!messageContextMenu.contains(event.target)) {
            messageContextMenu.style.display = 'none';
            messageSelectionne = null;
        }

        if (
            !participantContextMenu.contains(event.target) &&
            !sanctionsModal.contains(event.target) &&
            !exclusionModal.contains(event.target)
        ) {
            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
        }
    });

    // Gérer les choix de durée d'exclusion.
    dureesRapides.addEventListener('click', event => {
        const bouton = event.target.closest('button[data-duree]');

        if (!bouton) return;

        dureeChoisie = Number(bouton.dataset.duree);
        dureeExclusionSlider.value = Math.max(30, dureeChoisie);

        actualiserDureeSelectionnee();
        actualiserChoixRapide();
    });

    // Gérer la durée personnalisée avec le curseur.
    dureeExclusionSlider.addEventListener('input', () => {
        dureeChoisie = Number(dureeExclusionSlider.value);
        actualiserDureeSelectionnee();
        actualiserChoixRapide();
    });

    // Ouvrir la fenêtre de choix de durée d'exclusion.
    exclureParticipantButton.addEventListener('click', () => {
        if (!participantSelectionne) return;

        participantContextMenu.style.display = 'none';

        dureeChoisie = 30;
        dureeExclusionSlider.value = 30;
        actualiserDureeSelectionnee();
        actualiserChoixRapide();

        exclusionModal.style.display = 'flex';
    });

    // Fermer la fenêtre avec le bouton Annuler.
    annulerExclusionButton.addEventListener('click', () => {
        exclusionModal.style.display = 'none';
        participantSelectionne = null;
    });

    // Fermer la fenêtre en cliquant sur l'arrière-plan.
    exclusionModal.addEventListener('click', event => {
        if (event.target === exclusionModal) {
            exclusionModal.style.display = 'none';
            participantSelectionne = null;
        }
    });

    // Ouvrir la fenêtre des sanctions.
    voirSanctionsButton.addEventListener('click', () => {
        if (!participantSelectionne) return;

        participantContextMenu.style.display = 'none';
        sanctionsModal.style.display = 'flex';

        chargerSanctions();
    });

    // Fermer la fenêtre des sanctions.
    closeSanctionsModalButton.addEventListener('click', () => {
        sanctionsModal.style.display = 'none';
    });

    // Fermer la fenêtre en cliquant sur l'arrière-plan.
    sanctionsModal.addEventListener('click', event => {
        if (event.target === sanctionsModal) {
            sanctionsModal.style.display = 'none';
        }
    });

    sanctionsList.addEventListener('click', async event => {
        const bouton = event.target.closest('button[data-sanction-id]');

        if (!bouton) return;

        const sanctionId = bouton.dataset.sanctionId;

        if (!confirm('Voulez-vous vraiment lever cette sanction ?')) {
            return;
        }

        bouton.disabled = true;

        try {
            const response = await fetch(
                `${moderationUrl}/sanction/${encodeURIComponent(sanctionId)}/lever`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            await chargerSanctions();
            await chargerParticipants();

            alert('La sanction a été levée.');

        } catch (error) {
            console.error('Erreur lors de la levée de la sanction :', error);
            alert('Impossible de lever cette sanction.');
            bouton.disabled = false;
        }
    });
    
    // Supprimer le message sélectionné.
    deleteMessageButton.addEventListener('click', async () => {
        if (!messageSelectionne || !peutSupprimerMessages) return;

        if (!confirm('Voulez-vous vraiment supprimer ce message ?')) {
            messageContextMenu.style.display = 'none';
            return;
        }

        try {
            const response = await fetch(
                `${messageUrl}/${encodeURIComponent(messageSelectionne)}/supprimer`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            messagesById.delete(String(messageSelectionne));
            afficherMessages();

            messageContextMenu.style.display = 'none';
            messageSelectionne = null;

        } catch (error) {
            console.error('Erreur lors de la suppression :', error);
            alert('Impossible de supprimer ce message.');
        }
    });

    // Nommer le participant sélectionné modérateur.
    nommerModerateurButton.addEventListener('click', async () => {
        if (!participantSelectionne || roleConnecte !== 'ADMIN') return;

        if (!confirm('Voulez-vous vraiment nommer ce membre modérateur ?')) {
            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
            return;
        }

        try {
            const response = await fetch(
                `${moderationUrl}/moderateur/${encodeURIComponent(participantSelectionne)}`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            participantContextMenu.style.display = 'none';
            participantSelectionne = null;

            await chargerParticipants();
            alert('Le membre est maintenant modérateur.');
        } catch (error) {
            console.error('Erreur lors de la promotion :', error);
            alert('Impossible de nommer ce membre modérateur.');
        }
    });

    // Rétrograder le participant sélectionné en membre.
    retrograderMembreButton.addEventListener('click', async () => {
        if (!participantSelectionne || roleConnecte !== 'ADMIN') return;

        if (!confirm('Voulez-vous vraiment rétrograder ce modérateur en membre ?')) {
            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
            return;
        }

        try {
            const response = await fetch(
                `${moderationUrl}/membre/${encodeURIComponent(participantSelectionne)}`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            participantContextMenu.style.display = 'none';
            participantSelectionne = null;

            await chargerParticipants();
            alert('Le modérateur est redevenu membre.');

        } catch (error) {
            console.error('Erreur lors de la rétrogradation :', error);
            alert('Impossible de rétrograder ce modérateur.');
        }
    });

    // Mettre le participant sélectionné en sourdine.
    mettreEnSourdineButton.addEventListener('click', async () => {
        const motif = prompt('Indiquez le motif de la mise en sourdine (facultatif) :');

        if (motif === null) return;

        if (!confirm('Voulez-vous vraiment mettre ce membre en sourdine ?')) {
            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
            return;
        }
        
        try {
            const response = await fetch(
                `${moderationUrl}/muet/${encodeURIComponent(participantSelectionne)}`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ motif: motif.trim() }),
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            participantContextMenu.style.display = 'none';
            participantSelectionne = null;

            await chargerParticipants();
            alert('Le membre a été mis en sourdine.');
        } catch (error) {
            console.error('Erreur lors de la mise en sourdine :', error);
            alert('Impossible de mettre ce membre en sourdine.');
        }
    });

    // Confirmer l'exclusion du participant sélectionné.
    confirmerExclusionButton.addEventListener('click', async () => {
        if (!participantSelectionne) return;

        const motif = prompt('Indiquez le motif de l’exclusion (facultatif) :');

        if (motif === null) return;

        if (!confirm(
            `Voulez-vous vraiment exclure ce membre pendant ${formaterDuree(dureeChoisie)} ?`
        )) {
            return;
        }

        confirmerExclusionButton.disabled = true;

        try {
            const response = await fetch(
                `${moderationUrl}/exclure/${encodeURIComponent(participantSelectionne)}`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        motif: motif.trim(),
                        duree_minutes: dureeChoisie
                    }),
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            exclusionModal.style.display = 'none';
            participantSelectionne = null;

            await chargerParticipants();
            alert('Le membre a été exclu du salon.');
        } catch (error) {
            console.error('Erreur lors de l’exclusion :', error);
            alert('Impossible d’exclure ce membre du salon.');
        } finally {
            confirmerExclusionButton.disabled = false;
        }
    });

    // Bannir le participant sélectionné du salon.
    bannirParticipantButton.addEventListener('click', async () => {
        if (!participantSelectionne) return;

        const motif = prompt('Indiquez le motif du bannissement (facultatif) :');

        if (motif === null) return;

        if (!confirm('Voulez-vous vraiment bannir ce membre du salon ?')) {
            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
            return;
        }

        try {
            const response = await fetch(
                `${moderationUrl}/bannir/${encodeURIComponent(participantSelectionne)}`,
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ motif: motif.trim() }),
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            participantContextMenu.style.display = 'none';
            participantSelectionne = null;

            await chargerParticipants();
            alert('Le membre a été banni du salon.');
        } catch (error) {
            console.error('Erreur lors du bannissement :', error);
            alert('Impossible de bannir ce membre du salon.');
        }
    });

    // Gestion des onglets.
    document.querySelectorAll('.tab').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.toggle('active', tab === button);
            });

            document.querySelectorAll('.panel').forEach(panel => {
                panel.classList.toggle(
                    'active',
                    panel.id === button.dataset.tab
                );
            });

            // Fermer les menus contextuels lors du changement d'onglet.
            messageContextMenu.style.display = 'none';
            messageSelectionne = null;

            participantContextMenu.style.display = 'none';
            participantSelectionne = null;
        });
    });

    // Générer une invitation.
    document.getElementById('invitationButton').addEventListener('click', async () => {
        const bouton = document.getElementById('invitationButton');
        bouton.disabled = true;

        try {
            const response = await fetch(invitationUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.lien) {
                throw new Error('Lien absent de la réponse.');
            }

            document.getElementById('invitationLink').value = data.lien;
            document.getElementById('invitationExpiration').textContent =
                `Expiration : ${data.date_expiration || 'dans 24 heures'}`;

            document.getElementById('invitationResult').style.display = 'block';

        } catch (error) {
            console.error('Erreur de génération de l’invitation :', error);
            alert('Impossible de générer une invitation.');
        } finally {
            bouton.disabled = false;
        }
    });

    // Copier l'invitation générée.
    document.getElementById('copyInvitationButton').addEventListener('click', async () => {
        const lien = document.getElementById('invitationLink').value;

        try {
            await navigator.clipboard.writeText(lien);
            alert('Lien d’invitation copié !');
        } catch (error) {
            console.error('Erreur de copie :', error);
            alert('Impossible de copier le lien.');
        }
    });
    
    // Chargement initial des données
    chargerMessages();
    chargerParticipants();

    // Polling HTTP : messages toutes les 2 secondes
    const messagesRefresh = window.setInterval(
        chargerMessages,
        2000
    );

    // Participants toutes les 10 secondes
    const participantsRefresh = window.setInterval(
        chargerParticipants,
        10000
    );

    // Nettoyage à la fermeture de la page
    window.addEventListener('pagehide', () => {
        clearInterval(messagesRefresh);
        clearInterval(participantsRefresh);
    });
})();
</script>
@endsection
