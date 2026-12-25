(function(){
var r=document.getElementById('yx-cov');if(!r)return;var q=function(s){return [].slice.call(r.querySelectorAll(s))};
function city(c){q('.yx-cov__c button').forEach(function(b){b.setAttribute('aria-selected',b.getAttribute('data-c')===c)});q('.yx-cov__d').forEach(function(p){p.hidden=p.getAttribute('data-c')!==c});q('.yx-map g').forEach(function(g){g.classList.toggle('on',g.getAttribute('data-c')===c)})}
q('.yx-cov__c button,.yx-map g').forEach(function(x){x.addEventListener('click',function(){city(x.getAttribute('data-c'))});x.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&x.tagName!=='BUTTON'){e.preventDefault();city(x.getAttribute('data-c'))}})});
var f=r.querySelector('.yx-cov__c button');if(f)city(f.getAttribute('data-c'));
})();
