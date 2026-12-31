/**
 * Loaded only in the editor's preview (wp-login.php?cusmin_preview=…), never on the real login page.
 * The editor posts the unsaved design; this swaps the compiled CSS, the layout class and the
 * "Back to" words in the real page, so fields added by other plugins (captcha, 2FA, SSO) stay visible.
 * Nothing can be submitted from here.
 */
(function () {
	'use strict';

	var cfg = window.CusminLoginPreview || {};
	if (window.parent === window) return;

	function style() {
		var s = document.getElementById('login-inline-css');
		if (!s) {
			s = document.createElement('style');
			s.id = 'login-inline-css';
			document.head.appendChild(s);
		}
		return s;
	}

	var guard = document.createElement('style');
	guard.textContent = '[hidden]{display:none!important}';
	document.head.appendChild(guard);

	var back = document.querySelector('#backtoblog a');
	var backHtml = back ? back.innerHTML : '';

	function hidden(a) {
		return !a || a.tagName !== 'A' || window.getComputedStyle(a).display === 'none';
	}

	function render(d) {
		if (typeof d.css === 'string') style().textContent = d.css;
		var body = document.body;
		if (d.layout) {
			body.className = body.className.replace(/(^|\s)cm-layout-[a-z-]+/g, '') + ' cm-layout-' + String(d.layout).replace(/[^a-z-]/g, '');
		}
		if (back) {
			var own = d.texts && typeof d.texts.back_to_site === 'string' ? d.texts.back_to_site.trim() : '';
			if (own) back.textContent = '\u2190 ' + own;
			else back.innerHTML = backHtml;
		}
		// The " | " between two nav links is bare text: wrap it, and hide it when a link beside it is hidden.
		var nav = document.getElementById('nav');
		if (nav) {
			Array.prototype.slice.call(nav.childNodes).forEach(function (n) {
				if (n.nodeType === 3 && n.textContent.trim() && n.textContent.trim().length <= 5) {
					var span = document.createElement('span');
					span.className = 'cm-nav-sep';
					span.textContent = n.textContent;
					nav.replaceChild(span, n);
				}
			});
			Array.prototype.forEach.call(nav.querySelectorAll('.cm-nav-sep'), function (sep) {
				sep.hidden = hidden(sep.previousElementSibling) || hidden(sep.nextElementSibling);
			});
		}
		// With every link hidden the real page has no link there: no empty box (or backing) either.
		['nav', 'backtoblog'].forEach(function (id) {
			var box = document.getElementById(id);
			if (!box) return;
			box.style.display = '';
			var links = box.querySelectorAll('a');
			box.style.display = links.length && Array.prototype.every.call(links, hidden) ? 'none' : '';
		});
	}

	window.addEventListener('message', function (e) {
		if (e.source !== window.parent || (cfg.origin && e.origin !== cfg.origin)) return;
		var d = e.data;
		if (!d || d.type !== 'cusmin-login:render') return;
		render(d);
	});

	// A preview, not a login page: no submitting, no leaving.
	document.addEventListener('submit', function (e) {
		e.preventDefault();
	}, true);
	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a') : null;
		if (a) e.preventDefault();
	}, true);

	function ready() {
		window.parent.postMessage({ type: 'cusmin-login:ready' }, cfg.origin || '*');
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready);
	else ready();
})();
