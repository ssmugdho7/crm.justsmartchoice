(function(){
  'use strict';
  function q(selector, root){return (root||document).querySelector(selector);}
  function qa(selector, root){return Array.prototype.slice.call((root||document).querySelectorAll(selector));}
  function ready(fn){if(document.readyState !== 'loading'){fn();}else{document.addEventListener('DOMContentLoaded',fn);}}
  function cleanLabel(value){return String(value||'').replace(/[_-]+/g,' ').replace(/\s+/g,' ').trim().replace(/\w\S*/g,function(txt){return txt.charAt(0).toUpperCase()+txt.substr(1).toLowerCase();});}
  function esc(value){return String(value==null?'':value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  var I18N_DEFAULTS={copied:'Copied',preview:'Preview',noFields:'No Fields Found',needTwo:'Add at least two fields to preview or save a combination.',previewIntro:'This preview shows what connects with what before it is used in estimates, proposals, contracts, subcontractor agreements, sales records, purchasing records, emails, or templates.',connectsTo:'Connects To',finalField:'Final Field',remove:'Remove',fieldsSelected:'fields selected',shown:'shown',selected:'selected',selectFirst:'Select at least one custom mapping first.',added:'added'};
  function t(key){var dict=window.SUPERMAN_I18N||{};return dict[key]||I18N_DEFAULTS[key]||key;}
  window.supermanCleanLabel = cleanLabel;

  function copyText(text, button){
    text = String(text||'');
    if(!text){return;}
    function flash(){ if(!button){return;} var old=button.innerHTML; button.innerHTML='<i class="fa fa-check" aria-hidden="true"></i> '+esc(t('copied')); button.classList.add('is-copied'); setTimeout(function(){button.innerHTML=old; button.classList.remove('is-copied');},1100); }
    function legacyCopy(){ var ta=document.createElement('textarea'); ta.value=text; ta.setAttribute('readonly',''); ta.style.position='fixed'; ta.style.opacity='0'; document.body.appendChild(ta); ta.select(); try{document.execCommand('copy');}catch(err){} document.body.removeChild(ta); flash(); }
    if(navigator.clipboard && navigator.clipboard.writeText){
      navigator.clipboard.writeText(text).then(flash).catch(legacyCopy);
      return;
    }
    legacyCopy();
  }

  function applyRuntimeSettings(){
    var root=document.documentElement;
    qa('input[name^="superman_"]').forEach(function(input){
      if(input.type==='color' && input.value){
        if(input.name==='superman_primary_color')root.style.setProperty('--superman-primary',input.value);
        if(input.name==='superman_secondary_color')root.style.setProperty('--superman-secondary',input.value);
        if(input.name==='superman_accent_color')root.style.setProperty('--superman-accent',input.value);
        if(input.name==='superman_dark_color')root.style.setProperty('--superman-dark',input.value);
        if(input.name==='superman_surface_color')root.style.setProperty('--superman-surface',input.value);
      }
      if(input.type==='number' && input.value){
        if(input.name==='superman_logo_max_height')root.style.setProperty('--superman-logo-height',input.value+'px');
        if(input.name==='superman_menu_font_size')root.style.setProperty('--superman-menu-size',input.value+'px');
        if(input.name==='superman_mobile_menu_font_size')root.style.setProperty('--superman-mobile-menu-size',input.value+'px');
        if(input.name==='superman_topbar_height')root.style.setProperty('--superman-topbar-height',input.value+'px');
        if(input.name==='superman_table_name_width')root.style.setProperty('--superman-name-width',input.value+'px');
        if(input.name==='superman_table_email_width')root.style.setProperty('--superman-email-width',input.value+'px');
      }
    });
  }

  function autofillFromClient(clientId){
    if(!clientId || !window.SUPERMAN_ADMIN_URL){return;}
    fetch(window.SUPERMAN_ADMIN_URL+'/client_bundle/'+encodeURIComponent(clientId),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(bundle){
      var c=bundle.client||{}, cf=bundle.custom_fields||{};
      var pairs={
        'email':c.email||cf.email,'client_email':c.email||cf.email,'phone':c.phonenumber||cf.mobile_phone,'phonenumber':c.phonenumber||cf.mobile_phone,'client_phone':c.phonenumber||cf.mobile_phone,
        'mobile_phone':cf.mobile_phone,'address':c.address||c.billing_street,'billing_street':c.billing_street||c.address,'shipping_street':c.shipping_street||c.address,
        'city':c.city||c.billing_city,'state':c.state||c.billing_state,'zip':c.zip||c.billing_zip,'project_address':cf.property_address||c.address||c.shipping_street||c.billing_street,
        'company':c.company,'proposal_to':c.company,'client_name':c.company,'name':c.company,
        'property_address':cf.property_address,'property_city':cf.property_city,'property_state':cf.property_state,'property_zip':cf.property_zip,
        'property_owner_name':cf.property_owner_name,'property_apn_or_folio_number':cf.property_apn_or_folio_number,'permit_number':cf.permit_number,
        'scope_of_work':cf.scope_of_work,'warranty':cf.warranty,'project_start_time':cf.project_start_time,'preferred_communication':cf.preferred_communication,
        'sales_agent':cf.sales_agent,'contractor_name':cf.contractor_name,'subcontractor_name':cf.subcontractor_name
      };
      Object.keys(pairs).forEach(function(name){ if(!pairs[name])return; qa('[name="'+name+'"],#'+name).forEach(function(el){ if((el.tagName==='INPUT'||el.tagName==='TEXTAREA'||el.tagName==='SELECT') && (!el.value || String(el.value).trim()==='')){ el.value=pairs[name]; el.dispatchEvent(new Event('change',{bubbles:true})); } }); });
    }).catch(function(){});
  }

  function getChipFromTransfer(e){
    var text=e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
    if(text){
      try{var parsed=JSON.parse(text); if(parsed.module && parsed.field){return parsed;}}catch(err){}
      if(text.indexOf(':')>-1){var parts=text.split(':');return {module:parts[0]||'', field:parts.slice(1).join(':')||''};}
    }
    return window.supermanDraggedField || null;
  }

  function setupBuilder(){
    var drop=q('#superman-drop-zone'), payload=q('#superman-flow-payload');
    var counter=q('[data-sm-canvas-count]');
    function syncEmpty(){ if(!drop){return;} var empty=q('.superman-drop-empty',drop); var count=qa('.superman-dropped-card',drop).length; if(empty){empty.style.display=count?'none':'flex';} if(counter){counter.textContent=count+' '+t('fieldsSelected');} }
    function addCard(data){
      if(!drop || !data || !data.module || !data.field){return;}
      var card=document.createElement('div'); card.className='superman-dropped-card'; card.draggable=true; card.setAttribute('data-module',data.module); card.setAttribute('data-field',data.field);
      card.innerHTML='<strong>'+esc(cleanLabel(data.field))+'</strong><small>'+esc(cleanLabel(data.module))+'</small><button type="button" aria-label="'+esc(t('remove')+' '+cleanLabel(data.field))+'">×</button>';
      drop.appendChild(card); updatePayload(); syncEmpty();
    }
    qa('.superman-field-chip,.superman-mini-chip').forEach(function(chip){
      chip.addEventListener('dragstart',function(e){
        var data={module:chip.getAttribute('data-module')||'', field:chip.getAttribute('data-field')||''};
        window.supermanDraggedField=data;
        if(e.dataTransfer){e.dataTransfer.setData('text/plain', JSON.stringify(data));}
      });
      // Click / keyboard alternative to drag and drop.
      function addFromChip(){ addCard({module:chip.getAttribute('data-module')||'', field:chip.getAttribute('data-field')||''}); chip.classList.add('is-added'); setTimeout(function(){chip.classList.remove('is-added');},600); }
      chip.addEventListener('click',addFromChip);
      chip.addEventListener('keydown',function(e){ if(e.key==='Enter'||e.key===' '){ e.preventDefault(); addFromChip(); } });
    });
    if(drop){
      drop.addEventListener('dragover',function(e){e.preventDefault();drop.classList.add('is-over');});
      drop.addEventListener('dragleave',function(){drop.classList.remove('is-over');});
      drop.addEventListener('drop',function(e){
        e.preventDefault();drop.classList.remove('is-over');
        addCard(getChipFromTransfer(e));
      });
      drop.addEventListener('click',function(e){ if(e.target.tagName==='BUTTON' && e.target.closest('.superman-dropped-card')){ e.target.closest('.superman-dropped-card').remove(); updatePayload(); syncEmpty(); } });
    }
    function updatePayload(){ if(!payload||!drop)return; var items=qa('.superman-dropped-card',drop).map(function(card){return {module:card.getAttribute('data-module')||'',field:card.getAttribute('data-field')||'',label:cleanLabel((card.getAttribute('data-module')||'')+' '+(card.getAttribute('data-field')||''))};}); payload.value=JSON.stringify({items:items,created_at:new Date().toISOString()}); }
    var form=q('#superman-visual-flow-form'); if(form){form.addEventListener('submit',function(e){updatePayload(); var parsed={items:[]}; try{parsed=JSON.parse(payload.value||'{}');}catch(err){} if(!parsed.items || parsed.items.length<2){e.preventDefault(); showPreview({name:t('preview'),items:[]});}});}
    var clear=q('#superman-clear-canvas'); if(clear){clear.addEventListener('click',function(){qa('.superman-dropped-card',drop).forEach(function(x){x.remove();}); updatePayload(); syncEmpty();});}
    syncEmpty();
  }

  // Table search + optional select filters (data-sm-filter="key" matches row data-sm-key), result count and empty state.
  function setupSearch(){
    function applyFilters(panel){
      var search=q('.superman-table-search',panel);
      var term=search ? search.value.toLowerCase().trim() : '';
      var filters=qa('[data-sm-filter]',panel).filter(function(sel){return sel.value!=='';});
      var rows=qa('tbody tr',panel), visible=0;
      rows.forEach(function(row){
        var ok=!term || row.textContent.toLowerCase().indexOf(term)>-1;
        filters.forEach(function(sel){ if(ok && (row.getAttribute('data-sm-'+sel.getAttribute('data-sm-filter'))||'')!==sel.value){ok=false;} });
        row.style.display=ok?'':'none';
        if(ok){visible++;}
      });
      var count=q('[data-sm-count]',panel); if(count){count.textContent=(visible===rows.length?rows.length:visible+' / '+rows.length)+' '+t('shown');}
      var empty=q('[data-sm-empty]',panel); if(empty){empty.hidden=!(rows.length && visible===0);}
      var table=q('table',panel); if(table && rows.length){table.style.display=visible?'':'none';}
    }
    qa('.superman-table-search').forEach(function(input){input.addEventListener('input',function(){applyFilters(this.closest('.panel_s')||document);});});
    qa('[data-sm-filter]').forEach(function(sel){sel.addEventListener('change',function(){applyFilters(this.closest('.panel_s')||document);});});
    qa('.superman-bank-search').forEach(function(input){input.addEventListener('input',function(){var bank=this.closest('.superman-field-bank'); var term=this.value.toLowerCase(); qa('.superman-field-chip,.superman-mini-chip',bank).forEach(function(chip){chip.style.display=chip.textContent.toLowerCase().indexOf(term)>-1?'flex':'none';});});});
    qa('.superman-check-all').forEach(function(box){box.addEventListener('change',function(){qa('tbody input[type="checkbox"]',this.closest('table')).forEach(function(cb){ if(cb.closest('tr').style.display!=='none'){cb.checked=box.checked;} }); syncBulk();});});
    document.addEventListener('change',function(e){ if(e.target && e.target.matches && e.target.matches('input[name="ids[]"]')){syncBulk();} });
    function syncBulk(){
      var bulk=q('#superman-bulk-form'); if(!bulk){return;}
      var n=qa('input[name="ids[]"]').filter(function(cb){return cb.checked;}).length;
      var label=q('[data-sm-selected]',bulk); if(label){label.textContent=n+' '+t('selected');}
      var btn=q('[data-sm-bulk-delete]',bulk); if(btn){btn.disabled=n===0; btn.title=n===0?t('selectFirst'):'';}
    }
    syncBulk();
  }

  function setupAccordion(){
    document.addEventListener('click',function(e){
      var toggle=e.target.closest('.superman-bank-toggle');
      if(!toggle){return;}
      e.preventDefault();
      var bank=toggle.closest('.superman-collapsible-bank');
      var body=q('.superman-bank-body',bank);
      var isOpen=bank.classList.contains('is-open');
      bank.classList.toggle('is-open',!isOpen);
      toggle.setAttribute('aria-expanded',!isOpen?'true':'false');
      if(body){body.style.display=!isOpen?'block':'none';}
    });
  }

  // Dashboard section tabs. Active tab survives reloads and post-redirects (hash first, then session storage).
  function setupTabs(){
    var list=q('.superman-wrap .sm-tabs'); if(!list){return;}
    var wrap=list.closest('.superman-wrap'); wrap.classList.add('sm-js');
    var tabs=qa('[data-sm-tab]',list);
    var KEY='superman.dashboard.tab';
    function activate(name, focus, updateHash){
      var tab=tabs.filter(function(b){return b.getAttribute('data-sm-tab')===name;})[0]; if(!tab){return false;}
      tabs.forEach(function(b){var on=b===tab; b.classList.toggle('active',on); b.setAttribute('aria-selected',on?'true':'false'); b.tabIndex=on?0:-1; var panel=document.getElementById(b.getAttribute('aria-controls')); if(panel){panel.classList.toggle('active',on);}});
      if(focus){tab.focus();}
      try{sessionStorage.setItem(KEY,name);}catch(err){}
      if(updateHash && window.history && history.replaceState){history.replaceState(null,'','#'+name);}
      return true;
    }
    function fromHash(){var h=(location.hash||'').replace(/^#/,'').replace(/^superman-tab-/,''); return h;}
    var start=fromHash(), stored=null; try{stored=sessionStorage.getItem(KEY);}catch(err){}
    if(!activate(start,false,false)){ if(!stored || !activate(stored,false,false)){ activate(tabs[0].getAttribute('data-sm-tab'),false,false); } }
    tabs.forEach(function(tab,i){
      tab.addEventListener('click',function(){activate(tab.getAttribute('data-sm-tab'),false,true);});
      tab.addEventListener('keydown',function(e){
        var idx=null;
        if(e.key==='ArrowRight'){idx=(i+1)%tabs.length;} else if(e.key==='ArrowLeft'){idx=(i-1+tabs.length)%tabs.length;} else if(e.key==='Home'){idx=0;} else if(e.key==='End'){idx=tabs.length-1;}
        if(idx!==null){e.preventDefault(); activate(tabs[idx].getAttribute('data-sm-tab'),true,true);}
      });
    });
    window.addEventListener('hashchange',function(){activate(fromHash(),false,false);});
  }

  function setupConfirmForms(){
    document.addEventListener('submit',function(e){
      var form=e.target; if(!form || !form.getAttribute){return;}
      var msg=form.getAttribute('data-sm-confirm'); if(!msg){return;}
      if(!window.confirm(msg)){e.preventDefault(); e.stopImmediatePropagation();}
    });
  }

  function repairDropdowns(){qa('.dropdown-menu.open').forEach(function(d){d.style.overflow='hidden';var inner=q('.inner.open',d);if(inner){inner.style.overflowY='auto';inner.style.overflowX='hidden';inner.style.maxHeight=inner.style.maxHeight||'260px';}qa('ul.dropdown-menu.inner',d).forEach(function(u){u.style.overflow='visible';u.style.maxHeight='none';});});}

  function collectCanvas(){
    var items=[];
    qa('#superman-drop-zone .superman-dropped-card').forEach(function(card){items.push({module:card.getAttribute('data-module')||'',field:card.getAttribute('data-field')||''});});
    return {name:(q('input[name="flow_name"]')||{}).value||'Visual Combination',status:'Preview',items:items};
  }

  function flowToItems(payload){
    var items=[];
    if(payload.items && payload.items.length){items=payload.items;}
    else if(payload.fields && payload.fields.length){items=payload.fields.map(function(field){return {module:'Saved Combination',field:field};});}
    return items;
  }

  function showPreview(payload){
    payload=payload||{};
    var items=flowToItems(payload);
    var html='';
    if(!items.length){
      html='<div class="superman-preview-icon"><i class="fa fa-link" aria-hidden="true"></i></div><h4>'+esc(t('preview'))+'</h4><p>'+esc(t('noFields'))+'</p><p class="text-muted">'+esc(t('needTwo'))+'</p>';
    }else{
      html='<div class="superman-preview-icon"><i class="fa fa-check" aria-hidden="true"></i></div><h4>'+esc(cleanLabel(payload.name||'Field Combination'))+'</h4><p class="text-muted">'+esc(t('previewIntro'))+'</p><ul class="superman-preview-flow-list">';
      items.forEach(function(item,index){
        html+='<li><div><strong>'+esc(cleanLabel(item.field||item))+'</strong><br><small>'+esc(cleanLabel(item.module||'CRM Field'))+'</small></div>'+(index<items.length-1?'<span class="superman-preview-arrow">'+esc(t('connectsTo'))+' <i class="fa fa-arrow-down" aria-hidden="true"></i></span>':'<span class="label label-success">'+esc(t('finalField'))+'</span>')+'</li>';
      });
      html+='</ul>';
    }
    var target=q('#superman-preview-modal-content');
    if(target){target.innerHTML=html; target.classList.toggle('superman-preview-empty-state',!items.length);}
    if(window.jQuery && jQuery.fn.modal){jQuery('#supermanPreviewModal').modal('show');}
    else{alert((items.length?items.map(function(i){return cleanLabel((i.module||'')+' '+(i.field||i));}).join(' -> '):t('preview')+': '+t('noFields')));}
  }

  ready(function(){
    applyRuntimeSettings();setupBuilder();setupSearch();setupAccordion();setupTabs();setupConfirmForms();
    document.addEventListener('click',function(e){
      var btn=e.target.closest('.superman-copy'); if(btn){e.preventDefault();copyText(btn.getAttribute('data-copy')||'',btn);}
      var test=e.target.closest('.superman-test-flow'); if(test){e.preventDefault();try{showPreview(JSON.parse(test.getAttribute('data-flow')||'{}'));}catch(err){showPreview({name:t('preview'),items:[]});}}
      var canvas=e.target.closest('#superman-preview-canvas'); if(canvas){e.preventDefault();showPreview(collectCanvas());}
      var flow=e.target.closest('.superman-preview-flow'); if(flow){e.preventDefault();try{showPreview(JSON.parse(flow.getAttribute('data-flow')||'{}'));}catch(err){showPreview({name:t('preview'),items:[]});}}
      setTimeout(repairDropdowns,80);
    });
    qa('input[name^="superman_"]').forEach(function(input){input.addEventListener('input',applyRuntimeSettings);input.addEventListener('change',applyRuntimeSettings);});
    document.addEventListener('change',function(e){var el=e.target;if(el && (el.name==='clientid'||el.id==='clientid'||el.name==='rel_id')){var val=el.value;if(val){autofillFromClient(val);}}});
    var client=q('[name="clientid"],#clientid'); if(client && client.value){autofillFromClient(client.value);} setInterval(repairDropdowns,1500);
  });
})();
