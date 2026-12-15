
@if (in_array($participant->role, ['ADMIN', 'MODERATEUR']))
    <form id="formulaire-video">
        <input type="text" id="lien-video"
               placeholder="Coller un lien YouTube"
               required>

        <button type="submit">Ajouter la vidéo</button>
    </form>
@endif

<p id="info-video" aria-live="polite"></p>

<div class="video-frame video-salon-frame">
    <div id="lecteur-youtube"
         data-url="{{ url('/salon/'.$salon->code.'/video/source') }}"
	 data-url-video="{{ url('/salon/'.$salon->code.'/video') }}"
         data-csrf="{{ csrf_token() }}">
    </div>
</div>

