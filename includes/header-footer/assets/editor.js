/**
 * Header & Footer builder, Elementor editor.
 *
 * - An empty header or footer opens the WPZOOM library on the Header or Footer
 *   sections, with a line of help, so there is a starting point.
 * - A header template from the library also sets the header options.
 * - After a template is inserted, a tip says where the next steps are.
 */
(function ($) {
	'use strict';

	var data = window.wpzoomHFEditor || {};
	var strings = data.i18n || {};
	var isFooter = 'footer' === data.type;
	var opened = false;
	var tipShown = false;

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
			category: isFooter ? 'footer' : 'header',
			hint: isFooter ? strings.libraryHintFooter : strings.libraryHintHeader,
			gridCols: 3
		});
	}

	/* Open the document settings on the Header Behavior section. */
	function openHeaderOptions() {
		$e.route('panel/page-settings/settings');
		setTimeout(function () {
			var $heading = $('#elementor-panel .elementor-control-wpz_hf_section_header');
			if ($heading.length && !$heading.hasClass('e-open') && !$heading.hasClass('elementor-open')) {
				$heading.trigger('click');
			}
		}, 300);
	}

	/* A tip after the first template goes in: where the options are, and that Publish puts it live. */
	function showTip() {
		if (tipShown || !elementor.notifications || 'function' !== typeof elementor.notifications.showToast) {
			return;
		}
		tipShown = true;

		var buttons = [];
		if (!isFooter) {
			buttons.push({
				name: 'wpz_hf_header_options',
				text: strings.tipButtonOptions,
				callback: openHeaderOptions
			});
		}
		buttons.push({
			name: 'wpz_hf_got_it',
			text: strings.tipButtonClose
		});

		// Not sticky: Elementor has one shared toast, and a sticky one stays sticky for every
		// later notice of the session. The default (10 seconds, or a click) is long enough.
		elementor.notifications.showToast({
			message: isFooter ? strings.tipFooter : strings.tipHeader,
			buttons: buttons
		});
	}

	window.wpzoom = window.wpzoom || {};
	window.wpzoom.afterInsert = function (info) {
		if (!info) {
			return;
		}
		// Let the inserted template draw before the tip shows.
		setTimeout(showTip, 600);

		// A header template also sets the header options (transparent, sticky).
		if ('section' !== info.type || isFooter) {
			return;
		}
		$.get(data.ajaxUrl, { action: 'wpzoom_hf_template_settings', nonce: data.nonce, filename: info.filename }, function (response) {
			if (!response || !response.success || !response.data || $.isEmptyObject(response.data)) {
				return;
			}
			$e.run('document/elements/settings', {
				container: elementor.documents.getCurrent().container,
				settings: response.data,
				options: { external: true }
			});
		});
	};

	/* Another published header (or footer) is shown on the same places: Publish asks first,
	 * since publishing moves that one to drafts. Asked once per editor session. */
	var publishConfirmed = false;
	function registerPublishConfirm() {
		if (!data.clash || !window.$e || !$e.modules || !$e.modules.hookData || !$e.modules.hookData.Dependency) {
			return;
		}
		var ConfirmReplace = class extends $e.modules.hookData.Dependency {
			getCommand() {
				return 'document/save/publish';
			}

			getId() {
				return 'wpzoom-hf-confirm-replace';
			}

			apply() {
				if (!publishConfirmed) {
					publishConfirmed = window.confirm(data.clash + '\n\n' + (strings.confirm || ''));
				}
				return publishConfirmed;
			}
		};
		$e.hooks.registerDataDependency(new ConfirmReplace());
	}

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
			registerPublishConfirm();
			// Let the editor finish drawing the empty document first.
			setTimeout(maybeOpenLibrary, 400);
		} else if (tries++ < 100) {
			setTimeout(whenReady, 300);
		}
	}

	$(whenReady);
})(jQuery);
