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
	});
})(jQuery);
