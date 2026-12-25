(function(){
var d=document,$=function(s,r){return (r||d).querySelector(s)},$$=function(s,r){return [].slice.call((r||d).querySelectorAll(s))};
var hd=$('.yx-hd'),mb=$('#yx-mb'),mg=$('#yx-mega'),sb=$('#yx-sb'),sf=$('#yx-sf'),dr=$('#yx-dr'),bur=$('#yx-bur'),I=window.YXI||{};
if(!hd)return;
function closeAll(){if(mg){mg.classList.remove('on');mb.setAttribute('aria-expanded','false')}sf.classList.remove('on');sb.setAttribute('aria-expanded','false');$$('[data-dp]',hd).forEach(function(b){b.setAttribute('aria-expanded','false');b.nextElementSibling.classList.remove('on')})}
function fit(p){p.style.left=p.style.right='';var r=p.getBoundingClientRect();if(r.left<8){p.style.right='auto';p.style.left=(8-p.parentNode.getBoundingClientRect().left)+'px'}}
if(mb)mb.onclick=function(){var o=!mg.classList.contains('on');closeAll();if(o){mg.classList.add('on');mb.setAttribute('aria-expanded','true')}};
$$('[data-dp]',hd).forEach(function(b){b.onclick=function(){var o=b.getAttribute('aria-expanded')!=='true';closeAll();if(o){b.setAttribute('aria-expanded','true');b.nextElementSibling.classList.add('on');fit(b.nextElementSibling)}}});
sb.onclick=function(){var o=!sf.classList.contains('on');closeAll();if(o){sf.classList.add('on');sb.setAttribute('aria-expanded','true');$('input',sf).focus()}};
function mt(b){$$('[data-mt]',hd).forEach(function(x){x.setAttribute('aria-selected',x===b)});$$('.yx-mp',hd).forEach(function(p,i){p.classList.toggle('on',i==b.getAttribute('data-mt'))})}
var hov=window.matchMedia&&matchMedia('(hover:hover)').matches;
$$('[data-mt]',hd).forEach(function(b){b.onclick=b.onfocus=function(){mt(b)};if(hov)b.onmouseenter=function(){mt(b)}});
d.addEventListener('click',function(e){if(!e.target.closest('.yx-hd'))closeAll()});
/* قائمة الجوال تُبنى من روابط الهيدر نفسها عند أول فتح */
function esc(s){var e=d.createElement('i');e.textContent=s;return e.innerHTML.replace(/"/g,'&quot;')}
function row(t,v){return '<li><button type="button" data-v="'+v+'">'+esc(t)+I.ar+'</button></li>'}
function view(v){var b=$('#yx-drb'),t=$('#yx-drt'),x='<button type="button" class="yx-ib" aria-label="إغلاق" data-v="x">'+I.x+'</button>';
 if(v==='x')return open(false);
 if(v==='r'){var h='<form role="search" method="get" action="'+esc(sf.getAttribute('action'))+'"><label class="yx-srch">'+I.s+'<input type="search" name="s" required enterkeyhint="search" placeholder="ابحث عن خدمة" aria-label="ابحث عن خدمة"></label></form><div class="yx-win4">';
  $$('.yx-mp',hd).forEach(function(p,i){var im=p.getAttribute('data-img');h+='<button type="button" data-v="s'+i+'">'+(im?'<img src="'+esc(im)+'" alt="" width="180" height="112">':'')+'<span>'+esc($('b',p).textContent)+'</span></button>'});
  h+='</div><ul class="yx-dl">';
  $$('.yx-nav>li',hd).forEach(function(li,i){var a=li.firstElementChild;if(a.id==='yx-mb')return;h+=a.tagName==='A'?'<li><a href="'+esc(a.getAttribute('href'))+'">'+esc(a.textContent)+I.ar+'</a></li>':row(a.textContent,'n'+i)});
  t.innerHTML=$('.yx-hd__logo',hd).outerHTML+x;b.innerHTML=h+'</ul>'}
 else{var n,h2;if(v.charAt(0)==='s'){var p=$$('.yx-mp',hd)[+v.slice(1)];n=$('b',p).textContent;h2=$('.yx-lnk',p).outerHTML+$('.yx-mp__g',p).innerHTML}else{var li=$$('.yx-nav>li',hd)[+v.slice(1)];n=li.firstElementChild.textContent;h2=$('.yx-dp',li).innerHTML}
  t.innerHTML='<button type="button" class="yx-bk" data-v="r">'+I.bk+'رجوع</button><b>'+esc(n)+'</b>'+x;b.innerHTML='<div class="yx-dg">'+h2+'</div>'}
 b.scrollTop=0;var f=$('button',t);if(f)f.focus({preventScroll:true})}
function open(o){dr.hidden=!o;dr.classList.toggle('on',o);d.documentElement.style.overflow=o?'hidden':'';bur.setAttribute('aria-expanded',o);if(o)view('r');else bur.focus({preventScroll:true})}
bur.onclick=function(){open(true)};
dr.addEventListener('click',function(e){var b=e.target.closest('[data-v]');if(b){view(b.getAttribute('data-v'));return}if(e.target.closest('a'))setTimeout(function(){open(false)},50)});
d.addEventListener('keydown',function(e){if(e.key==='Escape'){if(!dr.hidden){open(false);return}var f=$('[aria-expanded=true]',hd);closeAll();if(f)f.focus()}
 if(e.key==='Tab'&&!dr.hidden){var a=$$('a,button,input',dr).filter(function(x){return x.offsetWidth}),i=a.indexOf(d.activeElement);if(e.shiftKey&&i<=0){e.preventDefault();a[a.length-1].focus()}else if(!e.shiftKey&&i===a.length-1){e.preventDefault();a[0].focus()}}});
if(window.matchMedia){var mq=matchMedia('(min-width:1021px)'),f=function(){if(mq.matches&&!dr.hidden)open(false)};mq.addEventListener?mq.addEventListener('change',f):mq.addListener(f)}
})();
