/*
	Enhanced code boxes for FluxBB by Visman.

	For every .codebox in the page this script adds a small header bar with
	the (auto-)detected language name and a copy-to-clipboard button, and
	runs highlight.js on the code:

	- [code=php]...[/code] renders with class="language-php" server-side and
	  is highlighted with that language.
	- plain [code]...[/code] is highlighted with the language highlight.js
	  auto-detects from the content, and the detected language is shown in
	  the bar.

	Uses the bundled highlight.js v11 (js/hljs.min.js, BSD-3-Clause).
	Degrades gracefully: without highlight.js the copy button still works.

	Copyright (C) 2026 FluxBB by Visman contributors
	License: http://www.gnu.org/licenses/gpl.html GPL version 2 or higher
*/

(function () {
	'use strict';

	// Simple "two pages" copy icon (public domain shape, drawn in-house)
	var COPY_SVG = '<svg viewBox="0 0 16 16" width="13" height="13" aria-hidden="true"><path fill="currentColor" d="M0 6.75C0 5.784.784 5 1.75 5h1.5a.75.75 0 0 1 0 1.5h-1.5a.25.25 0 0 0-.25.25v7.5c0 .138.112.25.25.25h7.5a.25.25 0 0 0 .25-.25v-1.5a.75.75 0 0 1 1.5 0v1.5A1.75 1.75 0 0 1 9.25 16h-7.5A1.75 1.75 0 0 1 0 14.25v-7.5z"/><path fill="currentColor" d="M5 1.75C5 .784 5.784 0 6.75 0h7.5C15.216 0 16 .784 16 1.75v7.5A1.75 1.75 0 0 1 14.25 11h-7.5A1.75 1.75 0 0 1 5 9.25v-7.5zm1.75-.25a.25.25 0 0 0-.25.25v7.5c0 .138.112.25.25.25h7.5a.25.25 0 0 0 .25-.25v-7.5a.25.25 0 0 0-.25-.25h-7.5z"/></svg>';

	function textOf(el) {
		return el.textContent || el.innerText || '';
	}

	// Fallback for browsers without the async clipboard API and for plain
	// HTTP pages, where navigator.clipboard is unavailable (secure context
	// only) — shared-host forums are often served over HTTP.
	function legacyCopy(text, done) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.setAttribute('readonly', '');
		ta.style.position = 'fixed';
		ta.style.left = '-9999px';
		document.body.appendChild(ta);
		ta.select();
		try {
			if (document.execCommand('copy')) {
				done();
			}
		} catch (e) {
			/* clipboard unavailable in this browser */
		}
		document.body.removeChild(ta);
	}

	function copyText(text, done) {
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done, function () {
				legacyCopy(text, done);
			});
		} else {
			legacyCopy(text, done);
		}
	}

	function decorate(codeEl) {
		var pre = codeEl.parentNode;
		if (!pre || pre.nodeName !== 'PRE') {
			return;
		}
		var box = pre.parentNode;
		if (!box || box.className.indexOf('codebox') === -1 || box.getAttribute('data-codebox') === 'done') {
			return;
		}
		box.setAttribute('data-codebox', 'done');

		var m = (codeEl.className || '').match(/(?:^|\s)language-([a-z0-9+#._-]+)/i);

		var bar = document.createElement('div');
		bar.className = 'codebox-bar';

		var lang = document.createElement('span');
		lang.className = 'codebox-lang';
		bar.appendChild(lang);

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'codebox-copy';
		btn.title = 'Copy code';
		btn.setAttribute('aria-label', 'Copy code');
		btn.innerHTML = COPY_SVG;
		btn.addEventListener('click', function () {
			copyText(textOf(codeEl), function () {
				btn.className = 'codebox-copy copied';
				btn.title = 'Copied';
				setTimeout(function () {
					btn.className = 'codebox-copy';
					btn.title = 'Copy code';
				}, 1600);
			});
		});
		bar.appendChild(btn);

		box.insertBefore(bar, box.firstChild);

		if (typeof hljs !== 'undefined' && typeof hljs.highlightAuto === 'function') {
			var source = textOf(codeEl);
			var res = null;
			try {
				if (m) {
					res = hljs.highlight(source, { language: m[1], ignoreIllegals: true });
				} else {
					res = hljs.highlightAuto(source);
				}
			} catch (e) {
				try {
					res = hljs.highlightAuto(source);
				} catch (e2) {
					res = null;
				}
			}
			if (res) {
				codeEl.innerHTML = res.value;
				if (codeEl.className.indexOf('hljs') === -1) {
					codeEl.className += ' hljs';
				}
				lang.textContent = res.language && res.language !== 'plaintext' ? res.language.toUpperCase() : 'TEXT';
			} else if (m) {
				lang.textContent = m[1].toUpperCase();
			}
		} else if (m) {
			lang.textContent = m[1].toUpperCase();
		}
	}

	function init() {
		var codes = document.querySelectorAll('.codebox pre code');
		for (var i = 0; i < codes.length; i++) {
			decorate(codes[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
