(async function () {
	'use strict';
	/* يعمل داخل متصفحك على صفحة نشاطك في خرائط جوجل. يقرأ التقييمات الظاهرة فقط، ولا يرسل شيئًا لأي جهة. */
	if (window.__ycBusy) return;
	window.__ycBusy = true;
	var wait = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
	var el = function (tag, css, text) { var n = document.createElement(tag); n.style.cssText = css; if (text) n.textContent = text; return n; };
	var box = el('div', 'position:fixed;z-index:2147483647;top:20px;right:20px;width:340px;max-width:calc(100vw - 40px);background:#fff;color:#1f060f;border:3px solid #c0141c;border-radius:18px;padding:18px;font:16px/1.7 Tahoma,sans-serif;direction:rtl;box-shadow:0 20px 60px rgba(0,0,0,.4)');
	var info = el('div', 'margin-bottom:10px', 'جارٍ البحث عن التقييمات…');
	box.appendChild(info);
	document.body.appendChild(box);
	var done = function () { window.__ycBusy = false; };
	var close = function () { var b = el('button', 'margin-top:8px;padding:8px 16px;border:1px solid #999;background:#fff;color:#1f060f;border-radius:12px;font:inherit;cursor:pointer', 'إغلاق'); b.onclick = function () { box.remove(); }; box.appendChild(b); };

	var digits = function (s) { return (s || '').replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/٫/g, '.').replace(/[٬]/g, ','); };
	var cards = function () {
		var list = [].slice.call(document.querySelectorAll('.jftiEf'));
		if (!list.length) list = [].slice.call(document.querySelectorAll('div[data-review-id][aria-label]'));
		return list.filter(function (c) { return !(c.parentElement && c.parentElement.closest('.jftiEf,div[data-review-id][aria-label]')); });
	};
	if (!cards().length) {
		var tab = [].slice.call(document.querySelectorAll('button[role=tab],[role=tab]')).filter(function (b) { return /reviews|تعليقات|مراجعات|تقييمات|المراجعات/i.test((b.getAttribute('aria-label') || '') + ' ' + b.textContent); })[0];
		if (tab) { tab.click(); for (var t = 0; t < 12 && !cards().length; t++) await wait(500); }
	}
	if (!cards().length) {
		info.textContent = 'لم أجد تقييمات في هذه الصفحة. افتح صفحة نشاطك على خرائط جوجل، واضغط تبويب «المراجعات»، ثم شغّل الأداة مرة أخرى.';
		close(); done(); return;
	}
	var findScroller = function () {
		var n = cards()[0].parentElement;
		while (n && n !== document.body && !(n.scrollHeight > n.clientHeight + 40 && /auto|scroll/.test(getComputedStyle(n).overflowY))) n = n.parentElement;
		return n && n !== document.body ? n : document.scrollingElement;
	};
	var last = 0, idle = 0;
	while (idle < 5 && cards().length < 300) {
		var box2 = findScroller(), all = cards();
		all[all.length - 1].scrollIntoView({ block: 'end' });
		box2.scrollTop = box2.scrollHeight;
		await wait(700);
		var n = cards().length;
		idle = n === last ? idle + 1 : 0;
		last = n;
		info.textContent = 'تم العثور على ' + n + ' تقييم…';
	}
	[].slice.call(document.querySelectorAll('.jftiEf button,div[data-review-id] button')).forEach(function (b) {
		if (b.matches('.w8nwRe') || /^(المزيد|More|عرض المزيد|See more)$/i.test(b.textContent.trim())) b.click();
	});
	await wait(900);

	var pick = function (c, sel) { var n = c.querySelector(sel); return n ? n.textContent.trim() : ''; };
	var out = [], seen = {};
	cards().forEach(function (c) {
		var name = pick(c, '.d4r55') || (c.getAttribute('aria-label') || '').trim();
		var starNode = c.querySelector('.kvMYJc') || [].slice.call(c.querySelectorAll('[role=img][aria-label]')).filter(function (s) { return /star|نجم|نجوم/i.test(s.getAttribute('aria-label')); })[0];
		var label = digits(starNode ? starNode.getAttribute('aria-label') : pick(c, '.fzvQIb'));
		var m = label.match(/[1-5](?:\.\d)?/);
		var rating = m ? Math.round(parseFloat(m[0])) : (/نجمتان|نجمتين/.test(label) ? 2 : (/نجمة/.test(label) ? 1 : 0));
		var img = c.querySelector('img.NBa7we,button img[src*="googleusercontent"]');
		var id = c.getAttribute('data-review-id') || (c.querySelector('[data-review-id]') || c).getAttribute('data-review-id') || '';
		var item = { id: id, name: name, rating: rating, text: pick(c, '.wiI7pd'), date: pick(c, '.rsqaWe') || pick(c, '.xRkPPb').split('\n')[0], photo: img ? img.src : '' };
		var key = id || name + '|' + item.text.slice(0, 40);
		if (name && rating && !seen[key]) { seen[key] = 1; out.push(item); }
	});
	var big = document.querySelector('.fontDisplayLarge');
	var tot = '';
	[].slice.call(document.querySelectorAll('.jANrlb .fontBodySmall,button[jsaction*="reviewChart"],[aria-label]')).some(function (n) {
		var s = digits(n.getAttribute('aria-label') || n.textContent).match(/^\s*([\d,]+)\s*(?:reviews?|مراجعة|مراجعات|تعليقًا|تعليقات|تعليق)\s*$/i);
		if (s) tot = s[1].replace(/,/g, '');
		return !!s;
	});
	var data = JSON.stringify({ yc: 1, rating: big ? digits(big.textContent).trim().replace(',', '.') : '', total: tot, reviews: out });
	info.textContent = out.length ? 'تم سحب ' + out.length + ' تقييم. اضغط «نسخ» ثم الصقها في صفحة «تقييمات جوجل» على موقعك.' : 'وجدت التقييمات لكن تعذّرت قراءتها. ربما غيّرت جوجل شكل الصفحة، استخدم الإضافة اليدوية.';
	if (out.length) {
		var area = el('textarea', 'width:100%;height:70px;direction:ltr;font:12px monospace;margin-bottom:8px;box-sizing:border-box'); area.value = data; area.readOnly = true;
		var copy = el('button', 'padding:10px 24px;border:0;background:#c0141c;color:#fff;border-radius:22px;font:bold 16px Tahoma;cursor:pointer;margin-inline-end:8px', 'نسخ');
		copy.onclick = function () {
			var ok = function () { copy.textContent = 'تم النسخ'; };
			area.select();
			if (navigator.clipboard) navigator.clipboard.writeText(data).then(ok, function () { document.execCommand('copy'); ok(); }); else { document.execCommand('copy'); ok(); }
		};
		box.appendChild(area); box.appendChild(copy);
	}
	close(); done();
})();
