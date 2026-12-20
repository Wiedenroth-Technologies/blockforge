/**
 * Hierarchical pages list: open a folder = focused view of that page + contents.
 * Remembers folder + scroll position when returning from the editor.
 */
(function () {
	'use strict';

	var cfg = window.wtbfPagesFold || {};
	var list = document.getElementById('the-list');
	if (!list || !cfg.postType) {
		return;
	}

	var parentIds = (cfg.parentIds || []).map(String);
	var childCounts = cfg.childCounts || {};
	var folder = parseInt(cfg.folder || 0, 10) || 0;
	var folderParam = cfg.folderParam || 'wtbf_folder';
	var storageKey = 'wtbf_pages_fold_state_' + String(cfg.postType || 'page');
	var i18n = {
		expand: cfg.expand || 'Open “%s”',
		collapse: cfg.collapse || 'Hide child pages of “%s”',
	};

	function postRows() {
		return Array.prototype.filter.call(list.children, function (row) {
			return row.id && 0 === row.id.indexOf('post-') && !row.classList.contains('inline-edit-row');
		});
	}

	function rowId(row) {
		return row.id.replace('post-', '');
	}

	function rowTitle(row) {
		var link = row.querySelector('.row-title');
		if (link && link.textContent) {
			return link.textContent.replace(/\s+/g, ' ').trim();
		}
		return rowId(row);
	}

	function titleStrong(row) {
		var cell = row.querySelector('.page-title, .column-title');
		return cell ? cell.querySelector('strong') : null;
	}

	function hasChildren(row) {
		return row.classList.contains('wtbf-has-children') || parentIds.indexOf(rowId(row)) !== -1;
	}

	function format(template, title) {
		return template.replace('%s', title);
	}

	function folderUrl(id) {
		var url = new window.URL(cfg.listBase || window.location.href, window.location.origin);
		url.searchParams.set('post_type', cfg.postType);
		url.searchParams.set(folderParam, String(id));
		if (cfg.folderNonce) {
			url.searchParams.set('_wpnonce', String(cfg.folderNonce));
		}
		// Drop paging when entering a folder.
		url.searchParams.delete('paged');
		return url.toString();
	}

	function readState() {
		try {
			var raw = window.sessionStorage.getItem(storageKey);
			return raw ? JSON.parse(raw) : {};
		} catch (e) {
			return {};
		}
	}

	function writeState(patch) {
		try {
			var next = Object.assign({}, readState(), patch, {
				postType: cfg.postType,
			});
			window.sessionStorage.setItem(storageKey, JSON.stringify(next));
		} catch (e) {
			// Ignore quota / private mode.
		}
	}

	function currentScrollY() {
		return window.scrollY || window.pageYOffset || 0;
	}

	function saveScrollState(extra) {
		writeState(
			Object.assign(
				{
					folder: folder,
					scrollY: currentScrollY(),
				},
				extra || {}
			)
		);
	}

	function restoreScroll() {
		var state = readState();
		if (String(state.postType || '') !== String(cfg.postType)) {
			return;
		}
		if (parseInt(state.folder, 10) !== folder) {
			return;
		}
		var y = parseInt(state.scrollY, 10) || 0;
		if (y < 1) {
			return;
		}
		var apply = function () {
			window.scrollTo(0, y);
		};
		apply();
		if (window.requestAnimationFrame) {
			window.requestAnimationFrame(apply);
		}
		window.setTimeout(apply, 50);
		window.setTimeout(apply, 200);
		window.setTimeout(apply, 500);
	}

	/**
	 * JS fallback when the server could not see the editor referer:
	 * reopen the remembered folder after leaving via an edit link.
	 */
	function maybeRestoreFolderClient() {
		var state = readState();
		if (!state.pendingReturn) {
			return false;
		}
		if (String(state.postType || '') !== String(cfg.postType)) {
			return false;
		}
		var remembered = parseInt(state.folder, 10) || 0;
		if (remembered < 1 || remembered === folder) {
			writeState({ pendingReturn: false });
			return false;
		}
		// Keep pendingReturn so scroll can restore after the redirect.
		writeState({ pendingReturn: true, scrollY: state.scrollY || 0, folder: remembered });
		window.location.replace(folderUrl(remembered));
		return true;
	}

	function isEditLink(anchor) {
		if (!anchor || !anchor.href) {
			return false;
		}
		var href = anchor.getAttribute('href') || anchor.href;
		if (/post-new\.php/.test(href)) {
			return false;
		}
		return /post\.php/.test(href) && /[?&]action=edit\b/.test(href);
	}

	function ensureControls() {
		var tree = parentIds.length > 0;
		postRows().forEach(function (row) {
			if (hasChildren(row)) {
				row.classList.add('wtbf-has-children');
				tree = true;
			}

			var strong = titleStrong(row);
			if (!strong || strong.querySelector('.wtbf-page-fold__toggle, .wtbf-page-fold__spacer')) {
				return;
			}

			if (!hasChildren(row)) {
				var spacer = document.createElement('span');
				spacer.className = 'wtbf-page-fold__spacer';
				spacer.setAttribute('aria-hidden', 'true');
				strong.insertBefore(spacer, strong.firstChild);
				return;
			}

			var id = rowId(row);
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'wtbf-page-fold__toggle';
			button.dataset.wtbfFold = id;

			var icon = document.createElement('span');
			icon.className = 'dashicons dashicons-arrow-right';
			icon.setAttribute('aria-hidden', 'true');
			button.appendChild(icon);

			var sr = document.createElement('span');
			sr.className = 'screen-reader-text';
			button.appendChild(sr);

			strong.insertBefore(button, strong.firstChild);
			syncToggle(row, id);
		});

		var table = list.closest('.wp-list-table');
		if (table) {
			table.classList.toggle('wtbf-is-folding', tree);
		}

		var nav = document.querySelector('.wtbf-page-fold-nav');
		if (nav) {
			nav.hidden = !tree && folder < 1;
		}
	}

	function syncToggle(row, id) {
		var button = row.querySelector('.wtbf-page-fold__toggle');
		if (!button) {
			return;
		}

		var title = rowTitle(row);
		var icon = button.querySelector('.dashicons');
		var sr = button.querySelector('.screen-reader-text');
		var count = childCounts[id] || childCounts[parseInt(id, 10)] || 0;
		var isCurrentFolder = folder > 0 && String(folder) === String(id);

		button.setAttribute('aria-expanded', isCurrentFolder ? 'true' : 'false');
		button.classList.toggle('is-expanded', isCurrentFolder);
		if (count) {
			button.title = String(count);
		}
		if (icon) {
			icon.className = 'dashicons ' + (isCurrentFolder ? 'dashicons-arrow-down' : 'dashicons-arrow-right');
		}
		if (sr) {
			sr.textContent = format(i18n.expand, title);
		}
	}

	if (maybeRestoreFolderClient()) {
		return;
	}

	list.addEventListener('click', function (event) {
		var editLink = event.target.closest('a');
		if (editLink && list.contains(editLink) && isEditLink(editLink)) {
			saveScrollState({ pendingReturn: true });
			return;
		}

		var button = event.target.closest('.wtbf-page-fold__toggle');
		if (!button || !list.contains(button)) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		var id = button.dataset.wtbfFold;
		if (!id) {
			return;
		}
		// Already focused on this folder: go up one level.
		if (folder > 0 && String(folder) === String(id)) {
			var up = document.querySelector('.wtbf-page-fold-nav a.button');
			if (up && up.href) {
				writeState({ folder: 0, scrollY: 0, pendingReturn: false });
				window.location.href = up.href;
				return;
			}
		}
		writeState({ folder: parseInt(id, 10) || 0, scrollY: 0, pendingReturn: false });
		document.body.classList.add('wtbf-pages-fold-busy');
		window.location.href = folderUrl(id);
	});

	// Row-actions / title links live inside the list; bulk/top links outside too.
	document.addEventListener(
		'click',
		function (event) {
			var anchor = event.target.closest('a');
			if (!anchor || !isEditLink(anchor)) {
				return;
			}
			if (list.contains(anchor)) {
				return;
			}
			saveScrollState({ pendingReturn: true });
		},
		true
	);

	var nav = document.querySelector('.wtbf-page-fold-nav');
	if (nav) {
		nav.addEventListener('click', function (event) {
			var anchor = event.target.closest('a');
			if (!anchor) {
				return;
			}
			writeState({ pendingReturn: false, scrollY: 0 });
		});
	}

	var scrollTimer = null;
	window.addEventListener(
		'scroll',
		function () {
			if (scrollTimer) {
				return;
			}
			scrollTimer = window.setTimeout(function () {
				scrollTimer = null;
				saveScrollState({ pendingReturn: false });
			}, 150);
		},
		{ passive: true }
	);

	window.addEventListener('pagehide', function () {
		saveScrollState();
	});

	window.addEventListener('pageshow', function (event) {
		if (event.persisted) {
			restoreScroll();
		}
	});

	var observer = new MutationObserver(function () {
		ensureControls();
	});
	observer.observe(list, { childList: true });

	ensureControls();
	restoreScroll();
	writeState({ pendingReturn: false });
})();
