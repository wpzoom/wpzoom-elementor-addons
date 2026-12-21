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

		/* Another published header (or footer) shown on the same places: warn, and ask before
		 * Publish or Update, which moves that one to drafts. Selected pages are left out. */
		var strings = data.i18n || {};
		var $warning = $('<p class="wpzoom-hf-clash" hidden></p>').insertAfter('#wpzoom-hf-display');

		function clashText() {
			var type = $('input[name="wpzoom_hf_type"]:checked').val() || 'header';
			var display = $('#wpzoom-hf-display').val();
			if ('selected' === display) {
				return '';
			}
			var other = (data.published || []).filter(function (item) {
				return item.type === type && item.display === display;
			})[0];
			if (!other) {
				return '';
			}
			var place = (data.places && data.places[display]) || display;
			var text = 'footer' === type ? strings.clashFooter : strings.clashHeader;
			return (text || '').replace(/%1\$s/g, other.title).replace(/%2\$s/g, place);
		}

		function updateWarning() {
			var text = clashText();
			$warning.text(text).prop('hidden', !text);
		}

		$('#wpzoom-hf-settings').on('change', 'input[name="wpzoom_hf_type"], #wpzoom-hf-display', updateWarning);
		updateWarning();

		// A published one only replaces others when it is moved to other places.
		var startPlace = $('input[name="wpzoom_hf_type"]:checked').val() + '|' + $('#wpzoom-hf-display').val();

		$('#publish').on('click', function (event) {
			var place = $('input[name="wpzoom_hf_type"]:checked').val() + '|' + $('#wpzoom-hf-display').val();
			if (data.isPublished && place === startPlace) {
				return;
			}
			var text = clashText();
			if (text && !window.confirm(text + '\n\n' + (strings.confirm || ''))) {
				event.preventDefault();
				event.stopImmediatePropagation();
			}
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
