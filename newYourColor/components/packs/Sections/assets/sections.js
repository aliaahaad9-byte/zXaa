(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
	var cfg = window.ycSec || {};
	var calm = window.matchMedia('(prefers-reduced-motion:reduce)').matches;

	/* ---------- القائمة ---------- */
	var nav = $('.y-nav');
	if (nav) {
		var toggles = $$('[aria-controls]', nav);
		var set = function (btn, open) {
			btn.setAttribute('aria-expanded', open);
			var p = document.getElementById(btn.getAttribute('aria-controls'));
			if (p) p.hidden = !open;
			return p;
		};
		var closeAll = function (except) { toggles.forEach(function (b) { if (b !== except) set(b, false); }); };
		toggles.forEach(function (b) {
			b.addEventListener('click', function () {
				var open = b.getAttribute('aria-expanded') !== 'true';
				closeAll(b);
				var p = set(b, open);
				if (open && p && p.id === 'y-search') $('input', p).focus();
			});
		});
		document.addEventListener('click', function (e) { if (!nav.contains(e.target)) closeAll(); });
		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape') return;
			var open = toggles.filter(function (b) { return b.getAttribute('aria-expanded') === 'true'; })[0];
			if (open) { closeAll(); open.focus(); }
		});
	}

	/* ---------- عدّاد الأرقام ---------- */
	var nums = $$('.y-num[data-count]');
	if (nums.length && !calm && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (list) {
			list.forEach(function (en) {
				if (!en.isIntersecting) return;
				io.unobserve(en.target);
				var end = +en.target.dataset.count, t0 = performance.now();
				(function step(t) {
					var k = Math.min(1, Math.max(0, (t - t0) / 1200));
					en.target.textContent = Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('en-US');
					if (k < 1) requestAnimationFrame(step);
				})(t0);
			});
		}, { threshold: 0.6 });
		nums.forEach(function (n) { io.observe(n); });
	}

	/* ---------- سابقة الأعمال ---------- */
	$$('.y-gal').forEach(function (g) {
		var tabs = $$('.y-wt button', g);
		tabs.forEach(function (b) {
			b.addEventListener('click', function () {
				tabs.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
				$$('.y-wv', g).forEach(function (p) { p.hidden = p.id !== b.getAttribute('aria-controls'); });
			});
		});
	});

	/* ---------- الخريطة ---------- */
	$$('.y-mc').forEach(function (m) {
		var tabs = $$('[role=tab]', m), pts = $$('.y-pt', m);
		var go = function (i, focus) {
			tabs.forEach(function (t, k) {
				var on = k === i;
				t.setAttribute('aria-selected', on);
				t.tabIndex = on ? 0 : -1;
				document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
				if (on && focus) t.focus();
			});
			pts.forEach(function (p) { p.classList.toggle('on', +p.dataset.city === i); });
		};
		tabs.forEach(function (t, k) {
			t.tabIndex = k ? -1 : 0;
			t.addEventListener('click', function () { go(k); });
			t.addEventListener('keydown', function (e) {
				var d = { ArrowLeft: 1, ArrowRight: -1 }[e.key];
				if (d) { e.preventDefault(); go((k + d + tabs.length) % tabs.length, true); }
			});
		});
		pts.forEach(function (p) {
			var f = function () { go(+p.dataset.city); };
			p.addEventListener('click', f);
			p.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); f(); } });
		});
	});

	/* ---------- التقييمات ---------- */
	$$('.y-rv').forEach(function (r) {
		var car = $('.y-car', r);
		$$('[data-car]', r).forEach(function (b) {
			b.addEventListener('click', function () { car.scrollBy({ left: -b.dataset.car * (car.firstElementChild.offsetWidth + 20), behavior: calm ? 'auto' : 'smooth' }); });
		});
		if (car.scrollWidth <= car.clientWidth + 4) $('.y-ar', r).hidden = true;
		$$('.y-rm', r).forEach(function (b) {
			b.addEventListener('click', function () {
				var open = b.previousElementSibling.classList.toggle('open');
				b.textContent = open ? 'عرض أقل' : 'اقرأ المزيد';
				b.setAttribute('aria-expanded', open);
			});
		});
	});

	/* ---------- النماذج ---------- */
	var west = function (s) { return s.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }); };
	var phoneOk = function (v) { return /^0?(5\d{8}|1[1-7]\d{7})$/.test(v.replace(/\D/g, '').replace(/^(00)?966/, '')); };
	var fail = function (el, msg) {
		var id = el.id + '-e', e = document.getElementById(id);
		if (!msg) { el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby'); if (e) e.remove(); return true; }
		if (!e) { e = document.createElement('span'); e.className = 'y-err'; e.id = id; el.parentNode.appendChild(e); }
		e.textContent = msg;
		el.setAttribute('aria-invalid', 'true');
		el.setAttribute('aria-describedby', id);
		return false;
	};
	var check = function (el) {
		if (!el.id || el.type === 'radio' || el.type === 'hidden') return true;
		var v = el.value.trim();
		if (el.name === 'phone' && v) { v = el.value = west(v).replace(/[\s\-()]/g, ''); return fail(el, phoneOk(v) ? '' : 'اكتب رقم جوال صحيح، مثل 0551234567'); }
		if (el.required && !v) return fail(el, { names: 'اكتب الاسم', phone: 'اكتب رقم الجوال', message: 'اكتب تفاصيل رسالتك' }[el.name] || 'هذا الحقل مطلوب');
		return fail(el, '');
	};
	var checkAll = function (root) {
		var bad = $$('input,select,textarea', root).filter(function (el) { return !check(el); });
		if (bad.length) bad[0].focus();
		return !bad.length;
	};
	var say = function (form, text, bad, link) {
		var m = $('.y-msg', form);
		m.className = 'y-msg' + (bad ? ' bad' : '');
		m.textContent = text;
		if (link) { m.appendChild(document.createTextNode(' ')); m.appendChild(link); }
	};
	var anchor = function (href, text, blank) { var a = document.createElement('a'); a.href = href; a.textContent = text; if (blank) { a.target = '_blank'; a.rel = 'nofollow noopener noreferrer'; } return a; };

	var forms = $$('[data-yform]'), seen = [];
	if (forms.length && 'IntersectionObserver' in window) {
		var fo = new IntersectionObserver(function (l) {
			l.forEach(function (e) { seen = seen.filter(function (x) { return x !== e.target; }); if (e.isIntersecting) seen.push(e.target); });
			document.body.classList.toggle('y-form-on', seen.length > 0);
		});
		forms.forEach(function (f) {
			fo.observe(f);
			f.addEventListener('focusin', function (e) { if (/^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName)) document.body.classList.add('y-typing'); });
			f.addEventListener('focusout', function () { document.body.classList.remove('y-typing'); });
		});
	}

	var q = new URLSearchParams(location.search);
	$$('[data-yform]').forEach(function (form) {
		var day = $('[name=day]', form);
		if (day) { var n = new Date(); day.min = new Date(n - n.getTimezoneOffset() * 60000).toISOString().slice(0, 10); }
		[['service', 'srv'], ['city', 'cty']].forEach(function (p) {
			var v = q.get(p[1]);
			if (!v) return;
			$$('select[name=' + p[0] + '] option,input[type=radio][name=' + p[0] + ']', form).forEach(function (o) {
				if (o.value === v) { if (o.tagName === 'OPTION') o.selected = true; else o.checked = true; }
			});
		});
		/* رسالة الخطأ تختفي أثناء الكتابة، لا عند مغادرة الحقل، حتى لا يتحرك زر الإرسال لحظة الضغط عليه */
		form.addEventListener('input', function (e) { if (e.target.getAttribute('aria-invalid') && e.target.value.trim() && (e.target.name !== 'phone' || phoneOk(west(e.target.value)))) fail(e.target, ''); });
		form.addEventListener('focusout', function (e) { if (e.target.value) check(e.target); });

		var steps = $$('.y-step', form), at = 0, show = null;
		if (steps.length) {
			form.classList.add('js');
			var back = $('[data-back]', form), next = $('[data-next]', form), send = $('[data-send]', form), prog = $$('.y-prog li', form);
			show = function (i, focus) {
				at = i;
				steps.forEach(function (s, k) { s.hidden = k !== i; });
				prog.forEach(function (p, k) { p.classList.toggle('on', k <= i); if (k === i) p.setAttribute('aria-current', 'step'); else p.removeAttribute('aria-current'); });
				back.style.visibility = i ? '' : 'hidden';
				next.hidden = i === steps.length - 1;
				send.hidden = !next.hidden;
				say(form, '');
				if (focus) { var h = $('h2', steps[i]); h.tabIndex = -1; h.focus({ preventScroll: true }); if (form.getBoundingClientRect().top < 90) form.scrollIntoView(); }
			};
			next.addEventListener('click', function () {
				if (!at && !$('[name=service]:checked', form)) return say(form, 'اختر الخدمة المطلوبة أولًا.', true);
				if (checkAll(steps[at])) show(at + 1, true);
			});
			back.addEventListener('click', function () { show(at - 1, true); });
			form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT' && at < steps.length - 1) { e.preventDefault(); next.click(); } });
			show(0);
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (form.dataset.busy || !checkAll(form)) return;
			var btn = $('[type=submit]', form), label = btn.textContent, data = new FormData(form);
			data.append('source', location.href);
			form.dataset.busy = 1; btn.disabled = true; btn.textContent = 'جارٍ الإرسال…'; say(form, '');
			fetch(cfg.send, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) {
				return r.json().catch(function () { return { ok: false }; });
			}).then(function (r) {
				if (!r.ok) throw new Error(r.message || '');
				var wa = null;
				if (cfg.wa) {
					var t = 'طلب من الموقع' + (r.id ? ' رقم ' + r.id : '');
					['service', 'city', 'names'].forEach(function (k) { if (data.get(k)) t += '\n' + data.get(k); });
					wa = anchor('https://wa.me/' + cfg.wa + '?text=' + encodeURIComponent(t), 'أكمل على الواتساب', true);
				}
				form.reset();
				if (show) show(0);
				say(form, r.message + (r.id && r.message.indexOf(String(r.id)) < 0 ? ' رقم المتابعة: ' + r.id + '.' : ''), false, wa);
			}).catch(function (err) {
				var known = err && err.message && !(err instanceof TypeError);
				say(form, known ? err.message : 'لم يصل الطلب. تأكد من الاتصال بالإنترنت وحاول مرة أخرى، أو اتصل بنا:', true, !known && cfg.phone ? anchor('tel:' + cfg.phone, cfg.phone) : null);
			}).then(function () { delete form.dataset.busy; btn.disabled = false; btn.textContent = label; });
		});
	});

	/* أزرار الاتصال والواتساب الجديدة تُسجَّل في «صفحة المكالمات». الأزرار القديمة يسجلها setup.js */
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[href^="tel:"],a[href*="wa.me/"]');
		if (!a || a.closest('.btn-phone,.btn-whatsapp') || !window.fetch) return;
		var d = new URLSearchParams();
		d.set('page', document.title);
		d.set('call_type', a.href.indexOf('tel:') === 0 ? 'call' : 'whatsapp');
		d.set('page_url', location.href);
		fetch((window.HomeURL || '') + '/AjaxCenter/callupdate', { method: 'POST', body: d, credentials: 'same-origin', keepalive: true }).catch(function () {});
	});
})();
