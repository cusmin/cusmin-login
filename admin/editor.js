/**
 * Appearance → Login screen, Design tab. The settings on the left in subtabs (Layout, Background, Logo,
 * Box, Colors, Links); on the right the real wp-login.php in a frame (src/Preview.php), sent the unsaved
 * design by postMessage. One Save for the whole design; nothing on the live login page changes before it.
 * Plain JS, no build step; the CSS comes from the shared renderer (window.CusminCore), so the preview
 * and the saved page are the same.
 */
(function () {
	'use strict';

	var cfg = window.CusminLoginEditor;
	var Core = window.CusminCore;
	var root = document.getElementById('cusmin-login-app');
	if (!cfg || !Core || !root) return;

	var data = window.CusminCoreData || {};
	var lib = Core.create(data);
	var api = window.wp && window.wp.apiFetch;
	var i18n = window.wp && window.wp.i18n;
	function __(s) {
		return i18n ? i18n.__(s, 'cusmin-login') : s;
	}
	function sprintf(s) {
		var args = [].slice.call(arguments, 1);
		var i = 0;
		return s.replace(/%(\d+\$)?s/g, function (m, n) {
			return String(args[n ? parseInt(n, 10) - 1 : i++]);
		});
	}

	var defaults = (data.defaults && data.defaults.login) || {};
	var brand = cfg.brand || {};

	// PHP sends an empty object as []: the editor always works with {}.
	function normalize(doc) {
		if (!doc.tokens || Array.isArray(doc.tokens)) doc.tokens = {};
		if (!doc.content || Array.isArray(doc.content)) doc.content = {};
		return doc;
	}

	var state = {
		doc: normalize(Core.merge(defaults, cfg.login || {})),
		etag: cfg.loginEtag,
		assets: Object.assign({}, cfg.assets || {}, cfg.loginAssets || {}),
		busy: false
	};
	// This edition has no dark version: a new design is stored with it off, so the full edition
	// shows the same page after an upgrade. A value someone already stored is kept.
	if (!cfg.loginStored || !(cfg.login.content && cfg.login.content.dark_mode)) state.doc.content.dark_mode = 'off';
	state.saved = JSON.stringify(state.doc);

	var COLORS = [
		['primary', __('Primary'), __('Buttons and links')],
		['on_primary', __('Text on primary'), __('Button text')],
		['surface', __('Box'), __('Behind the form')],
		['text', __('Text'), ''],
		['muted', __('Muted text'), __('Small print')]
	];
	var PAIRS = [
		['text', 'surface', __('Text in the box')],
		['on_primary', 'primary', __('Button text on primary')],
		['muted', 'surface', __('Muted text in the box')]
	];
	var SIZES = { desktop: [1280, 800], phone: [390, 760] };

	// ---------- small helpers ----------

	function el(tag, attrs, children) {
		var n = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined || v === false) return;
			if (k === 'class') n.className = v;
			else if (k === 'text') n.textContent = v;
			else if (k.slice(0, 2) === 'on' && typeof v === 'function') n.addEventListener(k.slice(2), v);
			else if (k === 'value') n.value = v;
			else if (k === 'checked') n.checked = !!v;
			else n.setAttribute(k, v === true ? '' : v);
		});
		[].concat(children || []).forEach(function (c) {
			if (c === null || c === undefined || c === false) return;
			n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		});
		return n;
	}

	var uid = 0;
	function field(label, control, help) {
		var id = control.id || 'cm-f' + ++uid;
		control.id = id;
		return el('div', { class: 'cm-field' }, [
			el('label', { for: id, text: label }),
			control,
			help ? el('p', { class: 'cm-help', text: help }) : null
		]);
	}

	// Every control knows its setting (data-path): core's help puts its "?" there.
	function mark(node, path) {
		node.setAttribute('data-path', path);
		return node;
	}

	function clone(v) {
		return JSON.parse(JSON.stringify(v));
	}

	function get(path) {
		return Core.getPath(state.doc.content || {}, path);
	}

	function put(path, value) {
		Core.setPath(state.doc.content, path, value);
	}

	function set(path, value) {
		put(path, value);
		changed();
	}

	function token(path) {
		var t = state.doc.tokens || {};
		return Object.prototype.hasOwnProperty.call(t, path) ? t[path] : undefined;
	}

	function setToken(path, value) {
		if (!state.doc.tokens || Array.isArray(state.doc.tokens)) state.doc.tokens = {};
		if (value === undefined || value === null || value === '') delete state.doc.tokens[path];
		else state.doc.tokens[path] = value;
		changed();
	}

	function brandValue(path) {
		return Core.getPath(brand, path);
	}

	function effective(path) {
		var t = token(path);
		return t === undefined ? brandValue(path) : t;
	}

	// The REST root may carry a query string (no pretty permalinks): then the path joins with "&".
	function restUrl(path) {
		var r = cfg.rest.root;
		if (r.indexOf('?') !== -1) path = path.replace('?', '&');
		return r + path;
	}

	function request(opts) {
		opts.url = restUrl(opts.path);
		delete opts.path;
		opts.headers = Object.assign({ 'X-WP-Nonce': cfg.rest.nonce }, opts.headers || {});
		if (api) {
			opts.parse = false;
			return api(opts).then(handle, function (res) {
				return res && typeof res.json === 'function' ? handle(res) : Promise.reject(res);
			});
		}
		var init = { method: opts.method || 'GET', headers: opts.headers, credentials: 'same-origin' };
		if (opts.data !== undefined) {
			init.body = JSON.stringify(opts.data);
			init.headers['Content-Type'] = 'application/json';
		}
		return fetch(opts.url, init).then(handle);
	}

	function handle(res) {
		return res.json().then(function (body) {
			if (!res.ok) {
				var err = new Error((body && body.message) || __('The request failed.'));
				err.data = body;
				err.status = res.status;
				throw err;
			}
			return { body: body, etag: res.headers.get('ETag') };
		});
	}

	// ---------- compiling ----------

	function fontFaces() {
		var out = [];
		['heading', 'body'].forEach(function (role) {
			var f = (brand.fonts && brand.fonts[role]) || {};
			((cfg.faces || {})[f.source + '|' + f.family] || []).forEach(function (face) {
				out.push({ family: f.family, weight: face.weight, url: face.url, range: face.range });
			});
		});
		return out;
	}

	// The login page's own logo (content.logo.image_id) shows instead of the brand kit's, as Plugin::own_logo() does.
	function logoBrand(doc) {
		var id = Core.getPath(doc.content || {}, 'logo.image_id');
		if (!id || !state.assets[String(id)]) return brand;
		var b = clone(brand);
		b.identity = b.identity || {};
		b.identity.logo = Object.assign({}, b.identity.logo || {}, { id: id });
		delete b.identity.logo.dark_id;
		return b;
	}

	// As Plugin::compile_document() and Front::css() do on the server: light only, no own CSS, the logo rounded when asked.
	function compile(doc) {
		var d = clone(doc);
		d.css = '';
		d.content.dark_mode = 'off';
		var out = lib.compile('login', d, logoBrand(d), {
			assets: state.assets,
			fontBase: cfg.fontBase,
			fontFaces: fontFaces(),
			urlPrefixes: cfg.urlPrefixes
		});
		if (Core.getPath(d.content, 'logo.round')) out.css += '#login h1 a{border-radius:var(--cm-radius-lg)}';
		out.css += lookCss(d.content, out.css);
		return out;
	}

	// The WordPress look where a site that moved from 1.0 left a setting empty, as Front::look_css() adds it on the server.
	function lookCss(c, css) {
		var p = cfg.lookCss;
		var wp = Array.isArray(c.look_1_0_wp) ? c.look_1_0_wp : [];
		if (!p || !wp.length || c.layout !== 'classic') return '';
		var out = '', bg = c.background || {};
		var m = /--cm-color-background:(#[0-9a-f]{6})/i.exec(css);
		var color = m ? m[1] : '#f0f0f1';
		if (!(bg.source === 'own' && bg.type === 'image') && wp.indexOf('background') >= 0 && color.toLowerCase() === '#f0f0f1') out += p.wp_links;
		if (wp.indexOf('button') >= 0) out += p.wp_button;
		if (wp.indexOf('form') >= 0) out += p.wp_form;
		if (wp.indexOf('corners') >= 0 && /--cm-radius-sm:0[;}]/.test(css)) out += p.wp_corners;
		return out;
	}

	// ---------- layout ----------

	// Core's layout for every Cusmin screen (cusmin-ui.js 1.2): subtabs under the page's tabs, the
	// settings and the preview side by side, Save at the bottom. An older core copy: the same markup.
	var UI = window.CusminUi || {};
	var submit = UI.submit ? UI.submit(__('Save'), save) : (function () {
		var b = el('button', { type: 'button', class: 'button button-primary', text: __('Save'), onclick: save });
		var s = el('span', { class: 'cm-submit-status', role: 'status', 'aria-live': 'polite' });
		return { node: el('p', { class: 'submit cm-submit' }, [b, s]), button: b, status: s };
	})();
	var saveBtn = submit.button;
	var status = submit.status;
	var notice = el('div', { class: 'cm-notice', role: 'status', 'aria-live': 'polite' });
	var nav = el('nav', { class: 'cm-subtabs', role: 'tablist', 'aria-label': __('Design settings') });
	var panes = el('div', { class: 'cm-card cm-subpanes' });
	var stage = el('div', { class: 'cm-stage' });

	root.textContent = '';
	root.appendChild(nav);
	// Core 1.2 shows every notice in the slot under the heading (CusminUi.notice); an older core gets the box here.
	if (!UI.notice) root.appendChild(notice);
	if (cfg.safe) {
		root.appendChild(
			el('div', { class: 'notice notice-warning inline' }, [
				el('p', { text: __('The login page shows the WordPress default design right now (safe mode or an error while styling it). Your design is kept; saving it again usually fixes this.') })
			])
		);
	}
	root.appendChild(el('div', { class: 'cm-columns' }, [el('div', { class: 'cm-settings' }, [panes, submit.node]), stage]));

	// ---------- form controls ----------

	function choice(path, options, label, after) {
		var name = 'cm-' + path.replace(/\./g, '-');
		return mark(el('fieldset', { class: 'cm-choice' }, [el('legend', { text: label })].concat(
			options.map(function (o) {
				return el('label', {}, [
					el('input', {
						type: 'radio',
						name: name,
						value: String(o[0]),
						checked: get(path) === o[0],
						onchange: function () {
							set(path, o[0]);
							if (after) after();
						}
					}),
					' ' + o[1]
				]);
			})
		)), path);
	}

	function range(path, min, max, step, label, format) {
		var out = el('output', { class: 'cm-range-value' });
		var input = el('input', {
			type: 'range',
			min: min,
			max: max,
			step: step,
			value: get(path),
			oninput: function (e) {
				var v = Math.round(parseFloat(e.target.value));
				out.textContent = format(v);
				set(path, v);
			}
		});
		out.textContent = format(get(path));
		var f = field(label, input);
		f.querySelector('label').appendChild(out);
		return mark(f, path);
	}

	function check(path, label, help) {
		return mark(el('div', { class: 'cm-field' }, [
			el('label', { class: 'cm-check' }, [
				el('input', { type: 'checkbox', checked: get(path) !== false, onchange: function (e) { set(path, e.target.checked); } }),
				' ' + label
			]),
			help ? el('p', { class: 'cm-help', text: help }) : null
		]), path);
	}

	function flag(path, label) {
		return mark(el('div', { class: 'cm-field' }, [
			el('label', { class: 'cm-check' }, [
				el('input', { type: 'checkbox', checked: get(path) === true, onchange: function (e) { set(path, e.target.checked); } }),
				' ' + label
			])
		]), path);
	}

	function textInput(path, max, placeholder, type) {
		return el('input', {
			type: type || 'text',
			class: 'regular-text',
			value: get(path) || '',
			maxlength: max,
			placeholder: placeholder || '',
			oninput: function (e) {
				set(path, e.target.value.trim());
			}
		});
	}

	function imagePicker(path, label, onpick) {
		var box = el('div', { class: 'cm-image' });
		function draw() {
			box.textContent = '';
			var id = get(path);
			var a = id && state.assets[String(id)];
			box.appendChild(a ? el('img', { src: a.url, alt: '' }) : el('span', { class: 'cm-image-empty', text: __('No image') }));
			if (cfg.canUpload !== false) box.appendChild(el('button', { type: 'button', class: 'button', text: id ? __('Change') : __('Choose'), onclick: pick }));
			if (id) {
				box.appendChild(el('button', { type: 'button', class: 'button-link cm-remove', text: __('Remove'), onclick: function () { set(path, 0); draw(); if (onpick) onpick(0); } }));
			}
		}
		function pick() {
			if (!window.wp || !window.wp.media) return;
			var frame = window.wp.media({ title: label, library: { type: 'image' }, multiple: false, button: { text: __('Use this image') } });
			frame.on('select', function () {
				var at = frame.state().get('selection').first().toJSON();
				state.assets[String(at.id)] = { url: at.url, width: at.width || 0, height: at.height || 0 };
				put(path, at.id);
				if (onpick) onpick(at.id);
				changed();
				draw();
			});
			frame.open();
		}
		draw();
		return mark(el('div', { class: 'cm-field' }, [el('span', { class: 'cm-label', text: label }), box]), path);
	}

	// ---------- colors: the brand's, or this screen's own ----------

	// The color this one is read on (or that is read on it): the field suggests black or white for it.
	var AGAINST = { primary: 'on_primary', on_primary: 'primary', surface: 'text', text: 'surface', muted: 'surface', background: 'text', accent: 'text' };
	// The WordPress login page's own colors, suggested next to the brand's.
	var WP_COLORS = { primary: '#3858E9', on_primary: '#FFFFFF', surface: '#FFFFFF', text: '#3C434A', muted: '#50575E', background: '#F0F0F1' };

	// Core's color field (Ui::color_field markup): empty means the brand's color (dashed, its code as
	// the placeholder); a code typed or picked is this screen's own. Right-click for brand colors.
	// c: [key, label, help, after change, opts]. opts.path stores the color in the content (a setting of
	// this screen, not a brand color) and opts.fallback gives the color shown while it is empty.
	function colorRow(c) {
		var key = c[0];
		var opts = c[4] || {};
		var path = opts.path || 'colors.' + key;
		var id = 'cm-color-' + key + '-' + ++uid;
		function read() {
			return opts.path ? get(path) : token(path);
		}
		function write(v) {
			if (opts.path) set(path, v || undefined);
			else setToken(path, v);
		}
		function own() {
			var t = read();
			return t === undefined || t === '' ? '' : (Core.normHex(t) || '');
		}
		var input = el('input', { type: 'text', id: id, class: 'cm-hex', value: own(), maxlength: 7, spellcheck: 'false', autocomplete: 'off' });
		var row = mark(el('div', { class: 'cm-color', 'data-label': c[1] }, [
			el('span', { class: 'cm-color-text' }, [
				el('span', { class: 'cm-color-name' }, [el('label', { for: id, text: c[1] })]),
				c[2] ? el('span', { class: 'cm-help', text: c[2] }) : null
			]),
			input
		]), opts.path ? path : 'token:' + path);
		function brandHex() {
			return Core.normHex(opts.fallback ? opts.fallback() : brandValue(path)) || '';
		}
		input.addEventListener('input', function () {
			var v = input.value.trim();
			if (!v) write(null);
			else if (Core.normHex(v)) write(Core.normHex(v));
			else return;
			// The same color can show on two subtabs (primary on Colors and Background): keep both in step.
			colorRows.forEach(function (r) { if (r !== row && r._path === path && r.isConnected) r._draw(); });
			if (c[3]) c[3]();
		});
		if (window.CusminColor && window.CusminColor.enhance) {
			window.CusminColor.enhance(input, {
				label: c[1],
				fallback: brandHex,
				against: opts.against ? function () { return Core.normHex(color(opts.against)) || ''; } : AGAINST[key] ? function () { return Core.normHex(effective('colors.' + AGAINST[key])) || ''; } : null,
				suggest: WP_COLORS[key] ? [{ name: __('WordPress default'), hex: WP_COLORS[key] }] : []
			});
		} else {
			input.placeholder = brandHex();
		}
		row._path = path;
		row._draw = function () {
			if (input.cusminColor) input.cusminColor.set(own());
			else input.value = own();
		};
		colorRows.push(row);
		return row;
	}

	var colorRows = [];

	// What is shown behind the page: the brand's background or this screen's own (color, gradient, picture).
	function bgType() {
		return get('background.source') === 'own' ? get('background.type') || 'color' : brandValue('background.type') || 'color';
	}

	// A color by key for the contrast check: the brand colors, and the colors of this screen's fields and link box.
	function color(key) {
		if (key === 'input_text') return get('fields.text_color') || effective('colors.text');
		if (key === 'input_bg') return get('fields.background_color') || effective('colors.surface');
		if (key === 'links_box') return get('links.box_color') || effective('colors.surface');
		if (key === 'link_color') return get('links.color') || ((get('layout') === 'classic' && (get('links.box') === false || get('links.box_color'))) || !Core.nearestPassing ? effective('colors.primary') : Core.nearestPassing(effective('colors.primary'), effective('colors.surface'), 4.5));
		if (key === 'link_hover') return get('links.hover_color') || color('link_color');
		if (key === 'links_bg') { var s0 = linkSurfaces(bgType() === 'gradient' && get('layout') !== 'split')[0]; return s0 ? color(s0[0]) : effective('colors.background'); }
		return effective('colors.' + key);
	}

	// The brand's name shows as text in place of a logo picture (logo choice "Brand kit", no picture).
	function textLogo() {
		return get('logo.source') === 'brand' && !(get('logo.image_id') > 0) && !(brandValue('identity.logo.id') > 0);
	}

	// The pairs to check: each one a color as it is really drawn on that surface, so one color checked on
	// several surfaces gets a fix that passes on all of them (core's contrast helper). Text sits right on
	// the page background only on Split (the half with the form: language switcher and small print) and
	// on Classic (the brand name in place of a logo); elsewhere the page only shows behind the box and the
	// small pills, which carry the box color. A gradient is checked at both ends, a picture cannot be.
	// On Classic the links under the form keep the brand colors (primary, muted) once their box has its
	// own color or is hidden, so they are checked against that box or the page behind them.
	function pairs() {
		var layout = get('layout');
		var grad = bgType() === 'gradient' && layout !== 'split';
		var out = PAIRS.slice();
		if (layout === 'split') {
			out.push(['text', 'background', __('Text beside the form')]);
		} else if (layout === 'classic' && textLogo()) {
			if (grad) out.push(['text', 'primary', __('The name on the gradient start')], ['text', 'accent', __('The name on the gradient end')]);
			else if (bgType() !== 'image') out.push(['text', 'background', __('The name on the background')]);
		}
		out.push(['input_text', 'input_bg', __('Text in the fields')]);
		var lost = __('“Lost your password?”'), back = __('“Back to site”');
		var fgs = [];
		if (get('links.color')) fgs.push(['link_color', __('Link text')]);
		else if (layout === 'classic' && (get('links.box') === false || get('links.box_color'))) fgs.push(['primary', lost], ['muted', back]);
		if (get('links.hover_color')) fgs.push(['link_hover', __('Hovered link text')]);
		linkSurfaces(grad).forEach(function (u) {
			fgs.forEach(function (f) {
				// The link color on its own gradient end is no pair to check.
				if (f[0] !== u[0]) out.push([f[0], u[0], sprintf(u[1], f[1])]);
			});
		});
		return out;
	}

	// What is behind the links under the form: the box (every layout but Classic); on Classic their own
	// small box (its color, or the box color slightly see-through), or with that box off the page itself.
	function linkSurfaces(grad) {
		if (get('layout') !== 'classic') return [['surface', __('%s in the box')]];
		if (get('links.box') !== false) return [[get('links.box_color') ? 'links_box' : 'surface', __('%s on its box')]];
		if (grad) return [['primary', __('%s on the gradient start')], ['accent', __('%s on the gradient end')]];
		return bgType() === 'image' ? [] : [['background', __('%s on the background')]];
	}
	var contrastBox = el('div', { class: 'cm-contrast', 'aria-live': 'polite' });
	function drawContrast() {
		contrastBox.textContent = '';
		// The list is core's (cusmin-views.js 1.2); an older core copy shows no warnings.
		if (!window.CusminViews || !window.CusminViews.contrast) return;
		window.CusminViews.contrast(contrastBox, {
			pairs: pairs(),
			color: color,
			text: function (label, ratio) { return sprintf(__('%1$s is hard to read (%2$s:1, needs 4.5:1).'), label, ratio); },
			fixText: function (fix) { return sprintf(__('Use %s here'), fix); },
			noFixText: function () { return __('No single color reads well on all of these. Change a background color instead.'); },
			onFix: function (key, fix) {
				if (key === 'input_text') set('fields.text_color', fix);
				else if (key === 'link_color') set('links.color', fix);
				else if (key === 'link_hover') set('links.hover_color', fix);
				else setToken('colors.' + key, fix);
				colorRows = colorRows.filter(function (r) { return r.isConnected; });
				colorRows.forEach(function (r) { r._draw(); });
			}
		});
	}

	// ---------- the subtabs ----------

	// The markup of core's Ui::subtabs(); core's script switches them (cusmin-ui.js 1.2).
	var tabs = [];
	function subtab(id, title, children) {
		var paneId = 'cm-sub-' + id;
		var btn = el('button', { type: 'button', class: 'cm-subtab', id: paneId + '-tab', role: 'tab', 'data-tab': id, 'aria-controls': paneId, 'aria-selected': 'false', tabindex: '-1', text: title });
		var pane = el('div', { class: 'cm-subpane', id: paneId, role: 'tabpanel', 'aria-labelledby': paneId + '-tab', hidden: true }, children);
		tabs.push({ id: id, btn: btn, pane: pane });
		nav.appendChild(btn);
		panes.appendChild(pane);
	}

	// Switching only hides panes: every field keeps what was typed.
	var SUB = 'cusminLoginSubtab';
	function startSubtabs() {
		if (UI.subtabs) {
			UI.subtabs(nav, { remember: SUB });
			return;
		}
		// An older core copy: the same, here.
		function show(id, remember) {
			if (!tabs.some(function (t) { return t.id === id; })) id = tabs[0].id;
			tabs.forEach(function (t) {
				var on = t.id === id;
				t.pane.hidden = !on;
				t.btn.classList.toggle('cm-subtab-active', on);
				t.btn.setAttribute('aria-selected', on ? 'true' : 'false');
				t.btn.setAttribute('tabindex', on ? '0' : '-1');
			});
			if (remember) {
				try { window.sessionStorage.setItem(SUB, id); } catch (e) { /* only the open subtab is forgotten */ }
			}
		}
		tabs.forEach(function (t, i) {
			t.btn.addEventListener('click', function () { show(t.id, true); });
			t.btn.addEventListener('keydown', function (e) {
				var next = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
				if (!next) return;
				e.preventDefault();
				var n = tabs[(i + next + tabs.length) % tabs.length];
				show(n.id, true);
				n.btn.focus();
			});
		});
		var remembered = '';
		try { remembered = window.sessionStorage.getItem(SUB) || ''; } catch (e) { remembered = ''; }
		show(remembered, false);
	}

	// Layout.
	// The side panel is one stored layout ("side-panel") with split.side saying which side it sits on
	// (start = left, as before; end = right), the keys the full edition reads too.
	function layoutValue() {
		var l = get('layout');
		return l === 'side-panel' ? (get('split.side') === 'end' ? 'side-right' : 'side-left') : l;
	}
	function setLayout(v) {
		if (v === 'side-left' || v === 'side-right') {
			put('layout', 'side-panel');
			put('split.side', v === 'side-right' ? 'end' : 'start');
		} else {
			put('layout', v);
			// Split puts its picture on the left, as before: the side panel's choice does not carry over.
			if (v === 'split') put('split.side', 'start');
		}
		changed();
		drawBackground();
	}
	subtab('layout', __('Layout'), [
		mark(el('fieldset', { class: 'cm-choice' }, [el('legend', { text: __('Layout') })].concat([
			['centered', __('Centered')],
			['split', __('Split')],
			['full', __('Full')],
			['minimal', __('Minimal')],
			['side-left', __('Side panel left')],
			['side-right', __('Side panel right')],
			['classic', __('Classic')]
		].map(function (o) {
			return el('label', {}, [el('input', { type: 'radio', name: 'cm-layout', value: o[0], checked: layoutValue() === o[0], onchange: function () { setLayout(o[0]); } }), ' ' + o[1]]);
		}))), 'layout')
	]);

	// Background: the brand's, a color, a gradient of two colors, or a picture.
	var bgBox = el('div', { class: 'cm-sub' });
	function bgMode() {
		if (get('background.source') !== 'own') return 'brand';
		var t = get('background.type');
		return t === 'image' || t === 'gradient' ? t : 'color';
	}
	function setBg(mode) {
		if (mode === 'brand') {
			put('background.source', 'brand');
		} else {
			put('background.source', 'own');
			put('background.type', mode);
			if (mode === 'image' && get('background.overlay') === undefined) put('background.overlay', 0);
		}
		changed();
		drawBackground();
	}
	function drawBackground() {
		bgBox.textContent = '';
		var mode = bgMode();
		var split = get('layout') === 'split';
		bgBox.hidden = mode === 'brand' && !split;
		if (mode === 'image') bgBox.appendChild(imagePicker('background.image_id', __('Picture')));
		// A gradient goes from the primary color to the accent color, top left to bottom right, as in the full edition.
		if (mode === 'gradient') {
			bgBox.appendChild(colorRow(['primary', __('Start color'), __('Also buttons and links')]));
			bgBox.appendChild(colorRow(['accent', __('End color'), '']));
			return;
		}
		if (mode !== 'brand' && !split) bgBox.appendChild(colorRow(['background', __('Color'), mode === 'image' ? __('Shows while the picture loads') : '']));
		// Split: a color for the picture half is the primary color (layout CSS), so that one is shown.
		if (split && mode === 'color') bgBox.appendChild(colorRow(['primary', __('Color'), __('Also buttons and links')]));
		// Split: the background shows in one half; the half with the form has the page color, set here.
		if (split) bgBox.appendChild(colorRow(['background', __('Behind the form'), __('Split layout: the half with the form. Empty: the page color of your brand.')]));
	}
	var bgName = 'cm-background-mode';
	subtab('background', __('Background'), [
		mark(el('fieldset', { class: 'cm-choice' }, [el('legend', { text: __('Background') })].concat([
			['brand', __('From your brand')],
			['color', __('A color')],
			['gradient', __('A gradient')],
			['image', __('A picture')]
		].map(function (o) {
			return el('label', {}, [el('input', { type: 'radio', name: bgName, value: o[0], checked: bgMode() === o[0], onchange: function () { setBg(o[0]); } }), ' ' + o[1]]);
		}))), 'background.source'),
		bgBox
	]);
	drawBackground();

	// Logo: the brand kit's, an own image, the WordPress logo, or none.
	var logoMode = get('logo.source') === 'brand' && get('logo.image_id') > 0 ? 'own' : get('logo.source') || 'brand';
	var logoBox = el('div', { class: 'cm-sub' });
	function setLogo(mode) {
		logoMode = mode;
		put('logo.source', mode === 'own' ? 'brand' : mode);
		if (mode === 'brand') put('logo.image_id', 0);
		changed();
		drawLogo();
	}
	function drawLogo() {
		logoBox.textContent = '';
		if (logoMode === 'own') logoBox.appendChild(imagePicker('logo.image_id', __('Image')));
		if (logoMode === 'brand') logoBox.appendChild(el('p', { class: 'cm-help' }, [__('Your brand is set in the Brand kit: its logo, or its name when there is no logo (the site title when that is empty too).') + ' ', el('a', { href: cfg.brandUrl, text: __('Open the Brand kit') })]));
		if (logoMode === 'none') return;
		if (logoMode !== 'wordpress') logoBox.appendChild(range('logo.height', 24, 160, 4, __('Size'), function (v) { return v + ' px'; }));
		if (logoMode === 'brand') logoBox.appendChild(el('p', { class: 'cm-help', text: __('The height of the logo, or the size of the name.') }));
		logoBox.appendChild(linkBox);
		drawLink();
	}
	var linkBox = el('div', { class: 'cm-field-group' });
	function drawLink() {
		linkBox.textContent = '';
		var v = get('logo.link');
		var mode = v === 'home' || v === 'none' ? v : 'url';
		linkBox.appendChild(mark(field(__('Logo link'), el('select', {
			onchange: function (e) {
				set('logo.link', e.target.value === 'url' ? cfg.site.home : e.target.value);
				drawLink();
			}
		}, [['home', __('Your homepage')], ['none', __('No link')], ['url', __('Another address')]].map(function (o) {
			return el('option', { value: o[0], text: o[1], selected: mode === o[0] });
		}))), 'logo.link'));
		if (mode === 'url') {
			linkBox.appendChild(field(__('Address'), el('input', {
				type: 'url',
				class: 'regular-text',
				value: v,
				maxlength: 300,
				placeholder: 'https://',
				oninput: function (e) {
					var u = e.target.value.trim();
					if (/^(https?:\/\/.+|\/.*)$/.test(u)) set('logo.link', u);
				}
			}), __('A full address, or a path on this site like /contact.')));
		}
	}
	var logoName = 'cm-logo-mode';
	subtab('logo', __('Logo'), [
		mark(el('fieldset', { class: 'cm-choice cm-choice-stack' }, [el('legend', { text: __('Show') })].concat([
			['brand', __('Brand kit')],
			['own', __('Your own image')],
			['wordpress', __('WordPress logo')],
			['none', __('No logo')]
		].map(function (o) {
			return el('label', {}, [el('input', { type: 'radio', name: logoName, value: o[0], checked: logoMode === o[0], onchange: function () { setLogo(o[0]); } }), ' ' + o[1]]);
		}))), 'logo.source'),
		logoBox
	]);
	drawLogo();

	// Box: corners, and the logo rounded with it.
	var radius = brandValue('shape.radius');
	var RADII = { none: __('Square'), soft: __('Soft'), round: __('Round') };
	subtab('box', __('Box'), [
		mark(field(__('Corners'), el('select', { onchange: function (e) { setToken('shape.radius', e.target.value || null); } }, [
			el('option', { value: '', text: sprintf(__('From your brand (%s)'), RADII[radius] || radius || '') })
		].concat(Object.keys(RADII).map(function (k) {
			return el('option', { value: k, text: RADII[k], selected: token('shape.radius') === k });
		}))), __('The box around the form, its fields and the button.')), 'token:shape.radius'),
		flag('logo.round', __('Round the logo corners too'))
	]);

	// "Use default colors": every color of the Colors subtab back to empty (the brand's, else WordPress's),
	// also the ones a move from 1.0 pinned to WordPress's colors: look_1_0_wp keeps only "corners" (no color),
	// so the WordPress look of links, button, form and text goes too. Shown live; stored with Save.
	var OWN_COLORS = ['fields.text_color', 'fields.background_color', 'links.color', 'links.hover_color', 'links.box_color'];
	function ownColors() {
		var wp = get('look_1_0_wp');
		return COLORS.some(function (c) { return token('colors.' + c[0]) !== undefined; }) ||
			OWN_COLORS.some(function (p) { return !!get(p); }) ||
			(Array.isArray(wp) && wp.some(function (w) { return w !== 'corners'; }));
	}
	var resetColors = el('button', { type: 'button', class: 'button', text: __('Use default colors'), onclick: function () {
		if (state.doc.tokens && !Array.isArray(state.doc.tokens)) COLORS.forEach(function (c) { delete state.doc.tokens['colors.' + c[0]]; });
		OWN_COLORS.forEach(function (p) { put(p, undefined); });
		var wp = get('look_1_0_wp');
		if (Array.isArray(wp)) put('look_1_0_wp', wp.filter(function (w) { return w === 'corners'; }));
		colorRows = colorRows.filter(function (r) { return r.isConnected; });
		colorRows.forEach(function (r) { r._draw(); });
		changed();
	} });

	// Colors, with the contrast check under them. The links box color shows on Classic with its box on.
	var linksBoxColor = colorRow(['links_box', __('Links box'), __('Classic layout: behind the links. Empty: the box color, slightly see-through.'), null, { path: 'links.box_color', fallback: function () { return effective('colors.surface'); }, against: 'link_color' }]);
	subtab('colors', __('Colors'), [
		el('p', { class: 'cm-help' }, [__('An empty field uses your brand color. A color set here is for this screen only; right-click a field for your brand colors and suggestions.') + ' ', el('a', { href: cfg.brandUrl, text: __('Edit the brand') })]),
		el('div', { class: 'cm-colors' }, COLORS.map(colorRow)),
		el('h3', { class: 'cm-colors-heading', text: __('Fields') }),
		el('div', { class: 'cm-colors' }, [
			colorRow(['input_text', __('Field text'), __('What visitors type'), null, { path: 'fields.text_color', fallback: function () { return effective('colors.text'); }, against: 'input_bg' }]),
			colorRow(['input_bg', __('Field background'), __('Behind what they type'), null, { path: 'fields.background_color', fallback: function () { return effective('colors.surface'); }, against: 'input_text' }])
		]),
		el('h3', { class: 'cm-colors-heading', text: __('Links under the form') }),
		el('div', { class: 'cm-colors' }, [
			colorRow(['link_color', __('Links'), __('“Lost your password?”, “Register”, “Back to site”'), null, { path: 'links.color', fallback: function () { return color('link_color'); }, against: 'links_bg' }]),
			colorRow(['link_hover', __('Links on hover'), __('Under the pointer or in focus. Empty: the same color, underlined.'), null, { path: 'links.hover_color', fallback: function () { return color('link_color'); }, against: 'links_bg' }]),
			linksBoxColor
		]),
		el('p', { class: 'cm-colors-reset' }, [resetColors]),
		contrastBox
	]);

	// Classic layout: the links under the form sit in a small box (Links subtab); off, the links only.
	var linksBox = el('div', { class: 'cm-field-group' }, [
		check('links.box', __('A box behind the links'), __('Classic layout: “Lost your password?” and “Back to site” under the form. Off: the links only. Its color is under Colors.'))
	]);
	function drawLinksBox() {
		resetColors.disabled = !ownColors();
		linksBox.hidden = get('layout') !== 'classic';
		linksBoxColor.hidden = get('layout') !== 'classic' || get('links.box') === false;
	}

	// Links.
	subtab('links', __('Links'), [
		check('links.back_to_site', __('“Back to site” link')),
		mark(field(__('“Back to” text'), textInput('texts.back_to_site', 80, sprintf(__('Go to %s'), cfg.site.name || '')), __('Empty: the WordPress text, in the visitor\'s language.')), 'texts.back_to_site'),
		check('links.register', __('“Register” link'), cfg.registration ? '' : __('Shown only when anyone can register (Settings → General). Registration is closed now.')),
		mark(field(__('Registration page'), textInput('links.register_url', 300, 'https://', 'url'), __('Empty: the WordPress page. Or a full address, or a path on this site like /join.')), 'links.register_url'),
		check('links.lost_password', __('“Lost your password?” link')),
		linksBox
	]);

	drawLinksBox();
	startSubtabs();

	// ---------- the preview ----------

	var frame = el('iframe', { class: 'cm-frame', title: __('Login page preview') });
	var viewport = el('div', { class: 'cm-viewport' }, [frame]);
	var loading = el('div', { class: 'cm-frame-loading', text: __('Loading the login page…') });
	stage.appendChild(el('div', { class: 'cm-viewport-wrap' }, [viewport, loading]));
	stage.appendChild(el('p', { class: 'cm-help' }, [
		__('Your real login page, with everything other plugins add. Nothing here can be submitted.') + ' ',
		el('a', { href: cfg.loginUrl, target: '_blank', rel: 'noopener', text: __('Open the login page') })
	]));

	var ready = false;
	function load() {
		ready = false;
		loading.hidden = false;
		frame.src = cfg.previewUrl;
	}

	window.addEventListener('message', function (e) {
		if (e.source !== frame.contentWindow || e.origin !== cfg.origin) return;
		if (e.data && e.data.type === 'cusmin-login:ready') {
			ready = true;
			loading.hidden = true;
			post();
		}
	});

	function post() {
		if (!ready || !frame.contentWindow) return;
		var compiled = compile(state.doc);
		var c = compiled.document.content || {};
		frame.contentWindow.postMessage({
			type: 'cusmin-login:render',
			css: compiled.css,
			layout: c.layout || 'centered',
			texts: { back_to_site: (c.texts && c.texts.back_to_site) || '' },
			links: c.links || {}
		}, cfg.origin);
	}

	var pending = 0;
	function render() {
		cancelAnimationFrame(pending);
		pending = requestAnimationFrame(post);
	}

	// A desktop page scaled to fit; on narrow screens a phone-sized page.
	function fit() {
		var avail = viewport.parentNode.clientWidth || 600;
		var size = avail < 560 ? SIZES.phone : SIZES.desktop;
		var scale = Math.min(1, avail / size[0]);
		frame.style.width = size[0] + 'px';
		frame.style.height = size[1] + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		viewport.style.width = Math.round(size[0] * scale) + 'px';
		viewport.style.height = Math.round(size[1] * scale) + 'px';
	}
	window.addEventListener('resize', fit);

	// ---------- saving ----------

	function dirty() {
		return JSON.stringify(state.doc) !== state.saved;
	}

	function changed() {
		drawLinksBox();
		drawContrast();
		render();
		status.textContent = dirty() ? __('Unsaved changes') : '';
	}

	function say(text, kind) {
		if (UI.notice) {
			UI.notice(text, kind, { screen: root, dismissText: __('Dismiss this notice.') });
			return;
		}
		notice.className = 'cm-notice' + (kind ? ' cm-notice-' + kind : '');
		notice.textContent = text;
	}

	function save() {
		if (state.busy) return;
		var errors = lib.validate('login', state.doc);
		if (errors.length) {
			say(__('Some values are not valid:') + ' ' + errors.slice(0, 3).map(function (e) { return e.path + ' ' + e.message; }).join('; '), 'error');
			return;
		}
		state.busy = true;
		saveBtn.disabled = true;
		say(__('Saving…'));
		request({ path: 'documents/login?source=editor', method: 'PUT', data: state.doc, headers: { 'If-Match': state.etag } })
			.then(function (r) {
				state.doc = normalize(Core.merge(defaults, r.body));
				state.saved = JSON.stringify(state.doc);
				state.etag = r.etag || state.etag;
				cfg.loginStored = true;
				say(__('Saved. The login page now looks like this.'), 'success');
				changed();
			})
			.catch(function (e) {
				say(e.status === 412 ? __('The login design was changed somewhere else since you opened this page. Reload to see it (your changes here are not saved).') : e.message, 'error');
			})
			.then(function () {
				state.busy = false;
				saveBtn.disabled = false;
			});
	}

	document.addEventListener('keydown', function (e) {
		if ((e.metaKey || e.ctrlKey) && e.key === 's' && !panelHidden()) {
			e.preventDefault();
			save();
		}
	});

	window.addEventListener('beforeunload', function (e) {
		if (dirty()) {
			e.preventDefault();
			e.returnValue = '';
		}
	});

	// ---------- Design, History and Settings ----------

	// The tab lives in the hash, so core's forms come back to it (src/Editor.php).
	var pageTabs = document.querySelectorAll('.cm-login-tabs .nav-tab');
	var panels = document.querySelectorAll('.cm-login-panel');
	function panelHidden() {
		var p = root.closest('.cm-login-panel');
		return !!(p && p.hidden);
	}
	function showTab(id) {
		var found = [].some.call(panels, function (p) { return p.getAttribute('data-panel') === id; });
		if (!found) id = 'design';
		[].forEach.call(panels, function (p) { p.hidden = p.getAttribute('data-panel') !== id; });
		[].forEach.call(pageTabs, function (t) {
			var on = t.getAttribute('data-tab') === id;
			t.classList.toggle('nav-tab-active', on);
			if (on) t.setAttribute('aria-current', 'page'); else t.removeAttribute('aria-current');
		});
		// The line under the heading says what the open tab is for (Editor::hints()).
		var hint = document.querySelector('.cm-login-wrap .cm-notice-slot .cm-hint');
		if (hint && cfg.hints && cfg.hints[id]) hint.textContent = cfg.hints[id];
		// Design's subtab strip sits right under the page's tabs (core's cm-tabs-flush).
		[].forEach.call(document.querySelectorAll('.cm-login-tabs'), function (n) { n.classList.toggle('cm-tabs-flush', id === 'design'); });
		if (id === 'design') fit();
	}
	[].forEach.call(pageTabs, function (t) {
		t.addEventListener('click', function (e) {
			e.preventDefault();
			var id = t.getAttribute('data-tab');
			if (window.history && window.history.replaceState) window.history.replaceState(null, '', '#' + id);
			showTab(id);
		});
	});
	window.addEventListener('hashchange', function () { showTab(window.location.hash.slice(1)); });
	showTab(window.location.hash.slice(1));

	// ---------- start ----------

	fit();
	load();
	changed();
	// No brand set yet: suggest it once, never in the way.
	var NOBRAND = 'cusminLoginSkipBrand';
	var skipped = false;
	try { skipped = window.localStorage.getItem(NOBRAND) === '1'; } catch (e) { skipped = false; }
	if (!cfg.stored && cfg.brandUrl && !skipped) {
		var hint = el('div', { class: 'notice notice-info inline cm-login-nobrand' }, [el('p', {}, [
			__('Your login page starts from your brand kit, and you have not set one up yet. Set your logo and colors once, and every Cusmin screen uses them.') + ' ',
			el('a', { class: 'button button-small', href: cfg.brandUrl, text: __('Set up your brand') }), ' ',
			el('button', { type: 'button', class: 'button-link', text: __('Skip and continue'), onclick: function () {
				try { window.localStorage.setItem(NOBRAND, '1'); } catch (e) { /* the hint just comes back next time */ }
				hint.remove();
			} })
		])]);
		root.parentNode.insertBefore(hint, root);
	}
	if (!cfg.loginStored) say(__('Change anything you like. Nothing on your login page changes until you save.'));
})();
