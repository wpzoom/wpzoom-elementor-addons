/**
 * Header & Footer builder, Elementor editor: an empty header or footer opens the
 * WPZOOM library on the Header or Footer sections, so there is a starting point.
 */
(function ($) {
	'use strict';

	var opened = false;

	function isEmpty() {
		if (typeof elementor.getPreviewContainer === 'function') {
			var container = elementor.getPreviewContainer();
			return !!container && 0 === container.children.length;
		}
		return !!elementor.elements && 0 === elementor.elements.length;
	}

	function maybeOpenLibrary() {
		if (opened || !window.wpzoom || 'function' !== typeof window.wpzoom.openLibrary) {
			return;
		}
		opened = true;
		if (!isEmpty()) {
			return;
		}
		window.wpzoom.openLibrary({
			tab: 'sections',
			category: window.wpzoomHFEditor && 'footer' === window.wpzoomHFEditor.type ? 'footer' : 'header'
		});
	}

	/* A header template from the library also sets the header options (transparent, sticky). */
	window.wpzoom = window.wpzoom || {};
	window.wpzoom.afterInsert = function (info) {
		var data = window.wpzoomHFEditor || {};
		if (!info || 'section' !== info.type || 'header' !== data.type) {
			return;
		}
		$.get(data.ajaxUrl, { action: 'wpzoom_hf_template_settings', nonce: data.nonce, filename: info.filename }, function (response) {
			if (!response || !response.success || !response.data || $.isEmptyObject(response.data)) {
				return;
			}
			var documentContainer = elementor.documents.getCurrent().container;
			$e.run('document/elements/settings', {
				container: documentContainer,
				settings: response.data,
				options: { external: true }
			});
		});
	};

	/* Wait for the editor and its preview: this script can run before or after Elementor starts. */
	var tries = 0;
	function whenReady() {
		var ready = false;
		try {
			ready = !!(window.elementor && 'function' === typeof elementor.getPreviewView && elementor.getPreviewView() &&
				window.wpzoom && 'function' === typeof window.wpzoom.openLibrary);
		} catch (e) {
			ready = false;
		}
		if (ready) {
			// Let the editor finish drawing the empty document first.
			setTimeout(maybeOpenLibrary, 400);
		} else if (tries++ < 100) {
			setTimeout(whenReady, 300);
		}
	}

	$(whenReady);
})(jQuery);
