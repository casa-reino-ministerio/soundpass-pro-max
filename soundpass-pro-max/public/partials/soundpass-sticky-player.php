<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div id="sp-sticky-player" class="sp-player sp-player--<?php echo esc_attr( get_option( 'sp_player_position', 'bottom' ) ); ?>" aria-label="<?php esc_attr_e( 'Reproductor de audio', 'soundpass-pro-max' ); ?>" hidden>

	<!-- Cover + Info -->
	<div class="sp-player__track-info">
		<div class="sp-player__cover">
			<img id="sp-cover" src="" alt="" width="48" height="48">
		</div>
		<div class="sp-player__meta">
			<span id="sp-track-title" class="sp-player__title">—</span>
			<span id="sp-track-artist" class="sp-player__artist">—</span>
		</div>
		<span id="sp-preview-badge" class="sp-preview-badge" hidden><?php esc_html_e( 'PREVIEW', 'soundpass-pro-max' ); ?></span>
	</div>

	<!-- Controls -->
	<div class="sp-player__controls">
		<button id="sp-btn-prev" class="sp-btn sp-btn--icon" aria-label="<?php esc_attr_e( 'Anterior', 'soundpass-pro-max' ); ?>">
			<svg viewBox="0 0 24 24"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
		</button>
		<button id="sp-btn-play" class="sp-btn sp-btn--play" aria-label="<?php esc_attr_e( 'Reproducir', 'soundpass-pro-max' ); ?>">
			<svg class="sp-icon-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
			<svg class="sp-icon-pause" viewBox="0 0 24 24" hidden><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
		</button>
		<button id="sp-btn-next" class="sp-btn sp-btn--icon" aria-label="<?php esc_attr_e( 'Siguiente', 'soundpass-pro-max' ); ?>">
			<svg viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
		</button>
	</div>

	<!-- Waveform + Times -->
	<div class="sp-player__progress-wrap">
		<span id="sp-time-current" class="sp-time">0:00</span>
		<div id="sp-waveform" class="sp-waveform" aria-label="<?php esc_attr_e( 'Progreso', 'soundpass-pro-max' ); ?>">
			<!-- WaveSurfer renders here; fallback bar shown until JS loads -->
			<div class="sp-progress sp-progress--fallback" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
				<div class="sp-progress__bar">
					<div id="sp-progress-fill" class="sp-progress__fill"></div>
					<div id="sp-progress-handle" class="sp-progress__handle"></div>
				</div>
			</div>
		</div>
		<span id="sp-time-total" class="sp-time">0:00</span>
	</div>

	<!-- Volume + Extra -->
	<div class="sp-player__right">
		<div class="sp-volume">
			<button id="sp-btn-mute" class="sp-btn sp-btn--icon" aria-label="<?php esc_attr_e( 'Silenciar', 'soundpass-pro-max' ); ?>">
				<svg viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/></svg>
			</button>
			<input id="sp-volume" type="range" min="0" max="1" step="0.05" value="1" aria-label="<?php esc_attr_e( 'Volumen', 'soundpass-pro-max' ); ?>">
		</div>
		<button id="sp-btn-cart" class="sp-btn sp-btn--cart" aria-label="<?php esc_attr_e( 'Carrito', 'soundpass-pro-max' ); ?>">
			<svg viewBox="0 0 24 24"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96C5 16.1 6.9 18 9 18h12v-2H9.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63H19c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
			<span class="sp-cart-count">0</span>
		</button>
		<button id="sp-btn-close-player" class="sp-btn sp-btn--icon sp-btn--close" aria-label="<?php esc_attr_e( 'Cerrar player', 'soundpass-pro-max' ); ?>">
			<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
		</button>
	</div>

	<audio id="sp-audio" preload="none"></audio>
</div>
