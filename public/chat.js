(() => {
  const launch = document.querySelector('.chat-launch');
  const panel = document.querySelector('.chat-panel');
  if (!launch || !panel) return;
  const form = panel.querySelector('.chat-form'), input = form.querySelector('textarea');
  const log = panel.querySelector('.chat-log'), send = form.querySelector('button');
  const status = panel.querySelector('.chat-status');
  const mode = panel.querySelector('.chat-mode');
  const clear = panel.querySelector('.chat-clear');
  let busy = false, loaded = false, state = null;
  function scroll() { log.scrollTop = log.scrollHeight; }
  function bubble(text, role, links = []) {
    const box = document.createElement('div');
    box.className = 'chat-bubble ' + (role === 'user' ? 'mine' : 'reply');
    const p = document.createElement('span'); p.textContent = text; box.append(p);
    if (links.length) {
      const row = document.createElement('div'); row.className = 'chat-links';
      for (const link of links) {
        if (typeof link.url !== 'string' || !link.url.startsWith('?')) continue;
        const a = document.createElement('a'); a.href = location.pathname + link.url;
        a.textContent = link.label || 'Ouvrir'; row.append(a);
      }
      box.append(row);
    }
    log.append(box);
    return box;
  }
  function render(data) {
    state = data;
    if (!Array.isArray(data.messages)) return;
    log.replaceChildren();
    if (!data.messages.length) {
      bubble(data.configured ? 'Que souhaitez-vous faire dans Sillage ?' : 'Les commandes locales sont prêtes. La conversation libre nécessite une connexion IA.', 'assistant');
      const choices=document.createElement('div'); choices.className='chat-suggestions';
      for(const command of ['Statistiques','Agenda','Cherche Omar',form.dataset.leadId!=='0'?'Passe ce lead en négociation':'Créer un lead Lina, lina.demo@example.test']){
        const b=document.createElement('button'); b.type='button'; b.textContent=command;
        b.onclick=()=>{if(!busy){input.value=command;form.requestSubmit();}};choices.append(b);
      }
      log.append(choices);
    }
    const forget=panel.querySelector('.forget-key');
    if(forget)forget.hidden=!data.sessionKey;
    for (const message of data.messages) bubble(message.text, message.role, message.links || []);
    mode.textContent = data.configured ? (data.mode === 'ai' ? 'OpenRouter connecté' : 'Clé configurée · connexion à vérifier') : 'Commandes locales';
    if (data.pending) proposalCard(data.pending);
    scroll();
  }
  function toggle(open) {
    panel.hidden = !open;
    launch.setAttribute('aria-expanded', String(open));
    if (open) {
      input.focus();
      if (!loaded) run('chat_state',{}).then(ok => {loaded=ok;});
    } else launch.focus();
  }
  function setBusy(value) {
    busy = value; send.disabled = value; clear.disabled = value;
    panel.querySelectorAll('.chat-proposal button,.router-form button').forEach(b => b.disabled = value);
    panel.setAttribute('aria-busy', String(value));
  }
  async function api(action, params) {
    const response = await fetch(location.pathname, {
      method:'POST', credentials:'same-origin',
      body:new URLSearchParams({action,token:form.elements.token.value,...params})
    });
    let data;
    try { data = await response.json(); } catch { throw new Error('Réponse du serveur invalide.'); }
    if (Array.isArray(data.messages)) render(data);
    if (!response.ok || data.error) throw new Error(data.error || 'Opération impossible.');
    if (data.applied) {
      const refresh = document.createElement('button'); refresh.type='button';
      refresh.className='secondary-button chat-refresh';
      refresh.textContent='Actualiser la page';
      refresh.addEventListener('click',()=>{try{sessionStorage.setItem('sillage-chat-open','1');}catch{} location.reload();});
      log.append(refresh); scroll();
    }
    return data;
  }
  async function run(action, params) {
    if (busy) return false;
    setBusy(true); status.textContent = action === 'chat' ? 'Réflexion en cours…' : 'Chargement…';
    try { await api(action,params); status.textContent=''; return true; }
    catch(e) { status.textContent=e.message || 'Erreur de connexion.'; return false; }
    finally { setBusy(false); }
  }
  function proposalCard(pending) {
    const card=document.createElement('section'); card.className='chat-proposal';
    const title=document.createElement('b'); title.textContent='Confirmer les modifications'; card.append(title);
    const list=document.createElement('ol'); list.className='chat-action-list';
    const passwords={};
    pending.previews.forEach((preview,index)=>{
      const li=document.createElement('li');
      const heading=document.createElement('strong'); heading.textContent=preview.title; li.append(heading);
      const detail=document.createElement('p'); detail.textContent=preview.summary; li.append(detail);
      if (preview.password) {
        const label=document.createElement('label'); label.textContent='Mot de passe (10 à 72 caractères)';
        const password=document.createElement('input'); password.type='password'; password.autocomplete='new-password'; password.minLength=10; password.maxLength=72; password.required=true;
        label.append(password); li.append(label); passwords[index]=password;
      }
      list.append(li);
    });
    card.append(list);
    const controls=document.createElement('div'); controls.className='chat-proposal-controls';
    const confirm=document.createElement('button'); confirm.type='button'; confirm.textContent='Confirmer';
    const cancel=document.createElement('button'); cancel.type='button'; cancel.className='secondary-button'; cancel.textContent='Annuler';
    confirm.addEventListener('click',async ()=>{
      const values={};
      for (const [index,password] of Object.entries(passwords)) {
        if(!password.reportValidity())return;
        values[index]=password.value;
      }
      await run('chat_apply',{proposal_id:pending.id,passwords:JSON.stringify(values)});
      for(const password of Object.values(passwords))password.value='';
    });
    cancel.addEventListener('click',()=>run('chat_cancel',{proposal_id:pending.id}));
    controls.append(confirm,cancel); card.append(controls); log.append(card);
  }
  const router=panel.querySelector('.router-form');
  if(router){
    router.onsubmit=async e=>{
      e.preventDefault(); if(busy)return;
      const key=router.elements.router_key.value.trim();router.reset();
      if(await run('chat_connect',{router_key:key})){
        router.parentElement.open=false;status.textContent='Connexion vérifiée. Vous pouvez discuter avec le modèle.';
      }
    };
    router.querySelector('.forget-key').onclick=()=>run('chat_disconnect',{});
  }
  launch.addEventListener('click',()=>toggle(panel.hidden));
  panel.querySelector('.chat-close').addEventListener('click',()=>toggle(false));
  clear.addEventListener('click',()=>run('chat_clear',{}));
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden)toggle(false);});
  input.addEventListener('keydown',e=>{
    if (e.key==='Enter' && !e.shiftKey && !e.isComposing) {e.preventDefault();form.requestSubmit();}
  });
  form.addEventListener('submit',async e=>{
    e.preventDefault();
    const text=input.value.trim();
    if(!text||busy)return;
    input.value=''; bubble(text,'user'); scroll();
    const success=await run('chat',{message:text,current_id:form.dataset.leadId||'0'});
    if (!success && (!state || !state.messages?.some(m=>m.role==='user'&&m.text===text))) input.value=text;
    input.focus();
  });
  try {
    if(sessionStorage.getItem('sillage-chat-open')==='1'){
      sessionStorage.removeItem('sillage-chat-open');toggle(true);
    }
  } catch {}
})();
