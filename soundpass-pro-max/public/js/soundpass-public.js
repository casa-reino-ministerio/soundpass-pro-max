/* SoundPass Pro Max v1.3.1 — soundpass-public.js */
( function () {
    'use strict';

    /** Formatea segundos a "m:ss" */
    function formatTime( seconds ) {
        if ( isNaN( seconds ) || ! isFinite( seconds ) ) return '0:00';
        const m = Math.floor( seconds / 60 );
        const s = Math.floor( seconds % 60 );
        return m + ':' + String( s ).padStart( 2, '0' );
    }

    /** Muestra un toast temporal */
    function showToast( message ) {
        let toast = document.querySelector( '.soundpass-toast' );
        if ( ! toast ) {
            toast = document.createElement( 'div' );
            toast.className = 'soundpass-toast';
            document.body.appendChild( toast );
        }
        toast.textContent = message;
        toast.classList.add( 'is-visible' );
        clearTimeout( toast._timeout );
        toast._timeout = setTimeout( () => toast.classList.remove( 'is-visible' ), 2200 );
    }

    /** Inicializa un reproductor individual */
    function initPlayer( container ) {
        if ( container.dataset.spInit ) return;
        container.dataset.spInit = '1';

        const audio       = container.querySelector( '.soundpass-audio' );
        const btnPlay     = container.querySelector( '.soundpass-btn-play' );
        const iconPlay    = container.querySelector( '.soundpass-icon-play' );
        const iconPause   = container.querySelector( '.soundpass-icon-pause' );
        const fill        = container.querySelector( '.soundpass-progress-fill' );
        const timeEl      = container.querySelector( '.soundpass-player__time' );
        const progressBar = container.querySelector( '.soundpass-progress-bar' );
        const btnShare    = container.querySelector( '.soundpass-btn-share' );

        if ( ! audio || ! btnPlay ) return;

        function updatePlayState( playing ) {
            iconPlay.style.display  = playing ? 'none' : '';
            iconPause.style.display = playing ? '' : 'none';
            btnPlay.setAttribute( 'aria-pressed', String( playing ) );
        }

        btnPlay.addEventListener( 'click', () => {
            if ( audio.paused ) {
                // Pausar otros reproductores activos en la página.
                document.querySelectorAll( '.soundpass-audio' ).forEach( a => {
                    if ( a !== audio ) a.pause();
                } );
                audio.play().catch( () => {} );
            } else {
                audio.pause();
            }
        } );

        audio.addEventListener( 'play',  () => updatePlayState( true ) );
        audio.addEventListener( 'pause', () => updatePlayState( false ) );
        audio.addEventListener( 'ended', () => updatePlayState( false ) );

        audio.addEventListener( 'timeupdate', () => {
            if ( ! audio.duration ) return;
            const pct = ( audio.currentTime / audio.duration ) * 100;
            fill.style.width = pct + '%';
            timeEl.textContent = formatTime( audio.currentTime ) + ' / ' + formatTime( audio.duration );
        } );

        if ( progressBar ) {
            progressBar.addEventListener( 'click', ( e ) => {
                if ( ! audio.duration ) return;
                const rect = progressBar.getBoundingClientRect();
                audio.currentTime = ( ( e.clientX - rect.left ) / rect.width ) * audio.duration;
            } );
        }

        if ( btnShare ) {
            btnShare.addEventListener( 'click', () => {
                const url = btnShare.dataset.url || window.location.href;
                if ( navigator.clipboard && navigator.clipboard.writeText ) {
                    navigator.clipboard.writeText( url ).then( () => {
                        showToast( ( window.soundpassData && window.soundpassData.i18n.share ) || 'Enlace copiado' );
                    } );
                } else {
                    const input = document.createElement( 'input' );
                    input.value = url;
                    document.body.appendChild( input );
                    input.select();
                    document.execCommand( 'copy' );
                    document.body.removeChild( input );
                    showToast( ( window.soundpassData && window.soundpassData.i18n.share ) || 'Enlace copiado' );
                }
            } );
        }
    }

    /** Inicializa todos los reproductores presentes en el DOM */
    function initAll() {
        document.querySelectorAll( '.soundpass-player' ).forEach( initPlayer );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', initAll );
    } else {
        initAll();
    }

    // Soporte para contenido cargado dinámicamente (e.g., AJAX de WooCommerce).
    if ( typeof MutationObserver !== 'undefined' ) {
        new MutationObserver( () => initAll() ).observe( document.body, { childList: true, subtree: true } );
    }
}() );
