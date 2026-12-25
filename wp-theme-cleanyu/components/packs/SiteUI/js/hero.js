(function(){
var d=document,$=function(s){return d.querySelector(s)},ask=$('#yx-ask'),H=window.YXH;if(!ask||!H)return;
var ax=$('#yx_x'),ac=$('#yx_c'),rs=[].slice.call(ask.querySelectorAll('[name=yxs]')),send=$('#yx-send');
function esc(s){var e=d.createElement('i');e.textContent=s;return e.innerHTML.replace(/"/g,'&quot;')}
function cur(){for(var i=0;i<rs.length;i++)if(rs[i].checked)return i;return 0}
function pick(i){ax.innerHTML='<option value="">غير محدد</option>'+H.s[i][1].map(function(g){return '<optgroup label="'+esc(g[0])+'">'+g[1].map(function(x){return '<option>'+esc(x)+'</option>'}).join('')+'</optgroup>'}).join('')}
rs.forEach(function(r,i){r.onchange=function(){pick(i)}});pick(cur());
function norm(v){v=v.replace(/[٠-٩]/g,function(c){return '٠١٢٣٤٥٦٧٨٩'.indexOf(c)}).replace(/\D/g,'').replace(/^(00)?966/,'');return '0'+v.replace(/^0+/,'')}
function bad(k,t){var i=$('#yx_'+k),f=i.parentNode;f.classList.toggle('bad',!!t);$('#yx_e'+k).textContent=t;i.setAttribute('aria-invalid',!!t);return !!t}
['n','p'].forEach(function(k){$('#yx_'+k).oninput=function(){bad(k,'')}});
send.addEventListener('click',function(e){
 var n=$('#yx_n').value.trim(),p=norm($('#yx_p').value),i=cur();
 var b1=bad('n',n?'':'اكتب اسمك'),b2=bad('p',/^05\d{8}$/.test(p)?'':'اكتب رقم جوال من 10 أرقام يبدأ بـ 05');
 if(b1||b2){e.preventDefault();e.stopPropagation();$(b1?'#yx_n':'#yx_p').focus();return} /* النموذج الناقص لا يُحتسب نقرة واتساب */
 var L=['السلام عليكم، أرغب في طلب خدمة من شركة التنفيذ','الخدمة: '+H.s[i][0]+(ax.value?' ('+ax.value+')':''),'المدينة: '+ac.value,'الاسم: '+n,'الجوال: '+p];
 var z=ac.options[ac.selectedIndex].getAttribute('data-z')||'r';
 send.href='https://wa.me/'+(H.wa[z]||H.wa.r)+'?text='+encodeURIComponent(L.join('\n'));
});
ask.addEventListener('submit',function(e){e.preventDefault();send.click()});
/* انكسار الضوء عند حواف الزجاج (كروميوم)، وبقية المتصفحات زجاج ضبابي */
var last='';
function lens(){if(!window.chrome&&!navigator.userAgentData)return;var w=ask.offsetWidth,h=ask.offsetHeight;if(!w||last===w+'x'+h)return;last=w+'x'+h;
 var k=2,W=Math.ceil(w/k),A=Math.ceil(h/k),c=d.createElement('canvas');c.width=W;c.height=A;var x=c.getContext('2d'),m=x.createImageData(W,A),R=28,B=30;
 for(var j=0;j<A;j++)for(var i=0;i<W;i++){var px=i*k+k/2-w/2,py=j*k+k/2-h/2,qx=Math.abs(px)-w/2+R,qy=Math.abs(py)-h/2+R,mx=Math.max(qx,0),my=Math.max(qy,0),l=Math.sqrt(mx*mx+my*my),t=-(l+Math.min(Math.max(qx,qy),0)-R),o=(j*W+i)*4,nx=0,ny=0;
  if(t<B&&t>=0){if(l>0){nx=mx/l;ny=my/l}else if(qx>qy)nx=1;else ny=1;if(px<0)nx=-nx;if(py<0)ny=-ny;var u=1-t/B,g=1-Math.sqrt(1-u*u);nx*=g;ny*=g}
  m.data[o]=128-nx*127;m.data[o+1]=128-ny*127;m.data[o+2]=128;m.data[o+3]=255}
 x.putImageData(m,0,0);var f=$('#yx-lens'),q=$('#yx-lmap');[f,q].forEach(function(n){n.setAttribute('width',w);n.setAttribute('height',h)});f.setAttribute('x',0);f.setAttribute('y',0);q.setAttribute('href',c.toDataURL());ask.classList.add('lens')}
var lt;function later(){clearTimeout(lt);lt=setTimeout(function(){(window.requestIdleCallback||setTimeout)(lens)},150)}
if(d.readyState==='complete')later();else window.addEventListener('load',later);
if(window.ResizeObserver)new ResizeObserver(later).observe(ask);
/* على الجوال: الأزرار العائمة لا تغطي خانات النموذج */
if(window.IntersectionObserver)new IntersectionObserver(function(e){d.documentElement.classList.toggle('yx-form-on',e[e.length-1].isIntersecting)},{rootMargin:'-45% 0px -8% 0px'}).observe(ask);
})();
