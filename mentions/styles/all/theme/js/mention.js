/**
 * Mentions: member suggestions (avatar, coloured username) while typing after "@" in the editor (Tribute), without
 * jQuery. Picking one simply inserts "@Username", turned into a mention by the server on submit (as is a typed one).
 * Tribute (30 KB) and its stylesheets load only on the first focus of a message textarea. Requests are debounced and
 * cached, the list is announced to screen readers; arrows, Enter, Tab and Escape only act while the list is open,
 * and focus stays in the textarea.
 *
 * Rich text editors: dispatch a "mentions:attach" event on document with detail {body, iframe} (editable body of
 * the editor's iframe), or call window.bryxfr_mentions.attach(body, iframe).
 */
(function () {
	'use strict';

	var DELAY = 250;
	var CACHE_SIZE = 50;

	/** Decoded text: usernames arrive escaped as stored (phpBB htmlspecialchars). */
	function decode(text) {
		var entities = {'&lt;': '<', '&gt;': '>', '&quot;': '"', '&#039;': '\'', '&#39;': '\'', '&amp;': '&'};

		return String(text).replace(/&(?:lt|gt|quot|#0?39|amp);/g, function (entity) {
			return entities[entity];
		});
	}

	/** Text safe for the list HTML. */
	function escape(text) {
		var entities = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', '\'': '&#39;'};

		return String(text).replace(/[&<>"']/g, function (character) {
			return entities[character];
		});
	}

	/** Text inserted in a textarea: "@Username", without BBCode. */
	function selectTemplate(item) {
		return '@' + decode(item.original.value);
	}

	/** Same text in an editable area (rich text mode), where Tribute inserts HTML. */
	function selectHtml(item) {
		return escape(selectTemplate(item));
	}

	/** List row: avatar (server URL) and username in the member's colour. */
	function menuItem(item) {
		var data = item.original;
		var colour = /^[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test(data.colour || '') ? ' style="color:#' + data.colour + '"' : '';
		var avatar = data.avatar ? '<img class="mention-avatar" src="' + escape(data.avatar) + '" alt="" width="20" height="20" loading="lazy">' : '<span class="mention-avatar"></span>';

		return avatar + '<span' + colour + '>' + escape(decode(data.value)) + '</span>';
	}

	window.bryxfr_mentions = {
		decode: decode,
		escape: escape,
		selectTemplate: selectTemplate,
		selectHtml: selectHtml,
		menuItem: menuItem,
		attach: function (element, iframe) {
			if (element && element.nodeType === 1) {
				want(element, iframe || null);
			}
		}
	};

	if (typeof document === 'undefined' || !document.addEventListener) {
		return;
	}

	var config = null;
	var state = 0; // 0: nothing loaded, 1: loading, 2: ready.
	var waiting = [];
	var setup = null;

	/** Message textarea (posting page or quick reply). */
	function isArea(element) {
		return !!element && element.nodeType === 1 && element.getAttribute('name') === 'message';
	}

	function assetUrl(path) {
		var version = config.getAttribute('data-version');

		return (config.getAttribute('data-assets') || '') + path + (version ? '?assets_version=' + encodeURIComponent(version) : '');
	}

	function addStylesheet(path) {
		var link = document.createElement('link');

		link.rel = 'stylesheet';
		link.href = assetUrl(path);
		document.head.appendChild(link);
	}

	/** Loads Tribute and its stylesheets once, then sets up the waiting areas. */
	function load() {
		var script;

		if (state) {
			return;
		}
		state = 1;
		addStylesheet('tribute.css');
		addStylesheet('mention.css');
		script = document.createElement('script');
		script.src = assetUrl('js/utils/tribute.min.js');
		script.onload = function () {
			if (typeof window.Tribute === 'undefined') {
				return;
			}
			state = 2;
			setup = start();
			waiting.splice(0).forEach(function (entry) {
				setup(entry[0], entry[1]);
			});
		};
		script.onerror = function () {
			// Try again on next focus.
			state = 0;
		};
		document.head.appendChild(script);
	}

	/** Area to set up (textarea, or editable body of a rich text iframe with its iframe). */
	function want(area, iframe) {
		if (!config || area.getAttribute('data-mentions') === 'on') {
			return;
		}

		if (state === 2) {
			setup(area, iframe);
			return;
		}

		if (!waiting.some(function (entry) { return entry[0] === area; })) {
			waiting.push([area, iframe]);
		}
		load();
	}

	/**
	 * Tribute ready: one instance for textareas, one per rich text iframe; returns the function that sets up an area.
	 */
	function start() {
		var url = config.getAttribute('data-url');
		var minLength = Math.max(1, parseInt(config.getAttribute('data-min-length'), 10) || 1);
		var noMatch = config.getAttribute('data-no-match') || '';
		var listLabel = config.getAttribute('data-list-label') || '';
		var cache = {};
		var cached = [];
		var timer = 0;
		var pending = null;
		var menuId = 'mentions-list';

		function remember(query, data) {
			cache[query] = data;
			cached.push(query);

			if (cached.length > CACHE_SIZE) {
				delete cache[cached.shift()];
			}
		}

		function fetchSuggestions(query, callback) {
			var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
			var request = {abort: function () {
				if (controller) {
					controller.abort();
				}
				request.aborted = true;
			}, aborted: false};

			if (pending) {
				pending.abort();
			}
			pending = request;
			fetch(url + (url.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(query), {
				credentials: 'same-origin',
				headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
				signal: controller ? controller.signal : undefined
			}).then(function (response) {
				if (!response.ok) {
					throw new Error(String(response.status));
				}

				return response.json();
			}).then(function (data) {
				data = Array.isArray(data) ? data : [];

				if (!request.aborted) {
					remember(query, data);
					callback(data);
				}
			}).catch(function () {
				if (!request.aborted) {
					callback([]);
				}
			}).then(function () {
				if (pending === request) {
					pending = null;
				}
			});
		}

		// Debounced input: one request after a typing pause, the previous one aborted.
		function remoteSearch(query, callback) {
			clearTimeout(timer);

			if (query.length < minLength) {
				callback([]);
				return;
			}

			if (Object.prototype.hasOwnProperty.call(cache, query)) {
				callback(cache[query]);
				return;
			}
			timer = setTimeout(function () {
				fetchSuggestions(query, callback);
			}, DELAY);
		}

		function create(iframe) {
			var instance = new window.Tribute({
				iframe: iframe || null,
				noMatchTemplate: function () {
					if (!this.current || !this.current.mentionText || this.current.mentionText.length < minLength) {
						return '';
					}

					return '<li class="no-match">' + escape(noMatch) + '</li>';
				},
				collection: [{
					trigger: '@',
					menuItemTemplate: menuItem,
					selectTemplate: iframe ? selectHtml : selectTemplate,
					values: remoteSearch,
					lookup: function (item) {
						return decode(item.value);
					},
					menuItemLimit: 50,
					spaceSelectsMatch: true
				}]
			});

			if (iframe) {
				// Tribute 5.1.3 reads the iframe from the collection list and positions the menu in the iframe's
				// coordinates: offset it by the iframe position in the page.
				instance.collection.iframe = iframe;

				if (instance.range && typeof instance.range.positionMenuAtCaret === 'function') {
					var position = instance.range.positionMenuAtCaret;

					instance.range.positionMenuAtCaret = function () {
						position.apply(this, arguments);

						if (instance.menu && iframe.getBoundingClientRect) {
							var box = iframe.getBoundingClientRect();

							instance.menu.style.top = ((parseFloat(instance.menu.style.top) || 0) + box.top) + 'px';
							instance.menu.style.left = ((parseFloat(instance.menu.style.left) || 0) + box.left) + 'px';
						}
					};
				}
			}

			return instance;
		}

		var tribute = create(null);

		window.tribute = tribute;

		// "No match" announced by a separate live region, outside the listbox (which only holds options).
		var live = document.createElement('div');

		live.className = 'sr-only';
		live.setAttribute('aria-live', 'polite');
		document.body.appendChild(live);

		function announce(text) {
			if (live.textContent !== text) {
				live.textContent = text;
			}
		}

		// List exposed as a listbox tied to the textarea; the keyboard-selected item is set with
		// aria-activedescendant, without moving focus.
		function describe(instance, area) {
			var menu = instance.menu;
			var id = instance.mentionsMenuId;
			var list;
			var items;
			var active = null;
			var empty = false;

			if (!menu) {
				return;
			}
			menu.id = id;
			list = menu.querySelector('ul');

			if (list) {
				list.setAttribute('role', 'listbox');
				list.setAttribute('aria-label', listLabel);
			}
			items = menu.querySelectorAll('li');
			Array.prototype.forEach.call(items, function (li, index) {
				if (li.classList.contains('no-match')) {
					// Visual only: read by the live region.
					li.setAttribute('role', 'presentation');
					li.setAttribute('aria-hidden', 'true');
					empty = true;
					return;
				}
				li.id = id + '-' + index;
				li.setAttribute('role', 'option');
				li.setAttribute('aria-selected', li.classList.contains('highlight') ? 'true' : 'false');

				if (li.classList.contains('highlight')) {
					active = li.id;
				}
			});

			announce(empty && instance.isActive ? noMatch : '');

			if (area) {
				area.setAttribute('aria-expanded', instance.isActive ? 'true' : 'false');

				if (active && instance.isActive) {
					area.setAttribute('aria-activedescendant', active);
				}
				else {
					area.removeAttribute('aria-activedescendant');
				}
			}
		}

		var frames = [];

		tribute.mentionsMenuId = menuId;

		/** Tribute instance of an area: shared by textareas, one per rich text iframe. */
		function instanceFor(iframe) {
			var found = null;

			if (!iframe) {
				return tribute;
			}
			frames.forEach(function (entry) {
				if (entry[0] === iframe) {
					found = entry[1];
				}
			});

			if (!found) {
				found = create(iframe);
				found.mentionsMenuId = menuId + '-' + (frames.length + 1);
				frames.push([iframe, found]);
			}

			return found;
		}

		return function (area, iframe) {
			var observer = null;
			var instance;

			if (area.getAttribute('data-mentions') === 'on') {
				return;
			}
			instance = instanceFor(iframe);
			area.setAttribute('data-mentions', 'on');
			instance.attach(area);
			area.setAttribute('aria-autocomplete', 'list');
			area.setAttribute('aria-controls', instance.mentionsMenuId);
			area.setAttribute('aria-expanded', 'false');

			area.addEventListener('tribute-active-true', function () {
				if (!observer && instance.menu && typeof MutationObserver !== 'undefined') {
					observer = new MutationObserver(function () {
						describe(instance, instance.current && instance.current.element === area ? area : null);
					});
					observer.observe(instance.menu, {subtree: true, childList: true, attributes: true, attributeFilter: ['class']});
				}
				describe(instance, area);
			});
			area.addEventListener('tribute-active-false', function () {
				announce('');
				area.setAttribute('aria-expanded', 'false');
				area.removeAttribute('aria-activedescendant');
			});
		};
	}

	function init() {
		config = document.getElementById('mentions-config');

		if (!config || !config.getAttribute('data-url') || typeof window.fetch !== 'function') {
			config = null;
			return;
		}
		// Load on first focus of a message textarea (including ones added later to the page).
		document.addEventListener('focusin', function (event) {
			if (isArea(event.target)) {
				want(event.target, null);
			}
		});
		// Rich text editors: editable body of their iframe, sent with each switch to rich text mode.
		document.addEventListener('mentions:attach', function (event) {
			var detail = event.detail || {};

			if (detail.body && detail.body.nodeType === 1 && detail.iframe) {
				want(detail.body, detail.iframe);
			}
		});

		if (isArea(document.activeElement)) {
			want(document.activeElement, null);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	}
	else {
		init();
	}
})();
