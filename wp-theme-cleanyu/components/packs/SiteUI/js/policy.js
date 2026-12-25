(function(){
var d=document,a=[].slice.call(d.querySelectorAll('.yx-po__n a')),s=[].slice.call(d.querySelectorAll('section.yx-art')),t=d.querySelector('.yx-toc');
if(t)t.addEventListener('click',function(e){if(e.target.closest('a'))t.open=false});
if(!a.length||!window.IntersectionObserver)return;
function cur(i){a.forEach(function(x,j){x.classList.toggle('cur',j===i)})}cur(0);
var on={},io=new IntersectionObserver(function(es){es.forEach(function(e){on[s.indexOf(e.target)]=e.isIntersecting});for(var i=0;i<s.length;i++)if(on[i]){cur(i);break}},{rootMargin:'-110px 0px -55% 0px'});s.forEach(function(x){io.observe(x)});
})();
