(function () {
  'use strict';
  var toggle=document.querySelector('.mobile-menu-button');
  var nav=document.getElementById('primary-navigation');
  if(toggle && nav){
    // Keep the theme's existing class/ARIA toggle contract; also close safely.
    function setMenuOpen(open){
      nav.classList.toggle('is-open',open);
      toggle.setAttribute('aria-expanded',String(open));
      toggle.setAttribute('aria-label',open?'Close navigation':'Open navigation');
    }
    toggle.addEventListener('click',function(){
      setMenuOpen(toggle.getAttribute('aria-expanded')!=='true');
    });
    document.addEventListener('keydown',function(e){
      if(e.key==='Escape' && nav.classList.contains('is-open')){
        setMenuOpen(false);
        toggle.focus();
      }
    });
    document.addEventListener('pointerdown',function(e){
      if(nav.classList.contains('is-open') && !nav.contains(e.target) && !toggle.contains(e.target)){
        setMenuOpen(false);
      }
    });
    nav.addEventListener('click',function(e){
      if(e.target.closest('a'))setMenuOpen(false);
    });
    if(window.matchMedia){
      var desktopQuery=window.matchMedia('(min-width: 841px)');
      function resetDesktopMenu(e){if(e.matches)setMenuOpen(false);}
      if(desktopQuery.addEventListener)desktopQuery.addEventListener('change',resetDesktopMenu);
      else if(desktopQuery.addListener)desktopQuery.addListener(resetDesktopMenu);
    }
  }
  document.querySelectorAll('[data-cla-estimate-form]').forEach(function(form){
    var feedback=form.querySelector('.form-feedback');
    var btn=form.querySelector('button[type=submit]');
    var old=btn?btn.innerHTML:'';
    var url=(typeof CLA_THEME!=='undefined'&&CLA_THEME.ajaxUrl)?CLA_THEME.ajaxUrl:form.action;
    var found=new URLSearchParams(window.location.search).get('estimate');
    if(found==='success'){feedback.textContent='Your estimate request was received.';feedback.dataset.state='success';}
    if(found==='error'){feedback.textContent='Could not process the request. Refresh and try again.';feedback.dataset.state='error';}
    form.addEventListener('submit',function(e){
      if(!window.fetch||!window.FormData)return;
      e.preventDefault();if(!form.reportValidity())return;
      var data=new FormData(form);if(typeof CLA_THEME!=='undefined'&&CLA_THEME.nonce)data.set('cla_nonce',CLA_THEME.nonce);
      if(btn){btn.disabled=true;btn.textContent='Sending request…';}
      feedback.textContent='';feedback.removeAttribute('data-state');
      fetch(url,{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}})
      .then(function(r){return r.json().then(function(body){if(!r.ok||!body.success)throw new Error(body.data&&body.data.message||'Request could not be sent.');return body;});})
      .then(function(body){feedback.textContent=body.data&&body.data.message||'Request received.';feedback.dataset.state='success';form.reset();})
      .catch(function(err){feedback.textContent=err.message||'Could not send request.';feedback.dataset.state='error';})
      .finally(function(){if(btn){btn.disabled=false;btn.innerHTML=old;}});
    });
  });
})();
