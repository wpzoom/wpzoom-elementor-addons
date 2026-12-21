/**
 * Header & Footer builder: settings box on the edit screen.
 */
(function ($) {
	'use strict';

	$(function () {
		var data = window.wpzoomHFAdmin || {};

		$('.wpzoom-hf-content-select').select2({
			width: '100%',
			placeholder: data.placeholder || '',
			minimumInputLength: 0,
			ajax: {
				url: data.ajaxUrl,
				dataType: 'json',
				delay: 250,
				data: function (params) {
					return {
						action: 'wpzoom_hf_search_content',
						nonce: data.nonce,
						q: params.term || ''
					};
				},
				processResults: function (response) {
					return { results: response && response.results ? response.results : [] };
				}
			}
		});

		$('#wpzoom-hf-display').on('change', function () {
			$('.wpzoom-hf-include-row').prop('hidden', 'selected' !== $(this).val());
		});

		/* Not published yet: save the settings as they change. "Edit with Elementor" saves a new
		 * post with an autosave that leaves this box out, so they must be stored before that. */
		if (!data.saveDraft || !data.postId) {
			return;
		}

		var timer = null;
		function saveDraftSettings() {
			var fields = $('#wpzoom-hf-settings :input').serializeArray();
			fields.push({ name: 'action', value: 'wpzoom_hf_save_draft_settings' });
			fields.push({ name: 'nonce', value: data.nonce });
			fields.push({ name: 'post_id', value: data.postId });
			$.post(data.ajaxUrl, $.param(fields));
		}
		function queueSave() {
			clearTimeout(timer);
			timer = setTimeout(saveDraftSettings, 250);
		}

		$('#wpzoom-hf-settings').on('change', ':input', queueSave);
		// Store the starting values too (Footer, when the post came from "Add New Footer").
		saveDraftSettings();

		// Elementor's button may leave before a queued save: send it right away.
		$(document).on('mousedown keydown', '#elementor-switch-mode-button, #elementor-go-to-edit-page-link', function () {
			if (timer) {
				clearTimeout(timer);
				saveDraftSettings();
			}
		});
	});
})(jQuery);
