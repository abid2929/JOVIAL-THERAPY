(function(){
  var tk=function(n){return '৳'+Number(n).toLocaleString('en-US')};
  try{if(!JV.demo&&!sessionStorage.getItem('jvv')&&navigator.sendBeacon){var fd=new FormData();fd.append('page',location.pathname.replace(JV.base,'')||'/');fd.append('ref',document.referrer);fd.append('qs',location.search);navigator.sendBeacon(JV.base+'/visit.php',fd);sessionStorage.setItem('jvv','1')}}catch(e){}
  var ga=function(n,p){if(window.gtag)gtag('event',n,p||{})};
  document.querySelectorAll('.nav a').forEach(function(a){a.addEventListener('click',function(){document.body.classList.remove('nav-open')})});
  var f=document.getElementById('orderForm'); if(!f) return;
  var rows=[].slice.call(f.querySelectorAll('.pick-row'));
  function qi(r){return r.querySelector('.qty input')}
  function calc(){
    var sub=0,list=[];
    rows.forEach(function(r){var q=parseInt(qi(r).value||0,10);if(isNaN(q)||q<0)q=0;if(q>20)q=20;qi(r).value=q;
      var on=q>0;r.classList.toggle('on',on);r.querySelector('.pick-cb').checked=on;
      if(on){sub+=q*parseInt(r.dataset.price,10);list.push(q+' x '+r.querySelector('.pick-txt b').textContent)}});
    var z=f.querySelector('input[name=zone]:checked').value, ship=sub>0?JV.ship[z]:0;
    document.getElementById('sSub').textContent=tk(sub);document.getElementById('sShip').textContent=tk(ship);
    document.getElementById('sTotal').textContent=tk(sub+ship);document.getElementById('btnTotal').textContent=tk(sub+ship);
    var wa=document.getElementById('waOrder');
    if(wa&&list.length){var u=wa.href.split('?')[0];wa.href=u+'?text='+encodeURIComponent('Hi, I want to order:\n'+list.join('\n')+'\nTotal: '+tk(sub+ship)+' ('+(z==='dhaka'?'Inside Dhaka':'Outside Dhaka')+')')}
    return {sub:sub,ship:ship,list:list,z:z};
  }
  rows.forEach(function(r){
    var inp=qi(r);
    r.querySelector('.q-plus').addEventListener('click',function(e){e.preventDefault();e.stopPropagation();inp.value=Math.min(20,(parseInt(inp.value,10)||0)+1);calc()});
    r.querySelector('.q-minus').addEventListener('click',function(e){e.preventDefault();e.stopPropagation();inp.value=Math.max(0,(parseInt(inp.value,10)||0)-1);calc()});
    inp.addEventListener('input',calc);inp.addEventListener('click',function(e){e.stopPropagation()});
    r.querySelector('.pick-cb').addEventListener('change',function(){inp.value=this.checked?Math.max(1,parseInt(inp.value,10)||0):0;calc()});
  });
  f.querySelectorAll('input[name=zone]').forEach(function(x){x.addEventListener('change',calc)});
  calc();
  var started=false;
  f.addEventListener('focusin',function(){if(!started){started=true;if(window.fbq)fbq('track','InitiateCheckout');ga('begin_checkout',{currency:'BDT'})}});
  var err=document.getElementById('formErr');
  f.addEventListener('submit',function(e){
    e.preventDefault();err.textContent='';
    f.querySelectorAll('.bad').forEach(function(x){x.classList.remove('bad')});
    var c=calc(),E=f.elements,name=E['name'].value.trim(),ph=E['phone'].value.replace(/\D/g,'').replace(/^880/,'0').replace(/^88/,''),ad=E['address'].value.trim(),bad=null;
    if(!c.list.length){err.textContent='Please choose at least one product.';return}
    if(!name){bad=E['name'];err.textContent='Please write your name.'}
    else if(!/^01[3-9]\d{8}$/.test(ph)){bad=E['phone'];err.textContent='Please give a correct 11 digit mobile number (01XXXXXXXXX).'}
    else if(ad.length<6){bad=E['address'];err.textContent='Please write your full address.'}
    if(bad){bad.classList.add('bad');bad.focus();return}
    if(JV.demo){var w=document.getElementById('waOrder').href.split('?')[0];window.open(w+'?text='+encodeURIComponent('New order:\n'+c.list.join('\n')+'\nTotal: '+tk(c.sub+c.ship)+'\nName: '+name+'\nPhone: '+ph+'\nAddress: '+ad),'_blank');return}
    var btn=document.getElementById('orderBtn');btn.disabled=true;btn.textContent='Placing your order…';
    fetch(f.action,{method:'POST',body:new FormData(f),headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(d){
      if(!d.ok){throw new Error(d.error||'Something went wrong')}
      f.hidden=true;var dn=document.getElementById('orderDone');dn.hidden=false;
      document.getElementById('doneId').textContent=d.id;document.getElementById('doneTotal').textContent=tk(d.total);
      var wa=document.getElementById('waOrder').href.split('?')[0];
      document.getElementById('doneWa').href=wa+'?text='+encodeURIComponent('Hi, I placed order '+d.id+':\n'+c.list.join('\n')+'\nTotal: '+tk(d.total)+'\nName: '+name+'\nPhone: '+ph+'\nAddress: '+ad);
      dn.scrollIntoView({behavior:'smooth',block:'center'});
      if(!d.dup){if(window.fbq)fbq('track','Purchase',{value:d.total,currency:'BDT'},{eventID:d.id});ga('purchase',{transaction_id:d.id,value:d.total,currency:'BDT',shipping:d.shipping})}
    }).catch(function(x){err.textContent=x.message||'Network problem. Please try again or order on WhatsApp.';btn.disabled=false;btn.innerHTML='Confirm order · <span id="btnTotal">'+tk(c.sub+c.ship)+'</span>'});
  });
  // landing: ViewContent + hide sticky bar when order form is visible
  var lp=document.querySelector('.lp');
  if(lp){if(window.fbq)fbq('track','ViewContent',{content_name:lp.dataset.name,content_ids:[lp.dataset.slug],content_type:'product',value:+lp.dataset.price,currency:'BDT'});ga('view_item',{currency:'BDT',value:+lp.dataset.price,items:[{item_id:lp.dataset.slug,item_name:lp.dataset.name,price:+lp.dataset.price}]})}
  var sb=document.querySelector('.sticky-buy'),ord=document.getElementById('order');
  if(sb&&ord&&'IntersectionObserver' in window){new IntersectionObserver(function(es){sb.classList.toggle('hide',es[0].isIntersecting)},{threshold:.05}).observe(ord)}
})();
