(function(){
var T=function(en,bn){return (window.JV&&JV.bn)?bn:en};
  var tk=function(n){return '৳'+Number(n).toLocaleString('en-US')};
  try{if(!JV.demo&&!sessionStorage.getItem('jvv')&&navigator.sendBeacon){var fd=new FormData();fd.append('page',location.pathname.replace(JV.base,'')||'/');fd.append('ref',document.referrer);fd.append('qs',location.search);navigator.sendBeacon(JV.base+'/visit.php',fd);sessionStorage.setItem('jvv','1')}}catch(e){}
  var ga=function(n,p){if(window.gtag)gtag('event',n,p||{})};
  document.querySelectorAll('.nav a').forEach(function(a){a.addEventListener('click',function(){document.body.classList.remove('nav-open')})});
  // videos: small bar at the bottom (play/pause, progress, sound). Brand film autoplays muted while visible.
  var figs=[].slice.call(document.querySelectorAll('.vid'));
  figs.forEach(function(fig){
    var v=fig.querySelector('video'),bp=fig.querySelector('.vb-play'),bm=fig.querySelector('.vb-mute'),pr=fig.querySelector('.vb-prog'),pi=pr.querySelector('i');
    function sync(){fig.classList.toggle('is-play',!v.paused);fig.classList.toggle('is-muted',v.muted)}
    function others(){figs.forEach(function(f){var o=f.querySelector('video');if(o!==v&&!o.paused){o.pause();o.removeAttribute('data-auto')}})}
    function toggle(){if(v.paused){others();v.removeAttribute('data-auto');var p=v.play();if(p&&p.catch)p.catch(function(){})}else{v.pause();v.removeAttribute('data-auto')}}
    bp.addEventListener('click',function(e){e.stopPropagation();toggle()});
    v.addEventListener('click',toggle);
    bm.addEventListener('click',function(e){e.stopPropagation();v.muted=!v.muted;if(!v.muted){if(v.paused){others();v.play()}else others();v.removeAttribute('data-auto')}sync()});
    pr.addEventListener('click',function(e){e.stopPropagation();if(!v.duration)return;var r=pr.getBoundingClientRect();v.currentTime=Math.max(0,Math.min(1,(e.clientX-r.left)/r.width))*v.duration});
    v.addEventListener('timeupdate',function(){if(v.duration)pi.style.width=(v.currentTime/v.duration*100)+'%'});
    ['play','pause','volumechange','ended'].forEach(function(ev){v.addEventListener(ev,sync)});
    sync();
  });
  var autos=document.querySelectorAll('.vid video[data-auto]');
  if(autos.length&&'IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){var v=e.target;if(!v.hasAttribute('data-auto'))return;if(e.isIntersecting){v.preload='auto';var p=v.play();if(p&&p.catch)p.catch(function(){})}else v.pause()})},{threshold:.5});autos.forEach(function(v){io.observe(v)})}
  // ---- cart (saved in this browser) ----
  var CK='jvcart',PR={};(JV.products||[]).forEach(function(p){PR[p.slug]=p});
  function cget(){try{var c=JSON.parse(localStorage.getItem(CK)||'{}');Object.keys(c).forEach(function(k){if(!PR[k]||!(c[k]>0))delete c[k]});return c}catch(e){return {}}}
  function cset(c){try{localStorage.setItem(CK,JSON.stringify(c))}catch(e){}cdraw()}
  function ccount(c){return Object.keys(c).reduce(function(s,k){return s+c[k]},0)}
  var dr=document.getElementById('cartDr');
  function cdraw(){var c=cget(),n=ccount(c);
    document.querySelectorAll('.cart-n').forEach(function(e){e.textContent=n;e.hidden=!n});
    if(!dr)return;dr.classList.toggle('cart-empty',!n);var L=document.getElementById('cdList'),sub=0;L.innerHTML='';
    Object.keys(c).forEach(function(k){var p=PR[k],q=c[k];sub+=p.price*q;var d=document.createElement('div');d.className='cd-it';
      d.innerHTML='<img alt="" src="'+(p.img||'')+'"><div><b></b><small></small><span class="pr"></span></div><div class="cd-q"><button type="button" aria-label="Less">−</button><span>'+q+'</span><button type="button" aria-label="More">+</button></div><button type="button" class="cd-rm">'+T('Remove','বাদ দিন')+'</button>';
      d.querySelector('b').textContent=p.name;d.querySelector('small').textContent=p.size||'';d.querySelector('.pr').textContent=tk(p.price*q);
      var bs=d.querySelectorAll('.cd-q button');bs[0].onclick=function(){var c2=cget();c2[k]=Math.max(0,(c2[k]||0)-1);if(!c2[k])delete c2[k];cset(c2)};bs[1].onclick=function(){var c2=cget();c2[k]=Math.min(20,(c2[k]||0)+1);cset(c2)};
      d.querySelector('.cd-rm').onclick=function(){var c2=cget();delete c2[k];cset(c2)};L.appendChild(d)});
    document.getElementById('cdSub').textContent=tk(sub)}
  function copen(){if(!dr)return;cdraw();document.body.classList.add('cart-open');dr.setAttribute('aria-hidden','false');document.querySelector('.cart-dim').hidden=false}
  function cclose(){var ad=document.getElementById('cdAdded');if(ad)ad.hidden=true;document.body.classList.remove('cart-open');if(dr)dr.setAttribute('aria-hidden','true');var dm=document.querySelector('.cart-dim');if(dm)dm.hidden=true}
  document.querySelectorAll('[data-open-cart]').forEach(function(b){b.addEventListener('click',copen)});
  document.querySelectorAll('[data-close-cart]').forEach(function(b){b.addEventListener('click',cclose)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')cclose()});
  var toastT;function toast(t){var el=document.getElementById('cartToast');if(!el)return;el.textContent=t;el.classList.add('show');clearTimeout(toastT);toastT=setTimeout(function(){el.classList.remove('show')},1800)}
  document.querySelectorAll('[data-add]').forEach(function(b){b.addEventListener('click',function(){var k=b.getAttribute('data-add');if(!PR[k])return;var c=cget();c[k]=Math.min(20,(c[k]||0)+1);cset(c);
    b.classList.add('added');setTimeout(function(){b.classList.remove('added')},1500);
    document.querySelectorAll('.cart-btn').forEach(function(x){x.classList.remove('bump');void x.offsetWidth;x.classList.add('bump')});
    toast(T('✓ '+PR[k].name+' added to cart','✓ '+PR[k].name+' কার্টে যোগ হয়েছে'));if(window.fbq)fbq('track','AddToCart',{content_ids:[k],content_type:'product',value:PR[k].price,currency:'BDT'});ga('add_to_cart',{currency:'BDT',value:PR[k].price,items:[{item_id:k,item_name:PR[k].name,price:PR[k].price}]})})});
  // Order now = also put the product in the cart (stays there even if the order is not finished)
  // Order now = put the product in the cart and open the cart, order from there (cart stays even if the order is not finished)
  document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href*="/order/?p="]');if(!a||!dr)return;var m=a.getAttribute('href').match(/[?&]p=([a-z0-9-]+)/);if(!m||!PR[m[1]])return;
    e.preventDefault();var k=m[1],c=cget();if(!c[k]){c[k]=1;cset(c)}
    var ad=document.getElementById('cdAdded');if(ad){ad.querySelector('span').textContent=T(PR[k].name+' added to cart',PR[k].name+' কার্টে যোগ হয়েছে');ad.hidden=false}
    copen();document.querySelectorAll('.cart-btn').forEach(function(x){x.classList.remove('bump');void x.offsetWidth;x.classList.add('bump')});
    if(window.fbq)fbq('track','AddToCart',{content_ids:[k],content_type:'product',value:PR[k].price,currency:'BDT'});ga('add_to_cart',{currency:'BDT',value:PR[k].price,items:[{item_id:k,item_name:PR[k].name,price:PR[k].price}]})},true);
  window.JVcart={get:cget,set:cset};cdraw();
  // review dialog
  var dlg=document.getElementById('rvDlg');
  if(dlg){
    document.querySelectorAll('[data-open-review]').forEach(function(b){b.addEventListener('click',function(){if(dlg.showModal)dlg.showModal();else dlg.setAttribute('open','')})});
    dlg.querySelectorAll('[data-close-review]').forEach(function(b){b.addEventListener('click',function(){dlg.close?dlg.close():dlg.removeAttribute('open')})});
    dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close()});
    var rf=document.getElementById('rvForm'),re=document.getElementById('rvErr');
    rf.addEventListener('submit',function(e){e.preventDefault();re.textContent='';
      var E=rf.elements;if(!E['name'].value.trim()){re.textContent=T('Please write your name.','আপনার নাম লিখুন।');return}if(E['text'].value.trim().length<10){re.textContent=T('Please write a little more (at least 10 letters).','আরেকটু লিখুন (অন্তত ১০ অক্ষর)।');return}
      if(JV.demo){alert('Demo only. On the real website your review is saved and shown after approval. / ডেমো, আসল সাইটে রিভিউ সেভ হবে।');return}
      var btn=rf.querySelector('.rv-send');btn.disabled=true;btn.textContent=T('Sending…','পাঠানো হচ্ছে…');
      fetch(rf.action,{method:'POST',body:new FormData(rf),headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(d){if(!d.ok)throw new Error(d.error||T('Something went wrong','কিছু একটা সমস্যা হয়েছে'));rf.hidden=true;document.getElementById('rvThanks').hidden=false})
      .catch(function(x){re.textContent=x.message||T('Network problem, please try again.','নেটওয়ার্ক সমস্যা, আবার চেষ্টা করুন।');btn.disabled=false;btn.textContent=T('Send review','রিভিউ পাঠান')});
    });
  }
  var f=document.getElementById('orderForm'); if(!f) return;
  var rows=[].slice.call(f.querySelectorAll('.pick-row'));
  function qi(r){return r.querySelector('.qty input')}
  function calc(){
    var sub=0,list=[],links=[],free=false;
    rows.forEach(function(r){var q=parseInt(qi(r).value||0,10);if(isNaN(q)||q<0)q=0;if(q>20)q=20;qi(r).value=q;
      var on=q>0;r.classList.toggle('on',on);r.querySelector('.pick-cb').checked=on;
      if(on){if(r.dataset.free==='1')free=true;sub+=q*parseInt(r.dataset.price,10);list.push(q+' x '+r.querySelector('.pick-txt b').textContent);if(r.dataset.slug){var pr=(JV.products||[]).filter(function(x){return x.slug===r.dataset.slug})[0];if(pr&&pr.img)links.push('Photo: '+new URL(pr.img,location.href).href);links.push('Link: '+new URL(JV.base+'/product/'+encodeURIComponent(r.dataset.slug)+'/',location.href).href)}}});
    var z=f.querySelector('input[name=zone]:checked').value, ship=(sub>0&&!free)?JV.ship[z]:0;
    document.getElementById('sSub').textContent=tk(sub);document.getElementById('sShip').textContent=(free&&sub>0)?T('FREE','ফ্রি'):tk(ship);
    document.getElementById('sTotal').textContent=tk(sub+ship);var bt=document.getElementById('btnTotal');if(bt)bt.textContent=tk(sub+ship);
    var wa=document.getElementById('waOrder');
    if(wa&&list.length){var u=wa.href.split('?')[0];wa.href=u+'?text='+encodeURIComponent('Hi, I want to order:\n'+list.join('\n')+'\nTotal: '+tk(sub+ship)+' ('+(z==='dhaka'?'Inside Dhaka':'Outside Dhaka')+')'+(links.length?'\n\n'+links.join('\n'):''))}
    return {sub:sub,ship:ship,list:list,links:links,z:z};
  }
  rows.forEach(function(r){
    var inp=qi(r);
    r.querySelector('.q-plus').addEventListener('click',function(e){e.preventDefault();e.stopPropagation();inp.value=Math.min(20,(parseInt(inp.value,10)||0)+1);calc()});
    r.querySelector('.q-minus').addEventListener('click',function(e){e.preventDefault();e.stopPropagation();inp.value=Math.max(0,(parseInt(inp.value,10)||0)-1);calc()});
    inp.addEventListener('input',calc);inp.addEventListener('click',function(e){e.stopPropagation()});
    r.querySelector('.pick-cb').addEventListener('change',function(){inp.value=this.checked?Math.max(1,parseInt(inp.value,10)||0):0;calc()});
  });
  f.querySelectorAll('input[name=zone]').forEach(function(x){x.addEventListener('change',calc)});
  // order page: product from the link (?p=slug) is chosen
  var want0=(location.search.match(/[?&]p=([a-z0-9-]+)/)||[])[1];
  var fromCart=null;if(window.JVcart&&(/[?&]cart=1/.test(location.search)||want0)){var cc=JVcart.get()||{},cp={};for(var kk in cc)if(cc[kk]>0)cp[kk]=cc[kk];if(want0&&!cp[want0]&&f.querySelector('input[name="qty['+want0+']"]'))cp[want0]=1;if(Object.keys(cp).length>1||(/[?&]cart=1/.test(location.search)&&Object.keys(cp).length))fromCart=cp}
  if(fromCart&&Object.keys(fromCart).length){rows.forEach(function(r){var i=qi(r),k=i.name.slice(4,-1);i.value=fromCart[k]||0;r.hidden=!fromCart[k]});var pt=f.querySelector('.pick-title');if(pt)pt.textContent=T('Your products','আপনার প্রোডাক্ট')}
  var want=fromCart&&Object.keys(fromCart).length?null:(location.search.match(/[?&]p=([a-z0-9-]+)/)||[])[1];
  if(want&&f.querySelector('input[name="qty['+want+']"]')){rows.forEach(function(r){var i=qi(r);i.value=i.name==='qty['+want+']'?Math.max(1,parseInt(i.value,10)||0):0;if(i.name!=='qty['+want+']')r.hidden=true});var pt2=f.querySelector('.pick-title');if(pt2&&f.closest('.order-page'))pt2.textContent=T('Your product','আপনার প্রোডাক্ট')}
  calc();
  var started=false;
  f.addEventListener('focusin',function(){if(!started){started=true;if(window.fbq)fbq('track','InitiateCheckout');ga('begin_checkout',{currency:'BDT'})}});
  var err=document.getElementById('formErr');
  f.addEventListener('submit',function(e){
    e.preventDefault();err.textContent='';
    f.querySelectorAll('.bad').forEach(function(x){x.classList.remove('bad')});
    var c=calc(),E=f.elements,name=E['name'].value.trim(),ph=E['phone'].value.replace(/\D/g,'').replace(/^880/,'0').replace(/^88/,''),ad=E['address'].value.trim(),bad=null;
    if(!c.list.length){err.textContent=T('Please choose at least one product.','অন্তত একটা প্রোডাক্ট বেছে নিন।');return}
    if(!name){bad=E['name'];err.textContent=T('Please write your name.','আপনার নাম লিখুন।')}
    else if(!/^01[3-9]\d{8}$/.test(ph)){bad=E['phone'];err.textContent=T('Please give a correct 11 digit mobile number (01XXXXXXXXX).','সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')}
    else if(ad.length<6){bad=E['address'];err.textContent=T('Please write your full address.','পূর্ণ ঠিকানা লিখুন।')}
    if(bad){bad.classList.add('bad');bad.focus();return}
    var waBase=document.getElementById('waOrder').href.split('?')[0],note=(E['note']&&E['note'].value.trim())||'';
    function waMsg(id,total){return waBase+'?text='+encodeURIComponent('Assalamu alaikum, I want to order'+(id?' (Order '+id+')':'')+':\n'+c.list.join('\n')+'\nDelivery: '+(c.z==='dhaka'?'Inside Dhaka':'Outside Dhaka')+' '+(c.ship?tk(c.ship):'FREE')+'\nTotal: '+tk(total)+' (Cash on Delivery)\n\nName: '+name+'\nPhone: '+ph+'\nAddress: '+ad+(note?'\nNote: '+note:'')+(c.links.length?'\n\n'+c.links.join('\n'):''))}
    if(JV.demo){location.href=waMsg('',c.sub+c.ship);return}
    var btn=document.getElementById('orderBtn'),btnHtml=btn.innerHTML;btn.disabled=true;btn.textContent=T('Opening WhatsApp…','WhatsApp খুলছে…');
    fetch(f.action,{method:'POST',body:new FormData(f),headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(d){
      if(!d.ok){throw new Error(d.error||T('Something went wrong','কিছু একটা সমস্যা হয়েছে'))}
      // order is saved in admin quietly; customer just goes straight to WhatsApp
      var wl=waMsg(d.id,d.total||c.sub+c.ship);
      if(!d.dup){if(window.fbq)fbq('track','Purchase',{value:d.total,currency:'BDT'},{eventID:d.id});ga('purchase',{transaction_id:d.id,value:d.total,currency:'BDT',shipping:d.shipping})}
      location.href=wl;
      setTimeout(function(){btn.disabled=false;btn.innerHTML=btnHtml},3000);
    }).catch(function(x){err.textContent=x.message||T('Network problem. Please try again.','নেটওয়ার্ক সমস্যা, আবার চেষ্টা করুন।');location.href=waMsg('',c.sub+c.ship);btn.disabled=false;btn.innerHTML=btnHtml});
  });
  addEventListener('pageshow',function(){var b=document.getElementById('orderBtn');if(b&&b.disabled){b.disabled=false;b.innerHTML=b.dataset.h||b.innerHTML}});
  // landing: ViewContent + hide sticky bar when order form is visible
  var lp=document.querySelector('.lp');
  if(lp){if(window.fbq)fbq('track','ViewContent',{content_name:lp.dataset.name,content_ids:[lp.dataset.slug],content_type:'product',value:+lp.dataset.price,currency:'BDT'});ga('view_item',{currency:'BDT',value:+lp.dataset.price,items:[{item_id:lp.dataset.slug,item_name:lp.dataset.name,price:+lp.dataset.price}]})}
  var sb=document.querySelector('.sticky-buy'),ord=document.getElementById('order');
  if(sb&&ord&&'IntersectionObserver' in window){new IntersectionObserver(function(es){sb.classList.toggle('hide',es[0].isIntersecting)},{threshold:.05}).observe(ord)}
})();

/* v1.8.15: on phone, hide the WhatsApp bubble while the footer credit is on screen so it never covers it */
(function(){var s=document.querySelector('.ftr .sig'),w=document.getElementById('waPop');if(!s||!w||!('IntersectionObserver' in window))return;
new IntersectionObserver(function(e){w.classList.toggle('wa-hide',e[0].isIntersecting&&innerWidth<=640&&!w.classList.contains('open'))}).observe(s);})();
