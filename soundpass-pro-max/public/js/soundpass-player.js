/**
 * SoundPass Pro Max — Sticky Player
 * Handles audio playback, WaveSurfer waveform, preview enforcement, queue, share, and auto-play.
 */
(function () {
	'use strict';

	const cfg = window.spConfig || {};

	/* ── State ─────────────────────────────────────────────── */
	const state = {
		queue:        [],  // [{ trackId, title, artist, cover, audioUrl, isPreview, previewSecs }]
		currentIdx:   -1,
		playing:      false,
		duration:     0,
		seeking:      false,
		previewTimer: null,
	};

	/* ── DOM refs ───────────────────────────────────────────── */
	const el = {
		player:      document.getElementById('sp-sticky-player'),
		audio:       document.getElementById('sp-audio'),
		btnPlay:     document.getElementById('sp-btn-play'),
		btnPrev:     document.getElementById('sp-btn-prev'),
		btnNext:     document.getElementById('sp-btn-next'),
		btnMute:     document.getElementById('sp-btn-mute'),
		btnClose:    document.getElementById('sp-btn-close-player'),
		btnCart:     document.getElementById('sp-btn-cart'),
		iconPlay:    document.querySelector('.sp-icon-play'),
		iconPause:   document.querySelector('.sp-icon-pause'),
		cover:       document.getElementById('sp-cover'),
		title:       document.getElementById('sp-track-title'),
		artist:      document.getElementById('sp-track-artist'),
		previewBadge:document.getElementById('sp-preview-badge'),
		progressBar: document.querySelector('.sp-progress'),
		fill:        document.getElementById('sp-progress-fill'),
		handle:      document.getElementById('sp-progress-handle'),
		timeCurrent: document.getElementById('sp-time-current'),
		timeTotal:   document.getElementById('sp-time-total'),
		volume:      document.getElementById('sp-volume'),
		cartCount:   document.querySelectorAll('.sp-cart-count'),
		waveformEl:  document.getElementById('sp-waveform'),
		fallback:    document.querySelector('.sp-progress--fallback'),
	};

	if (!el.player || !el.audio) return;

	/* ── WaveSurfer ─────────────────────────────────────────── */
	let ws       = null;
	let wsReady  = false;

	function initWaveSurfer() {
		if (typeof WaveSurfer === 'undefined' || !el.waveformEl) return;

		ws = WaveSurfer.create({
			container:     el.waveformEl,
			waveColor:     'rgba(255,255,255,.18)',
			progressColor: getComputedStyle(document.documentElement)
				.getPropertyValue('--sp-accent').trim() || '#e63946',
			height:        40,
			barWidth:      2,
			barGap:        1,
			barRadius:     2,
			normalize:     true,
			interact:      true,
			media:         el.audio,
		});

		ws.on('ready', function () {
			wsReady = true;
			state.duration = ws.getDuration();
			el.timeTotal.textContent = fmtTime(state.duration);
			if (el.fallback) el.fallback.hidden = true;
		});

		ws.on('timeupdate', function (t) {
			if (state.seeking) return;
			el.timeCurrent.textContent = fmtTime(t);
			if (!wsReady) {
				syncFallbackBar(t, el.audio.duration || 0);
			}
		});

		ws.on('play',   function () { setPlayState(true); });
		ws.on('pause',  function () { setPlayState(false); });
		ws.on('finish', onEnded);
		ws.on('error',  onAudioError);
	}

	initWaveSurfer();

	/* ── Public API ─────────────────────────────────────────── */
	window.SoundPassPlayer = {
		playPreview,
		playStream,
		addToQueue,
		showPlayer,
		hidePlayer,
		toast,
	};

	/* ── Init ───────────────────────────────────────────────── */
	bindEvents();
	bindPageButtons();
	bindShareMenus();
	bindVideoCards();
	checkAutoPlay();

	/* ── Event bindings ─────────────────────────────────────── */
	function bindEvents() {
		el.btnPlay.addEventListener('click', togglePlay);
		el.btnPrev.addEventListener('click', playPrev);
		el.btnNext.addEventListener('click', playNext);
		el.btnClose.addEventListener('click', closePlayer);
		el.btnCart.addEventListener('click', function () {
			document.dispatchEvent(new CustomEvent('sp:open-cart'));
		});
		el.btnMute.addEventListener('click', toggleMute);
		el.volume.addEventListener('input', function () {
			el.audio.volume = parseFloat(el.volume.value);
			if (ws) ws.setVolume(parseFloat(el.volume.value));
		});

		// Fallback progress drag (used when WaveSurfer isn't ready or not loaded)
		if (el.progressBar) {
			el.progressBar.addEventListener('mousedown', startSeek);
			el.progressBar.addEventListener('touchstart', startSeek, { passive: true });
		}

		// Native audio events (fallback path when WaveSurfer not active)
		el.audio.addEventListener('timeupdate', onTimeUpdate);
		el.audio.addEventListener('loadedmetadata', onMetaLoaded);
		el.audio.addEventListener('ended', onEnded);
		el.audio.addEventListener('play',  function () { setPlayState(true); });
		el.audio.addEventListener('pause', function () { setPlayState(false); });
		el.audio.addEventListener('error', onAudioError);
	}

	/* Attach to any [data-sp-preview], [data-sp-stream] or [data-sp-download] buttons */
	function bindPageButtons() {
		document.addEventListener('click', function (e) {
			const previewBtn  = e.target.closest('[data-sp-preview]');
			const streamBtn   = e.target.closest('[data-sp-stream]');
			const downloadBtn = e.target.closest('[data-sp-download]');

			if (previewBtn) {
				e.preventDefault();
				requestPreview(parseInt(previewBtn.dataset.spPreview, 10));
			}

			if (streamBtn) {
				e.preventDefault();
				requestStream(parseInt(streamBtn.dataset.spStream, 10));
			}

			if (downloadBtn) {
				e.preventDefault();
				if (!cfg.isLoggedIn) {
					toast(cfg.strings?.login_required || 'Inicia sesión para descargar.');
					return;
				}
				requestDownload(parseInt(downloadBtn.dataset.spDownload, 10), downloadBtn);
			}
		});
	}

	/* Share menus: toggle open/close and handle copy-link clicks */
	function bindShareMenus() {
		document.addEventListener('click', function (e) {
			const toggle  = e.target.closest('.sp-share__toggle');
			const copyBtn = e.target.closest('.sp-share__link--copy');
			const isMenu  = e.target.closest('.sp-share__menu');

			if (toggle) {
				e.preventDefault();
				const menu = toggle.nextElementSibling;
				if (!menu) return;
				const isOpen = !menu.hidden;
				// Close all other open menus
				document.querySelectorAll('.sp-share__menu:not([hidden])').forEach(function (m) {
					if (m !== menu) m.hidden = true;
				});
				menu.hidden = isOpen;
				return;
			}

			if (copyBtn) {
				e.preventDefault();
				const url = copyBtn.dataset.copyUrl || window.location.href;
				if (navigator.clipboard) {
					navigator.clipboard.writeText(url).then(function () {
						toast(copyBtn.dataset.copiedLabel || '¡Enlace copiado!');
					});
				} else {
					const inp = document.createElement('input');
					inp.value = url;
					document.body.appendChild(inp);
					inp.select();
					document.execCommand('copy');
					document.body.removeChild(inp);
					toast('¡Enlace copiado!');
				}
				copyBtn.closest('.sp-share__menu').hidden = true;
				return;
			}

			// Click outside: close all menus
			if (!isMenu && !toggle) {
				document.querySelectorAll('.sp-share__menu:not([hidden])').forEach(function (m) {
					m.hidden = true;
				});
			}
		});
	}

	/* Vimeo video card modal handler */
	function bindVideoCards() {
		document.addEventListener('click', function (e) {
			const playBtn   = e.target.closest('.sp-video-play-btn');
			const closeBtn  = e.target.closest('.sp-video-modal__close');
			const modalBg   = e.target.closest('.sp-video-modal');

			if (playBtn) {
				const card   = playBtn.closest('.sp-video-card');
				const modal  = card && card.querySelector('.sp-video-modal');
				const iframe = modal && modal.querySelector('iframe');
				const vimeoId = card && card.dataset.vimeoId;
				if (modal && iframe && vimeoId) {
					iframe.src = 'https://player.vimeo.com/video/' + encodeURIComponent(vimeoId) + '?autoplay=1';
					modal.hidden = false;
					document.body.style.overflow = 'hidden';
				}
			}

			if (closeBtn || (modalBg && e.target === modalBg)) {
				const modal  = closeBtn ? closeBtn.closest('.sp-video-modal') : modalBg;
				const iframe = modal && modal.querySelector('iframe');
				if (modal)  modal.hidden = true;
				if (iframe) iframe.src   = '';
				document.body.style.overflow = '';
			}
		});
	}

	/* Auto-play preview from shared URL (?sp_auto_preview=ID) */
	function checkAutoPlay() {
		const params  = new URLSearchParams(window.location.search);
		const trackId = parseInt(params.get('sp_auto_preview') || '0', 10);
		if (trackId > 0) {
			// Delay slightly to ensure DOM is fully ready
			setTimeout(function () {
				requestPreview(trackId);
			}, 800);
		}
	}

	/* ── AJAX: download ─────────────────────────────────────── */
	function requestDownload(trackId, btn) {
		if (btn) { btn.disabled = true; btn.classList.add('loading'); }
		ajax('sp_download_track', { track_id: trackId }, function (res) {
			if (btn) { btn.disabled = false; btn.classList.remove('loading'); }
			if (!res.success) {
				toast(res.data?.message || cfg.strings?.download_limit);
				return;
			}
			const a = document.createElement('a');
			a.href     = res.data.download_url;
			a.download = res.data.filename || 'track.mp3';
			a.style.display = 'none';
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
		});
	}

	/* ── AJAX: preview ─────────────────────────────────────── */
	function requestPreview(trackId) {
		ajax('sp_preview_track', { track_id: trackId }, function (res) {
			if (!res.success) {
				toast(res.data?.message || cfg.strings?.no_license);
				return;
			}
			const d = res.data;
			playPreview({
				trackId:    trackId,
				title:      d.track_title,
				artist:     d.artist,
				cover:      d.cover,
				audioUrl:   d.preview_url,
				previewSecs: d.preview_secs || cfg.previewSecs || 30,
				isPreview:  true,
			});
		});
	}

	/* ── AJAX: stream (licensed) ────────────────────────────── */
	function requestStream(trackId) {
		ajax('sp_stream_track', { track_id: trackId }, function (res) {
			if (!res.success) {
				toast(res.data?.message || cfg.strings?.no_license);
				return;
			}
			const d = res.data;
			playStream({
				trackId:  trackId,
				title:    d.track_title,
				artist:   d.artist,
				cover:    d.cover,
				audioUrl: d.stream_url,
			});
		});
	}

	/* ── Playback API ───────────────────────────────────────── */
	function playPreview(track) {
		loadTrack(Object.assign({ isPreview: true }, track));
	}

	function playStream(track) {
		loadTrack(Object.assign({ isPreview: false }, track));
	}

	function addToQueue(track) {
		state.queue.push(track);
		if (state.currentIdx === -1) {
			state.currentIdx = 0;
			loadTrackByIdx(0);
		}
	}

	function loadTrack(track) {
		state.queue[Math.max(state.currentIdx, 0)] = track;
		state.currentIdx = Math.max(state.currentIdx, 0);
		loadTrackByIdx(state.currentIdx);
	}

	function loadTrackByIdx(idx) {
		const track = state.queue[idx];
		if (!track) return;

		clearPreviewTimer();

		el.title.textContent  = track.title  || '—';
		el.artist.textContent = track.artist || '—';
		el.cover.src          = track.cover  || '';
		el.cover.alt          = track.title  || '';
		el.previewBadge.hidden = !track.isPreview;

		showPlayer();

		if (ws) {
			wsReady = false;
			if (el.fallback) el.fallback.hidden = false;
			ws.load(track.audioUrl).catch(function () {});
		} else {
			el.audio.src = track.audioUrl;
			el.audio.play().catch(function () {});
		}

		if (track.isPreview && track.previewSecs > 0) {
			startPreviewTimer(track.previewSecs, track.trackId);
		}
	}

	function startPreviewTimer(seconds, trackId) {
		state.previewTimer = setTimeout(function () {
			if (ws) ws.pause();
			else { el.audio.pause(); el.audio.currentTime = 0; }
			toast(cfg.strings?.no_license || 'Adquiere la licencia para escuchar completo.');
			document.dispatchEvent(new CustomEvent('sp:preview-ended', { detail: { trackId } }));
		}, seconds * 1000);
	}

	function clearPreviewTimer() {
		if (state.previewTimer) {
			clearTimeout(state.previewTimer);
			state.previewTimer = null;
		}
	}

	/* ── Controls ───────────────────────────────────────────── */
	function togglePlay() {
		if (!el.audio.src && !(ws && ws.getMediaElement()?.src)) return;
		if (ws) {
			ws.playPause();
		} else {
			el.audio.paused ? el.audio.play() : el.audio.pause();
		}
	}

	function playPrev() {
		if (state.currentIdx > 0) {
			state.currentIdx--;
			loadTrackByIdx(state.currentIdx);
		}
	}

	function playNext() {
		if (state.currentIdx < state.queue.length - 1) {
			state.currentIdx++;
			loadTrackByIdx(state.currentIdx);
		}
	}

	function closePlayer() {
		if (ws) ws.pause();
		else el.audio.pause();
		clearPreviewTimer();
		hidePlayer();
	}

	function toggleMute() {
		el.audio.muted = !el.audio.muted;
		el.btnMute.style.opacity = el.audio.muted ? '.4' : '1';
	}

	/* ── Player visibility ──────────────────────────────────── */
	function showPlayer() {
		el.player.hidden = false;
		el.player.offsetHeight; // force reflow
		el.player.classList.add('is-visible');
	}

	function hidePlayer() {
		el.player.classList.remove('is-visible');
	}

	/* ── Audio event handlers (native fallback) ─────────────── */
	function onTimeUpdate() {
		if (ws || state.seeking) return; // WaveSurfer handles its own events
		const cur = el.audio.currentTime;
		const dur = el.audio.duration || 0;
		el.timeCurrent.textContent = fmtTime(cur);
		if (dur > 0) syncFallbackBar(cur, dur);
	}

	function onMetaLoaded() {
		if (ws) return;
		state.duration = el.audio.duration;
		el.timeTotal.textContent = fmtTime(state.duration);
	}

	function onEnded() {
		clearPreviewTimer();
		if (state.currentIdx < state.queue.length - 1) {
			playNext();
		} else {
			setPlayState(false);
		}
	}

	function onAudioError() {
		toast('Error al cargar el audio.');
	}

	function setPlayState(playing) {
		state.playing = playing;
		el.iconPlay.hidden  = playing;
		el.iconPause.hidden = !playing;
	}

	function syncFallbackBar(cur, dur) {
		if (!el.fill || !el.handle || !el.progressBar) return;
		const pct = (cur / dur) * 100;
		el.fill.style.width  = pct + '%';
		el.handle.style.left = pct + '%';
		el.progressBar.setAttribute('aria-valuenow', Math.round(pct));
	}

	/* ── Seek (fallback bar) ────────────────────────────────── */
	function startSeek(e) {
		state.seeking = true;
		seekTo(e);

		const move = function (ev) { seekTo(ev.touches ? ev.touches[0] : ev); };
		const end  = function () {
			state.seeking = false;
			document.removeEventListener('mousemove', move);
			document.removeEventListener('mouseup', end);
			document.removeEventListener('touchmove', move);
			document.removeEventListener('touchend', end);
		};

		document.addEventListener('mousemove', move);
		document.addEventListener('mouseup', end);
		document.addEventListener('touchmove', move, { passive: true });
		document.addEventListener('touchend', end);
	}

	function seekTo(e) {
		const bar  = el.progressBar && el.progressBar.querySelector('.sp-progress__bar');
		if (!bar) return;
		const rect = bar.getBoundingClientRect();
		const pct  = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
		const time = pct * (el.audio.duration || 0);
		el.audio.currentTime = time;
		if (ws && wsReady) ws.seekTo(pct);
		if (el.fill)   el.fill.style.width  = (pct * 100) + '%';
		if (el.handle) el.handle.style.left = (pct * 100) + '%';
	}

	/* ── Helpers ────────────────────────────────────────────── */
	function fmtTime(secs) {
		if (!secs || isNaN(secs)) return '0:00';
		const m = Math.floor(secs / 60);
		const s = String(Math.floor(secs % 60)).padStart(2, '0');
		return m + ':' + s;
	}

	function ajax(action, data, cb) {
		const body = new URLSearchParams({ action, nonce: cfg.nonce, ...data });
		fetch(cfg.ajaxurl, { method: 'POST', body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(cb)
			.catch(function () { toast('Error de conexión.'); });
	}

	// Toast notification (shared globally)
	let toastEl = null;
	function toast(msg, duration) {
		duration = duration || 3000;
		if (!toastEl) {
			toastEl = document.createElement('div');
			toastEl.className = 'sp-toast';
			document.body.appendChild(toastEl);
		}
		toastEl.textContent = msg;
		toastEl.classList.add('show');
		clearTimeout(toastEl._timer);
		toastEl._timer = setTimeout(function () { toastEl.classList.remove('show'); }, duration);
	}
	window.spToast = toast;

})();
