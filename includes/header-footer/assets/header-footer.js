/**
 * WPZOOM Elementor Addons: Header & Footer builder.
 *
 * - Sticky header: .wpz-hf-scrolled once the page is scrolled.
 * - Nav Menu widget: mobile menu (dropdown or off-canvas), submenus, keyboard.
 * - Search widget: full-screen search.
 */
(function () {
	'use strict';

	/* ------------------------------------------------------------------
	 * Sticky header
	 * ------------------------------------------------------------------ */

	function initHeader() {
		var header = document.getElementById('wpzoom-hf-header');
		if (!header || header.getAttribute('data-wpz-ready')) {
			return;
		}
		header.setAttribute('data-wpz-ready', '1');

		if (!header.classList.contains('wpz-hf-sticky')) {
			return;
		}

		// Pin a header that is in the page flow, with a spacer of its height in its place.
		// (A transparent header is already out of the flow and fixed by the CSS.)
		if (!header.classList.contains('wpz-hf-transparent')) {
			var spacer = document.createElement('div');
			spacer.className = 'wpz-hf-spacer';
			spacer.setAttribute('aria-hidden', 'true');
			header.parentNode.insertBefore(spacer, header.nextSibling);
			var measure = function () {
				spacer.style.height = header.offsetHeight + 'px';
			};
			measure();
			header.classList.add('wpz-hf-fixed');
			if ('ResizeObserver' in window) {
				new ResizeObserver(measure).observe(header);
			} else {
				window.addEventListener('resize', measure);
			}
		}

		var ticking = false;
		function update() {
			ticking = false;
			header.classList.toggle('wpz-hf-scrolled', window.pageYOffset > 10);
		}
		window.addEventListener('scroll', function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(update);
			}
		}, { passive: true });
		update();
	}

	/* ------------------------------------------------------------------
	 * Nav Menu
	 * ------------------------------------------------------------------ */

	var openMenu = null;

	/* Lift the header above the rest of the page while one of its menus or searches is open. */
	function liftHeader(element, open) {
		var header = element.closest ? element.closest('.wpz-hf-header') : null;
		if (header) {
			header.classList.toggle('wpz-hf-overlay-open', open);
		}
	}

	function closeSubmenus(scope, except) {
		var items = scope.querySelectorAll('li.wpz-is-open');
		Array.prototype.forEach.call(items, function (li) {
			if (except && (li === except || li.contains(except))) {
				return;
			}
			li.classList.remove('wpz-is-open');
			var toggle = li.querySelector(':scope > .wpz-nav-menu__sub-toggle');
			if (toggle) {
				toggle.setAttribute('aria-expanded', 'false');
			}
		});
	}

	function setPanel(nav, open, returnFocus) {
		var toggle = nav.querySelector('.wpz-nav-menu__toggle');
		var isOffcanvas = nav.classList.contains('wpz-nav-menu--offcanvas');

		nav.classList.toggle('wpz-is-active', open);
		liftHeader(nav, open);
		if (toggle) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		if (isOffcanvas) {
			document.documentElement.classList.toggle('wpz-nav-menu-locked', open);
		}

		if (open) {
			openMenu = nav;
			var first = nav.querySelector(isOffcanvas ? '.wpz-nav-menu__close' : '.wpz-nav-menu__list a');
			if (first) {
				window.setTimeout(function () { first.focus(); }, isOffcanvas ? 50 : 0);
			}
		} else {
			if (openMenu === nav) {
				openMenu = null;
			}
			closeSubmenus(nav);
			if (returnFocus && toggle) {
				toggle.focus();
			}
		}
	}

	function initNavMenu(nav) {
		if (!nav || nav.getAttribute('data-wpz-ready')) {
			return;
		}
		nav.setAttribute('data-wpz-ready', '1');

		var breakpoint = parseInt(nav.getAttribute('data-breakpoint'), 10);
		var always = nav.classList.contains('wpz-nav-menu--bp-always');
		var query = !always && breakpoint > 0 ? window.matchMedia('(max-width: ' + breakpoint + 'px)') : null;

		function applyLayout() {
			var collapsed = always || (query ? query.matches : false);
			if (!collapsed && nav.classList.contains('wpz-is-active')) {
				setPanel(nav, false, false);
			}
			nav.classList.toggle('wpz-nav-menu--collapsed', collapsed);
			closeSubmenus(nav);
		}

		applyLayout();
		nav.classList.add('wpz-nav-menu--ready');

		if (query) {
			if (query.addEventListener) {
				query.addEventListener('change', applyLayout);
			} else if (query.addListener) {
				query.addListener(applyLayout);
			}
		}

		var toggle = nav.querySelector('.wpz-nav-menu__toggle');
		if (toggle) {
			toggle.addEventListener('click', function () {
				setPanel(nav, !nav.classList.contains('wpz-is-active'), false);
			});
		}

		var close = nav.querySelector('.wpz-nav-menu__close');
		if (close) {
			close.addEventListener('click', function () {
				setPanel(nav, false, true);
			});
		}

		var overlay = nav.querySelector('.wpz-nav-menu__overlay');
		if (overlay) {
			overlay.addEventListener('click', function () {
				setPanel(nav, false, true);
			});
		}

		// Submenu arrows: open and close their submenu.
		Array.prototype.forEach.call(nav.querySelectorAll('.wpz-nav-menu__sub-toggle'), function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var li = button.parentNode;
				var open = !li.classList.contains('wpz-is-open');
				closeSubmenus(nav, li);
				li.classList.toggle('wpz-is-open', open);
				button.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		// On the mobile menu, a parent link with "#" only opens its submenu.
		Array.prototype.forEach.call(nav.querySelectorAll('.menu-item-has-children > a'), function (link) {
			link.addEventListener('click', function (event) {
				var href = link.getAttribute('href');
				if (nav.classList.contains('wpz-nav-menu--collapsed') && (!href || '#' === href)) {
					event.preventDefault();
					var button = link.parentNode.querySelector(':scope > .wpz-nav-menu__sub-toggle');
					if (button) {
						button.click();
					}
				}
			});
		});

		// Same-page links close the mobile menu.
		Array.prototype.forEach.call(nav.querySelectorAll('.wpz-nav-menu__list a[href*="#"]'), function (link) {
			link.addEventListener('click', function () {
				var href = link.getAttribute('href');
				if (href && '#' !== href && nav.classList.contains('wpz-is-active')) {
					setPanel(nav, false, false);
				}
			});
		});

		// Close desktop submenus opened with the keyboard when focus leaves them.
		nav.addEventListener('focusout', function (event) {
			if (nav.classList.contains('wpz-nav-menu--collapsed')) {
				return;
			}
			var next = event.relatedTarget;
			Array.prototype.forEach.call(nav.querySelectorAll('li.wpz-is-open'), function (li) {
				if (!next || !li.contains(next)) {
					li.classList.remove('wpz-is-open');
					var button = li.querySelector(':scope > .wpz-nav-menu__sub-toggle');
					if (button) {
						button.setAttribute('aria-expanded', 'false');
					}
				}
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Search
	 * ------------------------------------------------------------------ */

	var openSearch = null;

	function initSearch(widget) {
		if (!widget || widget.getAttribute('data-wpz-ready')) {
			return;
		}
		widget.setAttribute('data-wpz-ready', '1');

		var toggle = widget.querySelector('.wpz-search__toggle');
		var overlay = widget.querySelector('.wpz-search__overlay');
		if (!toggle || !overlay) {
			return;
		}

		toggle.addEventListener('click', function () {
			setSearchFor(widget, true);
		});
		var close = overlay.querySelector('.wpz-search__close');
		if (close) {
			close.addEventListener('click', function () {
				setSearchFor(widget, false);
			});
		}
		overlay.addEventListener('click', function (event) {
			if (event.target === overlay) {
				setSearchFor(widget, false);
			}
		});
	}

	function setSearchFor(widget, open) {
		var overlay = widget.querySelector('.wpz-search__overlay');
		var toggle = widget.querySelector('.wpz-search__toggle');
		if (!overlay) {
			return;
		}
		overlay.hidden = !open;
		liftHeader(widget, open);
		if (toggle) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		document.documentElement.classList.toggle('wpz-nav-menu-locked', open);
		if (open) {
			openSearch = widget;
			var input = overlay.querySelector('.wpz-search__input');
			if (input) {
				window.setTimeout(function () { input.focus(); }, 30);
			}
		} else {
			openSearch = null;
			if (toggle) {
				toggle.focus();
			}
		}
	}

	/* ------------------------------------------------------------------
	 * Keyboard: Escape closes what is open
	 * ------------------------------------------------------------------ */

	document.addEventListener('keydown', function (event) {
		if ('Escape' !== event.key && 'Esc' !== event.key) {
			return;
		}
		if (openSearch) {
			setSearchFor(openSearch, false);
			return;
		}
		if (openMenu) {
			setPanel(openMenu, false, true);
			return;
		}
		// A desktop submenu opened with the keyboard.
		var active = document.activeElement;
		var li = active && active.closest ? active.closest('.wpz-nav-menu li.wpz-is-open, .wpz-nav-menu li:focus-within') : null;
		if (li) {
			var nav = li.closest('.wpz-nav-menu');
			var parentLink = li.closest('.wpz-nav-menu__list > li');
			closeSubmenus(nav);
			if (parentLink && parentLink.querySelector('a')) {
				parentLink.querySelector('a').blur();
				parentLink.querySelector('a').focus();
			}
		}
	});

	/* ------------------------------------------------------------------
	 * Init: page load and the Elementor editor preview
	 * ------------------------------------------------------------------ */

	function initAll(root) {
		root = root || document;
		Array.prototype.forEach.call(root.querySelectorAll('.wpz-nav-menu'), initNavMenu);
		Array.prototype.forEach.call(root.querySelectorAll('.wpz-search--toggle'), initSearch);
	}

	function ready(fn) {
		if ('loading' !== document.readyState) {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		initHeader();
		initAll(document);
	});

	window.addEventListener('elementor/frontend/init', function () {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		var handler = function ($scope) {
			var element = $scope && $scope[0] ? $scope[0] : null;
			if (element) {
				initAll(element);
			}
		};
		window.elementorFrontend.hooks.addAction('frontend/element_ready/wpzoom-elementor-addons-nav-menu.default', handler);
		window.elementorFrontend.hooks.addAction('frontend/element_ready/wpzoom-elementor-addons-header-search.default', handler);
	});
})();
