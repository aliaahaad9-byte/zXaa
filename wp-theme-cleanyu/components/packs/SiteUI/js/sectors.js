(function(){
var r=document.querySelector('.yx-bd');if(!r)return;var L=[].slice.call(r.children),mob=function(){return innerWidth<1021};
function set(i,on){L.forEach(function(l,j){var o=on&&i===j;l.classList.toggle('on',o);l.querySelector('button').setAttribute('aria-expanded',o)});size()}
function size(){r.style.minHeight='';if(mob())return;var p=r.querySelector('li.on .yx-bp');if(p)r.style.minHeight=p.offsetHeight+'px'}
L.forEach(function(l,i){var b=l.querySelector('button');b.addEventListener('click',function(){var was=l.classList.contains('on')&&mob();set(i,!was);if(mob()&&!was){var y=b.getBoundingClientRect().top;if(y<70)scrollTo({top:scrollY+y-74})}})});
r.addEventListener('click',function(e){var a=e.target.closest('[data-sector]');if(!a)return;var s=document.getElementById('yb-sector');if(s&&s.options[+a.getAttribute('data-sector')+1])s.selectedIndex=+a.getAttribute('data-sector')+1});
set(0,true);addEventListener('resize',size);addEventListener('load',size);
})();
