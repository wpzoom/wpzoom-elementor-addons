/**
 * Header & Footer builder: a note on Elementor's Theme Builder promotion screen
 * (Elementor free), pointing to the free Header & Footer builder.
 */
(function () {
	'use strict';

	var data = window.wpzoomHFNote || {};
	var STORAGE_KEY = 'wpzoom_hf_theme_builder_note_closed';
	var note = null;

	function closed() {
		try {
			return '1' === window.localStorage.getItem(STORAGE_KEY);
		} catch (e) {
			return false;
		}
	}

	function link(text, href, primary) {
		var a = document.createElement('a');
		a.className = 'wpzoom-hf-note__link' + (primary ? ' wpzoom-hf-note__link--primary' : '');
		a.href = href;
		a.target = '_parent';
		a.textContent = text;
		return a;
	}

	function build() {
		note = document.createElement('div');
		note.className = 'wpzoom-hf-note';
		note.setAttribute('role', 'region');
		note.setAttribute('aria-label', data.label || '');

		if (data.logoUrl) {
			var logo = document.createElement('img');
			logo.className = 'wpzoom-hf-note__logo';
			logo.src = data.logoUrl;
			logo.alt = 'WPZOOM';
			logo.width = 36;
			logo.height = 36;
			note.appendChild(logo);
		}

		var text = document.createElement('p');
		text.className = 'wpzoom-hf-note__text';
		text.textContent = data.text || '';

		var actions = document.createElement('div');
		actions.className = 'wpzoom-hf-note__actions';
		actions.appendChild(link(data.createHeader, data.createHeaderUrl, true));
		actions.appendChild(link(data.createFooter, data.createFooterUrl, false));
		actions.appendChild(link(data.viewAll, data.listUrl, false));

		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'wpzoom-hf-note__close';
		close.setAttribute('aria-label', data.close || 'Close');
		close.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		close.addEventListener('click', function () {
			try {
				window.localStorage.setItem(STORAGE_KEY, '1');
			} catch (e) {}
			note.hidden = true;
		});

		note.appendChild(text);
		note.appendChild(actions);
		note.appendChild(close);
		document.body.appendChild(note);
	}

	/* Only on the Theme Builder promotion screen of the Elementor app. */
	function update() {
		var show = /^#site-editor\/promotion/.test(window.location.hash) && !closed();
		if (show && !note) {
			build();
		}
		if (note) {
			note.hidden = !show;
		}
	}

	window.addEventListener('hashchange', update);
	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', update);
	} else {
		update();
	}
})();
