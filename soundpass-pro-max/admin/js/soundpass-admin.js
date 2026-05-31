/* SoundPass Pro Max — Admin JS */
(function ($) {
	'use strict';

	// Media uploader for audio fields
	$(document).on('click', '.sp-upload-btn', function (e) {
		e.preventDefault();
		var targetId = $(this).data('target');

		var frame = wp.media({
			title: spAdmin.strings.select_audio,
			button: { text: spAdmin.strings.use_file },
			multiple: false,
			library: { type: 'audio' },
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			$('#' + targetId).val(attachment.url);

			// Refresh inline audio preview
			var $row = $('#' + targetId).closest('tr');
			$row.find('audio').attr('src', attachment.url).show();
		});

		frame.open();
	});

	// Duration auto-detect from audio element (admin preview)
	$(document).on('loadedmetadata', 'audio', function () {
		var secs = Math.floor(this.duration);
		var mm   = Math.floor(secs / 60);
		var ss   = String(secs % 60).padStart(2, '0');
		var $dur = $('#sp_duration');
		if ($dur.length && !$dur.val()) {
			$dur.val(mm + ':' + ss);
		}
	});

})(jQuery);
